import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { test } from 'node:test'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { ApiError } from '../src/services/api.js'

// Execute each real SFC setup script with Vue reactivity and isolated transport/lifecycle.
// No source-copy form implementation, DOM dependency or package/lockfile change.
const sources = await Promise.all(['DeviceCreateView', 'DeviceEditView'].map(name => readFile(new URL(`../src/views/${name}.vue`, import.meta.url), 'utf8')))
const deferred = () => Promise.withResolvers()
const item = (id = 1) => ({ id, code: 'MC0001', device_type_id: 1, name: 'Camera', description: 'Description', available_flag: 1, loan_status: 'free', image: { file_name: 'old.png' } })
const options = { code: 200, data: { items: [{ id: 1, code: 'MC', name: 'Camera' }, { id: 2, code: 'PC', name: 'Computer' }] } }
async function mount(edit = false, overrides = {}, props = { id: 1 }) {
  const session = reactive({ authenticated: true, role: 'admin', account: { id: 1, logged_in_at: 'now' } })
  const calls = [], disposed = [], mounted = [], revokes = []
  const window = { location: { hash: edit ? '#/devices/edit?id=1' : '#/devices/create' } }
  const api = {
    get: async (endpoint, query) => { calls.push(['get', endpoint, query]); return endpoint.includes('options') ? options : query?.suggest_code ? { code: 200, data: { code: query.device_type_id === '2' ? 'PC0002' : 'MC0002' } } : { code: 200, data: item(props.id) } },
    post: async (endpoint, body, query) => { calls.push(['post', endpoint, body, query]); return body.get('step') === 'validate' ? { code: 200, data: { valid: true } } : { code: edit ? 200 : 201, data: { ...item(props.id || 1), ...Object.fromEntries(body), device_type_id: Number(body.get('device_type_id')), available_flag: Number(body.get('available_flag')) } } },
    ...overrides,
  }
  const bindings = { computed, nextTick, reactive, ref, watch, onMounted: cb => mounted.push(cb), onBeforeUnmount: cb => disposed.push(cb), api, ApiError, authSession: session, syncSession: async () => session, defineProps: () => props, defineEmits: () => () => {}, resolveBackendOrigin: () => 'http://api.test', parseDeviceEditHash: hash => ({ id: Number(new URLSearchParams(hash.split('?')[1]).get('id')) }), window, URL: { createObjectURL: () => 'blob:preview', revokeObjectURL: value => revokes.push(value) }, FormData, ...overrides.bindings }
  const script = sources[edit ? 1 : 0].split('<script setup>')[1].split('</script>')[0].replace(/^import .*$/gm, '')
  const exports = edit ? 'form,step,errors,notice,busy,loaded,needsReload,newImage,newImagePreview,newImageInput,load,submit,edit,onNewImageChange,loadDeviceTypes,optionsError,blocked,checkSession,suggestCode' : 'form,step,errors,requestError,submitting,image,imagePreview,submitValidate,submitCreate,onImageChange,loadDeviceTypes,optionsError,blocked,checkSession,suggestCode'
  const state = new Function(...Object.keys(bindings), `${script}\nreturn {${exports}}`)(...Object.values(bindings))
  for (const cb of mounted) await cb()
  await tick()
  return { state, calls, session, window, revokes, unmount: () => disposed.forEach(cb => cb()) }
}
async function tick() { for (let i = 0; i < 15; i++) await Promise.resolve(); await nextTick() }
const file = () => new File(['image'], 'photo.png', { type: 'image/png' })
function fillCreate(state) { Object.assign(state.form, { code: 'MC00A1', device_type_id: '1', name: ' Name ', description: ' Description ' }); state.onImageChange({ target: { files: [file()] } }) }

test('create validates numeric options, normalizes text, retains File, ends on step three', async () => {
  const { state: s, calls, unmount } = await mount()
  fillCreate(s); await tick(); const selected = s.image.value
  await s.submitValidate(); assert.equal(s.step.value, 2); assert.equal(s.form.name, 'Name')
  s.step.value = 1; assert.equal(s.image.value, selected); await s.submitValidate(); await s.submitCreate()
  assert.equal(s.step.value, 3); const posts = calls.filter(c => c[0] === 'post').length
  await s.submitCreate(); await s.submitValidate(); assert.equal(calls.filter(c => c[0] === 'post').length, posts)
  unmount()
})
test('edit sends id on validate/update, keeps File and normalizes draft on Sửa lại', async () => {
  const { state: s, calls, unmount, revokes } = await mount(true)
  s.form.name = ' New name '; s.onNewImageChange({ target: { files: [file()] } }); const selected = s.newImage.value
  await s.submit(); assert.equal(s.step.value, 'confirm'); s.edit(); assert.equal(s.newImage.value, selected); assert.equal(s.form.name, 'New name')
  await s.submit(); await s.submit(); assert.equal(s.step.value, 'done')
  assert.ok(calls.filter(c => c[0] === 'post').every(c => c[3].id === 1)); assert.deepEqual(revokes, ['blob:preview']); unmount()
})
for (const edit of [false, true]) {
  test(`${edit ? 'edit' : 'create'} options failure is visible and retry preserves draft/File`, async () => {
    let fail = true
    const { state: s, unmount } = await mount(edit, { get: async (endpoint) => { if (endpoint.includes('options')) { if (fail) throw new ApiError('offline', { kind: 'network' }); return options } return { code: 200, data: item() } } })
    assert.match(s.optionsError.value, /Không thể tải/)
    s.form.name = 'Retained'; const selected = file(); (edit ? s.onNewImageChange : s.onImageChange)({ target: { files: [selected] } })
    fail = false; await s.loadDeviceTypes(); assert.equal(s.optionsError.value, ''); assert.equal(s.form.name, 'Retained'); assert.equal((edit ? s.newImage : s.image).value, selected); unmount()
  })
  test(`${edit ? 'edit' : 'create'} 422 image errors return to input with selected File`, async () => {
    const { state: s, unmount } = await mount(edit, { post: async () => { throw new ApiError('Invalid', { status: 422, errors: { image: 'Bad image' } }) } })
    if (edit) s.onNewImageChange({ target: { files: [file()] } }); else { fillCreate(s); await tick() }
    await (edit ? s.submit() : s.submitValidate()); assert.equal((edit ? s.errors.value : s.errors).image, 'Bad image'); assert.ok((edit ? s.newImage : s.image).value); unmount()
  })
  test(`${edit ? 'edit' : 'create'} 403 verifies shared session, clears draft/File on changed identity, never replays write`, async () => {
    let state, posts = 0, refreshes = 0
    const { state: s, session, unmount } = await mount(edit, { post: async () => { posts++; throw new ApiError('Forbidden', { status: 403 }) }, bindings: { syncSession: async () => { refreshes++; if (posts) state.authenticated = false } } })
    state = session
    if (edit) s.onNewImageChange({ target: { files: [file()] } }); else { fillCreate(s); await tick() }
    await (edit ? s.submit() : s.submitValidate()); assert.equal(posts, 1); assert.ok(refreshes >= 2); assert.equal(s.form.name, ''); assert.equal((edit ? s.newImage : s.image).value, null); unmount()
  })
  test(`${edit ? 'edit' : 'create'} delayed validation cannot revive data after unmount`, async () => {
    const pending = deferred()
    const { state: s, unmount } = await mount(edit, { post: () => pending.promise })
    if (!edit) { fillCreate(s); await tick() }
    const submit = edit ? s.submit() : s.submitValidate(); await tick(); unmount(); pending.resolve({ code: 200, data: { valid: true } }); await submit
    assert.equal(s.form.name, ''); assert.equal(s.step.value, edit ? 'edit' : 1)
  })
}
test('suggestion read never overwrites a manually typed code while pending', async () => {
  const pending = deferred()
  const { state: s, unmount } = await mount(false, { get: (endpoint) => endpoint.includes('options') ? Promise.resolve(options) : pending.promise })
  s.form.device_type_id = '1'; await tick(); s.form.code = 'MCAB12'
  pending.resolve({ code: 200, data: { code: 'MC0002' } }); await tick(); assert.equal(s.form.code, 'MCAB12'); unmount()
})
for (const edit of [false, true]) {
  test(`${edit ? 'edit' : 'create'} double submit sends one request and uncertain commit cannot be retried`, async () => {
    const pending = deferred(); let posts = 0
    const { state: s, unmount } = await mount(edit, { post: async () => { posts++; return pending.promise } })
    if (!edit) { fillCreate(s); await tick() }
    const first = edit ? s.submit() : s.submitValidate(); await tick()
    await (edit ? s.submit() : s.submitValidate()); assert.equal(posts, 1)
    pending.resolve({ code: 200, data: { valid: true } }); await first
    await (edit ? s.submit() : s.submitCreate()); assert.notEqual(s.step.value, edit ? 'done' : 3)
    await (edit ? s.submit() : s.submitCreate()); assert.equal(posts, 2); unmount()
  })
  test(`${edit ? 'edit' : 'create'} same-admin 403 requires explicit recheck and preserves File`, async () => {
    let posts = 0
    const { state: s, unmount } = await mount(edit, { post: async () => { posts++; throw new ApiError('CSRF expired', { status: 403 }) } })
    if (edit) s.onNewImageChange({ target: { files: [file()] } }); else { fillCreate(s); await tick() }
    const selected = (edit ? s.newImage : s.image).value
    await (edit ? s.submit() : s.submitValidate()); assert.equal(s.blocked.value, true); assert.equal(posts, 1)
    await (edit ? s.submit() : s.submitValidate()); assert.equal(posts, 1)
    await s.checkSession(); assert.equal(s.blocked.value, false); assert.equal((edit ? s.newImage : s.image).value, selected); unmount()
  })
  test(`${edit ? 'edit' : 'create'} changed route discards delayed validation result`, async () => {
    const pending = deferred()
    const { state: s, window, unmount } = await mount(edit, { post: () => pending.promise })
    if (!edit) { fillCreate(s); await tick() }
    const first = edit ? s.submit() : s.submitValidate(); await tick(); window.location.hash = edit ? '#/devices/edit?id=2' : '#/admin'
    pending.resolve({ code: 200, data: { valid: true } }); await first; assert.equal(s.step.value, edit ? 'edit' : 1); unmount()
  })
}
test('edit type change uses API suggestion and accepts an alphanumeric suffix', async () => {
  const { state: s, calls, unmount } = await mount(true)
  s.form.device_type_id = '2'; await s.suggestCode(); assert.equal(s.form.code, 'PC0002')
  s.form.code = 'PCAB12'; await s.submit(); assert.equal(s.step.value, 'confirm'); assert.equal(calls.filter(c => c[0] === 'post')[0][2].get('code'), 'PCAB12'); unmount()
})
test('clearing edit type while suggestion is pending releases the submit loading guard', async () => {
  const pending = deferred()
  const { state: s, unmount } = await mount(true, { get: (endpoint, query) => endpoint.includes('options') ? Promise.resolve(options) : query?.suggest_code ? pending.promise : Promise.resolve({ code: 200, data: item() }) })
  s.form.device_type_id = '2'; const first = s.suggestCode(); s.form.device_type_id = ''; await s.suggestCode()
  pending.resolve({ code: 200, data: { code: 'PC0002' } }); await first
  s.form.device_type_id = '1'; await s.submit(); assert.equal(s.step.value, 'confirm'); assert.equal(s.form.code, 'MC0001'); unmount()
})
test('edit counts NFC-normalized Unicode and leaves device code strictly unmodified', async () => {
  const { state: s, unmount } = await mount(true)
  s.form.name = 'e\u0301'.repeat(100); s.form.description = 'e\u0301'.repeat(1000)
  await s.submit(); assert.equal(s.step.value, 'confirm'); assert.equal(s.form.name, 'é'.repeat(100)); s.edit(); s.form.code = ' MC001'; await s.submit(); assert.ok(s.errors.value.code); unmount()
})
test('create does not trim or uppercase a code to make it valid', async () => {
  const { state: s, unmount } = await mount()
  fillCreate(s); await tick(); s.form.code = ' MC0001 '; await s.submitValidate(); assert.ok(s.errors.code); s.form.code = 'mc0001'; await s.submitValidate(); assert.ok(s.errors.code); unmount()
})
test('invalid edit id does not read device/options', async () => {
  const { state: s, calls, unmount } = await mount(true, {}, { id: null }); assert.equal(calls.length, 0); assert.equal(s.loaded.value, false); unmount()
})
test('edit requires description and validates image size/type locally', async () => {
  const { state: s, calls, unmount } = await mount(true)
  s.form.description = ''; s.onNewImageChange({ target: { files: [new File(['bad'], 'bad.txt', { type: 'text/plain' })] } }); await s.submit()
  assert.ok(s.errors.value.description); assert.ok(s.errors.value.image); assert.equal(calls.filter(c => c[0] === 'post').length, 0); unmount()
})
