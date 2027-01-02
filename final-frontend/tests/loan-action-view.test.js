// Compile and mount the real SFC with Vue's custom renderer, no browser/DB dependencies.
import test from 'node:test'
import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { createRequire } from 'node:module'
import { pathToFileURL } from 'node:url'
import { createRenderer, nextTick } from 'vue'
import { compileScript, parse } from '@vue/compiler-sfc'
import api from '../src/services/api.js'
import { loginWithCredentials, logoutCurrentSession } from '../src/services/authSession.js'

const require = createRequire(import.meta.url)
const filename = new URL('../src/views/LoanActionView.vue', import.meta.url)
const { descriptor } = parse(await readFile(filename, 'utf8'), { filename: filename.pathname })
const compiled = compileScript(descriptor, { id: 'loan-action-review-test', inlineTemplate: true })
const source = compiled.content.replace(/from (['"])([^'"]+)\1/g, (_, quote, specifier) => {
  const url = specifier === 'vue' ? pathToFileURL(require.resolve('vue')).href : new URL(specifier, filename).href
  // SFC stubs pass their slots through for LoanActionView preview assertions.
  if (specifier.endsWith('.vue')) return `from 'data:text/javascript,export default {inheritAttrs:false,setup(_props,{slots}){return()=>slots.default?.()||null}}'`
  return `from ${JSON.stringify(url)}`
})
const { default: LoanActionView } = await import(`data:text/javascript;base64,${Buffer.from(source).toString('base64')}`)
// Minimal host surface used by Vue's native v-model directives.
globalThis.Document = class Document {}
globalThis.ShadowRoot = class ShadowRoot {}
function element(type, text = '') {
  return { type, text, props: {}, children: [], parent: null,
    addEventListener() {}, getRootNode() { return this },
    get options() { return this.children.filter(node => node.type === 'option') },
  }
}
const renderer = createRenderer({
  createElement: element,
  createText: text => element('#text', text),
  createComment: text => element('#comment', text),
  setText: (node, text) => { node.text = text },
  setElementText: (node, text) => { node.text = text; node.children = [] },
  patchProp: (node, key, old, value) => { node.props[key] = value },
  insert(node, parent, anchor = null) {
    if (node.parent) node.parent.children.splice(node.parent.children.indexOf(node), 1)
    const index = anchor ? parent.children.indexOf(anchor) : -1
    parent.children.splice(index < 0 ? parent.children.length : index, 0, node); node.parent = parent
  },
  remove(node) { node.parent?.children.splice(node.parent.children.indexOf(node), 1); node.parent = null },
  parentNode: node => node.parent,
  nextSibling: node => node.parent?.children[node.parent.children.indexOf(node) + 1] || null,
})
function find(node, predicate) {
  if (predicate(node)) return node
  for (const child of node.children) { const match = find(child, predicate); if (match) return match }
}
const flush = async () => { await new Promise(setImmediate); await nextTick() }
for (const action of ['borrow', 'return']) for (const modal of [true, false]) {
  test(`${action} modal=${modal}: selection, preview, rules and submitted field agree`, async () => {
    const original = { get: api.get, post: api.post, refreshSession: api.refreshSession }
    const writes = [], successes = [], revoked = []
    const revoke = URL.revokeObjectURL
    URL.revokeObjectURL = url => { revoked.push(url); revoke(url) }
    const account = { id: 3, name: 'User', logged_in_at: '2026-12-30 17:00:00' }
    api.refreshSession = async () => ({ data: { authenticated: true, role: 'user', account } })
    api.get = async () => ({ data: action === 'borrow'
      ? { device: { id: 23, code: 'MC0023', name: 'Device', device_type: { name: 'Type', max_hours: 1 } }, user: { name: 'User' }, classrooms: { items: [{ id: 1, name: 'Room', building: 'A5' }] } }
      : { id: 23, device: { id: 23, code: 'MC0023', name: 'Device' }, classroom: { name: 'Room', building: 'A5' }, returned_date: null, borrow_note: '', borrow_images: [] } })
    api.post = async (endpoint, form) => {
      if (endpoint === 'login.php' || endpoint === 'logout.php') return {}
      writes.push({ endpoint, form })
      return { code: action === 'borrow' ? 201 : 200, data: { id: 23, returned_date: '2026-12-30 17:00:00' }, message: 'OK' }
    }
    const root = element('root')
    const app = renderer.createApp(LoanActionView, { action, id: 23, modal, onComplete: message => successes.push(message) })
    try {
      await loginWithCredentials('fixture', 'fixture')
      app.mount(root); await flush()
      const multiple = modal
      const input = find(root, n => n.props?.id === 'loan-image')
      assert.equal(input.props.multiple, multiple)
      assert.match(find(root, n => n.props?.id === 'loan-image-rule').text, multiple ? /^Từ 1 đến 5 ảnh/ : /^Một ảnh/)
      const photo = n => new File(['png'], `${n}.png`, { type: 'image/png' })
      const files = multiple ? [photo(1), photo(2)] : [photo(1)]
      input.props.onChange({ target: { files } }); await nextTick()
      const preview = find(root, n => n.type === 'figure')
      assert.ok(preview, 'selected File is previewed in both modal and route modes')
      const previewUrl = find(preview, n => n.type === 'img').props.src
      if (action === 'borrow') {
        for (const [id, value] of [['loan-classroom', '1'], ['loan-start_transaction_plan', '2026-01-01T08:00'], ['loan-end_transaction_plan', '2026-01-01T09:00']]) {
          find(root, n => n.props?.id === id).props['onUpdate:modelValue'](value)
        }
      }
      await find(root, n => n.type === 'form').props.onSubmit({ preventDefault() {} }); await flush()
      assert.equal(writes.length, 1, 'selection reaches submit instead of reporting a missing image')
      assert.equal(writes[0].endpoint, `${action}.php`)
      assert.deepEqual(writes[0].form.getAll(multiple ? 'images[]' : 'image').map(file => file.name), files.map(file => file.name))
      assert.equal(writes[0].form.has(multiple ? 'image' : 'images[]'), false)
      assert.deepEqual(successes, ['OK'])
      assert.ok(revoked.includes(previewUrl), 'success releases the selection preview')
    } finally {
      app.unmount(); await logoutCurrentSession()
      Object.assign(api, original); URL.revokeObjectURL = revoke
    }
  })
}
