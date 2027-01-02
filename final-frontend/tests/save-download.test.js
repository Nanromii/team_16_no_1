import test from 'node:test'
import assert from 'node:assert/strict'
import { saveDownload } from '../src/services/saveDownload.js'

for (const fails of [false, true]) test(`CSV browser URL cleanup after click (failure=${fails})`, t => {
  const calls = [], callbacks = []
  const link = { remove: () => calls.push('remove'), click: () => { calls.push('click'); if (fails) throw new Error('click failed') } }
  t.mock.method(URL, 'createObjectURL', () => 'blob:fixture')
  t.mock.method(URL, 'revokeObjectURL', url => calls.push(url))
  t.mock.method(globalThis, 'setTimeout', callback => { callbacks.push(callback) })
  const original = globalThis.document
  globalThis.document = { createElement: () => link, body: { appendChild: () => calls.push('append') } }
  try {
    const action = () => saveDownload({ blob: new Blob(['csv']), filename: 'file.csv' })
    if (fails) assert.throws(action, /click failed/); else action()
    assert.equal(link.download, 'file.csv'); assert.equal(link.href, 'blob:fixture')
    assert.deepEqual(calls, ['append', 'click', 'remove'])
    callbacks[0](); assert.equal(calls.at(-1), 'blob:fixture')
  } finally { if (original === undefined) delete globalThis.document; else globalThis.document = original }
})
