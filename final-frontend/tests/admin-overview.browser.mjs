// Real Vue/PHP/DB except explicitly marked transport/empty/403 injections.
// Run after the CLI fixture create; always run its cleanup in the caller's finally.
import assert from 'node:assert/strict'
import { readFile, mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const { chromium } = await import(pathToFileURL(resolve(process.env.NO1_PLAYWRIGHT_MODULE)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const api = 'http://127.0.0.1:8000/app/controller'
const tag = process.env.NO1_OVERVIEW_TAG
assert.match(tag || '', /^t5-overview-[a-f0-9]{16}$/)
const admin = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
const user = await browser.newContext({ viewport: { width: 390, height: 844 } })
const page = await admin.newPage(), userPage = await user.newPage()
let checks = 0
const errors = []
for (const p of [page, userPage]) p.on('pageerror', e => errors.push(e.message))
function check(ok, label) { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
async function shot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
}
async function login(p, login) {
  await p.goto(`${base}/#/login`)
  await p.locator('#login-field').fill(login)
  await p.locator('#password-field').fill(login === 'admin001' ? 'AdminDemo123' : 'UserDemo123')
  await p.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await p.getByRole('heading', { name: login === 'admin001' ? 'Trang chủ quản trị' : 'Trang chủ người dùng', exact: true }).waitFor()
}
async function projection() {
  const response = await admin.request.get(`${api}/dashboard.php`)
  assert.equal(response.status(), 200)
  return (await response.json()).data
}
async function waitOverview() { await page.locator('[data-kpi="overdue_loans"]').waitFor() }
async function json(response, status) { assert.equal(response.status(), status); return (await response.json()).data }
try {
  check((await admin.request.get(`${api}/dashboard.php`)).status() === 403, 'guest direct overview API denied')
  await login(page, 'admin001'); await waitOverview()
  const baseline = await projection()
  for (const key of ['devices_available', 'devices_broken', 'open_loans', 'overdue_loans', 'loans_today']) {
    check(Number(await page.locator(`[data-kpi="${key}"]`).innerText()) === baseline.summary[key], `${key} equals real API`)
  }
  check(await page.locator('.overview-card').count() === 4, 'exactly four cards inside existing Admin Home')
  const ids = await page.locator('.overview-table tbody tr').evaluateAll(rows => rows.map(row => Number(row.dataset.id)))
  check(ids.length === 5 && JSON.stringify(ids) === JSON.stringify(baseline.overdue_items.map(row => row.id)), 'oldest five rows in server order')
  check((await page.locator('.overview-table').innerText()).includes('ngày'), 'multi-day overdue duration rendered')
  await shot('01-admin-overview-desktop.png')

  // Stale saved device/borrower filters must not silently narrow the KPI deep link.
  const currentSession = (await (await admin.request.get(`${api}/session.php`)).json()).data
  await page.evaluate(account => {
    const key = `no11.search.v1:admin:${account.id}:${account.logged_in_at}`
    sessionStorage.setItem(key, JSON.stringify({ device_q: 'no-match', borrower_q: 'no-match', overdue: '', per_page: 10 }))
  }, currentSession.account)
  const link = page.getByRole('link', { name: /lượt quá hạn — xem lịch sử đã lọc/ })
  await link.focus(); await page.keyboard.press('Enter')
  await page.getByLabel('Chỉ quá hạn').waitFor()
  check(page.url().endsWith('#/history?overdue=1') && await page.getByLabel('Chỉ quá hạn').isChecked(), 'keyboard activates real overdue History filter')
  await page.getByRole('status').filter({ hasText: `Số lượt mượn tìm thấy: ${baseline.summary.overdue_loans}` }).waitFor()
  check((await page.locator('.history-table .loan-badge').allTextContents()).every(text => text === 'Quá hạn'), 'filtered rows are all overdue')
  await page.reload(); await page.getByRole('status').filter({ hasText: `Số lượt mượn tìm thấy: ${baseline.summary.overdue_loans}` }).waitFor()
  check(await page.getByLabel('Chỉ quá hạn').isChecked(), 'F5 reapplies URL overdue filter')
  await page.goBack(); await waitOverview(); await page.goForward()
  await page.getByRole('status').filter({ hasText: `Số lượt mượn tìm thấy: ${baseline.summary.overdue_loans}` }).waitFor()
  check(await page.getByLabel('Chỉ quá hạn').isChecked(), 'back/forward reapplies URL filter')
  await page.getByLabel('Chỉ quá hạn').uncheck(); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click()
  await page.getByRole('status').filter({ hasText: 'Số lượt mượn tìm thấy:' }).waitFor()
  check(page.url().endsWith('?overdue=0'), 'clearing deep-link filter updates URL, not a lying overdue=1')
  await page.reload(); await page.getByLabel('Chỉ quá hạn').waitFor()
  check(!await page.getByLabel('Chỉ quá hạn').isChecked(), 'cleared filter survives F5')
  await page.goto(`${base}/#/admin`); await waitOverview()
  await page.setViewportSize({ width: 390, height: 844 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'mobile Home has no horizontal overflow')
  await shot('02-admin-overview-mobile.png')
  await page.setViewportSize({ width: 1440, height: 1000 })

  // Real Admin create -> User UI borrow (past due) -> overview -> User UI return -> overview.
  const session = (await (await admin.request.get(`${api}/session.php`)).json()).data
  const options = (await (await admin.request.get(`${api}/device_type_options.php`)).json()).data
  const typeId = options.items[0].id
  const code = (await (await admin.request.get(`${api}/devices.php?suggest_code=1&device_type_id=${typeId}`)).json()).data.code
  const image = { name: 'fixture.png', mimeType: 'image/png', buffer: await readFile(resolve('database/fixtures/borrow/seed-borrow-01.png')) }
  const fields = { code, device_type_id: String(typeId), name: tag, description: tag, available_flag: '1', image }
  await json(await admin.request.post(`${api}/devices.php`, { headers: { 'X-CSRF-Token': session.csrf_token }, multipart: { ...fields, step: 'validate' } }), 200)
  const device = await json(await admin.request.post(`${api}/devices.php`, { headers: { 'X-CSRF-Token': session.csrf_token }, multipart: { ...fields, step: 'create' } }), 201)
  let created = await projection()
  check(created.summary.devices_available === baseline.summary.devices_available + 1, 'real device creation increments available KPI')
  await login(userPage, 'user01@example.invalid')
  check((await user.request.get(`${api}/dashboard.php`)).status() === 403 && await userPage.locator('.admin-overview').count() === 0, 'User cannot access API or see Admin overview')
  await userPage.goto(`${base}/#/history?overdue=1`)
  await userPage.getByRole('heading', { name: 'Trang chủ người dùng', exact: true }).waitFor()
  check(userPage.url().endsWith('#/user'), 'User deep-link is guarded')
  const now = Date.parse(`${created.generated_at.replace(' ', 'T')}+07:00`)
  const local = timestamp => new Date(timestamp + 7 * 3600000).toISOString().slice(0, 16)
  await userPage.goto(`${base}/#/user/devices/${device.id}/borrow`)
  await userPage.locator('#loan-classroom:enabled').waitFor()
  await userPage.locator('#loan-classroom').selectOption('1')
  await userPage.locator('#loan-start_transaction_plan').fill(local(now - 2 * 3600000))
  await userPage.locator('#loan-end_transaction_plan').fill(local(now - 3600000))
  await userPage.locator('#loan-note').fill(tag)
  await userPage.locator('#loan-image').setInputFiles(resolve('database/fixtures/borrow/seed-borrow-01.png'))
  const borrowedResponse = userPage.waitForResponse(r => r.url().endsWith('/borrow.php') && r.request().method() === 'POST')
  await userPage.getByRole('button', { name: 'Mượn', exact: true }).click()
  const borrowed = await json(await borrowedResponse, 201)
  const afterBorrow = await projection()
  check(afterBorrow.summary.open_loans === created.summary.open_loans + 1 && afterBorrow.summary.overdue_loans === created.summary.overdue_loans + 1 && afterBorrow.summary.loans_today === created.summary.loans_today + 1, 'UI borrow updates open/overdue/today counts using created, not planned start')
  await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click(); await waitOverview()
  check(Number(await page.locator('[data-kpi="overdue_loans"]').innerText()) === afterBorrow.summary.overdue_loans, 'Admin reload shows borrowed state')
  await userPage.goto(`${base}/#/user/loans/${borrowed.id}/return`)
  await userPage.locator('#loan-image:enabled').waitFor()
  await userPage.locator('#loan-image').setInputFiles(resolve('database/fixtures/borrow/seed-borrow-01.png'))
  const returnedResponse = userPage.waitForResponse(r => r.url().endsWith('/return.php') && r.request().method() === 'POST')
  await userPage.getByRole('button', { name: 'Trả', exact: true }).click()
  await json(await returnedResponse, 200)
  const afterReturn = await projection()
  check(afterReturn.summary.open_loans === created.summary.open_loans && afterReturn.summary.overdue_loans === created.summary.overdue_loans && afterReturn.summary.loans_today === afterBorrow.summary.loans_today, 'UI return removes overdue/open but keeps today occurrence')
  const history = await json(await admin.request.get(`${api}/history.php?overdue=1`), 200)
  check(history.pagination.total === afterReturn.summary.overdue_loans && !history.items.some(row => row.id === borrowed.id), 'History updates after return')

  // Explicit transport injection: never display stale/pretend-zero KPI on an error.
  await page.route('**/dashboard.php', route => route.abort('failed'), { times: 1 })
  await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: 'Không thể tải tổng quan' }).waitFor()
  check(await page.locator('[data-kpi]').count() === 0, 'network error removes old KPI, no fake zero')
  await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click(); await waitOverview()
  check(true, 'explicit retry recovers real data')
  // Explicit malformed-200 injections: valid envelope, invalid dashboard projection.
  for (const data of [{ ...afterReturn, summary: null }, { ...afterReturn, overdue_items: [null] }]) {
    await page.route('**/dashboard.php', route => route.fulfill({ json: { success: true, code: 200, message: '', data, errors: {} } }), { times: 1 })
    await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click()
    await page.getByRole('alert').filter({ hasText: 'Không thể tải tổng quan' }).waitFor()
    check(await page.locator('[data-kpi]').count() === 0 && await page.locator('.overview-table').count() === 0, 'malformed 200 hides KPI/table and shows retry, not a render crash')
    await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click(); await waitOverview()
    check(true, 'explicit retry recovers after malformed response')
  }
  // Explicit empty-response injection, separate from real empty DB checked by PHP suite.
  const zero = { ...afterReturn, summary: Object.fromEntries(Object.keys(afterReturn.summary).map(key => [key, 0])), overdue_items: [] }
  await page.route('**/dashboard.php', route => route.fulfill({ json: { success: true, code: 200, message: '', data: zero, errors: {} } }), { times: 1 })
  await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click()
  await page.getByText('Không có lượt đang quá hạn trả.', { exact: true }).waitFor()
  check((await page.locator('[data-kpi]').allTextContents()).every(text => text === '0'), 'explicit empty-state injection renders numeric zero and empty message')
  // Explicit delayed transport demonstrates loading and no stale data.
  let release, captured
  const held = new Promise(resolve => { release = resolve }), started = new Promise(resolve => { captured = resolve })
  await page.route('**/dashboard.php', async route => { const response = await route.fetch(); captured(); await held; await route.fulfill({ response }) }, { times: 1 })
  await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click(); await started
  check(await page.getByRole('status').filter({ hasText: 'Đang tải số liệu' }).isVisible() && await page.locator('[data-kpi]').count() === 0, 'loading is explicit and hides old numbers')
  release(); await waitOverview()
  await page.route('**/dashboard.php', route => route.fulfill({ status: 403, json: { success: false, code: 403, message: 'Forbidden', data: null, errors: {} } }), { times: 1 })
  await page.getByRole('button', { name: 'Tải lại tổng quan', exact: true }).click()
  await page.getByRole('button', { name: 'Kiểm tra lại phiên đăng nhập', exact: true }).waitFor()
  check(await page.locator('[data-kpi]').count() === 0, '403 injection clears protected cards/table')
  await page.getByRole('button', { name: 'Kiểm tra lại phiên đăng nhập', exact: true }).click(); await waitOverview()
  check(true, 'session recovery remounts and reads, never assumes permission')
  check(errors.length === 0, `no browser runtime errors: ${errors.join('; ')}`)
  console.log(`Completed ${checks} overview browser checks.`)
} finally { await browser.close() }
