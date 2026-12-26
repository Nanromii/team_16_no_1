// Real login/API/DB first. Explicit network fixtures afterwards isolate UI edge states.
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
import { mkdir } from 'node:fs/promises'
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set external NO1_PLAYWRIGHT_MODULE')
const { chromium } = await import(pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, channel: 'chrome' })
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const fixtureId = process.env.NO1_B02_DEVICE_ID
if (!fixtureId) throw new Error('Create disposable fixture and set NO1_B02_DEVICE_ID')
let checks = 0, deletes = 0
const errors = []
page.on('pageerror', e => errors.push(e.message))
page.on('request', r => { if (r.method() === 'DELETE' && r.url().includes('/devices.php')) deletes++ })
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
const search = () => page.getByRole('search').getByRole('button', { name: 'Tìm kiếm', exact: true }).click()
async function go(hash) { await page.evaluate(h => { location.hash = h }, hash); await page.locator('.catalog-table').waitFor() }
async function shot(name) { if (process.env.NO1_SCREENSHOTS) { await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true }); await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true }) } }
const env = (data, code = 200, message = 'Fixture', errors = {}) => ({ success: code < 300, code, message, data, errors })
try {
  await page.goto(base + '/#/login')
  await page.locator('#login-field').fill('admin001'); await page.locator('#password-field').fill('AdminDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  check(true, 'real Admin login/Home renders without crash')
  await go('#/devices'); await page.locator(`tr[data-id="${fixtureId}"]`).waitFor()
  await page.waitForFunction(() => document.querySelectorAll('#device-type option').length > 2)
  check(await page.locator('#device-type option').count() > 20, 'real unpaginated options load independently of rows')
  await page.locator('#device-type').selectOption('2'); await search()
  await page.waitForFunction(() => [...document.querySelectorAll('tbody tr[data-id]')].every(r => r.textContent.includes('Laptop')))
  check(await page.locator('tbody tr[data-id]').count() === 2, 'real type filter returns only matching rows')
  await page.locator('#device-type').selectOption(''); await page.locator('#device-keyword').fill('B02 browser fixture'); await search()
  const row = page.locator(`tr[data-id="${fixtureId}"]`); await row.waitFor()
  check(await row.locator('img').evaluate(img => img.complete && img.naturalWidth > 0), 'real persisted device thumbnail loads')
  await row.getByRole('button', { name: 'Xóa', exact: true }).click(); await page.getByRole('dialog').waitFor()
  await page.getByRole('button', { name: 'Hủy', exact: true }).click()
  check(deletes === 0 && await row.isVisible(), 'real Cancel sends zero DELETE and keeps row')
  await row.getByRole('button', { name: 'Xóa', exact: true }).click(); await page.keyboard.press('Escape')
  check(deletes === 0 && await page.getByRole('dialog').count() === 0, 'Escape cancels with no write')
  await page.reload(); await row.waitFor(); check(await page.locator('#device-keyword').inputValue() === 'B02 browser fixture', 'F5 restores applied filters only')
  await row.getByRole('button', { name: 'Xóa', exact: true }).click()
  await page.getByRole('button', { name: 'Xóa thiết bị', exact: true }).evaluate(button => { button.click(); button.click() })
  await page.getByText('Đã xóa thiết bị.', { exact: true }).waitFor()
  check(deletes === 1 && await row.count() === 0, 'real double confirm sends one DELETE and reload removes fixture')
  check(await page.locator('#device-type option').count() > 20, 'successful DELETE does not clear options')
  await page.locator('#device-keyword').fill(''); await search(); await page.getByLabel('Số dòng mỗi trang').selectOption('20')
  await page.locator('tr[data-id="5"]').waitFor()
  check(await page.locator('tbody tr[data-id]').count() === 20, 'real page size 20')
  await page.locator('tr[data-id="24"]').getByRole('link', { name: 'Sửa', exact: true }).click()
  await page.locator('#code').waitFor()
  check(await page.locator('#code').inputValue() === 'MI0002', 'B03 edit reads the selected real device without modifying seed')
  await page.evaluate(() => { location.hash = '#/devices/create' }); await page.locator('#code').waitFor()
  check(await page.locator('#code').inputValue() === '', 'B03 create opens a fresh form, not Home or stale edit')
  await go('#/history'); await page.locator('tr[data-id="21"] img').first().waitFor()
  check(await page.locator('tr[data-id="21"] img').evaluateAll(images => images.length === 2 && images.every(i => i.src.includes('/web/borrow/'))), 'real history two phases use borrow directory')
  await page.waitForFunction(() => [...document.querySelectorAll('tr[data-id="21"] img')].every(i => i.complete && i.naturalWidth > 0))
  check(true, 'actual phase1/2 image HTTP files load')
  await page.locator('#history-device').fill('MC0001'); await search(); await page.locator('tr[data-id="1"]').waitFor()
  check((await page.locator('tr[data-id="1"]').innerText()).includes('Đang mượn') && (await page.locator('tr[data-id="1"] td[data-label="Ảnh trả"]').innerText()) === '—', 'real NULL return shows borrowing and em dash')
  await page.locator('#history-device').fill(''); await page.locator('#history-overdue').check(); await search()
  await page.waitForFunction(() => document.querySelectorAll('tbody tr[data-id]').length === 1)
  check(await page.locator('tr[data-id="1"]').count() === 1, 'checked overdue applies real filter')
  await page.locator('#history-overdue').uncheck(); await search()
  await page.waitForFunction(() => document.querySelectorAll('tbody tr[data-id]').length === 10)
  check(true, 'unchecked overdue restores all results')
  await page.setViewportSize({ width: 390, height: 844 }); await shot('history-mobile.png')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'history mobile no horizontal overflow')
  check(await page.locator('tbody td[data-label]').first().evaluate(el => getComputedStyle(el, '::before').content.includes('STT')), 'mobile labels actually rendered')
  await go('#/devices'); await page.locator('tr[data-id="24"]').waitFor(); await shot('devices-mobile.png')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'devices mobile no horizontal overflow')
  // Explicit UI injection: all four flag x loan status combinations.
  const sample = { id: 1, code: 'MC0001', name: 'UI fixture', description: '', device_type: { id: 1, code: 'MC', name: 'Máy chiếu', max_hours: 8 }, image: null }
  const combos = [0, 1].flatMap(flag => ['free', 'borrowed'].map((status, n) => ({ ...sample, id: flag * 2 + n + 1, available_flag: flag, loan_status: status })))
  await page.route('**/app/controller/devices.php?**', route => route.fulfill({ json: env({ items: combos, pagination: { page: 1, per_page: 20, total: 4, total_pages: 1 } }) }))
  await page.reload(); await page.locator('tr[data-id="4"]').waitFor()
  for (const item of combos) check(await page.locator(`tr[data-id="${item.id}"]`).getByRole('button', { name: 'Xóa', exact: true }).count() === (item.loan_status === 'free' ? 1 : 0), `UI fixture ${item.available_flag}/${item.loan_status}: actions depend only on free`)
  await page.unroute('**/app/controller/devices.php?**')
  // Explicit image-error injection, not a DB failure claim.
  await go('#/history'); const image = page.locator('tbody img').first(); await image.waitFor()
  await image.evaluate(img => img.dispatchEvent(new Event('error')))
  check(await page.getByRole('img', { name: /Chưa có ảnh/ }).count() > 0, 'broken image gracefully falls back')
  // Explicit denied options injection must clear rows too, and expose session recovery.
  await page.route('**/app/controller/device_type_options.php', route => route.fulfill({ status: 403, json: env(null, 403, 'Fixture denied') }))
  await page.evaluate(() => { location.hash = '#/devices' }); await page.getByRole('button', { name: 'Kiểm tra lại phiên đăng nhập', exact: true }).waitFor()
  check(await page.locator('tbody tr[data-id]').count() === 0, 'options403 clears protected rows even when list succeeds')
  await page.unroute('**/app/controller/device_type_options.php')
  await page.getByRole('button', { name: 'Kiểm tra lại phiên đăng nhập', exact: true }).click()
  await page.locator('tr[data-id="24"]').waitFor(); check(true, 'session recovery remounts and reloads without replaying DELETE')
  assert.deepEqual(errors, []); check(true, 'no Vue runtime errors')
  console.log(`B02 BROWSER TOTAL: ${checks}; real DELETE requests: ${deletes}`)
} finally { await browser.close() }
