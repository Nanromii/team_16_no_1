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
import ClassroomListView from './views/ClassroomListView.vue'
import DeviceTypeCreateView from './views/DeviceTypeCreateView.vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'
import LoginView from './views/LoginView.vue'
import RoleHomePlaceholderView from './views/RoleHomePlaceholderView.vue'

const ADMIN_SUBPAGES = new Set(['#/classrooms', '#/device-types', '#/device-types/create'])
const ADMIN_ROUTES = new Set(['#/admin', ...ADMIN_SUBPAGES])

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
  const currentHash = window.location.hash

  if (!authSession.authenticated) {
    if (currentHash !== '#/login') {
      navigateTo('#/login')
    }
    return
  }

  if (isAdmin.value) {
    if (!ADMIN_ROUTES.has(currentHash)) {
      navigateTo('#/admin')
    }
    return
  }

  if (isUser.value) {
    if (ADMIN_ROUTES.has(currentHash)) {
      notice.value = 'Bạn không có quyền truy cập chức năng quản trị.'
    }

    if (currentHash !== '#/user') {
      navigateTo('#/user')
    }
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

  <div v-else-if="isAdmin && ADMIN_SUBPAGES.has(hash)">
    <nav class="subpage-bar" aria-label="Điều hướng nhanh">
      <a class="subpage-link" href="#/admin">Về trang chủ quản trị</a>
      <button
        type="button"
        class="subpage-logout"
        :disabled="loggingOut"
        @click="handleLogout"
      >
        {{ loggingOut ? 'Đang đăng xuất...' : 'Đăng xuất' }}
      </button>
    </nav>
    <DeviceTypeCreateView v-if="hash === '#/device-types/create'" />
    <DeviceTypeListView v-else-if="hash === '#/device-types'" />
    <ClassroomListView v-else-if="hash === '#/classrooms'" />
  </div>

  <RoleHomePlaceholderView
    v-else-if="authSession.role && authSession.account"
    :role="authSession.role"
    :account="authSession.account"
    :logging-out="loggingOut"
    :notice="notice"
    :error-message="actionError"
    @logout="handleLogout"
    @verify-session="refreshAndGuard(true)"
  />
</template>

<style scoped>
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

.subpage-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 16px;
  background: #ffffff;
  border-bottom: 1px solid #d9e1ec;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.subpage-link {
  color: #1d4ed8;
  font-weight: 600;
  text-decoration: none;
}

.subpage-logout {
  padding: 6px 12px;
  border: none;
  border-radius: 6px;
  background: #dc2626;
  color: #ffffff;
  font-weight: 600;
  cursor: pointer;
}
</style>