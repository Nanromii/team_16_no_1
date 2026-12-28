import test from 'node:test'
import assert from 'node:assert/strict'
import { createAdminOverviewState, formatOverdueDuration } from '../src/composables/adminOverviewState.js'
import { createHistoryState } from '../src/composables/historyState.js'
import { parseHistoryRoute, resolveGuardedHash } from '../src/utils/navigation.js'
import { ApiError } from '../src/services/api.js'

const payload = {
  generated_at: '2026-12-28 10:00:00', timezone: '+07:00',
  summary: { devices_total: 10, devices_available: 9, devices_broken: 1, open_loans: 8, overdue_loans: 7, loans_today: 2 },
  overdue_items: [{ id: 1, device: { code: 'MC0001', name: 'Máy chiếu' }, user: { name: 'Giáo viên' },
    classroom: { name: '101', building: 'A5' }, end_transaction_plan: '2026-12-27 10:00:00', overdue_seconds: 86400 }],
}

test('overview rejects malformed success data without exposing stale KPI and allows explicit retry', async () => {
  const invalid = [undefined, null, {}, { ...payload, summary: null }, { ...payload, summary: [] },
    { ...payload, summary: { ...payload.summary, open_loans: '8' } },
    { ...payload, summary: { ...payload.summary, loans_today: -1 } },
    { ...payload, summary: { ...payload.summary, devices_total: null } },
    { ...payload, generated_at: null }, { ...payload, timezone: 'UTC' },
    { ...payload, overdue_items: null }, { ...payload, overdue_items: {} },
    { ...payload, overdue_items: Array(6).fill(payload.overdue_items[0]) },
    ...[null, {}, { ...payload.overdue_items[0], device: null }, { ...payload.overdue_items[0], user: null },
      { ...payload.overdue_items[0], classroom: null }, { ...payload.overdue_items[0], overdue_seconds: '3600' }]
      .map(item => ({ ...payload, overdue_items: [item] })),
  ]
  for (const malformed of invalid) {
    let calls = 0
    const state = createAdminOverviewState({ api: { get: () => ({ data: ++calls === 2 ? malformed : payload }) } })
    await state.load(); assert.deepEqual(state.data.value, payload)
    await state.load()
    assert.equal(state.data.value, null); assert.ok(state.error.value)
    assert.equal(state.loading.value, false); assert.equal(state.permissionDenied.value, false)
    assert.equal(calls, 2) // No automatic replay or session refresh for a shape error.
    await state.load(); assert.deepEqual(state.data.value, payload); assert.equal(state.error.value, '')
  }
})

test('overview accepts real zero counts and an empty overdue list', async () => {
  const empty = { ...payload, summary: Object.fromEntries(Object.keys(payload.summary).map(key => [key, 0])), overdue_items: [] }
  const state = createAdminOverviewState({ api: { get: () => ({ data: empty }) } })
  await state.load(); assert.deepEqual(state.data.value, empty); assert.equal(state.error.value, '')
})

test('overview loads only on demand, clears stale data during refresh and recovers on retry', async () => {
  let calls = 0
  const pending = Promise.withResolvers()
  const state = createAdminOverviewState({ api: { get: endpoint => {
    assert.equal(endpoint, 'dashboard.php')
    calls++
    if (calls === 1) return { data: payload }
    if (calls === 2) throw new Error('offline')
    return pending.promise
  } } })
  assert.equal(calls, 0); assert.equal(state.data.value, null)
  await state.load(); assert.deepEqual(state.data.value, payload)
  await state.load(); assert.equal(state.data.value, null); assert.ok(state.error.value)
  const retry = state.load(); assert.equal(state.loading.value, true); assert.equal(state.data.value, null)
  pending.resolve({ data: payload }); await retry
  assert.equal(state.error.value, ''); assert.deepEqual(state.data.value, payload)
})

test('overview latest request wins and dispose ignores a late protected response', async () => {
  const old = Promise.withResolvers(), late = Promise.withResolvers()
  let calls = 0
  const state = createAdminOverviewState({ api: { get: () => ++calls === 1 ? old.promise : calls === 2 ? { data: payload } : late.promise } })
  const first = state.load(); await state.load()
  old.resolve({ data: { wrong: true } }); await first
  assert.deepEqual(state.data.value, payload)
  const last = state.load(); state.dispose(); late.resolve({ data: payload }); await last
  assert.equal(state.data.value, null); assert.equal(state.loading.value, false)
  await state.load(); assert.equal(calls, 3)
})

test('overview 403 clears protected data and blocks retry until the shell verifies a new session', async () => {
  let calls = 0
  const state = createAdminOverviewState({ api: { get: () => { calls++; throw new ApiError('Forbidden', { status: 403 }) } } })
  state.data.value = payload
  await state.load(); await state.load()
  assert.equal(calls, 1); assert.equal(state.permissionDenied.value, true); assert.equal(state.data.value, null)
})

test('overdue duration floors hours and days without displaying zero hours or rounding up', () => {
  for (const [seconds, expected] of [[1, 'Dưới 1 giờ'], [3599, 'Dưới 1 giờ'], [3600, '1 giờ'], [86399, '23 giờ'], [86400, '1 ngày'], [90000, '1 ngày 1 giờ'], [172800, '2 ngày']]) {
    assert.equal(formatOverdueDuration(seconds), expected)
  }
})

test('History deep links are exact, preserved for Admin, and guarded for User/guest', () => {
  assert.deepEqual(parseHistoryRoute('#/history'), { matched: true, overdue: null })
  for (const overdue of ['0', '1']) {
    const currentHash = `#/history?overdue=${overdue}`
    assert.deepEqual(parseHistoryRoute(currentHash), { matched: true, overdue })
    for (const [role, expected] of [['admin', currentHash], ['user', '#/user'], [null, '#/login']]) {
      assert.equal(resolveGuardedHash({ authenticated: role !== null, role, currentHash }).targetHash, expected)
    }
  }
  for (const hash of ['#/history?overdue=2', '#/history?overdue[]=1', '#/history?overdue=1&overdue=0', '#/history?overdue=1&x=2', '#/history-more', '#/history?']) {
    assert.equal(parseHistoryRoute(hash).matched, false)
  }
})

test('overview History preset overrides stored restrictive filters and stays applied for paging', async () => {
  const saved = JSON.stringify({ device_q: 'not in overdue', borrower_q: 'other', overdue: '', per_page: 20 })
  const calls = []
  const state = createHistoryState({ routeOverdue: '1', storage: { getItem: () => saved }, api: { get: (_, query) => {
    calls.push(query)
    return { data: { items: [], pagination: { page: query.page, per_page: query.per_page, total: 30, total_pages: 2 } } }
  } } })
  assert.deepEqual({ ...state.draftFilters }, { device_q: '', borrower_q: '', overdue: '1' })
  await state.load(); await state.goToPage(2)
  assert.deepEqual(calls.map(query => [query.device_q, query.borrower_q, query.overdue, query.page]), [['', '', '1', 1], ['', '', '1', 2]])
  const all = createHistoryState({ routeOverdue: '0', storage: { getItem: () => saved }, api: {} })
  assert.equal(all.draftFilters.overdue, '')
})
