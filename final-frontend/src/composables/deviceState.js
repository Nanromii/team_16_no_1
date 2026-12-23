import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createDeviceState({ api, confirm, storage, storageKey = 'no8.search.v1' }) {
  const defaults = { q: '', device_type_id: '', available_flags: [], loan_statuses: [] }
  let saved
  try { saved = JSON.parse(storage?.getItem(storageKey) || 'null') } catch { /* Optional preferences. */ }
  const valid = saved && typeof saved.q === 'string' && saved.q.length <= 200
    && (saved.device_type_id === '' || /^[1-9][0-9]*$/.test(String(saved.device_type_id)))
    && Array.isArray(saved.available_flags) && saved.available_flags.every(v => ['0', '1'].includes(v))
    && Array.isArray(saved.loan_statuses) && saved.loan_statuses.every(v => ['free', 'borrowed'].includes(v))
  let applied = valid ? { q: saved.q, device_type_id: saved.device_type_id,
    available_flags: [...saved.available_flags], loan_statuses: [...saved.loan_statuses] } : defaults
  const draftFilters = reactive({ ...applied, available_flags: [...applied.available_flags], loan_statuses: [...applied.loan_statuses] })
  const items = ref([])
  const deviceTypes = ref([])
  const loading = ref(false)
  const typesLoading = ref(false)
  const error = ref('')
  const optionsError = ref('')
  const notice = ref('')
  const permissionDenied = ref(false)
  const confirming = ref(false)
  const deletingId = ref(null)
  const page = ref(1)
  const perPage = ref(valid && [10, 20].includes(saved.per_page) ? saved.per_page : 10)
  const perPageDraft = ref(perPage.value)
  const pagination = reactive({ total: 0, total_pages: 1 })
  const paginationOffset = computed(() => (page.value - 1) * perPage.value)
  let requestRevision = 0
  let typesRevision = 0
  let active = true

  function clearRows() {
    items.value = []
    pagination.total = 0
    pagination.total_pages = 1
    page.value = 1
  }

  function applyError(requestError, target = error) {
    if (requestError instanceof ApiError && requestError.status === 403) {
      permissionDenied.value = true
      ++requestRevision
      ++typesRevision
      loading.value = false
      typesLoading.value = false
      clearRows()
      deviceTypes.value = []
      optionsError.value = ''
      notice.value = ''
      error.value = requestError.errors?.csrf
        ? 'Phiên CSRF đã hết hạn. Hãy kiểm tra lại phiên đăng nhập admin.'
        : 'Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.'
      return
    }
    target.value = requestError instanceof ApiError ? requestError.message : 'Không thể kết nối tới API.'
  }

  async function loadTypes() {
    if (permissionDenied.value || !active) return
    const revision = ++typesRevision
    typesLoading.value = true
    optionsError.value = ''
    try {
      const { data } = await api.get('device_type_options.php')
      if (!active || revision !== typesRevision || permissionDenied.value) return
      deviceTypes.value = data.items
    } catch (requestError) {
      if (active && revision === typesRevision) applyError(requestError, optionsError)
    } finally {
      if (active && revision === typesRevision) typesLoading.value = false
    }
  }

  async function fetchPage(targetPage, filters, size, corrected = false) {
    if (!active || permissionDenied.value) return
    const revision = ++requestRevision
    loading.value = true
    error.value = ''
    try {
      const query = { ...filters, page: targetPage, per_page: size }
      if (!query.available_flags.length) delete query.available_flags
      if (!query.loan_statuses.length) delete query.loan_statuses
      if (query.device_type_id === '') delete query.device_type_id
      const { data } = await api.get('devices.php', query)
      if (!active || permissionDenied.value || revision !== requestRevision) return
      const result = data.pagination
      if (result.page > result.total_pages && result.page > 1) {
        if (corrected) throw new Error('Danh sách tiếp tục thay đổi; hãy tải lại.')
        return await fetchPage(Math.max(1, result.total_pages), filters, size, true)
      }
      applied = filters
      items.value = data.items
      pagination.total = result.total
      pagination.total_pages = result.total_pages
      page.value = result.page
      perPage.value = result.per_page
      try { storage?.setItem(storageKey, JSON.stringify({ ...applied, per_page: perPage.value })) } catch { /* Optional preferences. */ }
    } catch (requestError) {
      if (active && revision === requestRevision) applyError(requestError)
    } finally {
      if (active && revision === requestRevision) {
        perPageDraft.value = perPage.value
        loading.value = false
      }
    }
  }

  function canLoad() { return active && !permissionDenied.value && deletingId.value === null && !confirming.value }
  function load(targetPage = page.value) { if (canLoad()) return fetchPage(targetPage, applied, perPage.value) }
  function search() {
    if (!canLoad()) return
    notice.value = ''
    return fetchPage(1, { q: draftFilters.q, device_type_id: draftFilters.device_type_id,
      available_flags: [...draftFilters.available_flags], loan_statuses: [...draftFilters.loan_statuses] }, perPage.value)
  }
  function changePerPage() { if (canLoad()) return fetchPage(1, applied, perPageDraft.value) }
  function goToPage(targetPage) { if (!loading.value) return load(targetPage) }

  async function remove(device) {
    if (!canLoad() || loading.value || device.loan_status !== 'free') return
    confirming.value = true
    let confirmed
    try { confirmed = await confirm(`Bạn có chắc chắn muốn xóa thiết bị ${device.code} — ${device.name}?\nThiết bị đã có lịch sử mượn sẽ không thể xóa.`) }
    finally { confirming.value = false }
    if (!confirmed || !canLoad() || loading.value) return
    deletingId.value = device.id
    error.value = ''
    notice.value = ''
    try {
      const response = await api.delete('devices.php', { id: device.id })
      if (!active || permissionDenied.value) return
      const targetPage = page.value
      clearRows()
      await fetchPage(targetPage, applied, perPage.value)
      if (!active || permissionDenied.value) return
      notice.value = response?.data?.cleanup === 'pending'
        ? 'Đã xóa thiết bị; ảnh đang chờ dọn. Không gửi lại yêu cầu xóa.' : 'Đã xóa thiết bị.'
      if (error.value) error.value = `Đã xóa thiết bị. Không tải lại được danh sách: ${error.value}`
    } catch (requestError) {
      if (active) applyError(requestError)
    } finally { deletingId.value = null }
  }
  function dispose() {
    active = false
    ++requestRevision
    ++typesRevision
    clearRows()
    deviceTypes.value = []
  }
  return { draftFilters, deviceTypes, items, loading, typesLoading, optionsError, notice, confirming,
    error, permissionDenied, deletingId, page, perPage, perPageDraft, pagination, paginationOffset,
    loadTypes, load, search, changePerPage, goToPage, remove, dispose }
}
