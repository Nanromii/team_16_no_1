// Real Vue -> PHP -> disposable DB. All transport/status/delay injections are labelled.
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
const png = await readFile(resolve('database/fixtures/borrow/seed-borrow-01.png'))
const files = Array.from({ length: 5 }, (_, i) => ({ name: `return-${i+1}.png`, mimeType: 'image/png', buffer: Buffer.concat([png, Buffer.from(`return-order-${i}`)]) }))
let checks = 0, writes = 0
const runtimeErrors = []
page.on('pageerror', e => runtimeErrors.push(e.message))
page.on('request', r => { if (r.method() === 'POST' && r.url().endsWith('/return.php')) writes++ })
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
const row = () => page.locator(`tr[data-id="${fixture.id}"]`)
const dialog = () => page.getByRole('dialog', { name: 'Trả thiết bị' })
const submit = () => dialog().getByRole('button', { name: 'Trả', exact: true })
const cancel = () => dialog().getByRole('button', { name: 'Hủy', exact: true })
const close = () => dialog().getByRole('button', { name: 'Đóng hộp thoại' })
async function login(email = 'user03@example.invalid', password = 'UserDemo123') {
  await page.goto(`${base}/#/login`)
  await page.getByLabel('Người dùng').fill(email); await page.getByLabel('Mật khẩu', { exact: true }).fill(password)
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.getByRole('heading', { name: email === 'admin001' ? 'Trang chủ quản trị' : 'Trang chủ người dùng', exact: true }).waitFor()
}
async function logout() {
  await page.locator('.account-trigger').click(); await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).waitFor()
}
async function list() { await page.getByTestId('device-count').waitFor(); await row().waitFor() }
async function search() {
  await page.goto(`${base}/#/user/devices`); await page.getByTestId('device-count').waitFor()
  await page.locator('#device-keyword').fill(fixture.tag); await page.getByRole('search').getByRole('button', { name: 'Tìm kiếm' }).click(); await list()
}
async function borrow() {
  await row().getByRole('button', { name: 'Mượn', exact: true }).click()
  const popup = page.getByRole('dialog', { name: 'Mượn thiết bị' })
  await popup.locator('#loan-classroom:enabled').waitFor()
  await popup.locator('#loan-classroom').selectOption('1')
  await popup.locator('#loan-start_transaction_plan').fill('2026-01-01T08:00')
  await popup.locator('#loan-end_transaction_plan').fill('2026-01-01T09:00')
  await popup.locator('#loan-note').fill('Original read-only borrow note')
  await popup.locator('#loan-image').setInputFiles(files)
  const response = page.waitForResponse(r => r.url().endsWith('/borrow.php') && r.request().method() === 'POST')
  await popup.getByRole('button', { name: 'Mượn', exact: true }).click()
  const result = await (await response).json(); assert.equal(result.code, 201)
  await popup.waitFor({ state: 'detached' }); await list()
  return result.data
}
async function open() { await row().getByRole('button', { name: 'Trả', exact: true }).click(); await dialog().locator('#loan-image:enabled').waitFor() }
async function fill(count = 5) { await dialog().locator('#loan-note').fill('Return popup draft'); await dialog().locator('#loan-image').setInputFiles(files.slice(0, count)) }
async function shot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  await dialog().evaluate(el => { el.scrollTop = 0 })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name) })
  await dialog().evaluate(el => { el.scrollTop = el.scrollHeight })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name.replace('.png', '-files.png')) })
}
async function adminRead(endpoint) {
  const admin = await browser.newContext()
  try {
    const session = (await (await admin.request.get(`${api}/session.php`)).json()).data
    const result = await admin.request.post(`${api}/login.php`, { headers: { 'X-CSRF-Token': session.csrf_token }, data: { login: 'admin001', password: 'AdminDemo123' } })
    assert.equal(result.status(), 200)
    const response = await admin.request.get(`${api}/${endpoint}`); assert.equal(response.status(), 200)
    return (await response.json()).data
  } finally { await admin.close() }
}
try {
  await page.addInitScript(() => {
    const native = window.fetch.bind(window)
    window.fetch = async (...args) => {
      const response = await native(...args)
      if (window.holdReturn && String(args[0]).endsWith('/return.php') && args[1]?.method === 'POST') { window.returnCommitted = response.status; await window.returnGate }
      return response
    }
    window.createdUrls = []; window.revokedUrls = []
    const create = URL.createObjectURL.bind(URL), revoke = URL.revokeObjectURL.bind(URL)
    URL.createObjectURL = file => { const url = create(file); window.createdUrls.push(url); return url }
    URL.revokeObjectURL = url => { window.revokedUrls.push(url); revoke(url) }
  })
  await login(); await search(); await page.getByLabel('Số dòng mỗi trang').selectOption('20'); await list()
  const loan = await borrow(), url = page.url()
  const historyBefore = await adminRead(`history.php?id=${loan.id}`), overviewBefore = await adminRead('dashboard.php')
  check(historyBefore.returned_date === null && historyBefore.borrow_image.file_name === loan.borrow_images[0].file_name, 'real popup borrow -> History open with phase1 first image')
  const initialWrites = writes
  await open(); await fill()
  check(page.url() === url && (await dialog().innerText()).includes(fixture.code), 'correct own transaction opens return popup in place')
  check(await dialog().locator('.original-loan img').count() === 5 && await dialog().locator('select, input[type="datetime-local"]').count() === 0, 'all five original photos and immutable room/time/note are read-only')
  check((await dialog().locator('.original-loan').innerText()).includes('Original read-only borrow note'), 'original borrow note survives into return popup')
  check(await dialog().locator('figure img').count() === 5 && await dialog().locator('#loan-image').getAttribute('multiple') !== null, 'return accepts multiple Files and renders five ordered previews')
  await cancel().focus(); await page.keyboard.press('Tab'); check(await close().evaluate(el => el === document.activeElement), 'return Tab focus wraps within dialog')
  await close().focus(); await page.keyboard.press('Shift+Tab'); check(await cancel().evaluate(el => el === document.activeElement), 'return ShiftTab focus wraps within dialog')
  await cancel().click(); await dialog().waitFor({ state: 'detached' })
  check(writes === initialWrites && await row().getByRole('button', { name: 'Trả', exact: true }).evaluate(el => el === document.activeElement), 'Cancel does not write and restores return trigger focus')
  check(await page.evaluate(() => window.createdUrls.every(url => window.revokedUrls.includes(url))), 'Cancel revokes all borrow and return objectURLs')
  for (const mode of ['close', 'backdrop', 'escape']) {
    await open(); await fill(1)
    if (mode === 'close') await close().click()
    if (mode === 'backdrop') await page.mouse.click(2,2)
    if (mode === 'escape') await page.keyboard.press('Escape')
    await dialog().waitFor({ state: 'detached' }); check(writes === initialWrites, `${mode} return dismissal sends zero POSTs`)
  }
  await open(); await submit().click(); await dialog().locator('#loan-image-error').waitFor()
  check(writes === initialWrites, 'zero return photos rejected without POST')
  await fill(); await dialog().locator('#loan-image').setInputFiles([...files, files[0]]); await submit().click()
  check((await dialog().locator('#loan-image-error').innerText()).includes('1 đến 5') && writes === initialWrites, 'six return photos rejected locally')
  for (const bad of [{name:'bad.gif',mimeType:'image/gif',buffer:png},{name:'large.png',mimeType:'image/png',buffer:Buffer.alloc(5242881)}]) {
    await dialog().locator('#loan-image').setInputFiles(bad); await submit().click()
    check(await dialog().locator('#loan-image-error').isVisible() && writes === initialWrites, `invalid ${bad.name} return file never posts`)
  }
  await fill(); await page.setViewportSize({ width:390, height:844 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'mobile return popup fits viewport without horizontal overflow')
  await shot('mobile.png'); await page.setViewportSize({ width:1440, height:1000 }); await shot('desktop.png')
  // Injection: indexed422, known rejection retains actual browser Files and notes.
  await page.route('**/app/controller/return.php', route => route.request().method() === 'POST'
    ? route.fulfill({ status:422, contentType:'application/json', body:JSON.stringify({success:false,code:422,message:'Fixture validation',data:null,errors:{'images.3':'Ảnh trả thứ tư không hợp lệ'}}) }) : route.continue())
  await submit().click(); await dialog().getByText('Ảnh trả thứ tư không hợp lệ', { exact:true }).waitFor()
  check(await dialog().locator('#loan-image').evaluate(el => el.files.length) === 5 && await dialog().locator('#loan-note').inputValue() === 'Return popup draft', 'return422 retains all five Files and note with indexed error')
  await page.unroute('**/app/controller/return.php')
  // Unknown transport injection: no actual return reaches PHP, no automatic replay.
  await page.route('**/app/controller/return.php', route => route.request().method() === 'POST' ? route.abort('failed') : route.continue())
  const beforeUnknown = writes
  await submit().click(); await dialog().getByRole('alert').filter({ hasText:'Chưa xác định' }).waitFor()
  check(await submit().isDisabled() && await cancel().isDisabled() && await close().isDisabled(), 'unknown return locks submit/Cancel/close')
  await page.keyboard.press('Escape'); await page.mouse.click(2,2)
  check(await dialog().isVisible() && writes === beforeUnknown+1 && await dialog().locator('#loan-image').evaluate(el => el.files.length) === 5, 'unknown return cannot dismiss or resend and retains five Files')
  await page.unroute('**/app/controller/return.php'); await dialog().getByRole('button', {name:'Đối soát danh sách'}).click(); await list()
  check(await dialog().count() === 0 && writes === beforeUnknown+1 && await row().getByRole('button',{name:'Trả',exact:true}).isVisible(), 'explicit reconciliation GETs actual still-open loan without replay')
  await open(); await fill()
  await page.locator('#device-keyword').evaluate(el => { el.value='unsent-do-not-apply'; el.dispatchEvent(new Event('input',{bubbles:true})) })
  await page.evaluate(() => { window.returnGate = new Promise(resolve => {window.releaseReturn=resolve}); window.holdReturn=true })
  const beforeCommit = writes, responsePromise = page.waitForResponse(r => r.url().endsWith('/return.php') && r.request().method()==='POST' && r.status()===200)
  await submit().evaluate(el => {el.click();el.click()}); const response = await responsePromise
  await page.waitForFunction(() => window.returnCommitted === 200)
  check(writes === beforeCommit+1 && await cancel().isDisabled() && await close().isDisabled(), 'double click sends exactly one real return; busy blocks dismissal after commit')
  await page.keyboard.press('Escape'); await page.mouse.click(2,2); check(await dialog().isVisible(), 'busy return stays open until committed response delivered')
  await page.evaluate(() => {window.holdReturn=false;window.releaseReturn()})
  const returned = (await response.json()).data
  await dialog().waitFor({state:'detached'}); await list()
  check(returned.return_images.length === 5 && JSON.stringify(returned.borrow_images) === JSON.stringify(loan.borrow_images), 'actual return contains five phase2 images and preserves every phase1 image')
  check(await row().getByRole('button',{name:'Mượn',exact:true}).isVisible() && await row().getByRole('button',{name:'Mượn',exact:true}).evaluate(el=>el===document.activeElement), 'successful return closes, refreshes free action and focuses refreshed row')
  check(await page.getByLabel('Số dòng mỗi trang').inputValue()==='20' && (await page.locator('.catalog-summary').innerText()).includes(fixture.tag), 'return success retains applied filter/page size, not unsent draft')
  for (let i=0;i<5;i++) {
    const stored=await context.request.get(`http://127.0.0.1:8000/web/borrow/${returned.return_images[i].file_name}`)
    assert.deepEqual(await stored.body(),files[i].buffer)
    const original=await context.request.get(`http://127.0.0.1:8000/web/borrow/${loan.borrow_images[i].file_name}`)
    assert.deepEqual(await original.body(),files[i].buffer)
  }
  check(true,'stored phase2 byte order is correct and original phase1 bytes are intact')
  const historyAfter=await adminRead(`history.php?id=${loan.id}`), overviewAfter=await adminRead('dashboard.php')
  check(historyAfter.returned_date===returned.returned_date && historyAfter.return_image.file_name===returned.return_images[0].file_name && historyAfter.borrow_image.file_name===loan.borrow_images[0].file_name && !historyAfter.is_overdue, 'History after popup return reads committed time and correct first image for each phase')
  check(overviewAfter.summary.open_loans===overviewBefore.summary.open_loans-1 && overviewAfter.summary.overdue_loans===overviewBefore.summary.overdue_loans-1,'dashboard open/overdue decrease exactly once after return')
  // Own-only GET and late identity lifecycle; no fake client user_id is sent.
  const nextLoan=await borrow(); await logout(); await login('user04@example.invalid'); await search()
  check(await row().locator('[data-action]').count()===0, 'other User cannot see return action for borrowed fixture')
  check((await context.request.get(`${api}/return.php?transaction_id=${nextLoan.id}`)).status()===404, 'other User GET of return details is private404')
  await logout(); await login(); await search(); await open(); await fill()
  const token=(await (await context.request.get(`${api}/session.php`)).json()).data.csrf_token
  await context.request.post(`${api}/logout.php`,{headers:{'X-CSRF-Token':token},data:{}})
  await submit().click(); await page.getByRole('button',{name:'Đăng nhập',exact:true}).waitFor()
  check(await dialog().count()===0 && await page.locator('#loan-note').count()===0,'actual session loss clears return popup and Files')
  await login(); await search()
  // Injection: real authorized GET delayed past route unmount.
  let releaseGet; const getGate=new Promise(resolve=>{releaseGet=resolve})
  await page.route('**/app/controller/return.php?**',async route=>{const response=await route.fetch();await getGate;await route.fulfill({response})})
  await row().getByRole('button',{name:'Trả',exact:true}).click(); await dialog().waitFor()
  await page.evaluate(()=>{location.hash='#/user'}); await page.getByRole('heading',{name:'Trang chủ người dùng',exact:true}).waitFor()
  releaseGet(); await page.unroute('**/app/controller/return.php?**'); await search()
  check(await dialog().count()===0 && await page.locator('#loan-note').count()===0,'late return GET after unmount cannot restore popup/draft')
  await open(); await fill(1)
  await page.evaluate(()=>{window.returnCommitted=null;window.returnGate=new Promise(resolve=>{window.releaseReturn=resolve});window.holdReturn=true})
  await submit().click(); await page.waitForFunction(()=>window.returnCommitted===200)
  await page.evaluate(()=>{location.hash='#/user'}); await page.getByRole('heading',{name:'Trang chủ người dùng',exact:true}).waitFor()
  await page.evaluate(()=>{window.holdReturn=false;window.releaseReturn()}); await search()
  check(await dialog().count()===0 && await row().getByRole('button',{name:'Mượn',exact:true}).isVisible(),'committed return response after unmount cannot revive popup; list reflects real commit')
  check(await page.evaluate(()=>window.createdUrls.every(url=>window.revokedUrls.includes(url))),'all return previews revoked across success/identity/unmount')
  check(runtimeErrors.length===0,`no browser runtime errors: ${runtimeErrors.join(';')}`)
  console.log(`Completed ${checks} return popup browser checks; tagged fixture cleanup belongs to caller.`)
} finally { await browser.close() }
