import test from 'node:test'
import assert from 'node:assert/strict'
import { lockDialogScroll, restoreDialogFocus } from '../src/utils/dialogScrollLock.js'

for (const order of ['parent-first', 'child-first']) {
  test(`nested scroll leases restore original overflow: ${order}`, () => {
    const body = { style: { overflow: 'auto' } }
    const parent = lockDialogScroll(body), child = lockDialogScroll(body)
    const [first, last] = order === 'parent-first' ? [parent, child] : [child, parent]
    first(); first()
    assert.equal(body.style.overflow, 'hidden')
    last(); last()
    assert.equal(body.style.overflow, 'auto')
    const reopen = lockDialogScroll(body)
    reopen()
    assert.equal(body.style.overflow, 'auto')
  })
}
test('focus restoration skips disconnected triggers and closed parent dialogs', async () => {
  let focused = 0
  const trigger = { isConnected: true, closest: () => null, focus: () => focused++ }
  restoreDialogFocus(trigger)
  trigger.isConnected = false
  await Promise.resolve()
  assert.equal(focused, 0)
  trigger.isConnected = true
  trigger.closest = () => ({})
  restoreDialogFocus(trigger)
  await Promise.resolve()
  assert.equal(focused, 0)
  trigger.closest = () => null
  restoreDialogFocus(trigger)
  await Promise.resolve()
  assert.equal(focused, 1)
})
