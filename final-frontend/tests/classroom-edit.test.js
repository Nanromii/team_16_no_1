import test from 'node:test'
import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { ref, reactive, computed } from 'vue'
import { ApiError } from '../src/services/api.js'

// Execute the actual script-setup logic, not a copied state machine. Watchers are
// explicit no-ops here; browser acceptance covers mount/route/template wiring.
const source = (await readFile(new URL('../src/views/ClassroomEditView.vue', import.meta.url), 'utf8'))
  .match(/<script setup>([\s\S]*?)<\/script>/)[1].replace(/^import .*$/gm, '')
const room = { id: 42, name: 'Room', building: 'T4', description: 'Description', avatar: 'seed-classroom-01.png' }
const envelope = (data, code = 200) => ({ success: true, code, message: 'OK', data, errors: {} })
function harness(api) {
  const factory = new Function('ref', 'reactive', 'computed', 'watch', 'onBeforeUnmount', 'defineProps', 'api', 'ApiError', 'authSession',
    `${source}\nreturn { loadClassroom, submitValidate, submitUpdate, reconcileUpdate, form, avatar, step, submitting, uncertainWrite, requestError, successOpen, loadedClassroom };`)
  return factory(ref, reactive, computed, () => {}, () => {}, () => ({ classroomId: 42, invalidRouteMessage: '' }), api, ApiError, {})
}
async function loaded(api = {}) {
  const state = harness({ get: async () => envelope({ ...room }), ...api })
  await state.loadClassroom()
  return state
}

test('classroom edit validates exact 200 + valid=true response before confirmation', async () => {
  for (const response of [envelope({ valid: false }), envelope({ valid: true }, 201), envelope(null)]) {
    const state = await loaded({ post: async () => response })
    await state.submitValidate()
    assert.equal(state.step.value, 1)
    assert.match(state.requestError.value, /không đúng hợp đồng/)
  }
  const state = await loaded({ post: async () => envelope({ valid: true }) })
  await state.submitValidate()
  assert.equal(state.step.value, 2)
})

test('classroom edit rejects wrong-room/missing-field/wrong-code GET responses', async () => {
  for (const response of [envelope({ ...room, id: 43 }), envelope({ id: 42 }), envelope(room, 201)]) {
    const state = await loaded({ get: async () => response })
    assert.equal(state.loadedClassroom.value, null)
  }
})

test('classroom update uncertainty blocks every POST until a valid GET reconciles', async () => {
  for (const failure of [new ApiError('lost', { kind: 'network' }), new ApiError('bad json', { status: 200, kind: 'response' }), new ApiError('server', { status: 500 })]) {
    let posts = 0, getFails = false
    const state = await loaded({
      get: async () => { if (getFails) throw new ApiError('offline', { kind: 'network' }); return envelope({ ...room }) },
      post: async () => { posts++; if (posts === 1) return envelope({ valid: true }); throw failure },
    })
    await state.submitValidate()
    await state.submitUpdate()
    assert.equal(state.uncertainWrite.value, true)
    assert.equal(state.successOpen.value, false)
    await state.submitUpdate()
    await state.submitValidate()
    assert.equal(posts, 2, 'manual/double retry cannot send POST')
    getFails = true
    await state.reconcileUpdate()
    assert.equal(state.uncertainWrite.value, true)
    await state.submitUpdate()
    assert.equal(posts, 2, 'failed GET cannot unlock POST')
    getFails = false
    state.form.name = 'Draft must be discarded'
    await state.reconcileUpdate()
    assert.equal(state.uncertainWrite.value, false)
    assert.equal(state.step.value, 1)
    assert.equal(state.form.name, room.name)
    assert.equal(state.successOpen.value, false, 'GET does not claim prior write success')
  }
})

test('classroom update success must be exact 200 with complete matching room', async () => {
  for (const response of [envelope(room, 201), envelope({ ...room, id: 43 }), envelope({ id: 42 }), envelope(null)]) {
    let calls = 0
    const state = await loaded({ post: async () => ++calls === 1 ? envelope({ valid: true }) : response })
    await state.submitValidate()
    await state.submitUpdate()
    assert.equal(state.uncertainWrite.value, true)
    assert.equal(state.successOpen.value, false)
    await state.submitUpdate()
    assert.equal(calls, 2)
  }
  let calls = 0
  const state = await loaded({ post: async () => ++calls === 1 ? envelope({ valid: true }) : envelope({ ...room }) })
  await state.submitValidate()
  await state.submitUpdate()
  assert.equal(state.step.value, 3)
  assert.equal(state.successOpen.value, true)
})

test('classroom malformed reconciliation keeps uncertain write locked', async () => {
  let gets = 0, posts = 0
  const state = await loaded({
    get: async () => envelope(++gets === 1 ? room : { ...room, id: 43 }),
    post: async () => { if (++posts === 1) return envelope({ valid: true }); throw new ApiError('lost', { kind: 'network' }) },
  })
  await state.submitValidate()
  await state.submitUpdate()
  await state.reconcileUpdate()
  assert.equal(state.uncertainWrite.value, true)
  await state.submitUpdate()
  assert.equal(posts, 2)
})
