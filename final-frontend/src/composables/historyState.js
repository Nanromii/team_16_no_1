import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createHistoryState({ api }) {
  const draftFilters = reactive({ device_q: '', borrower_q: '', overdue: '' })
  let applied = { device_q: '', borrower_q: '', overdue: '' }
  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const permissionDenied = ref(false)
  const page = ref(1)
  const perPage = ref(10)
  const perPageDraft = ref(10)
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
      clearAdminData()
      error.value = requestError.errors.csrf
        ? 'Phiên CSRF đã hết hạn. Hãy kiểm tra lại phiên đăng nhập admin.'
        : 'Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.'
      return
    }
    error.value = requestError instanceof ApiError
      ? requestError.message : 'Không thể kết nối tới API.'
  }

  async function fetchPage(targetPage, filters, size) {
    const revision = ++requestRevision
    loading.value = true
    error.value = ''
    try {
      const query = { ...filters, page: targetPage, per_page: size }
      if (query.overdue === '') delete query.overdue
      const { data } = await api.get('history.php', query)
      if (!active || revision !== requestRevision) return

      const result = data.pagination
      if (result.page > result.total_pages && result.page > 1) {
        return await fetchPage(Math.max(1, result.total_pages), filters, size)
      }

      applied = filters
      items.value = data.items
      pagination.total = result.total
      pagination.total_pages = result.total_pages
      page.value = result.page
      perPage.value = result.per_page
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

  function dispose() {
    active = false
    ++requestRevision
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
    dispose,
  }
}
