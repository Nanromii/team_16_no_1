<script setup>
import { computed } from 'vue';

const props = defineProps({
    role: {
        type: String,
        required: true,
    },
    account: {
        type: Object,
        required: true
    },
    loggingOut: {
        type: Boolean,
        default: false,
    },
    notice: {
        type: String,
        default: '',
    },
    errorMessage: {
        type: String,
        default: '',
    },
})
const emit = defineEmits(['logout', 'verify-session'])
const isAdmin = computed(() => props.role === 'admin')
const pageTitle = computed(() => (isAdmin.value ? 'Trang chủ quản trị' : 'Trang chủ người dùng'))
const roleLabel = computed(() => (isAdmin.value ? 'Quản trị viên' : 'Người dùng'))
const displayName = computed(() => (isAdmin.value ? props.account.login_id : props.account.name))
</script>

<template>
    <main class="home-page">
        <section class="home-card">
            <header class="home-header">
                <div>
                    <h1 class="home-title">{{ pageTitle }}</h1>
                    <p class="home-subtitle">Điểm điều hướng sau đăng nhập cho phần khung trang chủ tiếp theo.</p>
                </div>
                <div class="header-actions">
                    <button
                        type="button"
                        class="secondary-button"
                        :disabled="props.loggingOut"
                        @click="emit('verify-session')"
                    >
                        Kiểm tra phiên
                    </button>
                    <button
                        type="button"
                        class="logout-button"
                        :disabled="props.loggingOut"
                        @click="emit('logout')"
                    >
                        {{ props.loggingOut ? 'Đang đăng xuất...' : 'Đăng xuất' }}
                    </button>
                </div>
            </header>

            <p v-if="props.notice" class="banner banner-info" role="status">
                {{ props.notice }}
            </p>

            <p v-if="props.errorMessage" class="banner banner-error" role="alert">
                {{ props.errorMessage }}
            </p>

            <dl class="account-summary">
                <div class="summary-row">
                    <dt>Vai trò</dt>
                    <dd>{{ roleLabel }}</dd>
                </div>
                <div class="summary-row">
                    <dt>{{ isAdmin ? 'Tên đăng nhập' : 'Họ và tên' }}</dt>
                    <dd>{{ displayName }}</dd>
                </div>
                <div v-if="!isAdmin" class="summary-row">
                    <dt>Email</dt>
                    <dd>{{ props.account.email }}</dd>
                </div>
                <div class="summary-row">
                    <dt>Thời điểm đăng nhập</dt>
                    <dd>{{ props.account.logged_in_at }}</dd>
                </div>
            </dl>

            <nav v-if="isAdmin" class="quick-links" aria-label="Điều hướng quản trị hiện có">
                <a class="nav-link" href="#/classrooms">Danh sách phòng học</a>
                <a class="nav-link" href="#/classrooms/create">Đăng ký phòng học</a>
                <a class="nav-link" href="#/device-types">Danh sách loại thiết bị</a>
                <a class="nav-link" href="#/device-types/create">Đăng ký loại thiết bị</a>
            </nav>
        </section>
    </main>
</template>

<style scoped>
.home-page {
    min-height: 100vh;
    padding: 28px 16px;
    background: #f4f6f9;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.home-card {
    max-width: 720px;
    margin: 0 auto;
    padding: 24px;
    background: #ffffff;
    border: 1px solid #d9e1ec;
    border-radius: 10px;
}

.home-header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 18px;
}

.home-title {
    margin: 0 0 4px;
    font-size: 1.45rem;
    color: #1f2937;
}

.home-subtitle {
    margin: 0;
    font-size: 0.92rem;
    color: #4b5563;
}

.header-actions {
    display: flex;
    gap: 8px;
}

.secondary-button,
.logout-button {
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
}

.secondary-button {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1f2937;
}

.logout-button {
    border: none;
    background: #dc2626;
    color: #ffffff;
}

.logout-button:hover:not(:disabled) {
    background: #b91c1c;
}

.secondary-button:disabled,
.logout-button:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.banner {
    margin: 0 0 16px;
    padding: 10px 12px;
    border-radius: 6px;
    font-size: 0.9rem;
}

.banner-info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
}

.banner-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.account-summary {
    margin: 0 0 18px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 10px 14px;
    border-bottom: 1px solid #e5e7eb;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row dt {
    font-weight: 600;
    color: #374151;
}

.summary-row dd {
    margin: 0;
    color: #111827;
}

.quick-links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.nav-link {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 6px;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 600;
    text-decoration: none;
}

.nav-link:hover {
    background: #dbeafe;
}
</style>