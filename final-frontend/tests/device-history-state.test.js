import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createDeviceState } from '../src/composables/deviceState.js'
import { buildHistoryCsvUrl, createHistoryState } from '../src/composables/historyState.js'
import { ApiError } from '../src/services/api.js'
const response = (items = [], page = 1, total = items.length, size = 10) => ({ data: { items, pagination: { page, per_page: size, total, total_pages: Math.max(1, Math.ceil(total / size)) } } })
const denied = () => new ApiError('Forbidden', { status: 403, errors: {} })
const device = { id: 24, code: 'KA0001', name: 'Fixture', loan_status: 'free' }

test('No8 options and rows load independently in either completion order', async () => {
  for (const optionsFirst of [true, false]) {
    const types = Promise.withResolvers(), rows = Promise.withResolvers()
    const state = createDeviceState({ api: { get: endpoint => endpoint === 'devices.php' ? rows.promise : types.promise } })
    const pendingTypes = state.loadTypes(), pendingRows = state.load()
    if (optionsFirst) { types.resolve({ data: { items: [{ id: 1 }] } }); await pendingTypes }
    rows.resolve(response([device])); await pendingRows
    if (!optionsFirst) { types.resolve({ data: { items: [{ id: 1 }] } }); await pendingTypes }
    assert.deepEqual(state.deviceTypes.value, [{ id: 1 }]); assert.equal(state.items.value.length, 1)
    assert.equal(state.loading.value, false); assert.equal(state.typesLoading.value, false)
  }
})

for (const deniedEndpoint of ['devices.php', 'device_type_options.php']) {
  test(`No8 ${deniedEndpoint} 403 invalidates both streams and clears protected data`, async () => {
    const pending = Promise.withResolvers()
    const state = createDeviceState({ api: { get: endpoint => endpoint === deniedEndpoint ? Promise.reject(denied()) : pending.promise } })
    const a = state.loadTypes(), b = state.load()
    await Promise.resolve(); await Promise.resolve()
    pending.resolve(deniedEndpoint === 'devices.php' ? { data: { items: [{ id: 1 }] } } : response([device]))
    await Promise.all([a, b])
    assert.equal(state.permissionDenied.value, true); assert.deepEqual(state.items.value, []); assert.deepEqual(state.deviceTypes.value, [])
    assert.equal(state.loading.value, false); assert.equal(state.typesLoading.value, false)
  })
}

test('No8 options non-auth error is handled, retry works, dispose blocks late options', async () => {
  let calls = 0
  const late = Promise.withResolvers()
  const state = createDeviceState({ api: { get: () => ++calls === 1 ? Promise.reject(new Error()) : calls === 2 ? { data: { items: [{ id: 1 }] } } : late.promise } })
  await state.loadTypes(); assert.ok(state.optionsError.value)
  await state.loadTypes(); assert.equal(state.optionsError.value, ''); assert.equal(state.deviceTypes.value.length, 1)
  const loading = state.loadTypes(); state.dispose(); late.resolve({ data: { items: [{ id: 2 }] } }); await loading
  assert.deepEqual(state.deviceTypes.value, [])
})

test('No8 cancellation, single confirm, double click and unmount never replay DELETE', async () => {
  const confirm = Promise.withResolvers(); let deletes = 0, confirmations = 0
  const state = createDeviceState({ confirm: () => { confirmations++; return confirm.promise }, api: { delete: () => { deletes++; return {} }, get: () => response() } })
  const first = state.remove(device); const second = state.remove(device)
  confirm.resolve(false); await Promise.all([first, second]); assert.equal(confirmations, 1); assert.equal(deletes, 0)
  const late = Promise.withResolvers()
  const other = createDeviceState({ confirm: () => late.promise, api: { delete: () => deletes++ } })
  const pending = other.remove(device); other.dispose(); late.resolve(true); await pending; assert.equal(deletes, 0)
})

test('No8 committed deletion keeps options and reports cleanup pending even if reload fails', async () => {
  let deletes = 0
  const state = createDeviceState({ confirm: () => true, api: { delete: () => { deletes++; return { data: { cleanup: 'pending' } } }, get: endpoint => endpoint === 'device_type_options.php' ? { data: { items: [{ id: 1 }] } } : Promise.reject(new Error()) } })
  await state.loadTypes(); state.items.value = [device]; await state.remove(device)
  assert.equal(deletes, 1); assert.deepEqual(state.items.value, []); assert.equal(state.deviceTypes.value.length, 1)
  assert.match(state.notice.value, /chờ dọn/); assert.match(state.error.value, /Đã xóa/)
})

for (const [name, factory] of [['No8', createDeviceState], ['No11', createHistoryState]]) {
  test(`${name} latest GET wins, drafts do not affect paging, disposal clears data`, async () => {
    const late = Promise.withResolvers(); const calls = []
    const state = factory({ api: { get: (_, query) => { calls.push(query); return calls.length === 1 ? late.promise : response([{ id: 2 }], query.page, 30, query.per_page) } } })
    const old = state.load(); if (name === 'No8') state.draftFilters.q = 'draft'; else state.draftFilters.device_q = 'draft'
    await state.load(2); late.resolve(response([{ id: 1 }])); await old
    assert.equal(state.items.value[0].id, 2); assert.equal(state.page.value, 2); assert.equal(state.paginationOffset.value, 10)
    assert.equal(calls[1][name === 'No8' ? 'q' : 'device_q'], '')
    await state.search(); assert.equal(calls[2].page, 1); assert.equal(calls[2][name === 'No8' ? 'q' : 'device_q'], 'draft')
    state.dispose(); assert.deepEqual(state.items.value, [])
  })
  test(`${name} restores only successful applied filters and size, without rows`, async () => {
    const memory = new Map(), storage = { getItem: key => memory.get(key), setItem: (key, value) => memory.set(key, value) }
    const api = { get: (_, query) => response([device], 1, 1, query.per_page) }
    const state = factory({ api, storage }); const field = name === 'No8' ? 'q' : 'device_q'
    state.draftFilters[field] = 'applied'; await state.search(); state.perPageDraft.value = 20; await state.changePerPage()
    state.draftFilters[field] = 'not applied'
    const restored = factory({ api, storage }); assert.equal(restored.draftFilters[field], 'applied'); assert.equal(restored.perPage.value, 20); assert.deepEqual(restored.items.value, [])
  })
}

for (const [name, factory] of [['No8', createDeviceState], ['No11', createHistoryState]]) {
  test(`${name} shrinking pages recover only once and corrupt storage cannot inject a query`, async () => {
    let calls = 0
    const state = factory({ storage: { getItem: () => '{"per_page":20,"q":{},"device_q":{},"borrower_q":{}}' }, api: { get: (_, query) => {
      calls++; assert.equal(query.extra, undefined)
      return response([], query.page, calls === 1 ? 20 : 10)
    } } })
    assert.equal(state.perPage.value, 10)
    await state.load(9); assert.equal(calls, 2); assert.ok(state.error.value); assert.equal(state.loading.value, false)
  })
}

test('No11 checkbox all -> overdue -> all sends only string 1 when checked', async () => {
  const calls = []; const state = createHistoryState({ api: { get: (_, query) => { calls.push(query); return response() } } })
  await state.search(); state.draftFilters.overdue = '1'; await state.search(); state.draftFilters.overdue = ''; await state.search()
  assert.deepEqual(calls.map(q => q.overdue), [undefined, '1', undefined])
})

test('No11 CSV URL uses applied filters only and encodes UTF-8 values', async () => {
  const state = createHistoryState({ api: { get: (_, query) => response([], 1, 0, query.per_page) } })
  state.draftFilters.device_q = 'Máy & 100%'
  state.draftFilters.borrower_q = 'Người + tên'
  state.draftFilters.overdue = '1'
  await state.search()
  state.draftFilters.device_q = 'draft only'
  const url = new URL(buildHistoryCsvUrl('http://127.0.0.1:8000/app/controller/', state.appliedFilters.value))
  assert.equal(url.pathname, '/app/controller/history_csv.php')
  assert.equal(url.searchParams.get('device_q'), 'Máy & 100%')
  assert.equal(url.searchParams.get('borrower_q'), 'Người + tên')
  assert.equal(url.searchParams.get('overdue'), '1')
})

test('No11 403 clears data, blocks later requests and pending response after unmount', async () => {
  let calls = 0
  const state = createHistoryState({ api: { get: () => { calls++; return Promise.reject(denied()) } } })
  state.items.value = [{ id: 1 }]; await state.load(); await state.load(); assert.equal(calls, 1); assert.deepEqual(state.items.value, []); assert.equal(state.loading.value, false)
  const late = Promise.withResolvers(), other = createHistoryState({ api: { get: () => late.promise } })
  const p = other.load(); other.dispose(); late.resolve(response([{ id: 2 }])); await p; assert.deepEqual(other.items.value, [])
})
