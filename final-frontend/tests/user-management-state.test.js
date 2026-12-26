import test from 'node:test'
import assert from 'node:assert/strict'
import { ApiError } from '../src/services/api.js'
import {
  createUserManagementState,
  formatUserCreatedAt,
  getUserStatusLabel,
} from '../src/composables/userManagementState.js'

function createMockUserList(items, { page = 1, perPage = 10, total = items.length } = {}) {
  return {
    success: true,
    code: 200,
    message: 'Đã tải danh sách người dùng.',
    data: {
      items,
      pagination: {
        page,
        per_page: perPage,
        total,
        total_pages: Math.max(1, Math.ceil(total / perPage)),
      },
    },
    errors: {},
  }
}

test('formatUserCreatedAt and getUserStatusLabel format No12 values cleanly', () => {
  assert.equal(formatUserCreatedAt('2026-12-22 09:30:45'), '2026-12-22 09:30')
  assert.equal(getUserStatusLabel(0), 'Chưa kích hoạt')
  assert.equal(getUserStatusLabel(1), 'Hoạt động')
  assert.equal(getUserStatusLabel(2), 'Bị khóa')
})

test('search applies filters, resets to page 1, and preserves filters after lock/reset/delete', async () => {
  const calls = []
  const sampleUser = {
    id: 7,
    email: 'user07@example.com',
    name: 'Đặng Minh Lan',
    avatar: '',
    status: 1,
    reset_requested: 1,
    created: '2026-11-07 14:42:00',
  }

  const api = {
    async get(endpoint, query) {
      calls.push({ method: 'GET', endpoint, query })
      return createMockUserList([sampleUser], { page: query.page, perPage: query.per_page, total: 1 })
    },
    async post(endpoint, body) {
      calls.push({ method: 'POST', endpoint, body })
      if (endpoint === 'user_status.php') {
        return { success: true, code: 200, message: 'Đã khóa tài khoản user07@example.com.', data: { ...sampleUser, status: 2 }, errors: {} }
      }
      return { success: true, code: 200, message: 'Đã gửi mật khẩu mới tới user07@example.com.', data: null, errors: {} }
    },
    async delete(endpoint, query) {
      calls.push({ method: 'DELETE', endpoint, query })
      return { success: true, code: 202, message: 'Tài khoản người dùng đã được xóa; ảnh đại diện đang chờ dọn.', data: { cleanup: 'pending' }, errors: {} }
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })
  state.draftFilters.status = '1'
  state.draftFilters.keyword = '  Lan  '
  state.draftFilters.resetRequested = true

  await state.search()
  assert.deepEqual(calls[0], {
    method: 'GET',
    endpoint: 'users.php',
    query: { page: 1, per_page: 10, status: '1', q: 'Lan', reset_requested: 1 },
  })

  await state.resetPassword(sampleUser)
  assert.deepEqual(calls[1], { method: 'POST', endpoint: 'user_reset_password.php', body: { id: 7 } })
  assert.deepEqual(calls[2].query, { page: 1, per_page: 10, status: '1', q: 'Lan', reset_requested: 1 })
  assert.equal(state.notice.value, 'Đã gửi mật khẩu mới tới user07@example.com.')

  await state.toggleStatus(sampleUser)
  assert.deepEqual(calls[3], { method: 'POST', endpoint: 'user_status.php', body: { id: 7, status: 2 } })
  assert.deepEqual(calls[4].query, { page: 1, per_page: 10, status: '1', q: 'Lan', reset_requested: 1 })

  await state.removeUser(sampleUser)
  assert.deepEqual(calls[5], { method: 'DELETE', endpoint: 'users.php', query: { id: 7 } })
  assert.equal(state.cleanupPending.value, true)
})

test('canceling confirmation dialog sends zero write requests', async () => {
  let writeCalled = false
  const api = {
    async get() {
      return createMockUserList([])
    },
    async post() {
      writeCalled = true
    },
    async delete() {
      writeCalled = true
    },
  }

  const state = createUserManagementState({ api, confirm: async () => false })
  const user = { id: 5, email: 'user05@example.com', name: 'Test', status: 1, reset_requested: 1 }

  await state.toggleStatus(user)
  await state.removeUser(user)
  await state.resetPassword(user)

  assert.equal(writeCalled, false)
})

test('HTTP 403 clears protected admin data immediately and marks permissionDenied', async () => {
  let calls = 0
  const api = {
    async get() {
      calls += 1
      if (calls === 1) {
        return createMockUserList([{ id: 1, email: 'a@example.com', name: 'A', avatar: '', status: 1, reset_requested: 0, created: '2026-12-01 08:00:00' }])
      }
      throw new ApiError('Không có quyền quản trị.', { status: 403, code: 403, kind: 'http' })
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })
  await state.load()
  assert.equal(state.items.value.length, 1)

  await state.load()
  assert.equal(state.permissionDenied.value, true)
  assert.equal(state.items.value.length, 0)
  assert.equal(state.pagination.total, 0)
})

function createDeferred() {
  let resolve
  let reject
  const promise = new Promise((res, rej) => {
    resolve = res
    reject = rej
  })
  return { promise, resolve, reject }
}

test('out-of-order stale GET resolving after a 403 does not repopulate admin data', async () => {
  const slowFirstGet = createDeferred()
  const fastSecondGet = createDeferred()
  let callIndex = 0

  const api = {
    get() {
      callIndex += 1
      return callIndex === 1 ? slowFirstGet.promise : fastSecondGet.promise
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })
  const firstPromise = state.load(1)
  const secondPromise = state.search()

  fastSecondGet.reject(new ApiError('Không có quyền quản trị.', { status: 403, code: 403, kind: 'http' }))
  await secondPromise

  assert.equal(state.permissionDenied.value, true)
  assert.equal(state.items.value.length, 0)
  assert.equal(state.loading.value, false)

  slowFirstGet.resolve(createMockUserList([
    { id: 10, email: 'stale@example.com', name: 'Stale', avatar: '', status: 1, reset_requested: 0, created: '2026-12-20 09:00:00' },
  ]))
  await firstPromise

  assert.equal(state.permissionDenied.value, true)
  assert.equal(state.items.value.length, 0)
  assert.equal(state.pagination.total, 0)
  assert.equal(state.loading.value, false)
})

test('stale GET resolving after a write action returns 403 keeps admin list cleared', async () => {
  const initialUser = {
    id: 11,
    email: 'user11@example.com',
    name: 'User 11',
    avatar: '',
    status: 1,
    reset_requested: 1,
    created: '2026-12-20 09:00:00',
  }
  const slowStaleGet = createDeferred()
  let getCount = 0

  const api = {
    get() {
      getCount += 1
      if (getCount === 1) {
        return slowStaleGet.promise
      }
      return Promise.resolve(createMockUserList([initialUser]))
    },
    async post() {
      throw new ApiError('Phiên quản trị không còn hợp lệ.', { status: 403, code: 403, kind: 'http' })
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })

  // GET #1 starts slowly; GET #2 finishes first and clears loading while GET #1 is still in flight.
  const staleGetPromise = state.load(1)
  await state.search()
  assert.equal(state.items.value.length, 1)
  assert.equal(state.loading.value, false)

  // Write action fails with 403, revoking permission and clearing protected data.
  await state.resetPassword(initialUser)
  assert.equal(state.permissionDenied.value, true)
  assert.equal(state.items.value.length, 0)
  assert.equal(state.loading.value, false)

  // Late GET #1 resolves after 403 and must never repopulate admin rows.
  slowStaleGet.resolve(createMockUserList([initialUser]))
  await staleGetPromise

  assert.equal(state.permissionDenied.value, true)
  assert.equal(state.items.value.length, 0)
  assert.equal(state.pagination.total, 0)
  assert.equal(state.loading.value, false)
})

test('out-of-order GET requests keep the newest search result only', async () => {
  const firstGet = createDeferred()
  const secondGet = createDeferred()
  let callIndex = 0

  const api = {
    get() {
      callIndex += 1
      return callIndex === 1 ? firstGet.promise : secondGet.promise
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })
  const firstLoad = state.load(1)
  const secondLoad = state.search()

  secondGet.resolve(createMockUserList([
    { id: 2, email: 'newer@example.com', name: 'Newer', avatar: '', status: 1, reset_requested: 0, created: '2026-12-22 10:00:00' },
  ]))
  await secondLoad

  firstGet.resolve(createMockUserList([
    { id: 1, email: 'older@example.com', name: 'Older', avatar: '', status: 1, reset_requested: 0, created: '2026-12-21 10:00:00' },
  ]))
  await firstLoad

  assert.equal(state.items.value.length, 1)
  assert.equal(state.items.value[0].id, 2)
})

test('failed write requests (502, 409, network) never auto-retry', async () => {
  let postCalls = 0
  let deleteCalls = 0
  const targetUser = { id: 8, email: 'user08@example.com', name: 'User 8', avatar: '', status: 1, reset_requested: 1, created: '2026-12-20 08:00:00' }

  const api = {
    async get() {
      return createMockUserList([targetUser])
    },
    async post() {
      postCalls += 1
      throw new ApiError('Không gửi được email, vui lòng thử lại.', { status: 502, code: 502, kind: 'http' })
    },
    async delete() {
      deleteCalls += 1
      throw new ApiError('User đang mượn thiết bị, không thể xóa.', { status: 409, code: 409, kind: 'http' })
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })
  await state.resetPassword(targetUser)
  assert.equal(postCalls, 1)
  assert.equal(state.error.value, 'Không gửi được email, vui lòng thử lại.')

  await state.removeUser(targetUser)
  assert.equal(deleteCalls, 1)
  assert.equal(state.error.value, 'User đang mượn thiết bị, không thể xóa.')
})

test('explicit CSRF/session recovery reloads reads only and never replays a failed mutation', async () => {
  let writes = 0
  let reads = 0
  let refreshes = 0
  const user = { id: 8, email: 'user08@example.com', status: 1, reset_requested: 1 }
  const state = createUserManagementState({
    api: {
      async get() { reads++; return createMockUserList([user]) },
      async post() { writes++; throw new ApiError('Mã xác thực phiên không hợp lệ.', { status: 403, kind: 'http' }) },
    },
    confirm: async () => true,
    refreshSession: async () => { refreshes++; return { authenticated: true, role: 'admin', account: { id: 1 } } },
  })
  await state.load()
  await state.resetPassword(user)
  assert.equal(state.permissionDenied.value, true)
  await state.recoverSession()
  assert.equal(refreshes, 1)
  assert.equal(reads, 2)
  assert.equal(writes, 1)
  assert.equal(state.permissionDenied.value, false)
  assert.equal(state.items.value.length, 1)
})

test('session recovery stays fail-closed for a non-admin and ignores an unmounted response', async () => {
  const pending = createDeferred()
  let reads = 0
  const state = createUserManagementState({
    api: { async get() { reads++; return createMockUserList([]) } },
    confirm: async () => true,
    refreshSession: async () => ({ authenticated: true, role: 'user' }),
  })
  await state.recoverSession()
  assert.equal(state.permissionDenied.value, true)
  assert.equal(reads, 0)
  const unmounted = createUserManagementState({ api: { async get() { reads++; } }, confirm: async () => true, refreshSession: () => pending.promise })
  const run = unmounted.recoverSession()
  unmounted.dispose()
  pending.resolve({ authenticated: true, role: 'admin' })
  await run
  assert.equal(reads, 0)
})

test('clamps back to previous page when deleting the last item on the last page', async () => {
  const requestedPages = []
  const pageOneUser = { id: 1, email: 'u1@example.com', name: 'U1', avatar: '', status: 1, reset_requested: 0, created: '2026-12-20 08:00:00' }
  const pageTwoUser = { id: 2, email: 'u2@example.com', name: 'U2', avatar: '', status: 1, reset_requested: 0, created: '2026-12-19 08:00:00' }
  let deleted = false

  const api = {
    async get(_endpoint, query) {
      requestedPages.push(query.page)
      if (!deleted) {
        return createMockUserList([pageTwoUser], { page: query.page, perPage: 10, total: 11 })
      }
      return createMockUserList(query.page === 1 ? [pageOneUser] : [], { page: query.page, perPage: 10, total: 10 })
    },
    async delete() {
      deleted = true
      return { success: true, code: 200, message: 'Tài khoản người dùng đã được xóa.', data: null, errors: {} }
    },
  }

  const state = createUserManagementState({ api, confirm: async () => true })
  await state.load(2)
  assert.equal(state.page.value, 2)

  await state.removeUser(pageTwoUser)
  assert.deepEqual(requestedPages, [2, 2, 1])
  assert.equal(state.page.value, 1)
  assert.equal(state.items.value[0].id, 1)
})
