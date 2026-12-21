// PR #43 review regressions: real Vue/browser, intercepted API only; no DB/backend acceptance.
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'

const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set NO1_PLAYWRIGHT_MODULE to playwright-core/index.mjs')
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const missingNotice = 'Không tìm thấy loại thiết bị hoặc bản ghi đã bị xóa.'
const errors = [], unexpected = [], writes = []
page.on('pageerror', error => errors.push(error.message))
const account = { id: 1, login_id: 'admin001', name: 'Admin review', logged_in_at: '2026-12-21 18:00:00' }
let authenticated = true, accountId = 1, checks = 0, detailGate = null
const item = { id: 21, code: 'ZX', name: 'Loại kiểm tra review', max_hours: 8, description: '', device_count: 0 }
function check(value, message) { assert.ok(value, message); checks++; console.log(`PASS: ${message}`) }
async function go(hash) { await page.evaluate(hash => { location.hash = hash }, hash) }
async function list() { await page.locator('tr[data-id="21"]').waitFor() }
async function missing() {
  await go('#/device-types/999999/edit')
  await page.getByRole('status').filter({ hasText: missingNotice }).waitFor()
  await list()
}
async function cleanList(label) {
  await list()
  check(await page.getByText(missingNotice, { exact: true }).count() === 0, label)
}
function barrier() {
  let release, reached
  const gate = new Promise(resolve => { release = resolve })
  const arrival = new Promise(resolve => { reached = resolve })
  return { gate, arrival, release, reached }
}
async function settle() { await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))) }
try {
  await page.route('**/app/controller/**', async route => {
    const request = route.request(), url = new URL(request.url()), endpoint = url.pathname.split('/').pop()
    if (request.method() === 'OPTIONS') return route.fulfill({ status: 204 })
    let data, code = 200
    if (endpoint === 'session.php') {
      data = { authenticated, role: authenticated ? 'admin' : null, account: authenticated ? { ...account, id: accountId } : null, csrf_token: 'a'.repeat(64) }
    } else if (endpoint === 'login.php' && request.method() === 'POST') {
      authenticated = true; data = {}
    } else if (endpoint === 'logout.php' && request.method() === 'POST') {
      authenticated = false; data = {}
    } else if (endpoint === 'device_types.php' && request.method() === 'GET') {
      if (url.searchParams.has('id')) {
        if (detailGate) { const pending = detailGate; pending.reached(); await pending.gate }
        if (url.searchParams.get('id') === String(item.id)) data = item
        else { code = 404; data = null }
      } else data = { items: [item], pagination: { page: 1, per_page: 10, total: 1, total_pages: 1 } }
    } else if (endpoint === 'device_types.php' && request.method() === 'PUT') {
      const payload = request.postDataJSON(); writes.push(payload)
      const { step, ...fields } = payload
      data = step === 'validate' ? { valid: true } : { ...item, ...fields }
    } else {
      unexpected.push(`${request.method()} ${endpoint}`)
      code = 500; data = null
    }
    await route.fulfill({ status: code, contentType: 'application/json', body: JSON.stringify({ success: code < 400, code, message: code === 404 ? 'Không tìm thấy.' : 'OK', data, errors: {} }) })
  })
  await page.goto(`${base}/#/device-types/21/edit`)
  await page.locator('#code').waitFor()
  await page.locator('#code').fill(''); await page.locator('#max_hours').fill('')
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.locator('#code-error').waitFor()
  check(await page.locator('#code-error').innerText() === 'Hãy nhập mã loại.', 'blank code uses required message from No7/backend')
  check(await page.locator('#max_hours-error').innerText() === 'Hãy nhập số giờ mượn tối đa.', 'blank hours uses required message from No7/backend')
  await settle()
  check(await page.locator('#code').evaluate(el => el === document.activeElement), 'blank code is the first invalid field focused')
  check(writes.length === 0, 'blank required fields do not send PUT')
  for (const value of [' ', 'zx', 'Z', 'ZXA']) {
    await page.locator('#code').fill(value); await page.locator('#max_hours').fill('8')
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.locator('#code-error').waitFor()
    check(await page.locator('#code-error').innerText() === 'Mã loại phải gồm đúng 2 chữ in hoa.', `code ${JSON.stringify(value)} still uses format error without normalizing`)
  }
  await page.locator('#code').fill('ZX')
  for (const value of [' ', '0', '169', '8.0', '8e0']) {
    await page.locator('#max_hours').fill(value)
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.locator('#max_hours-error').waitFor()
    check(await page.locator('#max_hours-error').innerText() === 'Số giờ phải là số nguyên từ 1 đến 168 (7 ngày).', `hours ${JSON.stringify(value)} still uses integer/range error`)
  }
  check(writes.length === 0, 'all invalid formats are rejected before PUT')
  await page.locator('#max_hours').fill('8')
  await page.locator('#description').fill('😀'.repeat(500))
  check(await page.locator('#description-hint').innerText() === '500 / 500 ký tự' && !await page.locator('#description-hint').evaluate(el => el.classList.contains('error')), '500 Unicode characters keep the normal counter')
  await page.locator('#description').fill('😀'.repeat(501))
  check(await page.locator('#description-hint').innerText() === '501 / 500 ký tự' && await page.locator('#description-hint').evaluate(el => el.classList.contains('error')), 'over-limit Unicode counter is marked error before submit')
  check(await page.locator('#description-hint').evaluate(el => getComputedStyle(el).color) === 'rgb(171, 36, 50)', 'over-limit counter uses the existing form error color')
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click(); await page.locator('#description-error').waitFor()
  check(await page.locator('#description-error').innerText() === 'Không nhập quá 500 ký tự.' && writes.length === 0, 'over-limit description blocks PUT')
  await page.locator('#description').fill('')
  for (const hours of ['1', '168']) {
    await page.locator('#max_hours').fill(hours)
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.getByRole('button', { name: 'Sửa lại', exact: true }).waitFor()
    check(writes.at(-1).step === 'validate' && writes.at(-1).max_hours === Number(hours), `valid boundary ${hours} still reaches confirmation with numeric payload`)
    await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  }
  await go('#/device-types'); await cleanList('normal list has no missing-record notice')
  detailGate = barrier()
  await go('#/device-types/21/edit'); await detailGate.arrival
  await page.getByRole('status').filter({ hasText: 'Đang tải dữ liệu' }).waitFor()
  check(await page.getByRole('link', { name: 'Quay về tìm kiếm', exact: true }).count() === 0, 'initial detail loading hides the recovery-only link')
  detailGate.release(); detailGate = null; await page.locator('#code').waitFor()
  await missing()
  check(await page.getByText(missingNotice, { exact: true }).count() === 1, '404 redirect preserves exactly one notice on arrival at No5')
  await page.locator('#type-keyword').fill('ZX'); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click(); await list()
  check(await page.getByText(missingNotice, { exact: true }).count() === 1, 'safe reads on the same list do not consume the arrival notice prematurely')
  await go('#/device-types/create'); await page.locator('#code').waitFor()
  await go('#/device-types'); await cleanList('direct hash departure and return clear the old 404 notice')
  await missing()
  await page.locator('.brand-link').click(); await page.waitForURL('**/#/admin')
  await page.locator('.primary-nav a[href="#/device-types"]').click()
  await cleanList('header navigation away and back clear the old 404 notice')
  await missing()
  await go('#/device-types/create'); await page.locator('#code').waitFor()
  await page.goBack(); await cleanList('browser Back does not restore the old 404 notice')
  await page.goForward(); await page.locator('#code').waitFor()
  await page.goBack(); await cleanList('browser Forward/Back keeps the notice cleared')
  await missing()
  await page.locator('.account-trigger').click(); await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
  await page.locator('#login-field').waitFor()
  await page.locator('#login-field').fill('admin001'); await page.locator('#password-field').fill('AdminDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click(); await page.waitForURL('**/#/admin')
  await go('#/device-types'); await cleanList('logout/login without F5 clears the previous session notice')
  await missing(); accountId = 2
  await page.evaluate(async () => { const { syncSession } = await import('/src/services/authSession.js'); await syncSession() })
  await cleanList('identity change on the same hash clears the previous account notice')
  check(errors.length === 0 && unexpected.length === 0, `no runtime errors or unexpected API calls: ${[...errors, ...unexpected].join('; ')}`)
  console.log(`Completed ${checks} PR #43 review checks (mock API; no database writes).`)
} finally {
  detailGate?.release()
  await browser.close()
}
