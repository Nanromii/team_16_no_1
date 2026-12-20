import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createClassroomState({ api, confirm }) {
  const draftFilters = reactive({ building: '', keyword: '' })
  let applied = { building: '', q: '' }
  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const cleanupPending = ref(false)
  const permissionDenied = ref(false)
  const deletingId = ref(null)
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
      cleanupPending.value = false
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
    cleanupPending.value = false
    try {
      const { data } = await api.get('classrooms.php', {
        ...filters, page: targetPage, per_page: size,
      })
      if (!active || revision !== requestRevision) return

      const result = data.pagination
      if (result.page > result.total_pages && result.page > 1) {
        return await fetchPage(Math.max(1, result.total_pages), filters, size)
      }

      // Keep the displayed rows, filters and page size from one successful GET.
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
    return active && !permissionDenied.value && deletingId.value === null
  }

  function load(targetPage = page.value) {
    if (canLoad()) return fetchPage(targetPage, applied, perPage.value)
  }

  function search() {
    if (!canLoad()) return
    return fetchPage(1, {
      building: draftFilters.building, q: draftFilters.keyword,
    }, perPage.value)
  }

  function changePerPage() {
    if (canLoad()) return fetchPage(1, applied, perPageDraft.value)
  }

  function goToPage(targetPage) {
    if (!loading.value) return load(targetPage)
  }

  async function remove(classroom) {
    if (!canLoad() || loading.value) return
    const confirmed = await confirm(
      `Bạn có chắc chắn muốn xóa phòng học ${classroom.name} (${classroom.building})?`
    )
    if (!confirmed || !canLoad() || loading.value) return

    deletingId.value = classroom.id
    error.value = ''
    cleanupPending.value = false
    try {
      const response = await api.delete('classrooms.php', { id: classroom.id })
      if (!active) return
      // Never offer to delete a committed row again, even if the reload fails.
      const targetPage = page.value
      clearAdminData()
      await fetchPage(targetPage, applied, perPage.value)
      if (!active || permissionDenied.value) return
      cleanupPending.value = response?.data?.cleanup === 'pending'
      if (error.value) error.value = `Đã xóa phòng. Không tải lại được danh sách: ${error.value}`
    } catch (requestError) {
      if (active) applyError(requestError)
    } finally {
      deletingId.value = null
    }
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
    cleanupPending,
    permissionDenied,
    deletingId,
    page,
    perPage,
    perPageDraft,
    pagination,
    paginationOffset,
    load,
    search,
    changePerPage,
    goToPage,
    remove,
    dispose,
  }
}
