import test from 'node:test'
import assert from 'node:assert/strict'
import { ApiError } from '../src/services/api.js'
import { createUserDeviceState, readUserDeviceSearch, userDeviceAction } from '../src/composables/userDeviceState.js'

const item = (id = 1) => ({ id, code: 'MC0001', name: 'Máy', description: '', device_type: { max_hours: 8 }, image: null,
  loan_status: 'free', is_mine: false, current_transaction_id: null })
const payload = (q, total = 23) => ({ data: { items: q.page <= Math.ceil(total / q.per_page) ? [item(q.page)] : [],
  pagination: { page: q.page, per_page: q.per_page, total, total_pages: Math.max(1, Math.ceil(total / q.per_page)) } } })
const deferred = () => { let resolve; const promise = new Promise((r) => { resolve = r }); return { promise, resolve } }
function setup(get = async (_, q) => payload(q)) {
  let who = 'user1:session1'
  let verify = async () => ({ authenticated: true, role: 'user' })
  const calls = [], saved = []
  const state = createUserDeviceState({ api: { get: (_, q) => { calls.push(q); return get(_, q) } },
    verifySession: () => verify(), identity: () => who,
    storage: { getItem: () => null, setItem: (_, text) => saved.push(JSON.parse(text)) } })
  return { state, calls, saved, identity: (v) => { who = v }, verify: (v) => { verify = v } }
}

test('draft filters never leak into page/reload/size; new search resets page', async () => {
  const { state: s, calls, saved } = setup()
  s.draft.q = ' Máy '; s.draft.mine = 1; s.draft.loan_statuses = ['borrowed']
  await s.search(); s.draft.q = 'Unapplied'
  await s.goToPage(2); await s.load(); await s.changePerPage(20)
  assert.deepEqual(calls.map((q) => [q.q, q.mine, q.page, q.per_page]),
    [['Máy',1,1,10],['Máy',1,2,10],['Máy',1,2,10],['Máy',1,1,20]])
  assert.equal(s.draft.q, 'Unapplied')
  assert.deepEqual(Object.keys(saved[0]).sort(), ['q','mine','loan_statuses','page','per_page'].sort())
  assert.ok(!JSON.stringify(saved).includes('current_transaction'))
})
test('stale page and filter responses cannot overwrite newer results', async () => {
  const old = deferred()
  const { state: s } = setup(async (_, q) => q.q === 'old' ? old.promise : payload(q))
  s.draft.q = 'old'; const pending = s.search(); await Promise.resolve(); await Promise.resolve()
  s.draft.q = 'new'; await s.search()
  old.resolve(payload({ page: 1, per_page: 10 }, 99)); await pending
  assert.equal(s.applied.q, 'new'); assert.equal(s.result.value.pagination.total, 23)
})
for (const reason of ['logout','identity','dispose']) test(`pending reads cannot restore rows after ${reason}`, async () => {
  const held = deferred(); const h = setup(() => held.promise)
  const pending = h.state.load(); await Promise.resolve(); await Promise.resolve()
  if (reason === 'dispose') h.state.dispose()
  else { h.identity(reason === 'logout' ? '' : 'user2:session2'); h.state.invalidate() }
  held.resolve(payload({ page:1, per_page:10 })); await pending
  assert.equal(h.state.result.value, null); assert.equal(h.state.loading.value, false)
})
for (const failure of [new ApiError('403',{status:403}),new ApiError('500',{status:500}),new ApiError('offline',{kind:'network'}),new ApiError('invalid',{kind:'response'})]) {
  test(`failure ${failure.status}/${failure.kind} clears count/rows/actions and retry verifies`, async () => {
    let fail = false; let verifications = 0
    const h = setup(async (_,q) => { if(fail) throw failure; return payload(q) })
    h.verify(async () => { verifications++; return { authenticated:true,role:'user' } })
    await h.state.load(); assert.ok(h.state.result.value)
    fail = true; await h.state.load(); assert.equal(h.state.result.value,null)
    assert.ok(h.state.error.value); assert.equal(h.state.denied.value,failure.status===403)
    const before = verifications; fail = false; await h.state.load()
    assert.ok(verifications>before); assert.ok(h.state.result.value)
  })
}
test('older page cannot overwrite new page, size or loading state', async () => {
  const held = deferred()
  const h = setup(async (_,q) => q.page === 2 ? held.promise : payload(q))
  const pending = h.state.goToPage(2); await Promise.resolve(); await Promise.resolve()
  await h.state.changePerPage(20)
  held.resolve(payload({page:2,per_page:10})); await pending
  assert.equal(h.state.applied.page,1); assert.equal(h.state.applied.per_page,20)
  assert.equal(h.state.result.value.pagination.per_page,20); assert.equal(h.state.loading.value,false)
})

test('out-of-range corrects only once, no request loop if DB keeps shrinking', async () => {
  const h = setup(async (_,q) => payload(q, q.page > 2 ? 11 : 0))
  await h.state.goToPage(100)
  assert.equal(h.calls.length,2); assert.equal(h.state.result.value,null); assert.ok(h.state.error.value)
})
test('out-of-range normal recovery retains applied filter and size', async () => {
  const h=setup(async (_,q)=>payload(q,11)); h.state.draft.q='MC'; await h.state.search()
  await h.state.goToPage(100)
  assert.equal(h.state.applied.page,2); assert.equal(h.state.applied.q,'MC'); assert.ok(h.state.result.value)
})
test('invalid result and overlong keyword fail closed without mixing labels', async () => {
  const h=setup(async()=>({data:{items:[item()],pagination:{page:1,per_page:10,total:'23',total_pages:3}}}))
  await h.state.load(); assert.equal(h.state.result.value,null)
  const count=h.calls.length; h.state.draft.q='ế'.repeat(101); await h.state.search()
  assert.equal(h.calls.length,count); assert.ok(h.state.fieldError.value)
})
test('only validated preferences restore; protected data never restored', () => {
  const storage=(value)=>({getItem:()=>JSON.stringify(value)})
  const good={q:'Máy',loan_statuses:['borrowed'],mine:1,page:2,per_page:20}
  assert.deepEqual(readUserDeviceSearch(storage({...good,items:[item()]})),good)
  for(const change of [{page:0},{per_page:100},{mine:'false'},{q:'ế'.repeat(101)},{loan_statuses:[['free']]}]) {
    assert.equal(readUserDeviceSearch(storage({...good,...change})).q,'')
  }
})
test('C03 integration distinguishes device ID, own transaction ID, and unavailable action',()=>{
  assert.deepEqual(userDeviceAction(item(50)),{action:'borrow',device_id:50})
  assert.deepEqual(userDeviceAction({...item(50),loan_status:'borrowed',is_mine:true,current_transaction_id:800}),{action:'return',transaction_id:800})
  assert.equal(userDeviceAction({...item(50),loan_status:'borrowed'}),null)
})
