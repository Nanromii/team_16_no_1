<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { ApiError } from './services/api.js'
import {
  authSession,
  formatApiErrorMessage,
  logoutCurrentSession,
  resolveHomeHash,
  syncSession,
} from './services/authSession.js'
import { resolveGuardedHash } from './utils/navigation.js'
import AppHeader from './components/AppHeader.vue'
import AdminHomeView from './views/AdminHomeView.vue'
import ClassroomListView from './views/ClassroomListView.vue'
import DeviceTypeCreateView from './views/DeviceTypeCreateView.vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'
import LoginView from './views/LoginView.vue'
import PlaceholderFeatureView from './views/PlaceholderFeatureView.vue'
import UserHomeView from './views/UserHomeView.vue'

const hash = ref(window.location.hash)
const notice = ref('')
const actionError = ref('')
const loggingOut = ref(false)
const isAdmin = computed(() => authSession.authenticated && authSession.role === 'admin')
const isUser = computed(() => authSession.authenticated && authSession.role === 'user')

/*
 * Navigate via URL hash without triggering duplicate hash assignments.
 */
function navigateTo(targetHash) {
  if (window.location.hash !== targetHash) {
    window.location.hash = targetHash
  }

  hash.value = targetHash
}

/*
 * Enforce role-based routing using only the server-verified authentication state.
 */
function enforceRouteGuard() {
  const decision = resolveGuardedHash({
    authenticated: authSession.authenticated,
    role: authSession.role,
    currentHash: window.location.hash,
  })

  if (decision.deniedAdmin) {
    notice.value = 'Bạn không có quyền truy cập chức năng quản trị.'
  }

  if (decision.targetHash !== window.location.hash || hash.value !== decision.targetHash) {
    navigateTo(decision.targetHash)
  }
}

/*
 * Synchronize the session with the server and detect revoked or expired sessions.
 */
async function refreshAndGuard(showRevokedNotice = false) {
  const wasAuthenticated = authSession.authenticated
  actionError.value = ''

  try {
    const session = await syncSession()

    if (showRevokedNotice && wasAuthenticated && !session.authenticated) {
      notice.value = 'Phiên đăng nhập đã hết hiệu lực hoặc tài khoản không còn hoạt động. Vui lòng đăng nhập lại.'
    }
    
    enforceRouteGuard()
  } catch (error) {
    actionError.value = formatApiErrorMessage(error)
  }
}

/*
 * Handle hash changes and re-verify server session state for authenticated navigation.
 */
async function handleHashChange() {
  hash.value = window.location.hash

  if (authSession.authenticated) {
    await refreshAndGuard(true)
  } else {
    enforceRouteGuard()
  }
}

/*
 * Navigate to an in-app route initiated by the header or home menu.
 */
function handleNavigate(targetHash) {
  notice.value = ''
  actionError.value = ''
  navigateTo(targetHash)
}

/*
 * Redirect to the role-appropriate home route after a successful login.
 */
function handleLoggedIn(session) {
  notice.value = ''
  actionError.value = ''
  navigateTo(resolveHomeHash(session.role))
}

/*
 * Log out through POST /app/controller/logout.php, refresh the guest CSRF token, and return to login.
 */
async function handleLogout() {
  if (loggingOut.value) return

  loggingOut.value = true
  actionError.value = ''
  notice.value = ''

  try {
    await logoutCurrentSession()
    notice.value = 'Bạn đã đăng xuất thành công.'
    navigateTo('#/login')
  } catch (error) {
    if (error instanceof ApiError && error.kind === 'network') {
      actionError.value = formatApiErrorMessage(error)
    } else if (!authSession.authenticated) {
      notice.value = 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.'
      navigateTo('#/login')
    } else {
      actionError.value = formatApiErrorMessage(error)
    }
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

  <LoginView
    v-else-if="!authSession.authenticated || hash === '#/login'"
    :notice="notice"
    @logged-in="handleLoggedIn"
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

    <template v-if="isAdmin">
      <ClassroomListView v-if="hash === '#/classrooms'" />
      <PlaceholderFeatureView
        v-else-if="hash === '#/classrooms/create'"
        title="Đăng ký phòng học"
        stage="Điểm gắn T2 — Chờ B03"
        description="Vị trí tích hợp màn hình đăng ký phòng học (No3) do thành viên B bàn giao ở T2-B03. Hiện chưa triển khai trong T2-A03 và không gọi máy chủ."
        back-hash="#/admin"
        back-label="Quay lại trang chủ quản trị"
        @navigate="handleNavigate"
      />
      <DeviceTypeListView v-else-if="hash === '#/device-types'" />
      <DeviceTypeCreateView v-else-if="hash === '#/device-types/create'" />
      <AdminHomeView
        v-else
        :account="authSession.account"
        :notice="notice"
        :error-message="actionError"
        @navigate="handleNavigate"
      />
    </template>

    <template v-else-if="isUser">
      <PlaceholderFeatureView
        v-if="hash === '#/user/profile'"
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
        :error-message="actionError"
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

.status-error {
  color: #b91c1c;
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