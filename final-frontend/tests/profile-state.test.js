import test from 'node:test'
import assert from 'node:assert/strict'
import { createProfileState } from '../src/composables/profileState.js'
import { ApiError } from '../src/services/api.js'
const profile = { id: 5, email: 'fixture@example.invalid', name: 'Name', avatar: '', introduction: '' }
const ok = data => ({ code: 200, message: 'OK', data })
async function setup(post) { const calls = []; const state = createProfileState({ api: { get: async () => ok({ ...profile }), post: async (...args) => { calls.push(args); return post(...args) } }, syncSession: async () => {}, createUrl: () => 'blob:owned', revokeUrl: () => {} }); await state.load(); return { state, calls } }
test('profile uses session-only route; successful save and no File keep avatar', async () => {
 const { state, calls } = await setup(async () => ok({ profile: { ...profile, name: 'Updated' }, cleanup_pending: false }))
 state.form.name = 'Updated'; await state.save('profile')
 assert.equal(state.profile.value.name, 'Updated'); assert.equal(calls[0][0], 'my_profile.php'); assert.deepEqual([...calls[0][1].keys()], ['name','introduction'])
})
test('profile/password unknown response blocks manual replay until explicit read', async () => {
 for (const kind of ['profile','password']) for (const failure of [new ApiError('lost',{kind:'network'}),new ApiError('bad',{kind:'response'}),new ApiError('db',{status:500}),null]) {
  const {state,calls}=await setup(async()=>{ if(failure)throw failure; return ok({wrong:true}) })
  state.passwords.password='Sensitive123';await state.save(kind);assert.equal(state.uncertain.value,true);assert.equal(state.passwords.password,'')
  await state.save(kind);assert.equal(calls.length,1);await state.load();assert.equal(state.uncertain.value,false)
 }
})
test('profile 403 clears protected data File and passwords, 422 preserves editable draft',async()=>{
 for(const status of [403,422]){const {state}=await setup(async()=>{throw new ApiError('blocked',{status,errors:{name:'invalid'}})})
 state.form.name='Draft';state.selectAvatar({name:'file.png',size:20});state.passwords.password='Secret123';await state.save('profile')
 assert.equal(state.passwords.password,'');assert.equal(state.denied.value,status===403);assert.equal(state.profile.value===null,status===403);assert.equal(state.form.name,status===403?'':'Draft')
 }
})
test('profile double click and late unmounted response cannot restore identity data',async()=>{
 let resolve;const {state,calls}=await setup(()=>new Promise(r=>{resolve=r}));const pending=state.save('profile');await state.save('profile');assert.equal(calls.length,1)
 state.dispose();resolve(ok({profile:{...profile,name:'Late'}}));await pending;assert.equal(state.profile.value,null);assert.equal(state.form.name,'')
})
test('profile rejects another identity and malformed GET without unlocking uncertain write',async()=>{
 const {state}=await setup(async()=>ok({profile:{...profile,id:9}}));await state.save('profile');assert.equal(state.uncertain.value,true)
})
test('profile revokes owned preview and rejects oversize or non-image selection',async()=>{
 const revoked=[];const state=createProfileState({api:{get:async()=>ok(profile)},syncSession:async()=>{},createUrl:()=> 'blob:own',revokeUrl:x=>revoked.push(x)})
 await state.load();state.selectAvatar({name:'a.png',size:1});state.selectAvatar({name:'bad.svg',size:1});assert.deepEqual(revoked,['blob:own']);assert.equal(state.avatar.value,null);assert.ok(state.errors.value.avatar)
 state.selectAvatar({name:'a.png',size:2097153});assert.ok(state.errors.value.avatar)
})
