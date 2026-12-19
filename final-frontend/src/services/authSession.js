import { reactive, readonly } from 'vue'
import api, { ApiError } from './api.js'

// Shared reactive authentication state synchronized exclusively with the backend server.
const state = reactive({
    initialized: false,
    loading: false,
    authenticated: false,
    role: null,
    account: null,
    syncError: '',
})

/* 
 * Apply a verified session payload returned by GET /app/controller/session.php
 */
function applySessionData(data) {
    const isAuthenticated = data?.authenticated === true
    const role = isAuthenticated && (data?.role === 'admin' || data?.role === 'user') ? data.role : null
    const account = isAuthenticated && role !== null && data?.account ? data.account : null
    state.authenticated = account !== null
    state.role = account !== null ? role : null
    state.account = account
    state.initialized = true
    state.syncError = ''
}

/* 
 * Reset local reactive session state without storing any credentials or tokens in browser storage.
 */
function resetSessionState() {
    state.authenticated = false
    state.role = null
    state.account = null
}

/* 
 * Convert an ApiError during session synchronization into a safe Vietnamese message.
 */
export function formatApiErrorMessage(error) {
    if (!(error instanceof ApiError)) {
        return 'Đã xảy ra lỗi không mong muốn. Vui lòng thử lại.'
    }

    if (error.kind === 'network') {
        return 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra kết nối mạng.'
    }

    if (error.kind === 'response') {
        return 'Máy chủ trả về dữ liệu không hợp lệ.'
    }

    if (error.status >= 500) {
        return 'Hệ thống đang gặp sự cố. Vui lòng thử lại sau.'
    }

    return error.message
}

/* 
 * Fetch the latest authentication state and CSRF token via C01's shared API client.
 */
export async function syncSession() {
    state.loading = true
    state.syncError = ''

    try {
        const envelope = await api.refreshSession()
        applySessionData(envelope.data)
        
        return {
            authenticated: state.authenticated,
            role: state.role,
            account: state.account,
        }
    } catch (error) {
        resetSessionState()
        state.syncError = formatApiErrorMessage(error)
        throw error
    } finally {
        state.loading = false
    }
}

/* 
 * Submit login credentials and refresh the session immediately after a successful login so the rotated CSRF token and server-verified role/account are loaded.
 */
export async function loginWithCredentials(login, password) {
    await api.post('login.php', { login, password })

    return syncSession()
}

/* 
 * Submit logout with an empty JSON object, then refresh the session to obtain a fresh guest CSRF token.
 */
export async function logoutCurrentSession() {
    try {
        await api.post('logout.php', {})
    } catch (error) {
        if (!(error instanceof ApiError) || error.kind !== 'network') {
            await syncSession()
        }
        throw error
    }

    await syncSession()
}

/* 
 * Resolve the default hash route for a verified server role.
 */
export function resolveHomeHash(role) {
    if (role === 'admin') return '#/admin'
    
    if (role === 'user') return '#/user'

    return '#/login'
}

export const authSession = readonly(state)