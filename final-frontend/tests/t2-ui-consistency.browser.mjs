// Test-only API interception: verifies T2 appearance, not backend acceptance.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set NO1_PLAYWRIGHT_MODULE to playwright-core/index.mjs')
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
const errors = []
page.on('pageerror', error => errors.push(error.message))
const blue = 'rgb(26, 96, 159)'
const envelope = (data, code = 200) => ({ success: true, code, message: 'OK', data, errors: {} })
const admin = { authenticated: true, role: 'admin', account: { id: 1, login_id: 'admin001', role: 'admin' }, csrf_token: 'a'.repeat(64) }
let checks = 0
function check(value, message) { assert.ok(value, message); checks++; console.log(`PASS: ${message}`) }
async function shot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
}
async function color(locator, property) { return locator.evaluate((el, property) => getComputedStyle(el)[property], property) }
async function go(hash) { await page.evaluate(hash => { location.hash = hash }, hash) }
try {
  await page.route('**/app/controller/**', async route => {
    const request = route.request()
    if (request.method() === 'OPTIONS') return route.fulfill({ status: 204 })
    const endpoint = new URL(request.url()).pathname.split('/').pop()
    let data
    let code = 200
    if (endpoint === 'session.php') data = admin
    else if (endpoint === 'classrooms.php') data = { items: [{ id: 1, name: 'Phòng mẫu', building: 'A5', description: 'Kiểm tra giao diện', avatar: '' }], pagination: { page: 1, per_page: 10, total: 1, total_pages: 1 } }
    else if (endpoint === 'device_types.php' && request.method() === 'GET') data = { items: [{ id: 1, code: 'MC', name: 'Máy chiếu', max_hours: 8, device_count: 1 }], pagination: { page: 1, per_page: 10, total: 1, total_pages: 1 } }
    else if (endpoint === 'device_types.php' && request.method() === 'POST') {
      const body = request.postDataJSON()
      if (body.step === 'validate') data = { valid: true }
      else { code = 201; const { step, ...fields } = body; data = { id: 2, ...fields, device_count: 0 } }
    } else throw new Error(`Unexpected API request: ${request.method()} ${endpoint}`)
    return route.fulfill({ status: code, contentType: 'application/json', body: JSON.stringify(envelope(data, code)) })
  })
  await page.goto(`${process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'}/#/classrooms`)
  await page.locator('tbody tr').first().waitFor()
  const roomAdd = page.getByRole('link', { name: '+ Thêm phòng học', exact: true })
  const roomStyle = await roomAdd.evaluate(el => { const css = getComputedStyle(el); return [css.color, css.backgroundColor, css.borderColor] })
  check(roomStyle[0] === blue && roomStyle[1] === 'rgb(255, 255, 255)', 'room Add is blue-outline on white, not solid blue')
  const roomRow = page.locator('tbody tr').first()
  check((await roomRow.locator('a,button').allTextContents()).join(',') === 'Sửa,Xóa', 'room actions are Edit then Delete')
  const roomEdit = roomRow.getByRole('link', { name: 'Sửa', exact: true })
  check(await roomEdit.isEnabled(), 'room Edit link is enabled')
  check(await roomEdit.getAttribute('href') === '#/classrooms/edit?id=1', 'room Edit link uses the room ID')
  await shot('01-room-list.png')
  await go('#/device-types'); await page.locator('tbody tr').first().waitFor()
  const typeAdd = page.getByRole('link', { name: 'Thêm loại thiết bị', exact: true })
  const typeStyle = await typeAdd.evaluate(el => { const css = getComputedStyle(el); return [css.color, css.backgroundColor, css.borderColor] })
  check(JSON.stringify(typeStyle) === JSON.stringify(roomStyle), 'both Add links have identical text/background/border colors')
  check((await page.locator('tbody tr').first().getByRole('button').allTextContents()).join(',') === 'Sửa,Xóa', 'device type actions match Edit then Delete')
  check(await page.locator('tbody tr').first().getByRole('button', { name: 'Sửa', exact: true }).isEnabled(), 'No7 Edit is enabled after T4-C01')
  await go('#/classrooms'); await page.locator('tbody tr').first().waitFor()
  check(await page.locator('tbody tr').first().getByRole('link', { name: 'Sửa', exact: true }).isEnabled(), 'room Edit stays enabled')
  await go('#/device-types'); await page.locator('tbody tr').first().waitFor()
  await shot('02-type-list.png')
  await go('#/classrooms/create'); await page.locator('#name').waitFor()
  const roomButtonBlue = await color(page.getByRole('button', { name: 'Xác nhận', exact: true }), 'backgroundColor')
  await go('#/device-types/create'); await page.locator('#code').waitFor()
  const submit = page.getByRole('button', { name: 'Xác nhận', exact: true })
  await page.mouse.move(0, 0)
  check(await color(submit, 'backgroundColor') === roomButtonBlue && roomButtonBlue === blue, 'type registration primary button matches room blue')
  check(await color(page.locator('li[aria-current] span'), 'backgroundColor') === blue, 'active registration step uses blue, not green')
  check(await color(page.getByRole('navigation', { name: 'Đường dẫn' }).getByRole('link', { name: 'Loại thiết bị', exact: true }), 'color') === blue, 'registration breadcrumb uses blue')
  await submit.hover()
  check(await color(submit, 'backgroundColor') === 'rgb(22, 78, 131)', 'primary hover uses dark blue, not green')
  await page.mouse.move(0, 0); await shot('03-type-create.png')
  await page.setViewportSize({ width: 390, height: 844 }); await shot('04-type-create-mobile.png')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'mobile registration has no horizontal overflow')
  await page.locator('#code').fill('ZZ'); await page.locator('#name').fill('Loại UI test'); await page.locator('#max_hours').fill('8')
  await submit.click(); await page.getByRole('button', { name: 'Đăng ký', exact: true }).waitFor()
  await page.mouse.move(0, 0)
  check(await color(page.getByRole('button', { name: 'Đăng ký', exact: true }), 'backgroundColor') === blue, 'confirmation action stays blue')
  await page.getByRole('button', { name: 'Đăng ký', exact: true }).click(); await page.getByRole('status').filter({ hasText: 'thành công loại thiết bị' }).waitFor()
  check(await color(page.locator('.success'), 'backgroundColor') === 'rgb(237, 246, 255)', 'completion notice uses blue palette')
  check(errors.length === 0, `no runtime errors: ${errors.join('; ')}`)
  console.log(`Completed ${checks} T2 UI consistency checks (mock API; no database writes).`)
} finally { await browser.close() }
