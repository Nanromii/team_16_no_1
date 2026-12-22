import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createDeviceState({ api, confirm }) {
  const draftFilters = reactive({ q: '', device_type_id: '', available_flags: [], loan_statuses: [] })
  let applied = { q: '', device_type_id: '', available_flags: [], loan_statuses: [] }
  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const permissionDenied = ref(false)
  const deletingId = ref(null)
  const page = ref(1)
  const perPage = ref(10)
  const perPageDraft = ref(10)
  const pagination = reactive({ total: 0, total_pages: 1 })
  const paginationOffset = computed(() => (page.value - 1) * perPage.value)
  const deviceTypes = ref([])

  let requestRevision = 0
  let active = true

  function clearAdminData() {
    items.value = []
    deviceTypes.value = []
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

  async function loadTypes() {
    if (permissionDenied.value || !active) return
    const revision = ++requestRevision
    try {
      const { data } = await api.get('device_type_options.php')
      if (!active || revision !== requestRevision || permissionDenied.value) return
      deviceTypes.value = data.items ?? data
    } catch (requestError) {
      if (active && revision === requestRevision) applyError(requestError)
    }
  }

  async function fetchPage(targetPage, filters, size) {
    const revision = ++requestRevision
    loading.value = true
    error.value = ''
    try {
      const query = { ...filters, page: targetPage, per_page: size }
      if (query.available_flags && query.available_flags.length === 0) delete query.available_flags
      if (query.loan_statuses && query.loan_statuses.length === 0) delete query.loan_statuses
      if (query.device_type_id === '') delete query.device_type_id
      const { data } = await api.get('devices.php', query)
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
    return active && !permissionDenied.value && deletingId.value === null
  }

  function load(targetPage = page.value) {
    if (canLoad()) return fetchPage(targetPage, applied, perPage.value)
  }

  function search() {
    if (!canLoad()) return
    return fetchPage(1, {
      q: draftFilters.q,
      device_type_id: draftFilters.device_type_id,
      available_flags: [...draftFilters.available_flags],
      loan_statuses: [...draftFilters.loan_statuses],
    }, perPage.value)
  }

  function changePerPage() {
    if (canLoad()) return fetchPage(1, applied, perPageDraft.value)
  }

  function goToPage(targetPage) {
    if (!loading.value) return load(targetPage)
  }

  async function remove(device) {
    if (!canLoad() || loading.value) return
    const confirmed = await confirm(
      `Bạn có chắc chắn muốn xóa thiết bị ${device.code} — ${device.name}?\nThiết bị đã có lịch sử mượn sẽ không thể xóa.`
    )
    if (!confirmed || !canLoad() || loading.value) return

    deletingId.value = device.id
    error.value = ''
    try {
      await api.delete('devices.php', { id: device.id })
      if (!active) return
      const targetPage = page.value
      clearAdminData()
      await fetchPage(targetPage, applied, perPage.value)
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
    deviceTypes,
    items,
    loading,
    error,
    permissionDenied,
    deletingId,
    page,
    perPage,
    perPageDraft,
    pagination,
    paginationOffset,
    loadTypes,
    load,
    search,
    changePerPage,
    goToPage,
    remove,
    dispose,
  }
}
