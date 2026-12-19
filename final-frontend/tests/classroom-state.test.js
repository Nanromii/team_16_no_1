import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createClassroomState } from '../src/composables/classroomState.js'
import { ApiError } from '../src/services/api.js'

function deferred() {
  return Promise.withResolvers()
}

function pageResponse(page, perPage, items, total = items.length) {
  return {
    data: {
      items,
      pagination: {
        page,
        per_page: perPage,
        total,
        total_pages: Math.max(1, Math.ceil(total / perPage)),
      },
    },
  }
}

test('response cũ không ghi đè snapshot mới hoặc tắt loading mới', async () => {
  const old = deferred()
  const latest = deferred()
  const calls = []
  const state = createClassroomState({
    api: {
      get: async (_endpoint, query) => {
        calls.push(query)
        return calls.length === 1 ? old.promise : latest.promise
      },
      delete: async () => ({ data: { cleanup: 'pending' } }),
    },
    confirm: () => true,
  })

  const oldLoad = state.load(2)
  state.perPageDraft.value = 20
  state.changePerPage()
  latest.resolve(pageResponse(1, 20, [{ id: 20 }], 20))
  await Promise.resolve()
  await Promise.resolve()
  assert.equal(state.loading.value, false)
  assert.equal(state.page.value, 1)
  assert.equal(state.perPage.value, 20)
  assert.deepEqual(state.items.value, [{ id: 20 }])

  old.resolve(pageResponse(2, 10, [{ id: 2 }], 20))
  await oldLoad
  assert.equal(state.page.value, 1)
  assert.equal(state.perPage.value, 20)
  assert.deepEqual(state.items.value, [{ id: 20 }])
  assert.equal(state.loading.value, false)
  assert.deepEqual(calls.map((call) => [call.page, call.per_page]), [[2, 10], [1, 20]])
})

test('filter draft không áp vào pagination/reload; search áp và reset page 1', async () => {
  const calls = []
  const state = createClassroomState({
    api: {
      get: async (_endpoint, query) => {
        calls.push(query)
        return pageResponse(query.page, query.per_page, [{ id: query.page }], 30)
      },
      delete: async () => ({ data: { cleanup: 'pending' } }),
    },
    confirm: () => true,
  })

  await state.load(1)
  state.draftFilters.building = 'T3'
  state.draftFilters.keyword = 'draft'
  await state.load(2)
  assert.equal(calls[1].building, '')
  assert.equal(calls[1].q, '')

  await state.search()
  assert.equal(calls[2].building, 'T3')
  assert.equal(calls[2].q, 'draft')
  assert.equal(calls[2].page, 1)

  await state.remove({ id: 7, name: 'A', building: 'T3' })
  assert.equal(calls[3].building, 'T3')
  assert.equal(calls[3].q, 'draft')
  assert.equal(calls[3].page, 1)
  assert.equal(state.cleanupPending.value, true)
})

test('403 xóa dữ liệu admin, chặn thao tác và không phát lại DELETE', async () => {
  let deleteCalls = 0
  let getCalls = 0
  const state = createClassroomState({
    api: {
      get: async () => {
        ++getCalls
        if (getCalls === 1) return pageResponse(1, 10, [{ id: 1 }], 1)
        throw new ApiError('Phiên hết hạn.', {
          status: 403,
          errors: { session: 'Phiên không còn hợp lệ.' },
        })
      },
      delete: async () => {
        ++deleteCalls
      },
    },
    confirm: () => true,
  })

  await state.load(1)
  assert.deepEqual(state.items.value, [{ id: 1 }])
  await state.load(1)
  assert.equal(state.permissionDenied.value, true)
  assert.deepEqual(state.items.value, [])
  assert.equal(state.pagination.total, 0)

  await state.remove({ id: 1, name: 'A', building: 'A5' })
  assert.equal(deleteCalls, 0)
})
