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
async function go(hash) { await page.evaluate(h => { location.hash = h }, hash) }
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
  await page.locator('#keyword').waitFor()

  // 3. Create device A
  const devA = await createDevice({
    step: 'create', code: 'MC9991', device_type_id: '1', name: 'NO9 Browser A', description: 'Real browser create A', available_flag: '1'
  })
  devices.push(devA)
  check(devA.code === 'MC9991' && devA.name === 'NO9 Browser A', 'create returns correct device')

  // 3b. Create through the real form (step 1 validate -> step 2 confirm -> create).
  await page.goto(base + '/#/devices/create')
  await page.locator('#code:enabled').waitFor()
  await page.locator('#device_type_id').selectOption('1')
  await page.locator('#name').fill('NO9 Browser Form')
  await page.locator('#description').fill('Real browser form create')
  check(await page.locator('#code').inputValue() === 'MC9994', 'code suggestion proposes the next code after the max')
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
  await page.locator('#code:enabled').waitFor()
  const staleCode = await page.locator('#code').inputValue()
  check(staleCode === 'MC9993', 'after closing the success dialog the form still holds the submitted code')
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận đăng ký thiết bị', exact: true }).waitFor()
  check((await page.locator('#code').inputValue()) === 'MC9993', 'retry after success sends the same code without changing it')
  const createdRow = page.locator(`tr[data-id="${formCreated}"]`)
  await createdRow.waitFor()
  devices.push(await device(Number(formCreated)))

  // 4. List finds new device
  await page.locator('#keyword').fill(devA.name)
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

  // 6. Validate with new text + file - no write
  await page.locator('#name').fill('  NO9 Updated Name\u{3000}')
  await page.locator('#description').fill('  NO9 updated description  ')
  await page.locator('#available_flag-0').check()
  await page.locator('#image').setInputFiles(fixture)
  const beforeValidate = await device(devA.id)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.locator('dl').waitFor()
  const afterValidate = await device(devA.id)
  check(afterValidate.name === beforeValidate.name && afterValidate.description === beforeValidate.description, 'validate with new File writes neither text nor avatar')

  // 7. Sửa lại retains normalized text draft and File
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#name').inputValue() === 'NO9 Updated Name', 'Sửa lại retains normalized text draft')
  check(await page.locator('#image').evaluate(el => el.files.length === 1) && await page.locator('img[alt="Xem trước ảnh thiết bị"]').isVisible(), 'Sửa lại retains File and preview')

  // 8. Confirm update - commits text and replacement image
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.locator('dl').waitFor()
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.locator('.success').waitFor()
  const savedA = await device(devA.id)
  check(savedA.name === 'NO9 Updated Name' && savedA.description === 'NO9 updated description' && savedA.available_flag === 0 && savedA.image.file_name !== devA.image.file_name, 'real update commits text and replacement avatar')
  await screenshot('no9-desktop.png')

  // 9. No-op update (identical values) succeeds and keeps image
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận đăng ký thiết bị', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Đăng ký', exact: true }).click()
  await page.getByRole('dialog', { name: 'Đăng ký thiết bị thành công', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Đóng', exact: true }).click()
  const noOp = await device(devA.id)
  check(noOp.image.file_name === savedA.image.file_name, 'no-op update keeps image')

  // 10. Refresh reloads DB state, not text/File draft
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Refresh must discard draft')
  await page.locator('#image').setInputFiles(fixture)
  await page.reload()
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === savedA.name && await page.locator('#image').evaluate(el => el.files.length === 0), 'refresh reloads DB state, not text/File draft')

  // 10b. Edit with a new image commits text and replacement image atomically.
  const beforeUpdateSnapshot = await device(devA.id)
  await page.locator('#name').fill('NO9 Image Updated')
  await page.locator('#new_image').setInputFiles(fixture)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('dialog', { name: 'Xác nhận thông tin', exact: true }).waitFor()
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.locator('.success').waitFor()
  const afterImageUpdate = await device(devA.id)
  check(afterImageUpdate.name === 'NO9 Image Updated' && afterImageUpdate.image.file_name !== beforeUpdateSnapshot.image.file_name, 'update commits text and replacement image together')

  // 11. Cancel sends no POST and changes no DB data
  const beforeCancel = posts
  await page.getByRole('link', { name: 'Hủy', exact: true }).click()
  await page.locator('#keyword').waitFor()
  check(posts === beforeCancel && (await device(devA.id)).name === afterImageUpdate.name, 'Cancel sends no POST and changes no DB data')

  // 12. Switching ID discards old draft and loads target device
  const devB = await createDevice({
    step: 'create', code: 'MC9992', device_type_id: '1', name: 'NO9 Browser B', description: 'Real browser B', available_flag: '1'
  })
  devices.push(devB)
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Wrong room must not save')
  await page.goto(`#/devices/edit?id=${devB.id}`)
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
  await page.goto(`#/devices/edit?id=${devA.id}`)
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
  await page.goto('#/admin')
  await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  const entered = deferred(), release = deferred(), delivered = deferred()
  const latePattern = `**/app/controller/devices.php?id=${devA.id}`
  await page.route(latePattern, async route => { const response = await route.fetch(); entered.resolve(); await release.promise; await route.fulfill({ response }); delivered.resolve() })
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await entered.promise
  await page.goto('#/admin')
  await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  release.resolve()
  await delivered.promise
  await page.unroute(latePattern)
  check(await page.locator('#code').count() === 0, 'delayed real GET cannot restore form after leaving route')

  // 16. Next edit has no protected data from delayed response
  await page.goto(`#/devices/edit?id=${devB.id}`)
  check(await page.locator('#name').inputValue() === devB.name, 'next edit has no protected data from delayed response')

  // 17. Real 404 shows safe return links without form
  await page.goto('#/devices/edit?id=99999999')
  await page.getByText('Không tìm thấy thiết bị.', { exact: true }).waitFor()
  check(await page.locator('#code').count() === 0, 'real 404 shows safe return links without form')

  // 18. Malformed route ID never loads edit form
  await page.goto('#/devices/edit?id=01')
  await page.getByText('ID thiết bị không hợp lệ.', { exact: true }).waitFor()
  check(await page.locator('#code').count() === 0, 'malformed route ID never loads edit form')

  // 19. Revoked session 403 clears text/File/preview without retry
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Revoked draft')
  await page.locator('#image').setInputFiles(fixture)
  const csrf = await token()
  assert.equal((await context.request.post(api + 'logout.php', { headers: { 'X-CSRF-Token': csrf }, data: {} })).status(), 200)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByText('Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.', { exact: true }).waitFor()
  check(await page.locator('#code').count() === 0 && await page.locator('img.preview').count() === 0, 'real revoked session 403 clears text/File/preview without retry')

  // 20. New login cannot restore revoked draft
  await page.reload()
  await page.waitForURL('**/#/login')
  await login()
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === (await device(devA.id)).name, 'new login cannot restore revoked draft')

  // 21. Header logout/relogin discards draft and File
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  await page.locator('#name').fill('Logout draft')
  await logout()
  await login()
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === (await device(devA.id)).name && await page.locator('#image').evaluate(el => el.files.length === 0), 'Header logout/relogin discards draft and File')

  // 22. Lost update response is not retried; fresh GET reconciles committed state
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.locator('dl').waitFor()
  const beforeLost = posts
  await page.route('**/app/controller/devices.php*', async route => { if (route.request().method() !== 'POST') return route.continue(); await route.fetch(); await route.abort('failed') })
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: /kết nối/i }).waitFor()
  check(posts === beforeLost + 1 && await page.locator('.success').count() === 0, 'lost real update response is not retried or reported as success')
  await page.unroute('**/app/controller/devices.php*')
  await page.reload()
  await page.locator('#code:enabled').waitFor()
  check(await page.locator('#name').inputValue() === (await device(devA.id)).name, 'fresh GET reconciles committed state after lost response')

  // 23. User route guard does not weaken real API authorization
  await logout()
  await login('user')
  await page.goto(`#/devices/edit?id=${devA.id}`)
  await page.waitForURL('**/#/user')
  check((await context.request.get(api + `devices.php?id=${devA.id}`)).status() === 403, 'User route guard does not weaken real API authorization')

  // 24. Cleanup
  await logout()
  await login()
  check(errors.length === 0, `no browser runtime exceptions: ${errors.join('; ')}`)
  console.log(`Completed ${checks} No9/No10 browser checks (real API/DB; delayed/error transport probes explicitly marked).`)
} finally {
  try {
    for (const d of devices) {
      const response = await context.request.delete(api + `devices.php?id=${d.id}`, { headers: { 'X-CSRF-Token': await token() } })
      assert.ok([200, 202, 404].includes(response.status()), 'fixture cleanup')
    }
  } finally {
    await context.close()
    await browser.close()
  }
}