import test from 'node:test'
import assert from 'node:assert/strict'
import { createLoanState, localLoanDate } from '../src/composables/loanState.js'
import { parseLoanHash, resolveGuardedHash } from '../src/utils/navigation.js'
import { ApiError } from '../src/services/api.js'
const options = () => ({ device: { id: 23, device_type: { max_hours: 1 } }, user: { name: 'User' }, classrooms: { items: [{ id: 1 }] } })
const deferred = () => { let resolve, reject; const promise = new Promise((a,b) => { resolve=a; reject=b }); return { promise, resolve, reject } }
function fixture(action = 'borrow', multipleImages = false) {
  let who='3:login', writes=0, reads=0, successes=0, verifies=0
  const api = { get: async () => { reads++; return { data: action === 'borrow' ? options() : { id:23, device:{id:9}, returned_date:null, borrow_note:'' } } },
    post: async () => { writes++; return { code: action === 'borrow' ? 201 : 200, data: { id:23, returned_date:'2026-12-21 20:00:00' }, message:'OK' } } }
  const state=createLoanState({action,id:23,api,multipleImages,verifySession:async()=>{verifies++; return {authenticated:true,role:'user'}},identity:()=>who,onSuccess:()=>successes++})
  function fill() { Object.assign(state.draft,{classroom_id:'1',start_transaction_plan:'2026-01-01T08:00:00',end_transaction_plan:'2026-01-01T09:00:00',note:'',image:new File(['png'],'photo.png',{type:'image/png'})}) }
  return {state,api,fill,setIdentity:(v)=>{who=v},stats:()=>({writes,reads,successes,verifies})}
}
test('No17/18 exact routes and role guard do not confuse IDs',()=>{
  for(const [hash,action] of [['#/user/devices/23/borrow','borrow'],['#/user/loans/23/return','return']]) {
    assert.deepEqual(parseLoanHash(hash),{action,id:23})
    assert.equal(resolveGuardedHash({authenticated:true,role:'user',currentHash:hash}).targetHash,hash)
    assert.equal(resolveGuardedHash({authenticated:true,role:'admin',currentHash:hash}).targetHash,'#/admin')
    assert.equal(resolveGuardedHash({authenticated:false,currentHash:hash}).targetHash,'#/login')
  }
  for(const hash of ['#/user/devices/01/borrow','#/user/devices/0/borrow','#/user/devices/1/return','#/user/loans/1/borrow','#/user/loans/4294967296/return','#/user/devices/1/borrow?q=x','#/user/devices/1/borrow/'])assert.equal(parseLoanHash(hash),null)
})
test('datetime-local is strict UTC+7 without rollover or start>=now rule',()=>{
  assert.equal(localLoanDate('2026-01-01T08:00'),'2026-01-01 08:00:00')
  assert.equal(localLoanDate('2024-02-29T23:59:59'),'2024-02-29 23:59:59')
  assert.equal(localLoanDate('1000-01-01T00:00'),'1000-01-01 00:00:00')
  assert.equal(localLoanDate('9999-12-31T23:59:59'),'9999-12-31 23:59:59')
  for(const date of ['0000-01-01T08:00','0001-01-01T08:00','0999-12-31T23:59:59','10000-01-01T08:00','2026-02-29T08:00','2026-01-32T08:00','2026-01-01T24:00','bad','2026-01-01 08:00:00'])assert.equal(localLoanDate(date),'')
})
test('boundary second, notes and image validation block writes; exact limit succeeds',async()=>{
  const f=fixture();await f.state.load();f.fill()
  f.state.draft.end_transaction_plan='2026-01-01T09:00:01';await f.state.submit();assert.ok(f.state.errors.value.end_transaction_plan)
  f.state.draft.end_transaction_plan='2026-01-01T08:00:00';await f.state.submit();assert.ok(f.state.errors.value.end_transaction_plan)
  f.fill();f.state.draft.note='ệ'.repeat(1001);await f.state.submit();assert.ok(f.state.errors.value.borrow_note)
  for(const image of [null,new File(['gif'],'photo.gif',{type:'image/gif'}),new File([new Uint8Array(5242881)],'photo.png',{type:'image/png'})]) {
    f.fill();f.state.draft.image=image;await f.state.submit();assert.ok(f.state.errors.value.image)
  }
  assert.equal(f.stats().successes,0);f.fill();f.state.draft.note='🛠'.repeat(1000);await f.state.submit();assert.equal(f.stats().successes,1)
})
test('double submit sends one POST and FormData contains only contracted values',async()=>{
  const f=fixture();await f.state.load();f.fill();const gate=deferred();let calls=0
  f.api.post=async(endpoint,form)=>{calls++;assert.equal(endpoint,'borrow.php');assert.equal(form.get('device_id'),'23');assert.equal(form.get('start_transaction_plan'),'2026-01-01 08:00:00');assert.equal(form.has('user_id'),false);await gate.promise;return {code:201,data:{id:1},message:'OK'}}
  const a=f.state.submit(),b=f.state.submit();await new Promise(setImmediate);assert.equal(calls,1);gate.resolve();await Promise.all([a,b]);assert.equal(f.stats().successes,1)
})
for(const [action,code] of [['borrow',200],['return',201],['borrow',undefined],['return','200']])test(`unexpected ${action} success code ${code} requires a read without replay`,async()=>{
  const f=fixture(action);await f.state.load();f.fill();let calls=0
  f.api.post=async()=>{calls++;return{code,data:{id:23,returned_date:'2026-12-21 20:00:00'},message:'OK'}}
  const image=f.state.draft.image
  await f.state.submit();assert.equal(f.stats().successes,0);assert.equal(f.state.needsRead.value,true)
  assert.match(f.state.error.value,/Chưa xác định/);assert.equal(f.state.draft.image,image)
  await f.state.submit();assert.equal(calls,1)
})
test('years below the database range never send a borrow POST',async()=>{
  const f=fixture();await f.state.load()
  for(const field of ['start_transaction_plan','end_transaction_plan']) {
    f.fill();f.state.draft[field]='0999-01-01T08:00';await f.state.submit();assert.ok(f.state.errors.value[field])
  }
  assert.equal(f.stats().writes,0)
})
for(const kind of ['network','response','http'])test(`uncertain ${kind} write is never replayed and requires a read`,async()=>{
  const f=fixture();await f.state.load();f.fill();let calls=0
  f.api.post=async()=>{calls++;throw new ApiError('lost',{kind,status:kind==='http'?500:0})}
  await f.state.submit();assert.equal(f.state.needsRead.value,true);assert.match(f.state.error.value,/Chưa xác định/);assert.ok(f.state.draft.image)
  await f.state.submit();assert.equal(calls,1);assert.equal(f.stats().successes,0)
})
for(const change of ['dispose','logout','identity'])test(`late response after ${change} cannot succeed or restore protected draft`,async()=>{
  const f=fixture();await f.state.load();f.fill();const gate=deferred();f.api.post=()=>gate.promise
  const pending=f.state.submit();await new Promise(setImmediate)
  if(change==='dispose')f.state.dispose();else{f.setIdentity(change==='logout'?'':'4:new');f.state.invalidate()}
  gate.resolve({data:{id:99},message:'OK'});await pending
  assert.equal(f.stats().successes,0);assert.equal(f.state.detail.value,null);assert.equal(f.state.draft.image,null);assert.equal(f.state.draft.note,'')
})
test('403 clears draft/protected details while 422 preserves them',async()=>{
  const f=fixture();await f.state.load();f.fill();f.api.post=async()=>{throw new ApiError('invalid',{status:422,errors:{borrow_note:'bad'}})}
  await f.state.submit();assert.ok(f.state.draft.image);assert.ok(f.state.detail.value);assert.equal(f.state.errors.value.borrow_note,'bad')
  f.api.post=async()=>{throw new ApiError('denied',{status:403})};await f.state.submit();assert.equal(f.state.draft.image,null);assert.equal(f.state.detail.value,null);assert.equal(f.state.needsRead.value,true)
})
test('return uses transaction_id only, never user_id/device_id/returned_date',async()=>{
  const f=fixture('return');await f.state.load();f.fill()
  f.api.post=async(endpoint,form)=>{assert.equal(endpoint,'return.php');assert.deepEqual([...form.keys()],['image','transaction_id','return_note']);return{code:200,data:{id:23,returned_date:'2026-12-21 20:00:00'},message:'OK'}}
  await f.state.submit();assert.equal(f.stats().successes,1)
})

for (const action of ['borrow', 'return']) test(`NC ${action} validates 0/6/type/size, preserves file order, keeps BB single input`,async()=>{
  const f=fixture(action,true);await f.state.load();f.fill()
  const photo=(n)=>new File(['png'],`${n}.png`,{type:'image/png'})
  for(const files of [[],Array.from({length:6},(_,i)=>photo(i)),[new File(['gif'],'a.gif',{type:'image/gif'})],[new File([new Uint8Array(5242881)],'a.png',{type:'image/png'})]]) {
    f.state.draft.images=files;await f.state.submit();assert.ok(f.state.errors.value.images)
  }
  assert.equal(f.stats().writes,0)
  f.state.draft.images=Array.from({length:5},(_,i)=>photo(i))
  f.api.post=async(endpoint,form)=>{assert.equal(form.has('image'),false);assert.deepEqual(form.getAll('images[]').map(f=>f.name),['0.png','1.png','2.png','3.png','4.png']);assert.equal(endpoint,`${action}.php`);return{code:action==='borrow'?201:200,data:{id:23,returned_date:'2026-12-30 20:00:00'},message:'OK'}}
  await f.state.submit();assert.equal(f.stats().successes,1);assert.deepEqual([...f.state.draft.images],[])
})
for (const action of ['borrow', 'return']) test(`NC ${action} 422 retains every File and draft, unknown blocks even explicit reload`,async()=>{
  const f=fixture(action,true);await f.state.load();f.fill()
  f.state.draft.images=[new File(['png'],'one.png',{type:'image/png'}),new File(['png'],'two.png',{type:'image/png'})]
  const files=[...f.state.draft.images];f.api.post=async()=>{throw new ApiError('bad',{status:422,errors:{'images.1':'bad image'}})}
  await f.state.submit();assert.deepEqual([...f.state.draft.images],files);assert.equal(f.state.draft.classroom_id,'1');assert.equal(f.state.uncertain.value,false)
  f.api.post=async()=>{throw new ApiError('lost',{kind:'network'})}
  await f.state.submit();assert.equal(f.state.uncertain.value,true)
  const before=f.stats();await f.state.load();await f.state.submit();assert.deepEqual(f.stats(),before);assert.deepEqual([...f.state.draft.images],files)
  f.state.dispose();assert.deepEqual([...f.state.draft.images],[]);assert.equal(f.state.detail.value,null)
})
for(const action of ['borrow','return']) for(const phase of ['read','write'])test(`NC ${action} late ${phase} cannot restore images or success after user switch`,async()=>{
  const f=fixture(action,true);const gate=deferred()
  if(phase==='write'){await f.state.load();f.fill();f.state.draft.images=[new File(['png'],'one.png',{type:'image/png'})];f.api.post=()=>gate.promise}
  else f.api.get=()=>gate.promise
  const pending=phase==='read'?f.state.load():f.state.submit();await new Promise(setImmediate)
  f.setIdentity('4:new');f.state.invalidate();gate.resolve(phase==='read'?{data:options()}:{code:201,data:{id:4},message:'OK'});await pending
  assert.equal(f.stats().successes,0);assert.equal(f.state.detail.value,null);assert.deepEqual([...f.state.draft.images],[])
})
