import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createClassroomState({ api, confirm }) {
  const draftFilters = reactive({ building: '', keyword: '' })
  const appliedFilters = reactive({ building: '', keyword: '' })
  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const cleanupPending = ref(false)
  const permissionDenied = ref(false)
  const deletingId = ref(null)
  const page = ref(1)
  const perPage = ref(10)
  const perPageDraft = ref(10)
  const appliedPerPage = ref(10)
  const pagination = reactive({ total: 0, total_pages: 1 })
  const paginationOffset = computed(() => (page.value - 1) * perPage.value)

  let requestRevision = 0
  let active = true

  function clearAdminData() {
    items.value = []
    pagination.total = 0
    pagination.total_pages = 1
    page.value = 1
    perPage.value = 10
    cleanupPending.value = false
  }

  function applyError(requestError) {
    if (requestError instanceof ApiError) {
      if (requestError.status === 403) {
        permissionDenied.value = true
        clearAdminData()
        if (requestError.errors.csrf) {
          error.value = 'Phiên CSRF đã hết hạn. Hãy kiểm tra lại phiên đăng nhập admin.'
        } else {
          error.value = 'Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.'
        }
        return
      }
      error.value = requestError.message
      return
    }
    error.value = 'Không thể kết nối tới API.'
  }

  async function load(targetPage = page.value) {
    const revision = ++requestRevision
    const snapshot = {
      building: appliedFilters.building,
      q: appliedFilters.keyword,
      page: targetPage,
      per_page: appliedPerPage.value,
    }

    loading.value = true
    error.value = ''
    try {
      const response = await api.get('classrooms.php', snapshot)
      if (!active || revision !== requestRevision) return

      const data = response.data
      const responsePagination = data.pagination
      items.value = data.items
      pagination.total = responsePagination.total
      pagination.total_pages = responsePagination.total_pages
      page.value = responsePagination.page
      perPage.value = responsePagination.per_page
      perPageDraft.value = responsePagination.per_page

      if (responsePagination.page > responsePagination.total_pages
        && responsePagination.page > 1) {
        await load(Math.max(1, responsePagination.total_pages))
      }
    } catch (requestError) {
      if (active && revision === requestRevision) {
        applyError(requestError)
      }
    } finally {
      if (active && revision === requestRevision) {
        loading.value = false
      }
    }
  }

  async function search() {
    if (permissionDenied.value) return
    appliedFilters.building = draftFilters.building
    appliedFilters.keyword = draftFilters.keyword
    await load(1)
  }

  async function changePerPage() {
    if (permissionDenied.value) return
    appliedPerPage.value = perPageDraft.value
    await load(1)
  }

  async function goToPage(targetPage) {
    if (permissionDenied.value || loading.value) return
    await load(targetPage)
  }

  async function remove(classroom) {
    if (permissionDenied.value) return
    const confirmed = confirm(
      `Bạn có chắc chắn muốn xóa phòng học ${classroom.name} (${classroom.building})?`
    )
    if (!confirmed) return

    deletingId.value = classroom.id
    error.value = ''
    try {
      const response = await api.delete('classrooms.php', { id: classroom.id })
      await load(page.value)
      cleanupPending.value = response?.data?.cleanup === 'pending'
    } catch (requestError) {
      applyError(requestError)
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
