import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'

const defaults = () => ({ q: '', loan_statuses: [], mine: 0, page: 1, per_page: 10 })
const copy = (value) => ({ ...value, loan_statuses: [...value.loan_statuses] })
const storageKey = 'no16.search.v1'

// Only search preferences, never protected rows, identities or transaction IDs, are persisted.
export function readUserDeviceSearch(storage) {
  try {
    const value = JSON.parse(storage?.getItem(storageKey))
    if (!value || typeof value.q !== 'string' || [...value.q].length > 100
      || !Array.isArray(value.loan_statuses) || value.loan_statuses.some((v) => !['free', 'borrowed'].includes(v))
      || ![0, 1].includes(value.mine) || ![10, 20].includes(value.per_page)
      || !Number.isInteger(value.page) || value.page < 1 || value.page > 1000000) return defaults()
    return { q: value.q.trim(), loan_statuses: [...new Set(value.loan_statuses)], mine: value.mine,
      page: value.page, per_page: value.per_page }
  } catch { return defaults() }
}

export function userDeviceAction(item) {
  if (item.loan_status === 'free') return { action: 'borrow', device_id: item.id }
  if (item.is_mine === true && Number.isInteger(item.current_transaction_id)) {
    return { action: 'return', transaction_id: item.current_transaction_id }
  }
  return null
}

function validResult(data, query) {
  const p = data?.pagination
  return Array.isArray(data?.items) && p && p.page === query.page && p.per_page === query.per_page
    && Number.isInteger(p.total) && p.total >= 0
    && p.total_pages === Math.max(1, Math.ceil(p.total / p.per_page))
    && data.items.length <= p.per_page && data.items.every((item) =>
      Number.isInteger(item.id) && typeof item.code === 'string' && typeof item.name === 'string'
      && typeof item.description === 'string' && Number.isInteger(item.device_type?.max_hours)
      && ['free', 'borrowed'].includes(item.loan_status) && typeof item.is_mine === 'boolean'
      && (item.is_mine ? item.loan_status === 'borrowed' && Number.isInteger(item.current_transaction_id)
        : item.current_transaction_id === null))
}

export function createUserDeviceState({ api, verifySession, identity, storage }) {
  const applied = reactive(readUserDeviceSearch(storage))
  const draft = reactive(copy(applied))
  const result = ref(null)
  const loading = ref(false)
  const error = ref('')
  const fieldError = ref('')
  const denied = ref(false)
  const offset = computed(() => (applied.page - 1) * applied.per_page)
  let revision = 0
  let active = true

  function invalidate() {
    ++revision
    result.value = null
    loading.value = false
    denied.value = true
  }
  async function fetchSearch(query) {
    if (!active || !identity()) return
    const ticket = ++revision
    const owner = identity()
    const current = () => active && ticket === revision && owner === identity()
    Object.assign(applied, copy(query))
    result.value = null
    loading.value = true
    error.value = ''
    fieldError.value = ''
    try {
      const session = await verifySession()
      if (!current()) return
      if (!session.authenticated || session.role !== 'user') throw new ApiError('Phiên User không còn hợp lệ.', { status: 403 })
      denied.value = false
      // At most one correction: a continuously shrinking dataset cannot cause a request loop.
      for (let attempt = 0; attempt < 2; attempt++) {
        const sent = copy(applied)
        const { data } = await api.get('user_devices.php', sent)
        if (!current()) return
        if (!validResult(data, sent)) throw new ApiError('Dữ liệu không hợp lệ.', { kind: 'response' })
        if (sent.page > data.pagination.total_pages) {
          applied.page = data.pagination.total_pages
          continue
        }
        result.value = data
        try { storage?.setItem(storageKey, JSON.stringify(copy(applied))) } catch { /* Storage may be disabled. */ }
        return
      }
      throw new ApiError('Danh sách vừa thay đổi. Hãy tải lại.', { status: 409 })
    } catch (failure) {
      if (!current()) return
      result.value = null
      denied.value = failure.status === 403
      error.value = formatApiErrorMessage(failure)
      if (denied.value) {
        error.value = 'Phiên User không còn quyền truy cập. Hãy kiểm tra lại phiên hoặc đăng nhập lại.'
        // Safe read only; never retry the rejected request or restore its rows.
        try { await verifySession() } catch { /* Shared auth lifecycle clears the shell. */ }
      }
    } finally {
      if (current()) loading.value = false
    }
  }
  function search() {
    const q = draft.q.trim()
    if ([...q].length > 100) {
      fieldError.value = 'Từ khóa không được vượt quá 100 ký tự.'
      return
    }
    return fetchSearch({ q, loan_statuses: [...draft.loan_statuses], mine: draft.mine ? 1 : 0,
      page: 1, per_page: applied.per_page })
  }
  return {
    draft, applied, result, loading, error, fieldError, denied, offset,
    load: () => fetchSearch(copy(applied)), search,
    goToPage: (page) => fetchSearch({ ...copy(applied), page }),
    changePerPage: (size) => fetchSearch({ ...copy(applied), page: 1, per_page: size }),
    invalidate,
    dispose: () => { active = false; invalidate() },
  }
}
