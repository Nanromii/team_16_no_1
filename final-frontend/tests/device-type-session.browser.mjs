// Regression for PR #20's session-retry/focus follow-up; disposable seeded DB only.
import assert from 'node:assert/strict'
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core')
const browser = await chromium.launch({ headless: true,
  ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}),
})
const context = await browser.newContext()
const page = await context.newPage()
const apiBase = 'http://127.0.0.1:8000/app/controller/'
let id, checks = 0, deletes = 0
const check = (value, label) => { assert.ok(value, label); checks++; console.log(`PASS: ${label}`) }
const errors = []
page.on('pageerror', (e) => errors.push(e.message))
page.on('request', (r) => { if (r.method() === 'DELETE') deletes++ })
async function waitList() { await page.locator('tbody tr').first().waitFor() }
async function rotateToken() {
  const session = (await (await context.request.get(`${apiBase}session.php`)).json()).data
  const response = await context.request.post(`${apiBase}login.php`, {
    headers: { 'X-CSRF-Token': session.csrf_token }, data: { login: 'admin001', password: 'AdminDemo123' },
  })
  assert.equal(response.status(), 200)
}
try {
  await page.goto(`${process.env.FRONTEND_URL || 'http://127.0.0.1:5173'}/#/login`)
  await page.locator('#login-field').fill('admin001')
  await page.locator('#password-field').fill('AdminDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.locator('.account-trigger').waitFor()
  id = await page.evaluate(async () => {
    const { default: api } = await import('/src/services/api.js')
    const { data } = await api.post('device_types.php', {
      step: 'create', code: 'ZX', name: `C02_SESSION_${Date.now()}`, max_hours: 8, description: '',
    })
    return data.id
  })
  await page.evaluate(() => { location.hash = '#/device-types' })
  await waitList()
  await rotateToken() // Cookie changes, but the SPA deliberately still holds the old CSRF.
  await page.locator(`tr[data-id="${id}"]`).getByRole('button', { name: /^Xóa / }).click()
  await page.getByRole('dialog').getByRole('button', { name: 'Xóa loại thiết bị', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: 'Mã xác thực phiên' }).waitFor()
  check(deletes === 1, 'stale CSRF fails once; no automatic DELETE retry')
  check(await page.locator('tbody tr').count() === 0, '403 clears stale administrative rows')
  await page.getByRole('button', { name: 'Tải lại danh sách', exact: true }).click()
  await waitList()
  check(deletes === 1, 'explicit reload refreshes session/token without replaying write')
  const responseWait = page.waitForResponse((r) => r.request().method() === 'DELETE')
  await page.locator(`tr[data-id="${id}"]`).getByRole('button', { name: /^Xóa / }).click()
  await page.getByRole('dialog').getByRole('button', { name: 'Xóa loại thiết bị', exact: true }).click()
  check((await responseWait).status() === 200, 'newly confirmed delete succeeds with refreshed token')
  await waitList()
  check(deletes === 2, 'only two user-confirmed DELETE requests were sent')
  id = null
  check(errors.length === 0, `no focus/runtime error: ${errors.join('; ')}`)
  console.log(`Completed ${checks} C02 session recovery checks.`)
} finally {
  if (id) await page.evaluate(async (value) => {
    const { default: api } = await import('/src/services/api.js')
    await api.refreshSession()
    await api.delete('device_types.php', { id: value })
  }, id)
  await context.close()
  await browser.close()
}
