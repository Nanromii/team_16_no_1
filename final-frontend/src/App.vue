<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { ApiError } from './services/api.js'
import {
  authSession,
  formatApiErrorMessage,
  logoutCurrentSession,
  resolveHomeHash,
  syncSession,
} from './services/authSession.js'
import {
  parseActivateRoute,
  parseClassroomEditRoute,
  parseDeviceEditHash,
  parseDeviceTypeEditHash,
  parseLoanHash,
  parseHistoryRoute,
  resolveGuardedHash,
} from './utils/navigation.js'
import ActivateView from './views/ActivateView.vue'
import LoanActionView from './views/LoanActionView.vue'
import DeviceTypeEditView from './views/DeviceTypeEditView.vue'
import AppHeader from './components/AppHeader.vue'
import AdminHomeView from './views/AdminHomeView.vue'
import ClassroomListView from './views/ClassroomListView.vue'
import ClassroomCreateView from './views/ClassroomCreateView.vue'
import ClassroomEditView from './views/ClassroomEditView.vue'
import DeviceListView from './views/DeviceListView.vue'
import DeviceTypeCreateView from './views/DeviceTypeCreateView.vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'
import DeviceCreateView from './views/DeviceCreateView.vue'
import DeviceEditView from './views/DeviceEditView.vue'
import HistoryListView from './views/HistoryListView.vue'
import ForgotPasswordView from './views/ForgotPasswordView.vue'
import LoginView from './views/LoginView.vue'
import PlaceholderFeatureView from './views/PlaceholderFeatureView.vue'
import RegisterView from './views/RegisterView.vue'
import UserHomeView from './views/UserHomeView.vue'
import UserDeviceListView from './views/UserDeviceListView.vue'
import UserListView from './views/UserListView.vue'

const hash = ref(window.location.hash)
const notice = ref('')
const listNotice = ref('')
const deviceNotice = ref('')
const editTypeId = computed(() => parseDeviceTypeEditHash(hash.value))
const deviceEditRoute = computed(() => parseDeviceEditHash(hash.value))
const loanRoute = computed(() => parseLoanHash(hash.value))
const historyRoute = computed(() => parseHistoryRoute(hash.value))
const loanNotice = ref('')
function openLoanAction(descriptor) {
  loanNotice.value = ''
  handleNavigate(descriptor.action === 'borrow'
    ? `#/user/devices/${descriptor.device_id}/borrow` : `#/user/loans/${descriptor.transaction_id}/return`)
}
function finishLoan(message = '') {
  loanNotice.value = message
  handleNavigate('#/user/devices')
}
const accountKey = computed(() => `${authSession.role}:${authSession.account?.id}:${authSession.account?.logged_in_at}`)
// Keep the 404 notice on arrival at No5, but never across routes or identities.
watch([hash, accountKey], ([targetHash, identity], [, previousIdentity]) => {
  if (targetHash !== '#/device-types' || identity !== previousIdentity) listNotice.value = ''
  if (targetHash !== '#/devices' || identity !== previousIdentity) deviceNotice.value = ''
  if (targetHash !== '#/user/devices' || identity !== previousIdentity) loanNotice.value = ''
}, { flush: 'sync' })
// Batch authSession's separate reactive assignments: an initial/F5 guest->User
// hydration must not look like switching away from a transient User with no account.
watch(accountKey, (identity, previousIdentity) => {
  if (identity !== previousIdentity && /^user:[1-9][0-9]*:/.test(previousIdentity)) {
    try { window.sessionStorage.removeItem('no16.search.v1') } catch { /* Optional preferences. */ }
  }
}, { flush: 'post' })
function editNotFound() {
  listNotice.value = 'Không tìm thấy loại thiết bị hoặc bản ghi đã bị xóa.'
  navigateTo('#/device-types')
}
function deviceEditNotFound() {
  deviceNotice.value = 'Không tìm thấy thiết bị hoặc bản ghi đã bị xóa.'
  navigateTo('#/devices')
}
const actionError = ref('')
const loggingOut = ref(false)
const checkingRoute = ref(true)
let refreshId = 0
const isAdmin = computed(() => authSession.authenticated && authSession.role === 'admin')
const isUser = computed(() => authSession.authenticated && authSession.role === 'user')
const classroomEditRoute = computed(() => parseClassroomEditRoute(hash.value))
const activateRoute = computed(() => parseActivateRoute(hash.value))

/* Navigate via URL hash without triggering duplicate hash assignments. */
function navigateTo(targetHash) {
  if (window.location.hash !== targetHash) {
    window.location.hash = targetHash
  }
  hash.value = targetHash
}

/* Enforce role-based routing using only the server-verified authentication state. */
function enforceRouteGuard() {
  const decision = resolveGuardedHash({
    authenticated: authSession.authenticated,
    role: authSession.role,
    currentHash: window.location.hash,
  })
  if (decision.targetHash !== window.location.hash || hash.value !== decision.targetHash) {
    navigateTo(decision.targetHash)
  }
}

/* Synchronize the session with the server and detect revoked or expired sessions. */
async function refreshAndGuard(showRevokedNotice = false) {
  const id = ++refreshId
  const wasAuthenticated = authSession.authenticated
  checkingRoute.value = true
  actionError.value = ''
  try {
    const session = await syncSession()
    if (id !== refreshId) return
    if (showRevokedNotice && wasAuthenticated && !session.authenticated) {
      notice.value = 'Phiên đăng nhập đã hết hiệu lực hoặc tài khoản không còn hoạt động. Vui lòng đăng nhập lại.'
    }
    enforceRouteGuard()
  } catch (error) {
    if (id !== refreshId) return
    actionError.value = formatApiErrorMessage(error)
    enforceRouteGuard()
  } finally {
    if (id === refreshId) checkingRoute.value = false
  }
}

/* Handle hash changes and re-verify server session state for authenticated navigation. */
async function handleHashChange() {
  // Never mount a newly requested feature using an unverified/stale role.
  enforceRouteGuard()
  if (authSession.authenticated) {
    await refreshAndGuard(true)
  } else {
    enforceRouteGuard()
  }
}

/* Navigate to an in-app route initiated by the header or home menu. */
function handleNavigate(targetHash) {
  notice.value = ''
  actionError.value = ''
  if (authSession.authenticated && window.location.hash !== targetHash) checkingRoute.value = true
  navigateTo(targetHash)
}

/* Redirect to the role-appropriate home route after a successful login. */
function handleLoggedIn(session) {
  ++refreshId
  checkingRoute.value = false
  notice.value = ''
  actionError.value = ''
  navigateTo(resolveHomeHash(session.role))
}

/* Log out through POST /app/controller/logout.php, refresh the guest CSRF token, and return to login. */
async function handleLogout() {
  if (loggingOut.value) return
  ++refreshId
  checkingRoute.value = false
  loggingOut.value = true
  actionError.value = ''
  notice.value = ''
  try {
    await logoutCurrentSession()
    notice.value = 'Bạn đã đăng xuất thành công.'
    navigateTo('#/login')
  } catch (error) {
    actionError.value = formatApiErrorMessage(error)
    if (error instanceof ApiError && error.kind === 'network') {
      notice.value = 'Chưa thể xác nhận đăng xuất trên máy chủ. Vui lòng thử lại khi có kết nối.'
    }
    enforceRouteGuard()
  } finally {
    loggingOut.value = false
  }
}

onMounted(async () => {
  window.addEventListener('hashchange', handleHashChange)
  await refreshAndGuard(false)
})

onUnmounted(() => {
  window.removeEventListener('hashchange', handleHashChange)
})
</script>

<template>
  <main v-if="!authSession.initialized && authSession.loading" class="status-page">
    <p>Đang kiểm tra trạng thái đăng nhập...</p>
  </main>

  <main v-else-if="!authSession.initialized && authSession.syncError" class="status-page">
    <section class="status-card">
      <h1>Không thể khởi tạo phiên làm việc</h1>
      <p class="status-error" role="alert">{{ authSession.syncError }}</p>
      <button type="button" class="retry-button" @click="refreshAndGuard(false)">
        Thử lại
      </button>
    </section>
  </main>

  <ActivateView
    v-else-if="activateRoute.matched"
    :token="activateRoute.token"
    :has-extra-params="activateRoute.hasExtraParams"
    :authenticated="authSession.authenticated"
    :role="authSession.role"
    @navigate="handleNavigate"
  />

  <RegisterView
    v-else-if="!authSession.authenticated && hash === '#/register'"
    :error-message="actionError || authSession.syncError"
    :session-loading="authSession.loading || loggingOut"
    @retry-session="refreshAndGuard(false)"
    @navigate="handleNavigate"
  />

  <ForgotPasswordView
    v-else-if="!authSession.authenticated && hash === '#/forgot-password'"
    :error-message="actionError || authSession.syncError"
    :session-loading="authSession.loading || loggingOut"
    @retry-session="refreshAndGuard(false)"
    @navigate="handleNavigate"
  />

  <LoginView
    v-else-if="!authSession.authenticated || hash === '#/login'"
    :notice="notice"
    :error-message="actionError || authSession.syncError"
    :session-loading="authSession.loading || loggingOut"
    @retry-session="refreshAndGuard(false)"
    @logged-in="handleLoggedIn"
    @navigate="handleNavigate"
  />

  <div v-else-if="authSession.role && authSession.account" class="app-shell">
    <AppHeader
      :role="authSession.role"
      :account="authSession.account"
      :current-hash="hash"
      :logging-out="loggingOut"
      @logout="handleLogout"
      @navigate="handleNavigate"
    />

    <p v-if="actionError" class="shell-error" role="alert">{{ actionError }}</p>
    <p v-if="checkingRoute" role="status">Đang kiểm tra quyền truy cập...</p>

    <template v-else-if="isAdmin">
      <ClassroomListView v-if="hash === '#/classrooms'" />
      <ClassroomCreateView v-else-if="hash === '#/classrooms/create'" />
      <ClassroomEditView
        v-else-if="classroomEditRoute.matched"
        :key="`${accountKey}:${classroomEditRoute.id}`"
        :classroom-id="classroomEditRoute.id"
        :invalid-route-message="classroomEditRoute.invalidReason"
      />
      <DeviceTypeListView v-else-if="hash === '#/device-types'" :notice="listNotice" />
      <DeviceTypeCreateView v-else-if="hash === '#/device-types/create'" :key="accountKey" />
      <DeviceTypeEditView
        v-else-if="editTypeId !== null"
        :id="editTypeId"
        :key="accountKey"
        @not-found="editNotFound"
      />
      <DeviceListView v-else-if="hash === '#/devices'" :key="accountKey" :notice="deviceNotice" :storage-key="`no8.search.v1:${accountKey}`" @retry-session="refreshAndGuard(true)" />
      <HistoryListView v-else-if="historyRoute.matched" :key="`${accountKey}:${hash}`" :route-overdue="historyRoute.overdue" :storage-key="`no11.search.v1:${accountKey}`" @retry-session="refreshAndGuard(true)" />
      <DeviceCreateView
        v-else-if="hash === '#/devices/create'"
        :key="accountKey"
      />
      <DeviceEditView
        v-else-if="deviceEditRoute && deviceEditRoute.matched"
        :id="deviceEditRoute.id"
        :invalid-route-message="deviceEditRoute.invalidReason"
        :key="`${accountKey}:${deviceEditRoute.id}`"
        @not-found="deviceEditNotFound"
      />
      <UserListView v-else-if="hash === '#/users'" :key="accountKey" />
      <AdminHomeView
        v-else
        :key="accountKey"
        @retry-session="refreshAndGuard(true)"
        :account="authSession.account"
        :notice="notice"
        @navigate="handleNavigate"
      />
    </template>

    <template v-else-if="isUser">
      <UserDeviceListView v-if="hash === '#/user/devices'" :key="accountKey" :notice="loanNotice" @open-loan-action="openLoanAction" />
      <LoanActionView v-else-if="loanRoute" :key="`${accountKey}:${hash}`" :action="loanRoute.action" :id="loanRoute.id"
        @complete="finishLoan" @cancel="finishLoan()" />
      <PlaceholderFeatureView
        v-else-if="hash === '#/user/profile'"
        title="Hồ sơ cá nhân"
        stage="Giai đoạn T5 — Chưa triển khai"
        description="Màn hình hồ sơ cá nhân của người dùng (No15) thuộc giai đoạn T5. Hiện chỉ giữ vị trí điều hướng và không gọi máy chủ."
        back-hash="#/user"
        back-label="Quay lại trang chủ người dùng"
        @navigate="handleNavigate"
      />
      <UserHomeView
        v-else
        :account="authSession.account"
        :notice="notice"
        @navigate="handleNavigate"
      />
    </template>
  </div>
</template>

<style scoped>
.app-shell {
  min-height: 100vh;
  background: #f4f6f9;
}

.status-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
  background: #f4f6f9;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.status-card {
  max-width: 440px;
  padding: 24px;
  background: #ffffff;
  border: 1px solid #d9e1ec;
  border-radius: 10px;
  text-align: center;
}

.status-error,
.shell-error {
  color: #b91c1c;
}

.shell-error {
  margin: 16px;
  padding: 12px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 6px;
}

.retry-button {
  padding: 9px 16px;
  border: none;
  border-radius: 6px;
  background: #1d4ed8;
  color: #ffffff;
  font-weight: 600;
  cursor: pointer;
}
</style>
