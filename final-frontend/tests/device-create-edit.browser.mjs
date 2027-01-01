// No9/No10 acceptance: run ONLY against a disposable seeded DB/API. No application dependency added.
// Real login, GET/validate/update/list/delete; interception is confined to delayed/error responses.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set NO1_PLAYWRIGHT_MODULE to external playwright-core/index.mjs')
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
const page = await context.newPage()
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const api = process.env.NO1_BROWSER_API || 'http://127.0.0.1:8000/app/controller/'
const fixture = resolve('database/fixtures/device/seed-device-01.png')
const errors = [], devices = []
let checks = 0, posts = 0
const check = (ok, label) => { assert.ok(ok, label); checks++; console.log(`PASS: ${label}`) }
page.on('pageerror', e => errors.push(e.message))
page.on('request', r => { if (r.method() === 'POST' && r.url().includes('devices.php')) posts++ })
async function go(hash) {
  if (await page.evaluate(h => location.hash === h, hash)) await page.reload()
  else await page.evaluate(h => { location.hash = h }, hash)
}
async function login(role = 'admin') {
  await page.locator('#login-field:enabled').fill(role === 'admin' ? 'admin001' : 'user01@example.invalid')
  await page.locator('#password-field').fill(role === 'admin' ? 'AdminDemo123' : 'UserDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.waitForURL(`**/#/${role}`)
}
async function logout() {
  await page.locator('.account-trigger').click()
  await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
  await page.waitForURL('**/#/login')
}
async function token() { return (await (await context.request.get(api + 'session.php')).json()).data.csrf_token }
async function device(id) { return (await (await context.request.get(api + `devices.php?id=${id}`)).json()).data }
async function createDevice(data, file = fixture) {
  const response = await context.request.post(api + 'devices.php', {
    headers: { 'X-CSRF-Token': await token() },
    multipart: { ...data, image: { name: 'fixture.png', mimeType: 'image/png', buffer: await (await import('node:fs/promises')).readFile(file) } }
  })
  assert.equal(response.status(), 201)
  return (await response.json()).data
}
async function screenshot(name) {
  if (process.env.NO1_SCREENSHOTS) {
    await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
    // A sticky Header photographed after scrolling can otherwise cover a field
    // in a full-page capture even though it remains reachable in the browser.
    await page.evaluate(() => window.scrollTo(0, 0))
    await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
  }
}
const deferred = () => { let resolve; const promise = new Promise(r => { resolve = r }); return { promise, resolve } }
const isNumericId = value => /^[1-9][0-9]*$/.test(String(value ?? '').trim())
try {
  // 1. Guest deep link never renders protected form
  await page.goto(base + '/#/devices/create')
  await page.waitForURL('**/#/login')
  check(await page.locator('#code').count() === 0, 'guest deep link create never renders protected form')

  await page.goto(base + '/#/devices/edit?id=1')
  await page.waitForURL('**/#/login')
  check(await page.locator('#code').count() === 0, 'guest deep link edit never renders protected form')

  // 2. Admin login
  await login()
  await page.goto(base + '/#/devices')
  await page.locator('#device-keyword').waitFor()

  // 3. Create device A
  const devA = await createDevice({
    step: 'create', code: 'MC9991', device_type_id: '1', name: 'NO9 Browser A', description: 'Real browser create A', available_flag: '1'
  })
  devices.push(devA)
  check(devA.code === 'MC9991' && devA.name === 'NO9 Browser A', 'create returns correct device')

  // 3b. Create through the real form (step 1 validate -> step 2 confirm -> create).
  await page.goto(base + '/#/devices/create')
  await page.locator('#code:enabled').waitFor()
  await page.locator('#device_type_id:enabled option[value="1"]').waitFor({ state: 'attached' })
  await page.locator('#device_type_id').selectOption('1')
  // Native maxlength counts UTF-16, not the API's NFC Unicode code points.
  // Use actual keyboard insertion (not reactive assignment) to catch truncation.
  await page.locator('#name').focus()
  await page.keyboard.insertText('😀'.repeat(100))
  check(await page.locator('#name').inputValue() === '😀'.repeat(100), 'native create input accepts 100 non-BMP Unicode characters')
  await page.locator('#name').fill('')
  await page.keyboard.insertText('e\u0301'.repeat(100))
  check(await page.locator('#name').inputValue() === 'e\u0301'.repeat(100), 'native create input does not truncate before NFC normalization')
  await page.locator('#name').fill('NO9 Browser Form')
  await page.locator('#description').fill('Real browser form create')
  await page.waitForFunction(() => /^[A-Z0-9]{6}$/.test(document.querySelector('#code')?.value || ''))
  const suggested = (await (await context.request.get(api + 'devices.php?suggest_code=1&device_type_id=1')).json()).data.code
  check(await page.locator('#code').inputValue() === suggested, 'form uses API max-numeric-suffix suggestion')
  await page.locator('#code').fill('MC9993')
  await page.locator('#image').setInputFiles(fixture)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận đăng ký thiết bị', exact: true }).waitFor()
  check((await page.locator('#code').inputValue()) === 'MC9993', 'step 2 confirms the edited code')
  await page.getByRole('button', { name: 'Đăng ký', exact: true }).click()
  await page.getByRole('dialog', { name: 'Đăng ký thiết bị thành công', exact: true }).waitFor()
  const formCreated = (await page.getByRole('dialog', { name: 'Đăng ký thiết bị thành công', exact: true }).locator('strong').innerText()).trim()
  check(isNumericId(formCreated), 'form create shows the created id')
  await page.getByRole('button', { name: 'Đóng', exact: true }).click()
  check(await page.getByRole('heading', { name: '3. Hoàn tất', exact: true }).isVisible() && !(await page.locator('#code').isVisible()), 'closing success leaves terminal step 3, not a duplicate create form')
  devices.push(await device(Number(formCreated)))
  await go('#/devices')
  await page.locator('#device-keyword').waitFor()

  // 4. List finds new device
  await page.locator('#device-keyword').fill(devA.name)
  await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click()
  const rowA = page.locator(`tr[data-id="${devA.id}"]`)
  await rowA.waitFor()
  check(await rowA.getByRole('link', { name: 'Sửa', exact: true }).getAttribute('href') === `#/devices/edit?id=${devA.id}`, 'filtered list links Edit to correct device ID')

  // 5. Edit device A - load detail
  await rowA.getByRole('link', { name: 'Sửa', exact: true }).click()
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#code').inputValue() === devA.code, 'GET pre-fills selected device code')
  check(await page.locator('#device_type_id').inputValue() === '1', 'GET pre-fills device type')
  check(await page.locator('#name').inputValue() === devA.name, 'GET pre-fills name')

  // Verify the real edit input and server boundary with 100/101 code points.
  await page.locator('#name').fill('')
  await page.locator('#name').focus()
  await page.keyboard.insertText('😀'.repeat(101))
  check(await page.locator('#name').inputValue() === '😀'.repeat(101), 'native edit input preserves over-limit text for a visible validation error')
  const unicodePosts = posts
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  check(posts === unicodePosts && await page.locator('#name-error').isVisible(), '101 Unicode characters are rejected locally, not silently truncated')
  await page.locator('#name').fill('😀'.repeat(100))
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  check((await device(devA.id)).name === devA.name, '100 Unicode characters pass real server validate without writing')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()

  // 6. Validate with new text + file - no write
  await page.locator('#name').fill('  NO9 Updated Name\u{3000}')
  await page.locator('#description').fill('  NO9 updated description  ')
  await page.locator('#available_flag-0').check()
  await page.locator('#new_image').setInputFiles(fixture)
  const beforeValidate = await device(devA.id)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  const afterValidate = await device(devA.id)
  check(afterValidate.name === beforeValidate.name && afterValidate.description === beforeValidate.description, 'validate with new File writes neither text nor avatar')

  // 7. Sửa lại retains normalized text draft and File
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#name').inputValue() === 'NO9 Updated Name', 'Sửa lại retains normalized text draft')
  check(await page.locator('#new_image').evaluate(el => el.files.length === 1) && await page.locator('img[alt="Xem trước ảnh mới 1"]').isVisible(), 'Sửa lại retains File and preview')

  // 8. Confirm update - commits text and appends an image (no implicit replacement)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.locator('.success').waitFor()
  const savedA = await device(devA.id)
  check(savedA.name === 'NO9 Updated Name' && savedA.description === 'NO9 updated description' && savedA.available_flag === 0 && savedA.image.file_name === devA.image.file_name && savedA.images.length === devA.images.length + 1 && savedA.images.at(-1).sort_order === Math.max(...devA.images.map(image => image.sort_order)) + 1, 'real update commits text and appends image while retaining the primary thumbnail')
  await screenshot('no9-desktop.png')

  // 9. No-op update (identical values) succeeds and keeps image
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.locator('.success').waitFor()
  const noOp = await device(devA.id)
  check(noOp.image.file_name === savedA.image.file_name, 'no-op update keeps image')

  // 10. Refresh reloads DB state, not text/File draft
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Refresh must discard draft')
  await page.locator('#new_image').setInputFiles(fixture)
  await page.reload()
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === savedA.name && await page.locator('#new_image').evaluate(el => el.files.length === 0), 'refresh reloads DB state, not text/File draft')

  // 10b. Edit with a new image commits text and appended image atomically.
  const beforeUpdateSnapshot = await device(devA.id)
  await page.locator('#name').fill('NO9 Image Updated')
  await page.locator('#new_image').setInputFiles(fixture)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.locator('.success').waitFor()
  const afterImageUpdate = await device(devA.id)
  check(afterImageUpdate.name === 'NO9 Image Updated' && afterImageUpdate.image.file_name === beforeUpdateSnapshot.image.file_name && afterImageUpdate.images.length === beforeUpdateSnapshot.images.length + 1, 'update commits text and appended image together without deleting retained images')

  // 11. Cancel sends no POST and changes no DB data
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  const beforeCancel = posts
  await page.getByRole('link', { name: 'Hủy', exact: true }).click()
  await page.locator('#device-keyword').waitFor()
  check(posts === beforeCancel && (await device(devA.id)).name === afterImageUpdate.name, 'Cancel sends no POST and changes no DB data')

  // 12. Switching ID discards old draft and loads target device
  const devB = await createDevice({
    step: 'create', code: 'MC9992', device_type_id: '1', name: 'NO9 Browser B', description: 'Real browser B', available_flag: '1'
  })
  devices.push(devB)
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Wrong room must not save')
  await go(`#/devices/edit?id=${devB.id}`)
  await page.waitForFunction(name => document.querySelector('#name')?.value === name, devB.name)
  check(await page.locator('#name').inputValue() === devB.name, 'switching ID discards old draft and loads target device')

  // 13. Double click sends one real validate/update request
  for (const [button, stepName, nextSelector] of [['Xác nhận', 'validate', 'dl'], ['Cập nhật', 'update', '.success']]) {
    const entered = deferred(), release = deferred()
    let intercepted = 0
    const pattern = '**/app/controller/devices.php*'
    const handler = async route => {
      if (route.request().method() !== 'POST') return route.continue()
      intercepted++
      const response = await route.fetch()
      entered.resolve()
      await release.promise
      await route.fulfill({ response })
    }
    await page.route(pattern, handler)
    await page.getByRole('button', { name: button, exact: true }).evaluate(el => { el.click(); el.click() })
    await entered.promise
    check(intercepted === 1, `double click sends one real ${stepName} request`)
    release.resolve()
    await page.locator(nextSelector).waitFor()
    await page.unroute(pattern, handler)
  }

  // 14. Mobile viewport no horizontal overflow
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.setViewportSize({ width: 375, height: 812 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px edit form has no horizontal overflow')
  await screenshot('no9-mobile.png')
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px confirmation has no horizontal overflow')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  await page.setViewportSize({ width: 1440, height: 1000 })
  await screenshot('no9-desktop.png')

  // 15. Delayed real GET cannot restore form after leaving route
  await go('#/admin')
  await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  const entered = deferred(), release = deferred(), delivered = deferred()
  const latePattern = `**/app/controller/devices.php?id=${devA.id}`
  await page.route(latePattern, async route => { const response = await route.fetch(); entered.resolve(); await release.promise; await route.fulfill({ response }); delivered.resolve() })
  await go(`#/devices/edit?id=${devA.id}`)
  await entered.promise
  await go('#/admin')
  await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  release.resolve()
  await delivered.promise
  await page.unroute(latePattern)
  check(await page.locator('#code').count() === 0, 'delayed real GET cannot restore form after leaving route')

  // 16. Next edit has no protected data from delayed response
  await go(`#/devices/edit?id=${devB.id}`)
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === devB.name, 'next edit has no protected data from delayed response')

  // 17. Real 404 shows safe return links without form
  await go('#/devices/edit?id=99999999')
  await page.waitForURL('**/#/devices')
  await page.locator('#device-keyword').waitFor()
  check(await page.locator('#code').count() === 0 && await page.getByText('Không tìm thấy thiết bị hoặc bản ghi đã bị xóa.', { exact: true }).isVisible(), 'real 404 returns safely with visible missing-device notice')

  // 18. Malformed route ID never loads edit form or sends device/options reads.
  const invalidReads = []
  const recordInvalidReads = r => { if (/\/(devices|device_type_options)\.php/.test(r.url())) invalidReads.push(r.url()) }
  page.on('request', recordInvalidReads)
  await go('#/devices/edit?id=01')
  await page.getByText('ID thiết bị không hợp lệ.', { exact: true }).waitFor()
  check(await page.locator('#code').count() === 0 && invalidReads.length === 0, 'malformed route ID never loads edit form or calls device/options API')
  page.off('request', recordInvalidReads)

  // 19. Revoked session 403 clears text/File/preview without retry
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Revoked draft')
  await page.locator('#new_image').setInputFiles(fixture)
  const csrf = await token()
  assert.equal((await context.request.post(api + 'logout.php', { headers: { 'X-CSRF-Token': csrf }, data: {} })).status(), 200)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.waitForFunction(() => !document.querySelector('#code') && !document.querySelector('img.preview'))
  check(await page.locator('#code').count() === 0 && await page.locator('img.preview').count() === 0, 'real revoked session 403 clears text/File/preview without retry')

  // 20. New login cannot restore revoked draft
  await page.reload()
  await page.waitForURL('**/#/login')
  await login()
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === (await device(devA.id)).name, 'new login cannot restore revoked draft')

  // 21. Header logout/relogin discards draft and File
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Logout draft')
  await logout()
  await login()
  await go(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === (await device(devA.id)).name && await page.locator('#new_image').evaluate(el => el.files.length === 0), 'Header logout/relogin discards draft and File')

  // 22. Lost update response is not retried; fresh GET reconciles committed state
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  const beforeLost = posts
  await page.route('**/app/controller/devices.php*', async route => { if (route.request().method() !== 'POST') return route.continue(); await route.fetch(); await route.abort('failed') })
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: /Chưa xác định được kết quả cập nhật/ }).waitFor()
  check(posts === beforeLost + 1 && await page.locator('.success').count() === 0, 'lost real update response is not retried or reported as success')
  await page.unroute('**/app/controller/devices.php*')
  await page.reload()
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === (await device(devA.id)).name, 'fresh GET reconciles committed state after lost response')

  // 23. User route guard does not weaken real API authorization
  await logout()
  await login('user')
  await go(`#/devices/edit?id=${devA.id}`)
  await page.waitForURL('**/#/user')
  check((await context.request.get(api + `devices.php?id=${devA.id}`)).status() === 403, 'User route guard does not weaken real API authorization')

  // 24. Options transport failure/retry and same-admin 403 (no automatic write replay).
  await logout()
  await login()
  for (const editing of [false, true]) {
    let optionsFailed = false
    const optionsPattern = '**/app/controller/device_type_options.php'
    const failOptions = async route => {
      if (!optionsFailed) { optionsFailed = true; return route.abort('failed') }
      return route.continue()
    }
    await page.route(optionsPattern, failOptions)
    await go(editing ? `#/devices/edit?id=${devA.id}` : '#/devices/create')
    await page.getByRole('button', { name: 'Tải lại loại thiết bị', exact: true }).waitFor()
    if (editing) await page.locator('#code:enabled').waitFor()
    await page.locator('#name').fill('Options retry retains this draft')
    await page.locator(editing ? '#new_image' : '#image').setInputFiles(fixture)
    await page.getByRole('button', { name: 'Tải lại loại thiết bị', exact: true }).click()
    await page.locator('#device_type_id:enabled option[value="1"]').waitFor({ state: 'attached' })
    check(await page.locator('#name').inputValue() === 'Options retry retains this draft' && await page.locator(editing ? '#new_image' : '#image').evaluate(el => el.files.length === 1), `${editing ? 'edit' : 'create'} options retry preserves text and actual File input`)
    await page.unroute(optionsPattern, failOptions)
    if (!editing) {
      await page.locator('#device_type_id').selectOption('1')
      await page.locator('#description').fill('CSRF recovery')
      await page.waitForFunction(() => /^[A-Z0-9]{6}$/.test(document.querySelector('#code')?.value || ''))
      await page.locator('#code').fill('MCAB12')
    }
    let intercepted = 0
    const csrfPattern = '**/app/controller/devices.php*'
    const denyWrite = async route => {
      if (route.request().method() !== 'POST') return route.continue()
      intercepted++
      return route.fulfill({ status: 403, contentType: 'application/json', body: JSON.stringify({ success: false, code: 403, message: 'CSRF expired', data: null, errors: { csrf: 'expired' } }) })
    }
    await page.route(csrfPattern, denyWrite)
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.getByRole('button', { name: 'Kiểm tra lại phiên', exact: true }).waitFor()
    check(intercepted === 1 && !(await page.locator('#code').isVisible()), `${editing ? 'edit' : 'create'} 403 gates form and never replays POST`)
    await page.unroute(csrfPattern, denyWrite)
    await page.getByRole('button', { name: 'Kiểm tra lại phiên', exact: true }).click()
    await page.locator('#code:enabled').waitFor()
    check(await page.locator('#name').inputValue() === 'Options retry retains this draft', `${editing ? 'edit' : 'create'} verified same admin can explicitly resume preserved draft`)
  }
  // 25. Real edit type change suggests a fresh code, but accepts an alphanumeric suffix.
  await go(`#/devices/edit?id=${devB.id}`)
  await page.locator('#code:enabled').waitFor()
  const otherType = await page.locator('#device_type_id option').evaluateAll(options => options.find(o => o.value && o.value !== '1')?.value)
  assert.ok(otherType, 'seed has another device type')
  await page.locator('#device_type_id').selectOption(otherType)
  const typeSuggestion = (await (await context.request.get(api + `devices.php?suggest_code=1&device_type_id=${otherType}`)).json()).data.code
  await page.waitForFunction(code => document.querySelector('#code')?.value === code, typeSuggestion)
  check(await page.locator('#code').inputValue() === typeSuggestion, 'edit type change uses the API suggestion')
  const alphaCode = typeSuggestion.slice(0, 2) + 'Z9Q8'
  await page.locator('#code').fill(alphaCode)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận cập nhật thiết bị', exact: true }).waitFor()
  check((await device(devB.id)).device_type_id === 1, 'edit type validate remains read-only')
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.locator('.success').waitFor()
  check((await device(devB.id)).code === alphaCode && (await device(devB.id)).device_type_id === Number(otherType), 'real edit commits another type with a manually entered alphanumeric suffix')
  // 26. T5-B01 multi-image create E2E: select 3, keyboard reorder, remove, Sửa lại preserves order/preview/Files, mobile 375px, double-click, Admin/User thumbnail & no multiplication.
  await logout()
  await login()
  await go('#/devices/create')
  await page.locator('#code:enabled').waitFor()
  await page.locator('#device_type_id:enabled option[value="1"]').waitFor({ state: 'attached' })
  await page.locator('#device_type_id').selectOption('1')
  await page.waitForFunction(() => /^[A-Z0-9]{6}$/.test(document.querySelector('#code')?.value || ''))
  await page.locator('#code').fill('MC99M3')
  await page.locator('#name').fill('T5B01 Multi Browser')
  await page.locator('#description').fill('Multi-image E2E description')
  const { readFile } = await import('node:fs/promises')
  const multiBuf = await readFile(fixture)
  // Distinct bytes let the API/file assertions detect a server-side order swap,
  // not only a change in labels while every uploaded image is identical.
  const multiFiles = ['first-a.png', 'second-b.png', 'third-c.png'].map((name, index) => ({
    name, mimeType: 'image/png', buffer: Buffer.concat([multiBuf, Buffer.from(`image-${index + 1}`)]),
  }))
  await page.locator('#image').setInputFiles(multiFiles)
  check(await page.locator('.image-list .image-item').count() === 3, 'multi-image create renders 3 previews in order')
  // Keyboard reorder: bring image 2 up to position 1 (becomes thumbnail).
  await page.getByRole('button', { name: 'Đưa ảnh 2 lên', exact: true }).focus()
  await page.keyboard.press('Enter')
  check((await page.locator('.image-list .image-name').allInnerTexts()).join(',') === 'second-b.png,first-a.png,third-c.png', 'keyboard Enter reorders selected images')
  // Remove image 3 -> leaves [second-b.png, first-a.png].
  await page.getByRole('button', { name: 'Bỏ ảnh 3', exact: true }).click()
  check((await page.locator('.image-list .image-name').allInnerTexts()).join(',') === 'second-b.png,first-a.png', 'removing image preserves remaining order')
  // Step 1 mobile 375px check.
  await page.setViewportSize({ width: 375, height: 812 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px multi-image create form has no horizontal overflow')
  await screenshot('t5-b01-create-mobile.png')
  // The same read query before/after validate must still find no device.
  const multiSearchUrl = api + 'devices.php?q=MC99M3'
  const multiBefore = await (await context.request.get(multiSearchUrl)).json()
  check(multiBefore.data.pagination.total === 0, 'multi-image fixture code starts unused')
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận đăng ký thiết bị', exact: true }).waitFor()
  const multiAfterValidate = await (await context.request.get(multiSearchUrl)).json()
  check(multiAfterValidate.data.pagination.total === 0, 'real multi-image validate creates no device')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px multi-image confirm dialog has no horizontal overflow')
  check((await page.locator('.confirm-images .image-name').allInnerTexts()).join(',') === 'second-b.png,first-a.png', 'confirm dialog preserves ordered images')
  // Sửa lại retains text, Files, order, and previews.
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#name').inputValue() === 'T5B01 Multi Browser'
    && await page.locator('#image').evaluate(el => el.files.length === 2)
    && (await page.locator('.image-list .image-name').allInnerTexts()).join(',') === 'second-b.png,first-a.png', 'Sửa lại retains text, 2 Files, order, and previews')
  await page.setViewportSize({ width: 1440, height: 1000 })
  await screenshot('t5-b01-create-desktop.png')
  // Confirm and double-click Đăng ký -> exactly 1 POST create.
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận đăng ký thiết bị', exact: true }).waitFor()
  let multiPosts = 0
  const enteredMulti = deferred(), releaseMulti = deferred()
  const multiPattern = '**/app/controller/devices.php*'
  const multiHandler = async route => {
    if (route.request().method() !== 'POST') return route.continue()
    multiPosts++
    const response = await route.fetch()
    enteredMulti.resolve()
    await releaseMulti.promise
    await route.fulfill({ response })
  }
  await page.route(multiPattern, multiHandler)
  await page.getByRole('button', { name: 'Đăng ký', exact: true }).evaluate(el => { el.click(); el.click() })
  await enteredMulti.promise
  check(multiPosts === 1, 'double-click on multi-image Đăng ký sends one real POST')
  releaseMulti.resolve()
  await page.getByRole('dialog', { name: 'Đăng ký thiết bị thành công', exact: true }).waitFor()
  await page.unroute(multiPattern, multiHandler)
  const multiCreatedId = Number((await page.getByRole('dialog', { name: 'Đăng ký thiết bị thành công', exact: true }).locator('strong').innerText()).trim())
  const multiDetail = await device(multiCreatedId)
  devices.push(multiDetail)
  check(Array.isArray(multiDetail.images) && multiDetail.images.length === 2
    && multiDetail.images[0].sort_order === 1 && multiDetail.images[1].sort_order === 2
    && multiDetail.image.id === multiDetail.images[0].id, 'real multi-image create persisted 2 ordered rows and primary thumbnail')
  // Admin list shows device once with thumbnail = sort_order 1.
  await go('#/devices')
  await page.locator('#device-keyword').waitFor()
  await page.locator('#device-keyword').fill('MC99M3')
  // The new row is already present in the unfiltered page. Waiting only for its
  // presence races the search response and can count the previous page's rows.
  const filteredResponse = page.waitForResponse(response => {
    const url = new URL(response.url())
    return url.pathname.endsWith('/devices.php') && url.searchParams.get('q') === 'MC99M3'
      && response.request().method() === 'GET'
  })
  await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click()
  const filteredData = await (await filteredResponse).json()
  await page.waitForFunction(id => {
    const rows = [...document.querySelectorAll('tbody tr[data-id]')]
    return rows.length === 1 && rows[0].dataset.id === String(id)
  }, multiCreatedId)
  check(filteredData.data.pagination.total === 1 && await page.locator('tbody tr[data-id]').count() === 1, 'Admin list does not multiply multi-image device')
  const adminThumbSrc = await page.locator(`tr[data-id="${multiCreatedId}"] img.device-image`).getAttribute('src')
  check(Boolean(adminThumbSrc && adminThumbSrc.endsWith('/' + encodeURIComponent(multiDetail.images[0].file_name))), 'Admin list thumbnail uses smallest sort_order')
  const backendOrigin = new URL(api).origin
  for (const [index, expected] of [multiFiles[1], multiFiles[0]].entries()) {
    const stored = await context.request.get(`${backendOrigin}/web/device/${multiDetail.images[index].file_name}`)
    check(stored.ok() && (await stored.body()).equals(expected.buffer), `stored image ${index + 1} matches selected byte order`)
  }
  await logout()
  await login('user')
  const userMulti = await (await context.request.get(api + 'user_devices.php?q=MC99M3')).json()
  check(userMulti.data.pagination.total === 1 && userMulti.data.items.length === 1
    && userMulti.data.items[0].image.file_name === multiDetail.images[0].file_name,
  'User read-side counts multi-image device once with matching primary thumbnail')
  await go('#/user/devices')
  await page.locator('#device-keyword').waitFor()
  await page.locator('#device-keyword').fill('MC99M3')
  const userFiltered = page.waitForResponse(response => {
    const url = new URL(response.url())
    return url.pathname.endsWith('/user_devices.php') && url.searchParams.get('q') === 'MC99M3'
  })
  await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click()
  await userFiltered
  await page.waitForFunction(id => {
    const rows = [...document.querySelectorAll('tbody tr[data-id]')]
    return rows.length === 1 && rows[0].dataset.id === String(id)
  }, multiCreatedId)
  const userThumb = page.locator(`tr[data-id="${multiCreatedId}"] img.device-image`)
  check((await userThumb.getAttribute('src')).endsWith('/' + encodeURIComponent(multiDetail.images[0].file_name)),
    'User list renders the same primary thumbnail without duplicate rows')

  check(errors.length === 0, `no browser runtime exceptions: ${errors.join('; ')}`)
  console.log(`Completed ${checks} No9/No10 + T5-B01 browser checks (real API/DB; delayed/error transport probes explicitly marked).`)
} finally {
  try {
    // Cleanup must also work when a revoked/User session caused an earlier assertion.
    const session = (await (await context.request.get(api + 'session.php')).json()).data
    if (!session.authenticated || session.role !== 'admin') {
      assert.equal((await context.request.post(api + 'login.php', { headers: { 'X-CSRF-Token': await token() }, data: { login: 'admin001', password: 'AdminDemo123' } })).status(), 200)
    }
    for (const d of devices) {
      const response = await context.request.delete(api + `devices.php?id=${d.id}`, { headers: { 'X-CSRF-Token': await token() } })
      assert.ok([200, 202, 404].includes(response.status()), 'fixture cleanup')
    }
  } finally {
    await context.close()
    await browser.close()
  }
}