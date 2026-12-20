import { reactive, readonly } from 'vue'
import api, { ApiError } from './api.js'

/* Convert API failures into safe user-facing messages. */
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

/* Each store owns one ordered session/CSRF lifecycle; no browser storage is used. */
export function createAuthSession(apiClient = api) {
    const state = reactive({
        initialized: false,
        loading: false,
        authenticated: false,
        role: null,
        account: null,
        syncError: '',
    })
    let queue = Promise.resolve()
    let generation = 0
    let operationId = 0

    function snapshot() {
        return { authenticated: state.authenticated, role: state.role, account: state.account }
    }

    function resetSessionState() {
        state.authenticated = false
        state.role = null
        state.account = null
    }

    function enqueue(operation) {
        const id = ++operationId
        state.loading = true
        state.syncError = ''
        const result = queue.then(operation)
        // A rejected request must not prevent subsequent retries/login/logout.
        queue = result.catch(() => {})
        return result.finally(() => {
            if (id === operationId) state.loading = false
        })
    }

    async function refresh(currentGeneration) {
        try {
            const envelope = await apiClient.refreshSession()
            if (currentGeneration !== generation) return snapshot()

            const data = envelope.data
            const role = data?.authenticated === true && ['admin', 'user'].includes(data.role)
                ? data.role : null
            const account = role && data?.account ? data.account : null
            state.authenticated = account !== null
            state.role = account !== null ? role : null
            state.account = account
            state.initialized = true
            state.syncError = ''
            return snapshot()
        } catch (error) {
            if (currentGeneration === generation) {
                resetSessionState()
                state.syncError = formatApiErrorMessage(error)
            }
            throw error
        }
    }

    function syncSession() {
        const currentGeneration = generation
        return enqueue(() => currentGeneration === generation
            ? refresh(currentGeneration) : snapshot())
    }

    function loginWithCredentials(login, password) {
        const currentGeneration = ++generation
        return enqueue(async () => {
            await apiClient.post('login.php', { login, password })
            return refresh(currentGeneration)
        })
    }

    function logoutCurrentSession() {
        const currentGeneration = ++generation
        // Invalidate pending reads immediately, even if logout's response is lost.
        resetSessionState()
        return enqueue(async () => {
            try {
                await apiClient.post('logout.php', {})
            } catch (error) {
                if (!(error instanceof ApiError) || error.kind !== 'network') {
                    await refresh(currentGeneration)
                }
                throw error
            }
            return refresh(currentGeneration)
        })
    }

    return {
        authSession: readonly(state),
        syncSession,
        loginWithCredentials,
        logoutCurrentSession,
    }
}

export function resolveHomeHash(role) {
    if (role === 'admin') return '#/admin'
    if (role === 'user') return '#/user'
    return '#/login'
}

export const { authSession, syncSession, loginWithCredentials, logoutCurrentSession } = createAuthSession()
