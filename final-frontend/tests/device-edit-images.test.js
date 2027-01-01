import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { test } from 'node:test'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { ApiError } from '../src/services/api.js'

// Real SFC script + Vue reactivity; browser suite separately verifies rendered controls.
const source = (await readFile(new URL('../src/views/DeviceEditView.vue', import.meta.url), 'utf8'))
  .match(/<script setup>([\s\S]*?)<\/script>/)[1].replace(/^import .*$/gm, '')
const image = (id, sort_order = id) => ({ id, sort_order, file_name: `old-${id}.png` })
const detail = (images = [image(11, 2), image(12, 5), image(13, 9)]) => ({ id: 42, code: 'MC0042', device_type_id: 1, name: 'Original', description: 'Description', available_flag: 1, loan_status: 'free', image: images[0] ?? null, images })
const envelope = data => ({ code: 200, data })
const photo = (name = 'new.png', type = 'image/png', size = 4) => new File([new Uint8Array(size)], name, { type })
async function settle() { for (let i = 0; i < 20; i++) await Promise.resolve(); await nextTick() }
async function mount({ original = detail(), post, syncSession } = {}) {
  const calls = [], disposed = [], revokes = [], focused = []
  const session = reactive({ authenticated: true, role: 'admin', account: { id: 1, logged_in_at: 'session-1' } })
  const props = reactive({ id: 42 }), window = { location: { hash: '#/devices/edit?id=42' } }
  const api = {
    get: async endpoint => { calls.push(['get', endpoint]); return envelope(endpoint.includes('options') ? { items: [{ id: 1, code: 'MC', name: 'Camera' }] } : original) },
    post: async (_, body) => {
      calls.push(['post', body])
      if (post) return post(body)
      if (body.get('step') === 'validate') return envelope({ valid: true })
      const retained = original.images.filter(i => !body.getAll('delete_image_ids[]').includes(String(i.id)))
      const max = Math.max(0, ...original.images.map(i => i.sort_order))
      const added = body.getAll('images[]').map((_, i) => ({ id: 100 + i, sort_order: max + i + 1, file_name: `added-${i}.png` }))
      const images = [...retained, ...added]
      return envelope({ ...original, name: body.get('name'), description: body.get('description'), image: images[0] ?? null, images })
    },
  }
  let sequence = 0
  const bindings = { computed, nextTick, reactive, ref, watch, onBeforeUnmount: cb => disposed.push(cb), defineProps: () => props, defineEmits: () => () => {}, api, ApiError, authSession: session,
    syncSession: () => syncSession ? syncSession(session) : Promise.resolve(session), resolveBackendOrigin: () => 'http://api.test',
    parseDeviceEditHash: hash => ({ id: Number(new URLSearchParams(hash.split('?')[1]).get('id')) }), window, FormData,
    URL: { createObjectURL: () => `blob:${++sequence}`, revokeObjectURL: value => revokes.push(value) } }
  const state = new Function(...Object.keys(bindings), `${source}\nreturn {form,step,errors,notice,busy,loaded,needsReload,blocked,existingImages,deletedImageIds,newImages,newImagePreviews,finalImageCount,imageError,formElement,load,submit,edit,onNewImageChange,toggleDeleteImage,checkSession}`)(...Object.values(bindings))
  state.formElement.value = { elements: { namedItem: name => ({ focus: () => focused.push(name) }) } }
  await settle()
  return { state, calls, session, props, window, revokes, focused, unmount: () => disposed.forEach(cb => cb()) }
}
const writes = h => h.calls.filter(call => call[0] === 'post').map(call => call[1])

test('B02 no-op is explicit validate/update, unchanged images survive, done is terminal', async () => {
  const h = await mount(), s = h.state
  await s.submit(); assert.equal(s.step.value, 'confirm')
  assert.equal(writes(h)[0].get('step'), 'validate')
  assert.deepEqual(writes(h)[0].getAll('delete_image_ids[]'), [])
  assert.deepEqual(writes(h)[0].getAll('images[]'), [])
  await s.submit(); assert.equal(s.step.value, 'done')
  await s.submit(); assert.equal(writes(h).length, 2)
  h.unmount()
})

test('B02 Sửa lại preserves exact Files, deletion IDs, previews, and normalized text; append uses original max even when deleted', async () => {
  const h = await mount(), s = h.state, files = [photo('z-first.png'), photo('a-second.gif', 'image/gif')]
  s.form.name = ' e\u0301 Name '; s.toggleDeleteImage(13); s.toggleDeleteImage(11)
  s.onNewImageChange({ target: { files } })
  const previews = [...s.newImagePreviews.value]
  await s.submit(); s.edit(); await settle()
  assert.equal(s.form.name, 'é Name'); assert.deepEqual(s.deletedImageIds.value, [13, 11])
  assert.equal(s.newImages.value[0], files[0]); assert.equal(s.newImages.value[1], files[1])
  assert.deepEqual(s.newImagePreviews.value, previews); assert.equal(s.finalImageCount.value, 3)
  await s.submit(); await s.submit(); assert.equal(s.step.value, 'done')
  for (const payload of writes(h)) {
    assert.deepEqual(payload.getAll('delete_image_ids[]'), ['13', '11'])
    assert.deepEqual(payload.getAll('images[]').map(f => f.name), ['z-first.png', 'a-second.gif'])
  }
  assert.deepEqual(h.revokes, previews); h.unmount(); assert.deepEqual(h.revokes, previews)
})

test('B02 ignores unknown deletion controls and rejects injected foreign/duplicate/string IDs without POST', async () => {
  const h = await mount(), s = h.state
  for (const id of [999, '11', -1, null, NaN]) s.toggleDeleteImage(id)
  assert.deepEqual(s.deletedImageIds.value, []); assert.equal(s.finalImageCount.value, 3)
  for (const ids of [[999], [11, 11], ['11']]) {
    s.deletedImageIds.value = ids; await s.submit()
    assert.match(s.errors.value.delete_image_ids, /không hợp lệ/)
    assert.equal(writes(h).length, 0)
  }
  h.unmount()
})

test('B02 total 0/11 rejected, total 1/10 accepted, including an initially imageless legacy device', async () => {
  for (const [deleted, added, allowed] of [[[11, 12, 13], 0, false], [[11, 12], 0, true], [[], 7, true], [[], 8, false]]) {
    const h = await mount(), s = h.state
    for (const id of deleted) s.toggleDeleteImage(id)
    s.onNewImageChange({ target: { files: Array.from({ length: added }, (_, i) => photo(`new-${i}.png`)) } })
    await s.submit(); assert.equal(s.step.value === 'confirm', allowed)
    assert.equal(writes(h).length, allowed ? 1 : 0)
    if (!allowed) { assert.ok(s.errors.value.images); assert.equal(h.focused.at(-1), 'images[]') }
    h.unmount()
  }
  const h = await mount({ original: detail([]) }); await h.state.submit(); assert.equal(writes(h).length, 0)
  h.state.onNewImageChange({ target: { files: [photo()] } }); await h.state.submit(); await h.state.submit()
  assert.equal(h.state.step.value, 'done'); h.unmount()
})

test('B02 invalid per-file extension/type, zero size and >2MiB report selected 1-based index before POST', async () => {
  const h = await mount(), s = h.state
  for (const file of [photo('bad.txt'), photo('bad.png', 'text/plain'), photo('empty.png', 'image/png', 0), photo('huge.gif', 'image/gif', 2097153)]) {
    s.onNewImageChange({ target: { files: [photo('valid.png'), file] } }); await s.submit()
    assert.match(s.errors.value.images, /Ảnh thứ 2/); assert.equal(writes(h).length, 0)
  }
  s.onNewImageChange({ target: { files: [photo('limit.JPG', 'image/jpeg', 2097152)] } }); await s.submit()
  assert.equal(s.step.value, 'confirm'); h.unmount()
})

for (const field of ['images', 'image', 'delete_image_ids']) test(`B02 422 ${field} is visible and focuses file input while preserving selection`, async () => {
  const h = await mount({ post: async () => { throw new ApiError('Invalid', { status: 422, errors: { [field]: 'Fix image selection' } }) } }), s = h.state
  const file = photo(); s.toggleDeleteImage(11); s.onNewImageChange({ target: { files: [file] } })
  await s.submit(); await settle()
  assert.equal(s.imageError.value, 'Fix image selection'); assert.equal(h.focused.at(-1), 'images[]')
  assert.equal(s.newImages.value[0], file); assert.deepEqual(s.deletedImageIds.value, [11]); h.unmount()
})

test('B02 load rejects null/duplicate/unsafe/unordered image metadata or inconsistent primary thumbnail', async () => {
  for (const original of [detail([null]), detail([image(11, 1), image(11, 2)]), detail([image(11, 2), image(12, 2)]), detail([image(11, 5), image(12, 1)]), detail([{ ...image(11), file_name: '../x.png' }]), detail([{ ...image(11), file_name: 'x.php' }]), { ...detail(), image: image(12, 5) }]) {
    const h = await mount({ original }); assert.equal(h.state.loaded.value, false); assert.match(h.state.notice.value, /Không thể tải/); h.unmount()
  }
})

for (const mutation of ['dropped-retained', 'reused-deleted', 'renumbered-retained', 'reused-deleted-max', 'wrong-thumbnail', 'duplicate-id']) test(`B02 malformed update ${mutation} locks all writes until read-only reload`, async () => {
  const original = detail()
  const h = await mount({ original, post: async body => {
    if (body.get('step') === 'validate') return envelope({ valid: true })
    const images = [image(11, 2), image(12, 5), { id: 100, file_name: 'new.png', sort_order: 10 }]
    if (mutation === 'dropped-retained') images[0] = image(999, 2)
    if (mutation === 'reused-deleted') images[2].id = 13
    if (mutation === 'renumbered-retained') images[0].sort_order = 1
    if (mutation === 'reused-deleted-max') images[2].sort_order = 6
    if (mutation === 'duplicate-id') images[2].id = 12
    return envelope({ ...original, images, image: mutation === 'wrong-thumbnail' ? images[1] : images[0] })
  } }), s = h.state
  s.toggleDeleteImage(13); s.onNewImageChange({ target: { files: [photo()] } })
  await s.submit(); await s.submit(); assert.notEqual(s.step.value, 'done'); assert.equal(s.needsReload.value, true)
  assert.match(s.notice.value, /Chưa xác định/); await s.submit(); assert.equal(writes(h).length, 2)
  const before = writes(h).length; await s.load(); assert.equal(writes(h).length, before)
  assert.equal(s.step.value, 'edit'); assert.deepEqual(s.deletedImageIds.value, []); assert.equal(s.newImages.value.length, 0)
  h.unmount()
})

test('B02 same-admin CSRF recheck retains multi-image draft and never replays POST', async () => {
  const h = await mount({ post: async () => { throw new ApiError('CSRF', { status: 403 }) } }), s = h.state, file = photo()
  s.toggleDeleteImage(12); s.onNewImageChange({ target: { files: [file] } })
  await s.submit(); assert.equal(s.blocked.value, true); await s.submit(); assert.equal(writes(h).length, 1)
  await s.checkSession(); assert.equal(writes(h).length, 1); assert.equal(s.newImages.value[0], file); assert.deepEqual(s.deletedImageIds.value, [12]); h.unmount()
})

test('B02 account/session changes erase File, preview and delete selections; delayed response cannot revive', async () => {
  const pending = Promise.withResolvers(), h = await mount({ post: () => pending.promise }), s = h.state
  s.toggleDeleteImage(11); s.onNewImageChange({ target: { files: [photo()] } })
  const request = s.submit(); await settle()
  h.session.account.logged_in_at = 'session-2'; pending.resolve(envelope({ valid: true })); await request
  assert.equal(s.loaded.value, false); assert.equal(s.form.name, ''); assert.deepEqual(s.deletedImageIds.value, []); assert.deepEqual(s.newImages.value, []); assert.deepEqual(h.revokes, ['blob:1'])
  assert.equal(s.step.value, 'edit'); h.unmount()
})

test('B02 busy locks deletion/File changes and duplicate submit; replacement/unmount revoke previews once', async () => {
  const pending = Promise.withResolvers(), h = await mount({ post: () => pending.promise }), s = h.state, file = photo()
  s.onNewImageChange({ target: { files: [photo('first.png')] } }); s.onNewImageChange({ target: { files: [file] } })
  const request = s.submit(); await settle(); s.toggleDeleteImage(11); s.onNewImageChange({ target: { files: [] } }); await s.submit()
  assert.deepEqual(s.deletedImageIds.value, []); assert.equal(s.newImages.value[0], file); assert.equal(writes(h).length, 1)
  h.unmount(); pending.resolve(envelope({ valid: true })); await request
  assert.deepEqual(h.revokes, ['blob:1', 'blob:2']); assert.equal(s.step.value, 'edit')
})
