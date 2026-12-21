// Shared-shell merge regression: mocked API only, no PHP/DB acceptance or loan writes.
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set NO1_PLAYWRIGHT_MODULE')
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const page = await browser.newPage()
let role = 'user', checks = 0
const errors = [], unexpected = [], writes = []
page.on('pageerror', error => errors.push(error.message))
function check(value, label) { assert.ok(value, label); console.log(`PASS ${++checks}: ${label}`) }
async function go(hash) { await page.evaluate(hash => { location.hash = hash }, hash) }
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
try {
  await page.route('**/app/controller/**', async route => {
    const request = route.request(), url = new URL(request.url()), endpoint = url.pathname.split('/').pop()
    if (request.method() === 'OPTIONS') return route.fulfill({ status: 204 })
    if (request.method() !== 'GET') writes.push(`${request.method()} ${endpoint}`)
    let data
    if (endpoint === 'session.php') data = { authenticated: true, role, account: { id: 1, name: 'User review', login_id: 'admin001', logged_in_at: '2026-12-21 19:00:00' }, csrf_token: 'a'.repeat(64) }
    else if (endpoint === 'user_devices.php') data = { items: [
      { id: 1, code: 'ZX0001', name: 'Đang rảnh', description: '', image: null, device_type: { id: 21, name: 'Mẫu', max_hours: 8 }, loan_status: 'free', is_mine: false, current_transaction_id: null },
      { id: 2, code: 'ZX0002', name: 'Của tôi', description: '', image: null, device_type: { id: 21, name: 'Mẫu', max_hours: 8 }, loan_status: 'borrowed', is_mine: true, current_transaction_id: 20 },
      { id: 3, code: 'ZX0003', name: 'Người khác', description: '', image: null, device_type: { id: 21, name: 'Mẫu', max_hours: 8 }, loan_status: 'borrowed', is_mine: false, current_transaction_id: null },
    ], pagination: { page: Number(url.searchParams.get('page')), per_page: Number(url.searchParams.get('per_page')), total: 3, total_pages: 1 } }
    else if (endpoint === 'device_types.php') data = { id: 21, code: 'ZX', name: 'Mẫu', max_hours: 8, description: '', device_count: 0 }
    else { unexpected.push(endpoint); data = null }
    await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ success: true, code: 200, message: 'OK', data, errors: {} }) })
  })
  await page.goto(`${base}/#/user`)
  await page.getByRole('heading', { name: 'Trang chủ người dùng', exact: true }).waitFor()
  await page.getByRole('link', { name: 'Tìm kiếm thiết bị', exact: true }).click()
  await page.getByTestId('device-count').waitFor()
  check(await page.locator('.app-header').count() === 1 && await page.locator('.user-devices').count() === 1, 'Home User still mounts No16 under one shared Header')
  check(await page.locator('tr[data-id="1"]').getByRole('button', { name: 'Mượn', exact: true }).isDisabled(), 'No16 free Borrow placeholder remains disabled')
  check(await page.locator('tr[data-id="2"]').getByRole('button', { name: 'Trả', exact: true }).isDisabled(), 'No16 own Return placeholder remains disabled')
  check(await page.locator('tr[data-id="3"]').getByRole('button').count() === 0, 'No16 other borrower has no action')
  await go('#/device-types/21/edit'); await page.waitForURL('**/#/user')
  check(await page.locator('.registration').count() === 0, 'User cannot mount the merged No7 edit route')
  await page.locator('.primary-nav a[href="#/user/devices"]').click(); await page.getByTestId('device-count').waitFor()
  check(await page.locator('tbody tr[data-id]').count() === 3, 'Header User still returns to No16 after blocked Admin navigation')
  await page.setViewportSize({ width: 390, height: 844 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'merged No16 remains mobile without horizontal overflow')
  role = 'admin'
  await page.reload(); await page.waitForURL('**/#/admin')
  check(await page.locator('.user-devices').count() === 0, 'Admin is guarded away from No16 after session refresh')
  await go('#/device-types/21/edit'); await page.locator('#code').waitFor()
  check(await page.locator('#code').inputValue() === 'ZX' && await page.locator('.app-header').count() === 1, 'Admin can still load No7 after No16 shell integration')
  check(writes.length === 0 && errors.length === 0 && unexpected.length === 0, `no writes, runtime errors or unexpected endpoints: ${[...writes, ...errors, ...unexpected].join('; ')}`)
  console.log(`Completed ${checks} No7/No16 shell merge checks (mock API).`)
} finally { await browser.close() }
