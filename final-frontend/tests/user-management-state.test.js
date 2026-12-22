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
