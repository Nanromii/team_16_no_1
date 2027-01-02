// Real Vue/PHP/DB wiring + explicitly labelled isolated component probes.
// Run through tests/t5_acceptance.ps1 -Phase viewer (private DB/API/files/session).
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { readFile, mkdir } from 'node:fs/promises'
import { pathToFileURL } from 'node:url'
const { chromium } = await import(pathToFileURL(resolve(process.env.NO1_PLAYWRIGHT_MODULE)).href)
const fixture = JSON.parse(process.env.NO1_BORROW_FIXTURE)
assert.match(fixture.tag, /^t5-borrow-[a-f0-9]{16}$/)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } })
const page = await context.newPage()
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const png = await readFile(resolve('database/fixtures/borrow/seed-borrow-01.png'))
const photo = { name: 'viewer.png', mimeType: 'image/png', buffer: png }
const errors = []
page.on('pageerror', error => errors.push(error.message))
let checks = 0, writes = 0
page.on('request', request => { if (request.method() === 'POST') writes++ })
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
const viewer = () => page.locator('dialog.image-viewer[open]')
async function login(login) {
  await page.goto(`${base}/#/login`)
  await page.getByLabel('Người dùng').fill(login)
  await page.getByLabel('Mật khẩu', { exact: true }).fill(login === 'admin001' ? 'AdminDemo123' : 'UserDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.waitForURL(login === 'admin001' ? '**/#/admin' : '**/#/user')
}
async function logout() {
  await page.locator('.account-trigger').click()
  await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).waitFor()
}
async function inspect(trigger, label, close = 'button') {
  const before = writes, url = page.url()
  await trigger.click()
  await viewer().waitFor()
  await page.waitForFunction(() => { const img = document.querySelector('dialog.image-viewer[open] img'); return img?.complete && img.naturalWidth > 0 })
  check(await viewer().locator('img').getAttribute('src') === await trigger.locator('img').getAttribute('src'), `${label}: original resource, not another phase`)
  check(page.url() === url && writes === before, `${label}: opens in place without POST`)
  await page.keyboard.press('Tab')
  check(await viewer().evaluate(el => el.contains(document.activeElement)), `${label}: Tab trapped`)
  await page.keyboard.press('Shift+Tab')
  check(await viewer().evaluate(el => el.contains(document.activeElement)), `${label}: ShiftTab trapped`)
  if (process.env.NO1_SCREENSHOTS && label === 'No18 original') {
    await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
    await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, 'viewer-nested-mobile.png') })
  }
  if (close === 'escape') await page.keyboard.press('Escape')
  else if (close === 'backdrop') await page.mouse.click(2, 2)
  else await viewer().getByRole('button', { name: /^Đóng/ }).click()
  await viewer().waitFor({ state: 'detached' })
  check(await trigger.evaluate(el => el === document.activeElement), `${label}: close restores focus`)
  check(writes === before, `${label}: close sends no POST`)
}
try {
  await login('admin001')
  for (const [hash, selector, label] of [
    ['#/classrooms', '.room-avatar', 'Classrooms'], ['#/devices', '.device-image', 'Admin devices'], ['#/users', '.user-avatar', 'User avatars'],
  ]) {
    await page.goto(`${base}/${hash}`)
    const trigger = page.locator('.image-viewer-trigger').filter({ has: page.locator(selector) }).first()
    await trigger.waitFor()
    const rows = await page.locator('tbody tr').count()
    await inspect(trigger, label)
    check(await page.locator('tbody tr').count() === rows, `${label}: row count unchanged`)
  }
  // Use a real list edit link instead of assuming a route spelling.
  await page.goto(`${base}/#/devices`)
  const edit = page.locator('a[href^="#/devices/edit?id="]').first()
  await edit.waitFor(); await edit.click()
  await inspect(page.locator('.image-row .image-viewer-trigger').first(), 'No10 stored image')
  await page.goto(`${base}/#/devices/create`)
  await page.locator('input[type=file]').setInputFiles([photo, { ...photo, name: 'viewer2.png' }])
  await inspect(page.locator('.image-viewer-trigger').filter({ has: page.locator('img.preview') }).last(), 'No9 second preview')
  await page.goto(`${base}/#/classrooms/create`)
  await page.locator('#avatar').setInputFiles(photo)
  await inspect(page.getByRole('button', { name: 'Xem ảnh lớn: Xem trước avatar phòng học' }), 'No3 preview', 'backdrop')
  await logout()
  await login('user03@example.invalid')
  await inspect(page.locator('.avatar-circle .image-viewer-trigger'), 'Header avatar')
  await page.goto(`${base}/#/user/profile`)
  await inspect(page.locator('.avatar-preview-frame .image-viewer-trigger'), 'No15 avatar')
  await page.goto(`${base}/#/user/devices`)
  await page.locator('#device-keyword').fill(fixture.tag)
  await page.getByRole('search').getByRole('button', { name: 'Tìm kiếm' }).click()
  const row = page.locator(`tr[data-id="${fixture.id}"]`)
  await row.waitFor()
  await inspect(row.locator('.image-viewer-trigger'), 'No16 thumbnail')
  await row.getByRole('button', { name: 'Mượn', exact: true }).click()
  const borrow = page.getByRole('dialog', { name: 'Mượn thiết bị', exact: true })
  await borrow.locator('#loan-classroom:enabled').waitFor()
  await borrow.locator('#loan-note').fill('Viewer preserves draft')
  await borrow.locator('#loan-image').setInputFiles([photo, { ...photo, name: 'phase1-second.png' }])
  await inspect(borrow.locator('.loan-summary .image-viewer-trigger').first(), 'No17 stored device', 'escape')
  await inspect(borrow.locator('figure .image-viewer-trigger').last(), 'No17 second preview')
  check(await borrow.locator('#loan-note').inputValue() === 'Viewer preserves draft' && await borrow.locator('#loan-image').evaluate(el => el.files.length) === 2, 'No17 nested viewer preserves note and two Files')
  check(await page.evaluate(() => document.body.style.overflow) === 'hidden', 'closing child retains parent scroll lock')
  await borrow.locator('#loan-classroom').selectOption('1')
  await borrow.locator('#loan-start_transaction_plan').fill('2026-01-01T08:00')
  await borrow.locator('#loan-end_transaction_plan').fill('2026-01-01T09:00')
  await borrow.getByRole('button', { name: 'Mượn', exact: true }).click()
  await borrow.waitFor({ state: 'detached' })
  await row.getByRole('button', { name: 'Trả', exact: true }).click()
  const returned = page.getByRole('dialog', { name: 'Trả thiết bị', exact: true })
  await returned.locator('#loan-image:enabled').waitFor()
  await page.setViewportSize({ width: 375, height: 812 })
  await inspect(returned.locator('.original-loan .image-viewer-trigger').last(), 'No18 original', 'escape')
  await returned.locator('#loan-image').setInputFiles(photo)
  await inspect(returned.locator('figure .image-viewer-trigger'), 'No18 preview')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px nested modal fits viewport')
  await returned.getByRole('button', { name: 'Trả', exact: true }).click()
  await returned.waitFor({ state: 'detached' })
  await row.getByRole('button', { name: 'Mượn', exact: true }).click()
  await borrow.locator('#loan-classroom:enabled').waitFor()
  await borrow.locator('.loan-summary .image-viewer-trigger').first().click()
  await viewer().waitFor()
  await page.evaluate(() => { window.location.hash = '#/user' })
  await page.locator('dialog').waitFor({ state: 'detached' })
  check(await page.evaluate(() => document.body.style.overflow) === '', 'real route disposes open parent and viewer without stuck scroll')
  await page.locator('.avatar-circle .image-viewer-trigger').click()
  await viewer().waitFor()
  await page.evaluate(async () => { const { logoutCurrentSession } = await import('/src/services/authSession.js'); await logoutCurrentSession() })
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).waitFor()
  check(await page.locator('dialog.image-viewer').count() === 0 && await page.evaluate(() => document.body.style.overflow) === '', 'real server logout purges Header viewer before route change')
  await login('admin001')
  await page.goto(`${base}/#/history`)
  await page.locator('tbody .image-viewer-trigger').first().waitFor()
  // The fixture transaction is the newest row; select it by unique device tag.
  const history = page.locator('tbody tr').filter({ hasText: fixture.tag }).first()
  await history.waitFor()
  await inspect(history.locator('.image-viewer-trigger').nth(0), 'History phase1')
  await inspect(history.locator('.image-viewer-trigger').nth(1), 'History phase2')
  check(await page.evaluate(() => document.body.style.overflow) !== 'hidden', 'normal nested close restores page scrolling')

  // Isolated component probes: actual SFCs + local PNG bytes, synthetic session
  // changes/delay/error explicitly not claimed as PHP authorization enforcement.
  await page.route('**/viewer-probe.png', route => route.fulfill({ contentType: 'image/png', body: png }))
  await page.goto(`${base}/tests/fixtures/image-viewer.html`)
  await page.getByRole('button', { name: 'Xem ảnh lớn: Probe' }).waitFor()
  await page.evaluate(() => window.probe.identity('user', 3))
  await inspect(page.getByRole('button', { name: 'Xem ảnh lớn: Probe' }), 'isolated nested SFC')
  for (const [role, id] of [['user', 4], ['admin', 4], [null, null]]) {
    await page.getByRole('button', { name: 'Xem ảnh lớn: Probe' }).click()
    await viewer().waitFor()
    await page.evaluate(([role,id]) => window.probe.identity(role,id), [role,id])
    await viewer().waitFor({ state: 'detached' })
    check(await page.locator('dialog.image-viewer img').count() === 0, `injected same-route identity ${role}/${id} purges large image`)
  }
  await page.evaluate(() => { window.probe.src.value = '/viewer-broken.png' })
  await page.route('**/viewer-broken.png', route => route.fulfill({ status: 404, body: '' }))
  await page.getByRole('button', { name: 'Xem ảnh lớn: Probe' }).click()
  await viewer().getByRole('alert').waitFor()
  check(await viewer().getByRole('alert').innerText() === 'Không thể tải ảnh', 'injected404 has explicit error, not endless loading')
  await page.keyboard.press('Escape')
  let release
  const gate = new Promise(resolve => { release = resolve })
  await page.route('**/viewer-delayed.png', async route => { await gate; await route.fulfill({ contentType: 'image/png', body: png }) })
  await page.evaluate(() => { window.probe.src.value = '/viewer-delayed.png' })
  await page.getByRole('button', { name: 'Xem ảnh lớn: Probe' }).click()
  await viewer().getByRole('status').waitFor()
  check(await viewer().getByRole('status').innerText() === 'Đang tải ảnh...', 'injected delay exposes loading status')
  release()
  await page.waitForFunction(() => !document.querySelector('dialog.image-viewer [role=status]'))
  await page.evaluate(() => { window.probe.parent.value = false })
  await page.locator('dialog').waitFor({ state: 'detached' })
  check(await page.evaluate(() => document.body.style.overflow) === '', 'parent-first unmount releases both scroll leases')
  await page.evaluate(() => { window.probe.parent.value = true })
  await page.getByRole('button', { name: 'Xem ảnh lớn: Probe' }).click()
  await viewer().waitFor()
  await page.evaluate(() => { window.location.hash = '#/elsewhere' })
  await viewer().waitFor({ state: 'detached' })
  check(await page.getByRole('dialog', { name: 'Probe parent' }).isVisible(), 'hash change closes child without destroying parent draft')
  await page.evaluate(() => {
    document.querySelector('.image-viewer-trigger').click()
    window.probe.src.value = '/viewer-probe.png'
  })
  await page.waitForFunction(() => !document.querySelector('dialog.image-viewer'))
  check(await page.evaluate(() => document.body.style.overflow) === 'hidden', 'src change cancels pending nextTick open without releasing parent lock')
  check(errors.length === 0, `no browser runtime errors: ${errors.join('; ')}`)
} catch (error) {
  console.log(error.stack)
  process.exitCode = 1
} finally { await browser.close() }
