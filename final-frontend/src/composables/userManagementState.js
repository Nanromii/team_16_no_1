import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

/*
 * Build query parameters for GET /app/controller/users.php from applied filters and pagination.
 */
function buildUserSearchQuery(filters, page, perPage) {
  const query = { page, per_page: perPage }

  if (filters.status !== '') {
    query.status = filters.status
  }
  if (filters.q !== '') {
    query.q = filters.q
  }
  if (filters.reset_requested === 1) {
    query.reset_requested = 1
  }

  return query
}

/*
 * Format a server timestamp (Y-m-d H:i:s) to Y-m-d H:i for No12 list display.
 */
export function formatUserCreatedAt(value) {
  if (typeof value !== 'string') {
    return ''
  }

  const match = /^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/.exec(value.trim())
  return match ? `${match[1]} ${match[2]}` : value
}

/*
 * Return the Vietnamese display label for a numeric user status (0, 1, or 2).
 */
export function getUserStatusLabel(status) {
  if (status === 0) return 'Chưa kích hoạt'
  if (status === 1) return 'Hoạt động'
  if (status === 2) return 'Bị khóa'
  return 'Không xác định'
}

/*
 * Manage No12 admin user list filters, pagination, and single-flight lock/unlock/delete/reset actions.
 */
export function createUserManagementState({ api, confirm, refreshSession = async () => (await api.refreshSession()).data }) {
  const draftFilters = reactive({
    status: '',
    keyword: '',
    resetRequested: false,
  })
  let applied = { status: '', q: '', reset_requested: 0 }

  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const notice = ref('')
  const cleanupPending = ref(false)
  const permissionDenied = ref(false)
  const actionUserId = ref(null)
  const page = ref(1)
  const perPage = ref(10)
  const perPageDraft = ref(10)
  const pagination = reactive({ total: 0, total_pages: 1 })
  const paginationOffset = computed(() => (page.value - 1) * perPage.value)
  const busy = computed(() => loading.value || actionUserId.value !== null)

  let requestRevision = 0
  let active = true

  /*
   * Clear protected admin user rows immediately when authorization is revoked.
   */
  function clearAdminData() {
    items.value = []
    pagination.total = 0
    pagination.total_pages = 1
    page.value = 1
  }

  /*
   * Apply API errors consistently without replaying failed write requests.
   * On HTTP 403, immediately invalidate in-flight GET revisions and clear protected admin data.
   */
  function applyError(requestError) {
    if (requestError instanceof ApiError && requestError.status === 403) {
      permissionDenied.value = true
      ++requestRevision
      loading.value = false
      clearAdminData()
      notice.value = ''
      cleanupPending.value = false
      error.value = requestError.errors?.csrf
        ? 'Phiên CSRF đã hết hạn. Vui lòng tải lại hoặc kiểm tra phiên đăng nhập quản trị.'
        : 'Phiên quản trị không còn quyền truy cập. Vui lòng đăng nhập lại.'
      return
    }

    error.value = requestError instanceof ApiError
      ? requestError.message
      : 'Không thể kết nối tới máy chủ.'
  }

  /*
   * Fetch one page of users using the provided filter snapshot and page size.
   * Never applies stale responses after authorization loss or newer request revisions.
   */
  async function fetchPage(targetPage, filters, size, preserveNotice = false) {
    if (!active || permissionDenied.value) return

    const revision = ++requestRevision
    loading.value = true
    error.value = ''
    cleanupPending.value = false

    if (!preserveNotice) {
      notice.value = ''
    }

    try {
      const { data } = await api.get(
        'users.php',
        buildUserSearchQuery(filters, targetPage, size),
      )

      if (!active || permissionDenied.value || revision !== requestRevision) return

      const result = data.pagination
      if (result.page > result.total_pages && result.page > 1) {
        return await fetchPage(Math.max(1, result.total_pages), filters, size, preserveNotice)
      }

      applied = filters
      items.value = data.items
      pagination.total = result.total
      pagination.total_pages = result.total_pages
      page.value = result.page
      perPage.value = result.per_page
    } catch (requestError) {
      if (active && !permissionDenied.value && revision === requestRevision) {
        applyError(requestError)
      }
    } finally {
      if (active && revision === requestRevision) {
        perPageDraft.value = perPage.value
        loading.value = false
      }
    }
  }

  function canOperate() {
    return active && !permissionDenied.value && actionUserId.value === null
  }

  function load(targetPage = page.value) {
    if (canOperate()) {
      return fetchPage(targetPage, applied, perPage.value)
    }
  }

  function search() {
    if (!canOperate()) return

    return fetchPage(1, {
      status: draftFilters.status,
      q: draftFilters.keyword.trim(),
      reset_requested: draftFilters.resetRequested ? 1 : 0,
    }, perPage.value)
  }

  function changePerPage() {
    if (canOperate()) {
      return fetchPage(1, applied, perPageDraft.value)
    }
  }

  function goToPage(targetPage) {
    if (!busy.value) {
      return load(targetPage)
    }
  }

  /*
   * Execute one confirmed admin mutation (lock, unlock, delete, or reset) and refresh the filtered list.
   */
  async function runConfirmedAction({ user, dialogConfig, requestFn, clearBeforeReload = false }) {
    if (!canOperate() || loading.value) return

    const confirmed = await confirm(dialogConfig)
    if (!confirmed || !canOperate() || loading.value) return

    actionUserId.value = user.id
    error.value = ''
    notice.value = ''
    cleanupPending.value = false

    try {
      const response = await requestFn()
      if (!active) return

      const targetPage = page.value
      if (clearBeforeReload) {
        clearAdminData()
      }

      notice.value = response?.message || 'Thao tác thành công.'
      await fetchPage(targetPage, applied, perPage.value, true)

      if (!active || permissionDenied.value) return

      cleanupPending.value = response?.data?.cleanup === 'pending'
      if (error.value) {
        error.value = `${notice.value} Tuy nhiên không tải lại được danh sách: ${error.value}`
      }
    } catch (requestError) {
      if (active) {
        applyError(requestError)
      }
    } finally {
      actionUserId.value = null
    }
  }

  function toggleStatus(user) {
    if (user.status !== 1 && user.status !== 2) return

    const locking = user.status === 1
    const targetStatus = locking ? 2 : 1

    return runConfirmedAction({
      user,
      dialogConfig: {
        title: locking ? 'Khóa tài khoản?' : 'Mở khóa tài khoản?',
        message: locking
          ? `Bạn có chắc chắn muốn khóa tài khoản ${user.email}?`
          : `Mở khóa tài khoản ${user.email}?`,
        hint: locking
          ? 'Người dùng đang đăng nhập sẽ bị đăng xuất ở yêu cầu kế tiếp và không thể đăng nhập lại.'
          : 'Người dùng sẽ có thể đăng nhập và sử dụng hệ thống trở lại.',
        confirmLabel: locking ? 'Khóa tài khoản' : 'Mở khóa tài khoản',
        kind: locking ? 'danger' : 'info',
      },
      requestFn: () => api.post('user_status.php', { id: user.id, status: targetStatus }),
    })
  }

  function removeUser(user) {
    return runConfirmedAction({
      user,
      clearBeforeReload: true,
      dialogConfig: {
        title: 'Xóa tài khoản?',
        message: `Bạn có chắc chắn muốn xóa tài khoản ${user.email}?`,
        hint: 'Thao tác này không thể hoàn tác. Tài khoản đang mượn thiết bị hoặc đã có lịch sử mượn sẽ không bị xóa.',
        confirmLabel: 'Xóa tài khoản',
        kind: 'danger',
      },
      requestFn: () => api.delete('users.php', { id: user.id }),
    })
  }

  function resetPassword(user) {
    if (user.reset_requested !== 1) return

    return runConfirmedAction({
      user,
      dialogConfig: {
        title: 'Cấp lại mật khẩu?',
        message: `Cấp lại mật khẩu cho ${user.email}? Mật khẩu mới sẽ được gửi qua email.`,
        hint: 'Mật khẩu mới gồm 10 ký tự ngẫu nhiên sẽ chỉ gửi tới email của người dùng; nếu gửi email thất bại, mật khẩu cũ được giữ nguyên.',
        confirmLabel: 'Cấp lại mật khẩu',
        kind: 'info',
      },
      requestFn: () => api.post('user_reset_password.php', { id: user.id }),
    })
  }

  // Recover session/CSRF explicitly, never replaying the rejected mutation.
  // 403 alone cannot distinguish expired CSRF from lost Admin authorization.
  async function recoverSession() {
    if (!active || loading.value || actionUserId.value !== null) return
    const revision = ++requestRevision
    loading.value = true
    error.value = ''
    try {
      const session = await refreshSession()
      if (!active || revision !== requestRevision) return
      if (session?.authenticated !== true || session.role !== 'admin') {
        permissionDenied.value = true
        clearAdminData()
        error.value = 'Phiên quản trị không còn quyền truy cập. Vui lòng đăng nhập lại.'
        return
      }
      permissionDenied.value = false
      await fetchPage(1, applied, perPage.value)
    } catch (requestError) {
      if (active && revision === requestRevision) applyError(requestError)
    } finally {
      if (active && revision === requestRevision) loading.value = false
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
    busy,
    error,
    notice,
    cleanupPending,
    permissionDenied,
    actionUserId,
    page,
    perPage,
    perPageDraft,
    pagination,
    paginationOffset,
    load,
    search,
    changePerPage,
    goToPage,
    toggleStatus,
    removeUser,
    resetPassword,
    recoverSession,
    dispose,
  }
}
