// Real Vue/PHP/DB. Explicit injections are labelled; caller owns tagged fixture cleanup.
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { readFile, mkdir } from 'node:fs/promises'
import { pathToFileURL } from 'node:url'
const { chromium } = await import(pathToFileURL(resolve(process.env.NO1_PLAYWRIGHT_MODULE)).href)
const fixture = JSON.parse(process.env.NO1_BORROW_FIXTURE)
assert.match(fixture.tag, /^t5-borrow-[a-f0-9]{16}$/)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
const page = await context.newPage()
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const api = 'http://127.0.0.1:8000/app/controller'
const errors = []; let checks = 0, writes = 0
page.on('pageerror', e => errors.push(e.message))
page.on('request', r => { if (r.method() === 'POST' && r.url().endsWith('/borrow.php')) writes++ })
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
const png = await readFile(resolve('database/fixtures/borrow/seed-borrow-01.png'))
const files = Array.from({ length: 5 }, (_, i) => ({ name: `selected-${i + 1}.png`, mimeType: 'image/png', buffer: Buffer.concat([png, Buffer.from(`order-${i}`)]) }))
const row = () => page.locator(`tr[data-id="${fixture.id}"]`)
const dialog = () => page.getByRole('dialog', { name: 'Mượn thiết bị' })
const submit = () => dialog().getByRole('button', { name: 'Mượn', exact: true })
async function login(email = 'user03@example.invalid') {
  await page.goto(`${base}/#/login`)
  await page.getByLabel('Người dùng').fill(email); await page.getByLabel('Mật khẩu', { exact: true }).fill('UserDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.getByRole('heading', { name: 'Trang chủ người dùng', exact: true }).waitFor()
}
async function list() { await page.getByTestId('device-count').waitFor(); await row().waitFor() }
async function open() { await row().getByRole('button', { name: 'Mượn', exact: true }).click(); await dialog().locator('#loan-classroom:enabled').waitFor() }
async function fill(count = 5) {
  await dialog().locator('#loan-classroom').selectOption('1')
  await dialog().locator('#loan-start_transaction_plan').fill('2026-01-01T08:00')
  await dialog().locator('#loan-end_transaction_plan').fill('2026-01-01T09:00')
  await dialog().locator('#loan-note').fill('Popup fixture draft')
  await dialog().locator('#loan-image').setInputFiles(files.slice(0, count))
}
async function shot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true }); await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
}
try {
  await page.addInitScript(() => {
    const native = window.fetch.bind(window)
    window.fetch = async (...args) => { const response = await native(...args)
      if (window.holdBorrow && String(args[0]).endsWith('/borrow.php')) { window.committed = response.status; await window.releaseGate }
      return response
    }
    window.createdUrls = []; window.revokedUrls = []
    const create = URL.createObjectURL.bind(URL), revoke = URL.revokeObjectURL.bind(URL)
    URL.createObjectURL = file => { const url = create(file); window.createdUrls.push(url); return url }
    URL.revokeObjectURL = url => { window.revokedUrls.push(url); revoke(url) }
  })
  await login(); await page.goto(`${base}/#/user/devices`); await list()
  await page.locator('#device-keyword').fill(fixture.tag); await page.getByRole('search').getByRole('button', { name: 'Tìm kiếm' }).click(); await list()
  await page.getByLabel('Số dòng mỗi trang').selectOption('20'); await list()
  const url = page.url(); const before = writes
  await open()
  check(page.url() === url && (await dialog().innerText()).includes(fixture.code), 'correct device opens in place without hash/document navigation')
  check(await dialog().locator('.loan-summary img').count() === 2, 'options renders all device photos, no B01 dependency')
  check((await dialog().innerText()).includes('Giáo viên') && await dialog().locator('select').count() === 1, 'borrower is read-only session identity, only room selectable')
  await fill(); check(await dialog().locator('figure img').count() === 5, 'five previews retain selection order')
  const last = dialog().getByRole('button', { name: 'Hủy', exact: true }), first = dialog().getByRole('button', { name: 'Đóng hộp thoại' })
  await last.focus(); await page.keyboard.press('Tab'); check(await first.evaluate(el => el === document.activeElement), 'Tab wraps to first dialog control')
  await first.focus(); await page.keyboard.press('Shift+Tab'); check(await last.evaluate(el => el === document.activeElement), 'Shift+Tab wraps to last enabled control')
  await last.click(); await dialog().waitFor({ state: 'detached' })
  check(writes === before && await row().getByRole('button', { name: 'Mượn', exact: true }).evaluate(el => el === document.activeElement), 'Cancel writes nothing and restores trigger focus')
  check(await page.evaluate(() => window.createdUrls.every(url => window.revokedUrls.includes(url))), 'Cancel revokes all preview object URLs')
  for (const mode of ['close','backdrop','escape']) {
    await open(); await fill(1)
    if (mode === 'close') await first.click()
    if (mode === 'backdrop') await page.mouse.click(2, 2)
    if (mode === 'escape') await page.keyboard.press('Escape')
    await dialog().waitFor({ state: 'detached' }); check(writes === before, `${mode} closes without POST`)
  }
  await open(); await submit().click(); await dialog().locator('#loan-image-error').waitFor()
  check(writes === before, 'zero images and empty fields block local submission')
  await fill(); await page.setViewportSize({ width: 390, height: 844 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'mobile popup has no page horizontal overflow')
  await shot('mobile.png'); await page.setViewportSize({ width: 1440, height: 1000 }); await shot('desktop.png')
  await dialog().locator('#loan-image').setInputFiles([...files, files[0]]); await submit().click()
  check((await dialog().locator('#loan-image-error').innerText()).includes('1 đến 5') && writes === before, 'six images rejected locally without request')
  await fill()
  // Injection: server validation error must retain actual browser File objects and draft.
  await page.route('**/app/controller/borrow.php', route => route.fulfill({ status: 422, contentType: 'application/json', body: JSON.stringify({success:false,code:422,message:'Fixture validation',data:null,errors:{'images.3':'Ảnh thứ tư không hợp lệ'}}) }))
  await submit().click(); await dialog().getByText('Ảnh thứ tư không hợp lệ', { exact: true }).waitFor()
  check(await dialog().locator('#loan-image').evaluate(el => el.files.length) === 5 && await dialog().locator('#loan-note').inputValue() === 'Popup fixture draft', '422 keeps all selected Files and draft, indexed image error displayed')
  await page.unroute('**/app/controller/borrow.php')
  // Applied filters must win over this unsubmitted background search draft.
  await page.locator('#device-keyword').evaluate(el => { el.value = 'unsent-do-not-apply'; el.dispatchEvent(new Event('input',{bubbles:true})) })
  const sent = writes
  await page.evaluate(() => { window.releaseGate = new Promise(resolve => { window.releaseBorrow = resolve }); window.holdBorrow = true })
  const responsePromise = page.waitForResponse(r => r.url().endsWith('/borrow.php') && r.status() === 201)
  await submit().evaluate(el => { el.click(); el.click() }); const response = await responsePromise
  await page.waitForFunction(() => window.committed === 201)
  check(writes === sent + 1, 'double click sends exactly one real borrow request')
  check(await last.isDisabled() && await first.isDisabled(), 'busy disables Cancel and close')
  await page.keyboard.press('Escape'); await page.mouse.click(2,2)
  check(await dialog().isVisible(), 'busy ignores escape and backdrop after actual commit before response delivery')
  await page.evaluate(() => { window.holdBorrow = false; window.releaseBorrow() })
  const loan = (await response.json()).data
  check(loan.borrow_images.length === 5, 'real response contains all five ordered borrow photos')
  await dialog().waitFor({ state: 'detached' }); await list()
  check(await row().getByRole('button', { name: 'Trả', exact: true }).isVisible(), 'success closes and refreshes ownership action')
  check(await page.getByLabel('Số dòng mỗi trang').inputValue() === '20' && (await page.locator('.catalog-summary').innerText()).includes(fixture.tag), 'success keeps applied filter and page size, ignores unsent filter')
  check(await row().getByRole('button', { name: 'Trả', exact: true }).evaluate(el => el === document.activeElement), 'focus restored to refreshed row action after success')
  for (let i = 0; i < 5; i++) {
    const stored = await context.request.get(`http://127.0.0.1:8000/web/borrow/${loan.borrow_images[i].file_name}`)
    assert.deepEqual(await stored.body(), files[i].buffer)
  }
  check(true, 'actual saved photo bytes prove selection order, not only row numbering')
  await row().getByRole('button', { name: 'Trả', exact: true }).click(); await page.locator('.original-loan').waitFor()
  check(page.url() === url && await page.locator('.original-loan img').count() === 5, 'return popup opens in place and shows all five own borrow images')
  await page.locator('#loan-image').setInputFiles(files[0]); await page.getByRole('dialog', { name: 'Trả thiết bị' }).getByRole('button', { name: 'Trả', exact: true }).click(); await list()
  // Unknown transport injection: no actual request reaches PHP; preserve draft, never replay.
  await open(); await fill(); const unknownBefore = writes
  await page.route('**/app/controller/borrow.php', route => route.abort('failed'))
  await submit().click(); await dialog().getByRole('alert').filter({ hasText: 'Chưa xác định' }).waitFor()
  check(await submit().isDisabled() && await last.isDisabled() && await first.isDisabled(), 'unknown locks submit, Cancel, close and ordinary retry')
  await page.keyboard.press('Escape'); await page.mouse.click(2,2)
  check(await dialog().isVisible() && writes === unknownBefore + 1 && await dialog().locator('#loan-image').evaluate(el => el.files.length) === 5, 'unknown backdrop/escape cannot dismiss or replay and retains Files')
  await page.unroute('**/app/controller/borrow.php'); await dialog().getByRole('button',{name:'Đối soát danh sách'}).click(); await list()
  check(await dialog().count() === 0 && writes === unknownBefore + 1, 'explicit reconcile discards old draft and reads list, never POSTs')
  // Forced logout/identity change must override modal busy guard, discarding stale request data.
  await open(); await fill()
  await context.request.post(`${api}/logout.php`, { headers: { 'X-CSRF-Token': (await (await context.request.get(`${api}/session.php`)).json()).data.csrf_token }, data: {} })
  await submit().click(); await page.getByRole('button', { name: 'Đăng nhập', exact: true }).waitFor()
  check(await dialog().count() === 0 && await page.locator('#loan-note').count() === 0, 'real session loss removes protected popup and Files')
  await login('user04@example.invalid'); await page.goto(`${base}/#/user/devices`); await list()
  check(await dialog().count() === 0, 'new User never restores prior popup or draft')
  check(errors.length === 0, `no browser runtime errors: ${errors.join(';')}`)
  console.log(`Completed ${checks} borrow popup browser checks.`)
} finally { await browser.close() }
