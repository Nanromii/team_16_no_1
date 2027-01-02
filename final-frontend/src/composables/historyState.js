import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createHistoryState({ api, storage, storageKey = 'no11.search.v1', routeOverdue = null,
  saveDownload, canDownload = () => true }) {
  let saved
  try { saved = JSON.parse(storage?.getItem(storageKey) || 'null') } catch { /* Optional preferences. */ }
  const valid = saved && typeof saved.device_q === 'string' && saved.device_q.length <= 200
    && typeof saved.borrower_q === 'string' && saved.borrower_q.length <= 200
    && ['', '1'].includes(saved.overdue)
  let applied = valid ? { device_q: saved.device_q, borrower_q: saved.borrower_q, overdue: saved.overdue }
    : { device_q: '', borrower_q: '', overdue: '' }
  // An explicit deep link is a complete preset, not an intersection with stale searches.
  if (routeOverdue === '1' || routeOverdue === '0') {
    applied = { device_q: '', borrower_q: '', overdue: routeOverdue === '1' ? '1' : '' }
  }
  const draftFilters = reactive({ ...applied })
  const appliedFilters = ref({ ...applied })
  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const exporting = ref(false)
  const exportError = ref('')
  const permissionDenied = ref(false)
  const page = ref(1)
  const perPage = ref(valid && [10, 20].includes(saved.per_page) ? saved.per_page : 10)
  const perPageDraft = ref(perPage.value)
  const pagination = reactive({ total: 0, total_pages: 1 })
  const paginationOffset = computed(() => (page.value - 1) * perPage.value)

  let requestRevision = 0
  let active = true

  function clearAdminData() {
    items.value = []
    pagination.total = 0
    pagination.total_pages = 1
    page.value = 1
  }

  function applyError(requestError) {
    if (requestError instanceof ApiError && requestError.status === 403) {
      permissionDenied.value = true
      ++requestRevision
      loading.value = false
      clearAdminData()
      error.value = requestError.errors.csrf
        ? 'Phiên CSRF đã hết hạn. Hãy kiểm tra lại phiên đăng nhập admin.'
        : 'Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.'
      return
    }
    error.value = requestError instanceof ApiError
      ? requestError.message : 'Không thể kết nối tới API.'
  }

  async function fetchPage(targetPage, filters, size, corrected = false) {
    const revision = ++requestRevision
    loading.value = true
    error.value = ''
    try {
      const query = { ...filters, page: targetPage, per_page: size }
      if (query.overdue === '') delete query.overdue
      const { data } = await api.get('history.php', query)
      if (!active || permissionDenied.value || revision !== requestRevision) return

      const result = data.pagination
      if (result.page > result.total_pages && result.page > 1) {
        if (corrected) throw new Error('Danh sách tiếp tục thay đổi; hãy tải lại.')
        return await fetchPage(Math.max(1, result.total_pages), filters, size, true)
      }

      applied = filters
      appliedFilters.value = { ...filters }
      items.value = data.items
      pagination.total = result.total
      pagination.total_pages = result.total_pages
      page.value = result.page
      perPage.value = result.per_page
      try { storage?.setItem(storageKey, JSON.stringify({ ...applied, overdue: applied.overdue || '', per_page: perPage.value })) } catch { /* Optional preferences. */ }
    } catch (requestError) {
      if (active && revision === requestRevision) applyError(requestError)
    } finally {
      if (active && revision === requestRevision) {
        perPageDraft.value = perPage.value
        loading.value = false
      }
    }
  }

  function canLoad() {
    return active && !permissionDenied.value
  }

  function load(targetPage = page.value) {
    if (canLoad()) return fetchPage(targetPage, applied, perPage.value)
  }

  function search() {
    if (!canLoad()) return
    const filters = {
      device_q: draftFilters.device_q,
      borrower_q: draftFilters.borrower_q,
    }
    if (draftFilters.overdue === '1') filters.overdue = '1'
    return fetchPage(1, filters, perPage.value)
  }

  function changePerPage() {
    if (canLoad()) return fetchPage(1, applied, perPageDraft.value)
  }

  function goToPage(targetPage) {
    if (!loading.value) return load(targetPage)
  }

  async function exportCsv() {
    if (!canLoad() || loading.value || exporting.value || !canDownload()) return
    exporting.value = true
    exportError.value = ''
    // Spec No11 exports the currently entered filters, not the last successful search.
    // Snapshot them so edits during the download cannot change this request.
    const query = { device_q: draftFilters.device_q, borrower_q: draftFilters.borrower_q }
    if (draftFilters.overdue === '1') query.overdue = '1'
    try {
      const download = await api.download('history_csv.php', query)
      if (canLoad() && canDownload()) await saveDownload(download)
    } catch (requestError) {
      if (!active || !canDownload()) return
      if (requestError instanceof ApiError && requestError.status === 403) applyError(requestError)
      else exportError.value = requestError instanceof ApiError
        ? requestError.message : 'Không thể tải tệp CSV.'
    } finally {
      exporting.value = false
    }
  }

  function dispose() {
    active = false
    ++requestRevision
    clearAdminData()
  }

  return {
    draftFilters,
    items,
    loading,
    error,
    permissionDenied,
    page,
    perPage,
    perPageDraft,
    pagination,
    paginationOffset,
    load,
    search,
    changePerPage,
    goToPage,
    appliedFilters,
    exporting,
    exportError,
    exportCsv,
    dispose,
  }
}
