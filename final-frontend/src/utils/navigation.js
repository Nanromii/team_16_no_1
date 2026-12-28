import { API_BASE_URL } from '../services/api.js'

const PUBLIC_GUEST_ROUTES = new Set([
    '#/login',
    '#/forgot-password',
    '#/register',
])
const ADMIN_IMPLEMENTED_ROUTES = new Set([
    '#/admin',
    '#/classrooms',
    '#/classrooms/create',
    '#/device-types',
    '#/device-types/create',
    '#/devices',
    '#/devices/create',
    '#/history',
])
const ADMIN_RESERVED_ROUTES = new Set([
    '#/users',
])
const ADMIN_ALLOWED_ROUTES = new Set([
    ...ADMIN_IMPLEMENTED_ROUTES,
    ...ADMIN_RESERVED_ROUTES,
])
const USER_ALLOWED_ROUTES = new Set([
    '#/user',
    '#/user/devices',
    '#/user/profile',
])

/*
 * Derive the backend origin (protocol + host + port) from C01's configured API_BASE_URL.
 */
export function resolveBackendOrigin(apiBaseUrl = API_BASE_URL) {
    try {
        return new URL(apiBaseUrl).origin
    } catch {
        return 'http://127.0.0.1:8000'
    }
}

/*
 * Check whether an avatar file name is safe (single segment, no path traversal).
 */
function isSafeAvatarFileName(value) {
    return typeof value === 'string' && value.trim() !== '' && !value.includes('/') && !value.includes('\\') && !value.includes('..')
}

/*
 * Resolve the circular header avatar URL for the active account.
 * Admin accounts always return an empty string to force the default gray icon.
 */
export function buildUserAvatarUrl(role, account, apiBaseUrl = API_BASE_URL) {
    if (role !== 'user') {
        return ''
    }

    const fileName = typeof account?.avatar === 'string' ? account.avatar.trim() : ''

    if (!isSafeAvatarFileName(fileName)) {
        return ''
    }

    return `${resolveBackendOrigin(apiBaseUrl)}/web/avatar/${encodeURIComponent(fileName)}`
}

/*
 * Return the header display name strictly according to role (admin: login_id, user: name).
 */
export function getAccountDisplayName(role, account) {
    if (role === 'admin') {
        return typeof account?.login_id === 'string' ? account.login_id : ''
    }

    if (role === 'user') {
        return typeof account?.name === 'string' ? account.name : ''
    }

    return ''
}

/*
 * Format the session logged_in_at timestamp strictly as Y-m-d H:i without using the current clock.
 */
export function formatLoginTimestamp(loggedInAt) {
    if (typeof loggedInAt !== 'string') {
        return 'Không xác định'
    }

    const trimmed = loggedInAt.trim()
    const match = /^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})(?::\d{2})?$/.exec(trimmed)

    if (!match) {
        return 'Không xác định'
    }

    return `${match[1]} ${match[2]}`
}

/*
 * Return dropdown items for the header account menu according to role.
 * Admin only receives Logout; User receives Profile placeholder (T5) and Logout.
 */
export function getAccountMenuItems(role) {
    if (role === 'user') {
        return [
            {
                key: 'profile',
                label: 'Hồ sơ cá nhân',
                hash: '#/user/profile',
                implemented: false,
                statusLabel: 'T5 — Chưa triển khai',
            },
            {
                key: 'logout',
                label: 'Đăng xuất',
                implemented: true,
            },
        ]
    }

    return [
        {
            key: 'logout',
            label: 'Đăng xuất',
            implemented: true,
        },
    ]
}

/*
 * Return top-bar quick links for the active role.
 */
export function getHeaderNavLinks(role) {
    if (role === 'admin') {
        return [
            { label: 'Trang chủ', hash: '#/admin' },
            { label: 'Phòng học', hash: '#/classrooms' },
            { label: 'Loại thiết bị', hash: '#/device-types' },
            { label: 'Thiết bị', hash: '#/devices' },
            { label: 'Lịch sử mượn', hash: '#/history' },
            { label: 'Quản lý user', hash: '#/users' },
        ]
    }

    if (role === 'user') {
        return [
            { label: 'Trang chủ', hash: '#/user' },
            { label: 'Thiết bị', hash: '#/user/devices' },
        ]
    }

    return []
}

/*
 * Return grouped menu items for the Admin Home shell.
 * Implemented feature routes are active; unfinished modules remain clearly marked.
 */
export function getAdminMenuGroups() {
    return [
        {
            key: 'classrooms',
            title: 'Phòng học',
            items: [
                {
                    label: 'Tìm kiếm',
                    hash: '#/classrooms',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T2)',
                },
                {
                    label: 'Thêm mới',
                    hash: '#/classrooms/create',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T2)',
                },
            ],
        },
        {
            key: 'device-types',
            title: 'Loại thiết bị',
            items: [
                {
                    label: 'Tìm kiếm',
                    hash: '#/device-types',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T2)',
                },
                {
                    label: 'Thêm mới',
                    hash: '#/device-types/create',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T2)',
                },
            ],
        },
        {
            key: 'devices',
            title: 'Thiết bị',
            items: [
                {
                    label: 'Tìm kiếm',
                    hash: '#/devices',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T4 — No8)',
                },
                {
                    label: 'Thêm mới',
                    hash: '#/devices/create',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T4 — No9)',
                },
            ],
        },
        {
            key: 'history',
            title: 'Lịch sử mượn',
            items: [
                {
                    label: 'Xem lịch sử',
                    hash: '#/history',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T4 — No11)',
                },
            ],
        },
        {
            key: 'users',
            title: 'Quản lý người dùng',
            items: [
                {
                    label: 'Tìm kiếm',
                    hash: '#/users',
                    implemented: true,
                    statusLabel: 'Đã sẵn sàng (T4)',
                },
            ],
        },
    ]
}

/*
 * Return grouped menu items allowed for the User Home shell (never includes Admin links).
 */
export function getUserMenuGroups() {
    return [
        {
            key: 'loans',
            title: 'Mượn và trả thiết bị',
            items: [
                {
                    label: 'Tìm kiếm thiết bị',
                    hash: '#/user/devices',
                    implemented: true,
                    statusLabel: 'Tra cứu (T4 — No16)',
                },
            ],
        },
        {
            key: 'account',
            title: 'Tài khoản',
            items: [
                {
                    label: 'Hồ sơ cá nhân',
                    hash: '#/user/profile',
                    implemented: false,
                    statusLabel: 'T5 — Chưa triển khai',
                },
            ],
        },
    ]
}

/*
 * Parse the classroom edit hash route (#/classrooms/edit?id=123).
 * Matches only the exact path; validates that id is the sole positive decimal integer query param.
 */
export function parseClassroomEditRoute(hash) {
    if (typeof hash !== 'string') {
        return { matched: false, id: null, invalidReason: '' }
    }

    const questionIndex = hash.indexOf('?')
    const path = questionIndex === -1 ? hash : hash.slice(0, questionIndex)

    if (path !== '#/classrooms/edit') {
        return { matched: false, id: null, invalidReason: '' }
    }

    if (questionIndex === -1) {
        return { matched: true, id: null, invalidReason: 'Thiếu ID phòng học cần sửa.' }
    }

    const params = new URLSearchParams(hash.slice(questionIndex + 1))
    const keys = [...params.keys()]

    if (keys.length !== 1 || keys[0] !== 'id' || params.getAll('id').length !== 1) {
        return { matched: true, id: null, invalidReason: 'ID phòng học trên URL không hợp lệ.' }
    }

    const rawId = params.get('id') ?? ''

    if (!/^[1-9][0-9]*$/.test(rawId)) {
        return { matched: true, id: null, invalidReason: 'ID phòng học không hợp lệ.' }
    }

    const parsedId = Number(rawId)

    if (!Number.isSafeInteger(parsedId) || parsedId < 1) {
        return { matched: true, id: null, invalidReason: 'ID phòng học không hợp lệ.' }
    }

    return { matched: true, id: parsedId, invalidReason: '' }
}

/*
 * Build the hash URL for editing a classroom by its positive integer ID.
 */
export function buildClassroomEditHash(id) {
    return `#/classrooms/edit?id=${encodeURIComponent(String(id))}`
}

/*
 * Parse the public email activation hash route (#/activate or #/activate?token=...).
 */
export function parseActivateRoute(hash) {
    if (typeof hash !== 'string') {
        return { matched: false, token: '', hasExtraParams: false }
    }

    const questionIndex = hash.indexOf('?')
    const path = questionIndex === -1 ? hash : hash.slice(0, questionIndex)

    if (path !== '#/activate') {
        return { matched: false, token: '', hasExtraParams: false }
    }

    if (questionIndex === -1) {
        return { matched: true, token: '', hasExtraParams: false }
    }

    const params = new URLSearchParams(hash.slice(questionIndex + 1))
    const keys = [...params.keys()]
    const hasExtraParams = keys.some((key) => key !== 'token') || params.getAll('token').length > 1
    const rawToken = params.get('token') ?? ''

    return {
        matched: true,
        token: rawToken,
        hasExtraParams,
    }
}

// Only the two documented deep-link values are accepted; no arbitrary query forwarding.
export function parseHistoryRoute(hash) {
    if (hash === '#/history') return { matched: true, overdue: null }
    const match = /^#\/history\?overdue=([01])$/.exec(hash)
    return { matched: Boolean(match), overdue: match ? match[1] : null }
}

/*
 * Check whether a hash belongs to an Admin route.
 */
export function parseDeviceTypeEditHash(hash) {
    const match = /^#\/device-types\/([1-9][0-9]*)\/edit$/.exec(hash)
    const id = match ? Number(match[1]) : NaN
    return Number.isSafeInteger(id) && id > 0 ? id : null
}

// Exact User action routes; borrow IDs are devices, return IDs are transactions.
export function parseLoanHash(hash) {
    const match = /^#\/user\/(devices|loans)\/([1-9][0-9]*)\/(borrow|return)$/.exec(hash)
    if (!match || (match[1] === 'devices') !== (match[3] === 'borrow')) return null
    const id = Number(match[2])
    return Number.isSafeInteger(id) && id > 0 && id <= 4294967295 ? { action: match[3], id } : null
}

/*
 * Parse the device edit hash route (#/devices/edit?id=123).
 * Matches only the exact path; validates that id is the sole positive decimal integer query param.
 * B03 renders invalid routes without issuing a detail request.
 */
export function parseDeviceEditHash(hash) {
    if (typeof hash !== 'string') {
        return { matched: false, id: null, invalidReason: '' }
    }

    const questionIndex = hash.indexOf('?')
    const path = questionIndex === -1 ? hash : hash.slice(0, questionIndex)

    if (path !== '#/devices/edit') {
        return { matched: false, id: null, invalidReason: '' }
    }

    if (questionIndex === -1) {
        return { matched: true, id: null, invalidReason: 'Thiếu ID thiết bị cần sửa.' }
    }

    const params = new URLSearchParams(hash.slice(questionIndex + 1))
    const keys = [...params.keys()]

    if (keys.length !== 1 || keys[0] !== 'id' || params.getAll('id').length !== 1) {
        return { matched: true, id: null, invalidReason: 'ID thiết bị trên URL không hợp lệ.' }
    }

    const rawId = params.get('id') ?? ''

    if (!/^[1-9][0-9]*$/.test(rawId)) {
        return { matched: true, id: null, invalidReason: 'ID thiết bị không hợp lệ.' }
    }

    const parsedId = Number(rawId)

    if (!Number.isSafeInteger(parsedId) || parsedId < 1 || parsedId > 4294967295) {
        return { matched: true, id: null, invalidReason: 'ID thiết bị không hợp lệ.' }
    }

    return { matched: true, id: parsedId, invalidReason: '' }
}



/*
 * Check whether a hash belongs to an Admin route.
 * Preserve classroom editing (No4), device type editing (No7)
 * and device editing (No10/B03).
 */
export function isAdminRoute(hash) {
    return (
        ADMIN_ALLOWED_ROUTES.has(hash) ||
        parseHistoryRoute(hash).matched ||
        parseClassroomEditRoute(hash).matched ||
        parseDeviceTypeEditHash(hash) !== null ||
        parseDeviceEditHash(hash).matched
    )
}


/*
 * Resolve the target hash based on server-verified
 * authentication state and role.
 */
export function resolveGuardedHash({
    authenticated,
    role,
    currentHash,
}) {
    if (parseActivateRoute(currentHash).matched) {
        return {
            targetHash: currentHash,
            deniedAdmin: false,
        }
    }

    if (!authenticated) {
        if (PUBLIC_GUEST_ROUTES.has(currentHash)) {
            return {
                targetHash: currentHash,
                deniedAdmin: false,
            }
        }

        return {
            targetHash: '#/login',
            deniedAdmin: false,
        }
    }

    const isAllowedAdminHash = isAdminRoute(currentHash)

    if (role === 'admin') {
        if (isAllowedAdminHash) {
            return {
                targetHash: currentHash,
                deniedAdmin: false,
            }
        }

        return {
            targetHash: '#/admin',
            deniedAdmin: false,
        }
    }

    if (role === 'user') {
        if (currentHash === '#/register') {
            return {
                targetHash: '#/user/profile',
                deniedAdmin: false,
            }
        }

        if (isAllowedAdminHash) {
            return {
                targetHash: '#/user',
                deniedAdmin: true,
            }
        }

        if (USER_ALLOWED_ROUTES.has(currentHash) || parseLoanHash(currentHash) !== null) {
            return {
                targetHash: currentHash,
                deniedAdmin: false,
            }
        }

        return {
            targetHash: '#/user',
            deniedAdmin: false,
        }
    }

    return {
        targetHash: '#/login',
        deniedAdmin: false,
    }
}