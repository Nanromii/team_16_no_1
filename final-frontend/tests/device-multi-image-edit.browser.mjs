// T5-B02/#63 real browser + disposable seeded API/DB acceptance.
// Run from repository root. External Playwright only; no app/package dependency added.
// Transport probes are explicitly labelled; validate/update/persistence use the real API.
import assert from 'node:assert/strict'
import { readFile, mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set NO1_PLAYWRIGHT_MODULE to external playwright/index.mjs')
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } }), page = await context.newPage()
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const api = process.env.NO1_BROWSER_API || 'http://127.0.0.1:8000/app/controller/'
const buffer = await readFile(resolve('database/fixtures/device/seed-device-01.png'))
const files = ['first.png', 'second.png', 'third.png', 'new-z.png', 'new-a.png'].map((name, i) => ({ name, mimeType: 'image/png', buffer: Buffer.concat([buffer, Buffer.from(`B02-${i}`)]) }))
const errors = [], writes = []
let checks = 0, id
page.on('pageerror', error => errors.push(error.message))
page.on('request', request => { if (request.method() === 'POST' && request.url().includes('/devices.php')) writes.push(request) })
const check = (ok, label) => { assert.ok(ok, label); checks++; console.log(`PASS: ${label}`) }
const token = async () => (await (await context.request.get(api + 'session.php')).json()).data.csrf_token
const detail = async () => { const response = await context.request.get(api + `devices.php?id=${id}`); assert.equal(response.status(), 200); return (await response.json()).data }
const confirm = () => page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
const dialog = () => page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true })
async function edit() {
  const hash = `#/devices/edit?id=${id}`
  // Same-document goto on an unchanged hash does not remount a terminal/draft view.
  // A fresh edit intentionally discards its draft and loads authoritative GET state.
  if (await page.evaluate(target => location.hash === target, hash)) await page.reload()
  else await page.goto(`${base}/${hash}`)
  await page.locator('#code:visible:enabled').waitFor()
}
async function commit() { await confirm(); await dialog().waitFor(); await page.getByRole('button', { name: 'Cập nhật', exact: true }).click(); await page.locator('.success').waitFor() }
async function screenshot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  // Full-page capture after a field scroll otherwise photographs the sticky header
  // across the form. Keep modal evidence to the viewport instead of its inert background.
  await page.evaluate(() => window.scrollTo(0, 0))
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: !await dialog().isVisible() })
}
async function probe(handler, run) {
  const pattern = '**/app/controller/devices.php*'
  await page.route(pattern, handler)
  try { await run() } finally { await page.unroute(pattern, handler) }
}
try {
  const login = await context.request.post(api + 'login.php', { headers: { 'X-CSRF-Token': await token() }, data: { login: 'admin001', password: 'AdminDemo123' } })
  assert.equal(login.status(), 200)
  // Build the fixture through the real B01 flow; no raw SQL, mocks, or assumed row IDs.
  await page.goto(`${base}/#/devices/create`); await page.locator('#device_type_id:enabled option[value="1"]').waitFor({ state: 'attached' })
  await page.locator('#device_type_id').selectOption('1')
  await page.waitForFunction(() => /^[A-Z0-9]{6}$/.test(document.querySelector('#code')?.value || ''))
  await page.locator('#code').fill('MCZB02'); await page.locator('#name').fill('T5 B02 browser fixture'); await page.locator('#description').fill('B02 original description')
  await page.locator('#image').setInputFiles(files.slice(0, 3)); await confirm()
  await page.getByRole('dialog', { name: 'Xác nhận đăng ký thiết bị', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Đăng ký', exact: true }).click()
  const created = page.getByRole('dialog', { name: 'Đăng ký thiết bị thành công', exact: true }); await created.waitFor()
  id = Number((await created.locator('strong').innerText()).trim()); assert.ok(Number.isSafeInteger(id) && id > 0)
  const original = await detail(); check(original.images.length === 3, 'fixture has three real persisted images')

  await edit()
  check(await page.locator('.image-row').count() === 3 && (await page.locator('.image-label').allInnerTexts()).join(',') === 'Ảnh 1,Ảnh 2,Ảnh 3', 'edit displays all existing images in persisted order')
  check(await page.getByRole('button', { name: /Đưa ảnh.*(lên|xuống)/ }).count() === 0, 'edit offers no manual reorder controls')
  check((await page.locator('#image-count').innerText()).includes('tổng cuối 3 / 10'), 'live count starts with retained images')
  // Native buttons and actual File input, not reactive state injection.
  await page.getByRole('button', { name: 'Xóa ảnh 1', exact: true }).focus(); await page.keyboard.press('Enter')
  await page.getByRole('button', { name: 'Xóa ảnh 3', exact: true }).focus(); await page.keyboard.press('Space')
  check(await page.getByRole('button', { name: 'Bỏ chọn xóa ảnh 1', exact: true }).getAttribute('aria-pressed') === 'true' && await page.getByRole('button', { name: 'Bỏ chọn xóa ảnh 3', exact: true }).getAttribute('aria-pressed') === 'true', 'Enter/Space select individual image deletions with pressed state')
  await page.locator('#new_image').setInputFiles(files.slice(3))
  await page.locator('#name').fill('  B02 edited name  ')
  check((await page.locator('#image-count').innerText()).includes('Giữ 1 ảnh; xóa 2 ảnh; thêm 2 ảnh; tổng cuối 3 / 10'), 'live count combines retained/deleted/new images')
  await page.setViewportSize({ width: 375, height: 812 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px image edit has no horizontal overflow')
  await screenshot('t5-b02-edit-mobile.png')
  const beforeValidate = await detail(), beforeWrites = writes.length
  await confirm(); await dialog().waitFor()
  assert.deepEqual(await detail(), beforeValidate)
  check(writes.length === beforeWrites + 1, 'real validate is one request and is entirely read-only')
  check((await dialog().innerText()).includes('Ảnh 2') && (await dialog().innerText()).includes('new-z.png, new-a.png'), 'confirmation identifies retained image and new file order')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px image confirmation has no horizontal overflow')
  await screenshot('t5-b02-confirm-mobile.png')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#name').inputValue() === 'B02 edited name' && await page.locator('#new_image').evaluate(el => [...el.files].map(f => f.name).join(',')) === 'new-z.png,new-a.png', 'Sửa lại retains normalized text and native Files in selection order')
  check(await page.locator('.image-row button[aria-pressed="true"]').count() === 2 && await page.locator('.new-image-list img').count() === 2, 'Sửa lại retains both delete selections and previews')
  await page.setViewportSize({ width: 1440, height: 1000 })
  await screenshot('t5-b02-edit-desktop.png')
  await confirm(); await dialog().waitFor()
  // Tab stays inside the actual modal, Escape returns to edit without sending.
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).focus(); await page.keyboard.press('Tab')
  check(await dialog().evaluate(el => el.contains(document.activeElement)), 'keyboard Tab remains inside confirmation modal')
  await page.keyboard.press('Escape'); await page.locator('#code:visible').waitFor()
  check(await page.locator('.image-row button[aria-pressed="true"]').count() === 2, 'Escape returns to edit without losing selected deletions')
  await confirm(); await dialog().waitFor()
  const beforeUpdate = writes.length
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).evaluate(el => { el.click(); el.click() })
  await page.locator('.success').waitFor()
  check(writes.length === beforeUpdate + 1 && await page.locator('main.registration').getAttribute('data-step') === 'done', 'double-click commits once and reaches terminal third step')
  const saved = await detail()
  check(saved.name === 'B02 edited name' && saved.images.length === 3 && saved.images[0].id === original.images[1].id && saved.images[0].sort_order === 2, 'mixed update preserves retained image identity/order and saves text')
  check(saved.images[1].sort_order === 4 && saved.images[2].sort_order === 5, 'new images append after original max including deleted highest image')
  check(saved.image.id === original.images[1].id, 'primary thumbnail advances to smallest retained order')
  for (const [index, file] of files.slice(3).entries()) {
    const response = await context.request.get(`${new URL(api).origin}/web/device/${saved.images[index + 1].file_name}`)
    check(response.ok() && (await response.body()).equals(file.buffer), `new image ${index + 1} persists exact File bytes/order`)
  }
  for (const deleted of [original.images[0], original.images[2]]) {
    check((await context.request.get(`${new URL(api).origin}/web/device/${deleted.file_name}`)).status() === 404, 'selected deleted image file is removed')
  }
  // No-op with omitted images/deletions must never mean replace-all.
  await edit(); const noOp = await detail(); await commit(); assert.deepEqual(await detail(), noOp)
  check(true, 'no-op update with no new Files/deletions keeps every image and sort order')
  // Client boundaries: 0 and 11 never issue POST, exact 10 works through real validate.
  await edit()
  for (const image of saved.images) await page.getByRole('button', { name: `Xóa ảnh ${image.sort_order}`, exact: true }).click()
  const beforeInvalid = writes.length; await confirm(); await page.locator('#images-error').waitFor()
  check(writes.length === beforeInvalid && (await page.locator('#images-error').innerText()).includes('ít nhất 1') && await page.locator('#new_image').evaluate(el => el === document.activeElement), 'final zero is blocked locally with accessible focused error')
  await page.getByRole('button', { name: 'Bỏ chọn xóa ảnh 2', exact: true }).click()
  await page.locator('#new_image').setInputFiles(Array.from({ length: 10 }, (_, i) => ({ ...files[3], name: `n${i}.png` })))
  await confirm(); check(writes.length === beforeInvalid && (await page.locator('#images-error').innerText()).includes('tối đa 10'), 'one retained plus ten new is rejected before POST')
  await page.locator('#new_image').setInputFiles(Array.from({ length: 9 }, (_, i) => ({ ...files[3], name: `n${i}.png` })))
  await confirm(); await dialog().waitFor(); assert.deepEqual(await detail(), saved)
  check((await dialog().innerText()).includes('tổng cuối 10 ảnh'), 'exact final ten reaches real read-only validation')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  // Server field error probe: delete IDs must not disappear as an invisible error.
  await probe(async route => route.request().method() === 'POST'
    ? route.fulfill({ status: 422, json: { success: false, code: 422, message: 'Invalid', data: null, errors: { delete_image_ids: 'Ảnh đã thay đổi, hãy chọn lại.' } } }) : route.continue(), async () => {
    await confirm(); await page.locator('#images-error').waitFor()
    check((await page.locator('#images-error').innerText()).includes('Ảnh đã thay đổi') && await page.locator('#new_image').evaluate(el => el.files.length === 9), '422 delete_image_ids is visible and retains native Files')
  })
  // Same-admin CSRF probe gates form, keeps Files/selections and never replays.
  const before403 = writes.length
  await probe(async route => route.request().method() === 'POST'
    ? route.fulfill({ status: 403, json: { success: false, code: 403, message: 'CSRF expired', data: null, errors: {} } }) : route.continue(), async () => {
    await confirm(); await page.getByRole('button', { name: 'Kiểm tra lại phiên', exact: true }).waitFor()
    check(writes.length === before403 + 1 && !await page.locator('#code').isVisible(), 'same-admin 403 gates form without replay')
  })
  await page.getByRole('button', { name: 'Kiểm tra lại phiên', exact: true }).click(); await page.locator('#code:visible').waitFor()
  check(writes.length === before403 + 1 && await page.locator('#new_image').evaluate(el => el.files.length === 9) && await page.locator('.image-row button[aria-pressed="true"]').count() === 2, 'explicit same-admin recheck preserves Files/deletions and sends no write')
  // Unknown update: real commit happens, response is lost, reload is GET-only.
  await edit(); await page.locator('#name').fill('B02 uncertain saved'); await confirm(); await dialog().waitFor()
  const beforeUnknown = writes.length
  await probe(async route => { if (route.request().method() !== 'POST') return route.continue(); await route.fetch(); await route.abort('failed') }, async () => {
    await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
    await page.getByRole('alert').filter({ hasText: /Chưa xác định được kết quả cập nhật/ }).waitFor()
    check(writes.length === beforeUnknown + 1 && await page.locator('.success').count() === 0 && !await page.locator('#code').isVisible(), 'lost real update response never claims success or offers replay')
  })
  await page.getByRole('button', { name: 'Tải lại dữ liệu', exact: true }).click(); await page.locator('#code:visible').waitFor()
  check(writes.length === beforeUnknown + 1 && await page.locator('#name').inputValue() === 'B02 uncertain saved', 'read-only reload reconciles committed state without another POST')
  // Malformed route is rejected before detail/options reads.
  const reads = [], collect = request => { if (/\/(devices|device_type_options)\.php/.test(request.url())) reads.push(request.url()) }
  page.on('request', collect); await page.goto(`${base}/#/devices/edit?id=01`)
  await page.getByText('ID thiết bị không hợp lệ.', { exact: true }).waitFor(); page.off('request', collect)
  check(reads.length === 0 && await page.locator('#code').count() === 0, 'invalid route ID cannot trigger protected data/options reads')
  // Session revoke with a real outstanding draft clears all protected preview state.
  await edit(); await page.getByRole('button', { name: 'Xóa ảnh 2', exact: true }).click(); await page.locator('#new_image').setInputFiles(files.slice(3))
  assert.equal((await context.request.post(api + 'logout.php', { headers: { 'X-CSRF-Token': await token() }, data: {} })).status(), 200)
  const beforeRevoked = writes.length; await confirm()
  await page.waitForFunction(() => !document.querySelector('#code') && !document.querySelector('.new-image-list'))
  check(writes.length === beforeRevoked && await page.locator('.image-row').count() === 0, 'revoked session preflight clears text/File/deletions before any POST')
  check(errors.length === 0, `no browser runtime exceptions: ${errors.join('; ')}`)
  console.log(`Completed ${checks} T5-B02 checks (real disposable API/DB; labelled error/transport probes).`)
} finally {
  try {
    if (id) {
      const session = (await (await context.request.get(api + 'session.php')).json()).data
      if (!session.authenticated || session.role !== 'admin') assert.equal((await context.request.post(api + 'login.php', { headers: { 'X-CSRF-Token': await token() }, data: { login: 'admin001', password: 'AdminDemo123' } })).status(), 200)
      assert.ok([200, 202, 404].includes((await context.request.delete(api + `devices.php?id=${id}`, { headers: { 'X-CSRF-Token': await token() } })).status()))
    }
  } finally { await context.close(); await browser.close() }
}
