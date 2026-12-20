import test from 'node:test'
import assert from 'node:assert/strict'
import { createAuthSession } from '../src/services/authSession.js'
import { ApiError, createApiClient } from '../src/services/api.js'

const guest = { authenticated: false, role: null, account: null }
const admin = { authenticated: true, role: 'admin', account: { login_id: 'admin001' } }
const user = { authenticated: true, role: 'user', account: { name: 'Giáo viên mẫu' } }
const networkError = () => new ApiError('offline', { kind: 'network' })
function deferred() {
    let resolve, reject
    const promise = new Promise((yes, no) => { resolve = yes; reject = no })
    return { promise, resolve, reject }
}
const tick = () => new Promise((resolve) => setImmediate(resolve))

function harness() {
    const reads = []
    const posts = []
    const store = createAuthSession({
        refreshSession() {
            const response = deferred()
            reads.push(response)
            return response.promise
        },
        async post(endpoint, body) { posts.push({ endpoint, body }) },
    })
    return { ...store, reads, posts }
}
function finish(read, data) { read.resolve({ data }) }

test('concurrent refreshes are serialized and loading lasts through the newest operation', async () => {
    const h = harness()
    const first = h.syncSession()
    const second = h.syncSession()
    await tick()
    assert.equal(h.reads.length, 1)
    finish(h.reads[0], admin)
    await first
    assert.equal(h.authSession.loading, true)
    await tick()
    assert.equal(h.reads.length, 2)
    finish(h.reads[1], guest)
    await second
    assert.equal(h.authSession.authenticated, false)
    assert.equal(h.authSession.loading, false)
})

test('logout invalidates an in-flight admin response and skips queued old refreshes', async () => {
    const h = harness()
    const old = h.syncSession()
    await tick()
    const queued = h.syncSession()
    const logout = h.logoutCurrentSession()
    assert.equal(h.authSession.authenticated, false)
    finish(h.reads[0], admin)
    assert.equal((await old).authenticated, false)
    await queued
    await tick()
    assert.deepEqual(h.posts, [{ endpoint: 'logout.php', body: {} }])
    assert.equal(h.reads.length, 2)
    assert.equal(h.authSession.authenticated, false)
    finish(h.reads[1], guest)
    await logout
    assert.equal(h.authSession.role, null)
})

test('login cannot be overwritten by a pre-login guest/admin read', async () => {
    const h = harness()
    const old = h.syncSession()
    await tick()
    const login = h.loginWithCredentials('user@example.invalid', 'sample-only')
    finish(h.reads[0], admin)
    await old
    assert.equal(h.authSession.role, null)
    await tick()
    finish(h.reads[1], user)
    assert.equal((await login).role, 'user')
    assert.equal(h.authSession.role, 'user')
})

test('a stale refresh failure cannot set errors or clear newer lifecycle state', async () => {
    const h = harness()
    const old = h.syncSession()
    const failure = assert.rejects(old, /offline/)
    await tick()
    const login = h.loginWithCredentials('admin001', 'sample-only')
    h.reads[0].reject(networkError())
    await failure
    assert.equal(h.authSession.syncError, '')
    assert.equal(h.authSession.loading, true)
    await tick()
    finish(h.reads[1], admin)
    await login
    assert.equal(h.authSession.role, 'admin')
})

test('current refresh errors fail closed, keep a visible message, and allow retry', async () => {
    const h = harness()
    const initial = h.syncSession()
    await tick()
    finish(h.reads[0], admin)
    await initial
    const failed = h.syncSession()
    const failure = assert.rejects(failed, /offline/)
    await tick()
    h.reads[1].reject(networkError())
    await failure
    assert.equal(h.authSession.initialized, true)
    assert.equal(h.authSession.authenticated, false)
    assert.equal(h.authSession.account, null)
    assert.match(h.authSession.syncError, /Không thể kết nối/)
    const retry = h.syncSession()
    await tick()
    finish(h.reads[2], guest)
    await retry
    assert.equal(h.authSession.syncError, '')
})

test('server-side revocation clears role and account', async () => {
    const h = harness()
    const initial = h.syncSession()
    await tick()
    finish(h.reads[0], user)
    await initial
    const revoked = h.syncSession()
    await tick()
    finish(h.reads[1], guest)
    await revoked
    assert.equal(h.authSession.authenticated, false)
    assert.equal(h.authSession.role, null)
    assert.equal(h.authSession.account, null)
})

test('logout stays locally signed out when the logout response is lost', async () => {
    const store = createAuthSession({
        async refreshSession() { return { data: admin } },
        async post() { throw networkError() },
    })
    await store.syncSession()
    await assert.rejects(store.logoutCurrentSession(), /offline/)
    assert.equal(store.authSession.authenticated, false)
    assert.equal(store.authSession.role, null)
})

test('logout refresh failure does not restore the account and a later retry works', async () => {
    let reads = 0
    const store = createAuthSession({
        async refreshSession() {
            if (++reads === 2) throw networkError()
            return { data: reads === 1 ? admin : guest }
        },
        async post() {},
    })
    await store.syncSession()
    await assert.rejects(store.logoutCurrentSession(), /offline/)
    assert.equal(store.authSession.authenticated, false)
    assert.match(store.authSession.syncError, /Không thể kết nối/)
    await store.syncSession()
    assert.equal(store.authSession.authenticated, false)
    assert.equal(store.authSession.syncError, '')
})

test('HTTP logout rejection rechecks the real server session before surfacing the error', async () => {
    let reads = 0
    const store = createAuthSession({
        async refreshSession() { reads++; return { data: admin } },
        async post() { throw new ApiError('CSRF expired', { status: 403 }) },
    })
    await store.syncSession()
    await assert.rejects(store.logoutCurrentSession(), /CSRF expired/)
    assert.equal(reads, 2)
    assert.equal(store.authSession.role, 'admin')
})

test('login/logout and C01 CSRF rotation share the same ordered lifecycle', async () => {
    const calls = []
    let authenticated = false
    let token = 'guest-before-login'
    const client = createApiClient({
        fetchImpl: async (url, options) => {
            const endpoint = new URL(url).pathname.split('/').pop()
            calls.push(endpoint)
            if (options.method === 'POST') {
                assert.equal(options.headers.get('X-CSRF-Token'), token)
                authenticated = endpoint === 'login.php'
                token = authenticated ? 'admin-after-login' : 'guest-after-logout'
            }
            return new Response(JSON.stringify({ success: true, code: 200, message: 'OK', errors: {},
                data: { ...(authenticated ? admin : guest), csrf_token: token },
            }), { status: 200 })
        },
    })
    const store = createAuthSession(client)
    await store.syncSession()
    await store.loginWithCredentials('admin001', 'sample-only')
    await store.logoutCurrentSession()
    await client.post('example.php', {})
    assert.deepEqual(calls, ['session.php', 'login.php', 'session.php', 'logout.php', 'session.php', 'example.php'])
    assert.equal(store.authSession.authenticated, false)
})
