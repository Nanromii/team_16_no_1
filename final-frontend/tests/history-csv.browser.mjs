// Real cookie login + disposable PHP/DB downloads; labelled route injections only for faults/lifecycle.
import assert from 'node:assert/strict'
import { readFile, mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const { chromium } = await import(pathToFileURL(resolve(process.env.NO1_PLAYWRIGHT_MODULE)).href)
const browser = await chromium.launch({ headless: true, channel: 'chrome' })
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, acceptDownloads: true })
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const errors = [], downloads = [], queries = []
let checks = 0
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
page.on('pageerror', error => errors.push(error.message))
page.on('download', value => downloads.push(value))
page.on('request', request => { if (request.url().includes('/history_csv.php')) queries.push(new URL(request.url()).searchParams) })
const button = () => page.getByRole('button', { name: 'Export CSV', exact: true })
const ready = async () => { await button().waitFor(); await button().isEnabled().then(async enabled => { if (!enabled) await page.waitForFunction(() => ![...document.querySelectorAll('button')].find(b => b.textContent === 'Export CSV')?.disabled) }) }
async function login(role = 'admin') {
  await page.goto(base + '/#/login')
  await page.locator('#login-field').fill(role === 'admin' ? 'admin001' : 'user01@example.invalid')
  await page.locator('#password-field').fill(role === 'admin' ? 'AdminDemo123' : 'UserDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.getByRole('heading', { name: role === 'admin' ? 'Trang chủ quản trị' : 'Trang chủ người dùng', exact: true }).waitFor()
}
async function history(hash = '#/history') {
  await page.evaluate(hash => { location.hash = hash }, hash); await ready()
}
async function download(keyboard = false) {
  const waiting = page.waitForEvent('download')
  if (keyboard) { await button().focus(); await page.keyboard.press('Enter') } else await button().click()
  const result = await waiting
  check(/^borrow_history_\d{8}_\d{6}\.csv$/.test(result.suggestedFilename()), 'real cross-origin download uses server timestamp filename')
  const bytes = await readFile(await result.path())
  check(bytes.subarray(0, 3).equals(Buffer.from([0xef, 0xbb, 0xbf])), 'actual downloaded file contains UTF-8 BOM')
  return bytes.toString('utf8').slice(1)
}
async function shot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
}
const envelope = (message, code) => ({ success: false, code, message, data: null, errors: {} })
try {
  await login(); await history()
  const all = await download()
  check(all.split('\n').filter(Boolean).length === 22, 'real export has all 21 seed transactions, not just first 10')
  check(all.includes('Mã thiết bị') && all.includes('Phòng học'), 'Vietnamese header survives browser blob/save')
  await page.locator('#history-device').fill('MC0001')
  const filtered = await download(true)
  check(filtered.split('\n').filter(Boolean).length === 2, 'keyboard export uses draft device filter before Search')
  check(queries.at(-1).get('device_q') === 'MC0001' && !queries.at(-1).has('page'), 'request contains draft filters but no pagination')
  check(await page.locator('tbody tr[data-id]').count() === 10, 'export does not silently apply search or alter current list')
  await page.locator('#history-device').fill('KHONGTONTAI999')
  check((await download()).split('\n').filter(Boolean).length === 1, 'real zero-result download retains only header')
  await page.locator('#history-device').fill('')
  await page.getByLabel('Số dòng mỗi trang').selectOption('20'); await ready()
  check((await download()).split('\n').filter(Boolean).length === 22, '20-row page size still exports every row')
  await page.evaluate(() => { location.hash = '#/admin' }); await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  await history('#/history?overdue=1')
  const overdue = await download()
  check(queries.at(-1).get('overdue') === '1' && overdue.split('\n').filter(Boolean).length === 2, 'dashboard deep link exports only overdue transaction')
  await page.reload(); await ready()
  check(await page.locator('#history-overdue').isChecked(), 'F5 preserves dashboard overdue preset')
  await page.setViewportSize({ width: 390, height: 844 }); await shot('history-csv-mobile.png')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'mobile controls wrap without horizontal overflow')
  await download(true)
  check(await button().isVisible(), 'mobile Export is keyboard-accessible')
  // Explicit HTTP fault fixtures: do not call these real DB/network failures.
  for (const code of [422, 500]) {
    await page.route('**/history_csv.php*', route => route.fulfill({ status: code, json: envelope(`CSV fixture ${code}`, code) }))
    const count = downloads.length
    await button().click(); await page.getByRole('alert').filter({ hasText: `CSV fixture ${code}` }).waitFor()
    check(downloads.length === count && await button().isEnabled(), `injected ${code} shows error, creates no download and permits explicit retry`)
    await page.unroute('**/history_csv.php*')
  }
  await page.setViewportSize({ width: 1440, height: 1000 }); await shot('history-csv-desktop.png')
  // Hold one request, then navigate away; a late success must not create a file.
  let release, entered
  const arrived = new Promise(resolve => { entered = resolve })
  const held = new Promise(resolve => { release = resolve })
  await page.route('**/history_csv.php*', async route => {
    entered(); await held
    await route.fulfill({ status: 200, headers: { 'Content-Type': 'text/csv', 'Content-Disposition': 'attachment; filename="borrow_history_20270102_120000.csv"' }, body: '\uFEFFSTT\n' })
  })
  const before = downloads.length
  await button().click(); await arrived
  check(await page.getByRole('button', { name: 'Đang xuất...' }).isDisabled(), 'pending download prevents duplicate exports')
  await page.evaluate(() => { location.hash = '#/admin' }); await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  release(); await page.waitForResponse(response => response.url().includes('history_csv.php'))
  await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))))
  check(downloads.length === before, 'late success after route unmount creates no file')
  await page.unroute('**/history_csv.php*'); await history()
  // Expire the real server session out of band while protected rows remain visible.
  await page.evaluate(async () => {
    const base = 'http://127.0.0.1:8000/app/controller'
    const session = await fetch(base + '/session.php', { credentials: 'include' }).then(r => r.json())
    await fetch(base + '/logout.php', { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': session.data.csrf_token }, body: '{}' })
  })
  const count = downloads.length
  await button().click(); await page.getByRole('button', { name: 'Kiểm tra lại phiên đăng nhập', exact: true }).waitFor()
  check(downloads.length === count && await page.locator('tbody tr[data-id]').count() === 0, 'real logged-out CSV403 clears protected rows and never downloads JSON')
  await page.getByRole('button', { name: 'Kiểm tra lại phiên đăng nhập', exact: true }).click()
  await page.locator('#login-field').waitFor()
  check(true, 'session recovery returns guest to login without replay')
  await login('user')
  await page.evaluate(() => { location.hash = '#/history' })
  await page.waitForFunction(() => location.hash !== '#/history')
  check(await button().count() === 0, 'real User cannot mount Admin History or Export button')
  check(errors.length === 0, 'no browser/Vue runtime errors')
  console.log(`CSV BROWSER TOTAL: ${checks}`)
} finally { await browser.close() }
