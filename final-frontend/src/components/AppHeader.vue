<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import {
    buildUserAvatarUrl,
    formatLoginTimestamp,
    getAccountDisplayName,
    getAccountMenuItems,
    getHeaderNavLinks,
} from '../utils/navigation.js'
import ImageViewer from './ImageViewer.vue'

const props = defineProps({
    role: {
        type: String,
        required: true,
    },
    account: {
        type: Object,
        required: true,
    },
    currentHash: {
        type: String,
        default: '',
    },
    loggingOut: {
        type: Boolean,
        default: false,
    },
})
const emit = defineEmits(['logout', 'navigate'])
const menuOpen = ref(false)
const avatarLoadFailed = ref(false)
const accountMenuRef = ref(null)
const displayName = computed(() => getAccountDisplayName(props.role, props.account))
const formattedLoginTime = computed(() => formatLoginTimestamp(props.account?.logged_in_at))
const avatarUrl = computed(() => buildUserAvatarUrl(props.role, props.account))
const showAvatarImage = computed(() => avatarUrl.value !== '' && !avatarLoadFailed.value)
const homeHash = computed(() => (props.role === 'admin' ? '#/admin' : '#/user'))
const navLinks = computed(() => getHeaderNavLinks(props.role))
const menuItems = computed(() => getAccountMenuItems(props.role))

/*
 * Reset image error state whenever the account avatar URL changes.
 */
watch(avatarUrl, () => {
    avatarLoadFailed.value = false
})

/*
 * Close the account dropdown when the active route changes.
 */
watch(() => props.currentHash, () => {
    menuOpen.value = false
})

/*
 * Toggle the account dropdown visibility when clicking the account name button.
 */
function toggleMenu() {
    menuOpen.value = !menuOpen.value
}

/*
 * Close the account dropdown explicitly.
 */
function closeMenu() {
    menuOpen.value = false
}

/*
 * Fall back to the default gray icon if the user's avatar file cannot be loaded.
 */
function handleAvatarError() {
    avatarLoadFailed.value = true
}

/*
 * Close the dropdown when the user clicks outside the account menu container.
 */
function handleDocumentClick(event) {
    if (!menuOpen.value || !accountMenuRef.value) return

    if (!accountMenuRef.value.contains(event.target)) {
        closeMenu()
    }
}

/*
 * Close the dropdown when pressing Escape.
 */
function handleDocumentKeydown(event) {
    if (event.key === 'Escape' && menuOpen.value) {
        closeMenu()
    }
}

/*
 * Handle clicks inside the account dropdown menu.
 */
function handleMenuItemClick(item) {
    closeMenu()

    if (item.key === 'logout') {
        emit('logout')
        return
    }

    if (item.hash) {
        emit('navigate', item.hash)
    }
}

/*
 * Determine whether a top-bar navigation link matches the current hash.
 */
function isActiveLink(linkHash) {
    if (linkHash === '#/admin' || linkHash === '#/user') {
        return props.currentHash === linkHash
    }

    return props.currentHash === linkHash || props.currentHash.startsWith(`${linkHash}/`)
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick)
    document.addEventListener('keydown', handleDocumentKeydown)
})

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick)
    document.removeEventListener('keydown', handleDocumentKeydown)
})
</script>

<template>
    <header class="app-header">
        <div class="header-inner">
            <div class="header-left">
                <a
                    class="brand-link"
                    :href="homeHash"
                    @click.prevent="emit('navigate', homeHash)"
                >
                    Quản lý mượn và trả thiết bị
                </a>

                <nav class="primary-nav" aria-label="Điều hướng chính">
                    <a
                        v-for="link in navLinks"
                        :key="link.hash"
                        :href="link.hash"
                        class="nav-item"
                        :class="{ 'nav-item-active': isActiveLink(link.hash) }"
                        @click.prevent="emit('navigate', link.hash)"
                    >
                        {{ link.label }}
                    </a>
                </nav>
            </div>

            <div ref="accountMenuRef" class="account-box">
                <span class="avatar-circle">
                    <ImageViewer
                        v-if="showAvatarImage"
                        :src="avatarUrl"
                        :alt="`Ảnh đại diện ${displayName}`"
                        :title="`Ảnh đại diện: ${displayName}`"
                    >
                        <img
                            :src="avatarUrl"
                            :alt="`Ảnh đại diện ${displayName}`"
                            class="avatar-image"
                            width="32"
                            height="32"
                            @error="handleAvatarError"
                        />
                    </ImageViewer>
                    <svg
                        v-else
                        class="avatar-fallback"
                        viewBox="0 0 40 40"
                        width="32"
                        height="32"
                        aria-hidden="true"
                    >
                        <rect width="40" height="40" fill="#c9ced6" />
                        <circle cx="20" cy="15.5" r="7.5" fill="#ffffff" fill-opacity="0.88" />
                        <path d="M5 40c1.2-9 7.6-13.5 15-13.5S33.8 31 35 40z" fill="#ffffff" fill-opacity="0.88" />
                    </svg>
                </span>

                <button
                    type="button"
                    class="account-trigger"
                    :aria-expanded="menuOpen ? 'true' : 'false'"
                    aria-haspopup="menu"
                    @click="toggleMenu"
                >
                    <span class="account-name">{{ displayName }}</span>
                    <span class="account-caret" aria-hidden="true">▾</span>
                </button>

                <div v-if="menuOpen" class="account-dropdown" role="menu">
                    <div class="dropdown-meta">
                        Đăng nhập lúc: {{ formattedLoginTime }}
                    </div>

                    <button
                        v-for="item in menuItems"
                        :key="item.key"
                        type="button"
                        class="dropdown-item"
                        :class="{ 'dropdown-item-danger': item.key === 'logout' }"
                        role="menuitem"
                        :disabled="item.key === 'logout' && props.loggingOut"
                        @click="handleMenuItemClick(item)"
                    >
                        <span>{{ item.key === 'logout' && props.loggingOut ? 'Đang đăng xuất...' : item.label }}</span>
                        <span v-if="item.statusLabel" class="dropdown-badge">{{ item.statusLabel }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped>
.app-header {
    position: sticky;
    top: 0;
    z-index: 20;
    background: #ffffff;
    border-bottom: 1px solid #d9e1ec;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.header-inner {
    max-width: 1120px;
    margin: 0 auto;
    padding: 10px 16px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.header-left {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px;
}

.brand-link {
    font-size: 1.02rem;
    font-weight: 700;
    color: #1e3a8a;
    text-decoration: none;
}

.primary-nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}

.nav-item {
    padding: 6px 10px;
    border-radius: 6px;
    color: #374151;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
}

.nav-item:hover {
    background: #f1f5f9;
    color: #1d4ed8;
}

.nav-item-active {
    background: #eff6ff;
    color: #1d4ed8;
}

.account-box {
    position: relative;
    display: flex;
    align-items: center;
    gap: 8px;
}

.avatar-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1px solid #cbd5e1;
    background: #c9ced6;
}

.avatar-image,
.avatar-fallback {
    width: 32px;
    height: 32px;
    object-fit: cover;
    display: block;
    flex-shrink: 0;
}

.account-trigger {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: #ffffff;
    color: #111827;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
}

.account-trigger:hover {
    background: #f8fafc;
}

.account-caret {
    font-size: 0.8rem;
    color: #4b5563;
}

.account-dropdown {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    min-width: 230px;
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
    overflow: hidden;
    z-index: 30;
}

.dropdown-meta {
    padding: 10px 12px;
    font-size: 0.84rem;
    color: #4b5563;
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
}

.dropdown-item {
    width: 100%;
    padding: 10px 12px;
    border: none;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
    color: #1f2937;
    font-size: 0.9rem;
    font-weight: 500;
    text-align: left;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.dropdown-item:last-child {
    border-bottom: none;
}

.dropdown-item:hover:not(:disabled) {
    background: #f8fafc;
}

.dropdown-item-danger {
    color: #b91c1c;
    font-weight: 600;
}

.dropdown-item:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.dropdown-badge {
    font-size: 0.75rem;
    color: #6b7280;
    background: #f3f4f6;
    padding: 2px 6px;
    border-radius: 999px;
}
</style>