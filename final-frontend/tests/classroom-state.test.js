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
  const latestLoad = state.changePerPage()
  latest.resolve(pageResponse(1, 20, [{ id: 20 }], 20))
  await latestLoad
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

test('GET cũ hoàn tất trước không tắt loading của GET mới', async () => {
  const pending = deferred()
  const state = createClassroomState({ api: {
    get: (_, { page }) => page === 2 ? pending.promise : pageResponse(1, 10, []),
  } })
  const first = state.load()
  const second = state.load(2)
  await first
  assert.equal(state.loading.value, true)
  pending.resolve(pageResponse(2, 10, [{ id: 1 }], 11))
  await second
  assert.equal(state.loading.value, false)
  assert.equal(state.paginationOffset.value, 10)
})

const room = { id: 1, name: 'Phòng 1', building: 'A5' }

test('async modal confirmation cannot delete after route disposal', async () => {
  const pending = deferred()
  let deletes = 0
  const state = createClassroomState({ confirm: () => pending.promise, api: {
    delete: () => { deletes++; return { data: null } },
  } })
  const removing = state.remove(room)
  state.dispose()
  pending.resolve(true)
  await removing
  assert.equal(deletes, 0)
})

test('Cancel không gửi DELETE; 409 giữ nguyên phòng', async () => {
  let confirmed = false
  let calls = 0
  const state = createClassroomState({ confirm: () => confirmed, api: {
    get: () => pageResponse(1, 10, [room]),
    delete: () => { calls++; throw new ApiError('Có lịch sử', { status: 409 }) },
  } })
  await state.load()
  await state.remove(room)
  assert.equal(calls, 0)
  confirmed = true
  await state.remove(room)
  assert.equal(calls, 1)
  assert.equal(state.error.value, 'Có lịch sử')
  assert.deepEqual(state.items.value, [room])
})

test('DELETE chặn request song song; 403 không thể hiện lại dữ liệu', async () => {
  const pending = deferred()
  let deletes = 0
  let gets = 0
  const state = createClassroomState({ confirm: () => true, api: {
    get: () => { gets++; return pageResponse(1, 10, [room]) },
    delete: () => { deletes++; return pending.promise },
  } })
  await state.load()
  const deleting = state.remove(room)
  await state.remove(room)
  await state.load()
  pending.reject(new ApiError('Denied', { status: 403, errors: { csrf: 'expired' } }))
  await deleting
  await state.load()
  assert.equal(deletes, 1)
  assert.equal(gets, 1)
  assert.equal(state.permissionDenied.value, true)
  assert.match(state.error.value, /CSRF/)
  assert.deepEqual(state.items.value, [])
})

test('GET 500 không áp bộ lọc hoặc số dòng chưa tải được', async () => {
  const calls = []
  const state = createClassroomState({ api: {
    get: (_, query) => {
      calls.push(query)
      if (query.q || query.per_page === 20) throw new ApiError('Lỗi', { status: 500 })
      return pageResponse(query.page, 10, [room], 11)
    },
  } })
  await state.load()
  state.draftFilters.keyword = 'new'
  await state.search()
  state.perPageDraft.value = 20
  await state.changePerPage()
  assert.equal(state.perPageDraft.value, 10)
  await state.goToPage(2)
  assert.deepEqual(calls.at(-1), { building: '', q: '', page: 2, per_page: 10 })
})

test('DELETE dòng cuối về trang hợp lệ; reload lỗi không cho xóa lại', async () => {
  const calls = []
  const state = createClassroomState({ confirm: () => true, api: {
    get: (_, { page }) => {
      calls.push(page)
      if (calls.length === 4) throw new ApiError('Lỗi', { status: 500 })
      if (calls.length === 1) return pageResponse(2, 10, [room], 11)
      return pageResponse(page, 10, page === 2 ? [] : [{ id: 2 }], 10)
    },
    delete: () => ({ data: null }),
  } })
  await state.load(2)
  await state.remove(room)
  assert.deepEqual(calls, [2, 2, 1])
  assert.equal(state.page.value, 1)
  await state.remove(state.items.value[0])
  assert.match(state.error.value, /Đã xóa phòng/)
  assert.deepEqual(state.items.value, [])
})

test('rời màn hình trong lúc DELETE không kích hoạt reload', async () => {
  const pending = deferred()
  let gets = 0
  const state = createClassroomState({ confirm: () => true, api: {
    get: () => { gets++; return pageResponse(1, 10, [room]) },
    delete: () => pending.promise,
  } })
  const deleting = state.remove(room)
  state.dispose()
  pending.resolve({ data: { cleanup: 'pending' } })
  await deleting
  assert.equal(gets, 0)
  assert.equal(state.cleanupPending.value, false)
})
