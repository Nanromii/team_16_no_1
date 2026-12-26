// No4 acceptance: run ONLY against a disposable seeded DB/API. No application dependency added.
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
const fixture = resolve('database/fixtures/avatar/seed-classroom-01.png')
const errors = [], rooms = []
let checks = 0, posts = 0
const check = (ok, label) => { assert.ok(ok, label); checks++; console.log(`PASS: ${label}`) }
page.on('pageerror', e => errors.push(e.message))
page.on('request', r => { if (r.method() === 'POST' && r.url().includes('classrooms.php')) posts++ })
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
async function room(id) { return (await (await context.request.get(api + `classrooms.php?id=${id}`)).json()).data }
async function edit(id) {
  await go('#/admin'); await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  await go(`#/classrooms/edit?id=${id}`); await page.locator('#edit-name:enabled').waitFor()
}
async function confirm() { await page.getByRole('button', { name: 'Xác nhận', exact: true }).click(); await page.getByRole('dialog', { name: 'Xác nhận cập nhật phòng học', exact: true }).waitFor() }
async function complete() { await page.getByRole('button', { name: 'Cập nhật', exact: true }).click(); await page.getByRole('dialog', { name: 'Cập nhật phòng học thành công', exact: true }).waitFor(); await page.getByRole('button', { name: 'Đóng', exact: true }).click() }
async function screenshot(name) { if (process.env.NO1_SCREENSHOTS) { await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true }); await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true }) } }
const deferred = () => { let resolve; const promise = new Promise(r => { resolve = r }); return { promise, resolve } }
try {
  await page.goto(base + '/#/classrooms/edit?id=1'); await page.waitForURL('**/#/login')
  check(await page.locator('#edit-name').count() === 0, 'guest deep link never renders protected form')
  await login()
  for (const suffix of ['A', 'B']) {
    const response = await context.request.post(api + 'classrooms.php', { headers: { 'X-CSRF-Token': await token() }, multipart: {
      step: 'create', name: `NO4 Browser ${suffix}`, building: 'A5', description: 'Real browser acceptance', avatar: { name: 'fixture.png', mimeType: 'image/png', buffer: await (await import('node:fs/promises')).readFile(fixture) },
    } })
    assert.equal(response.status(), 201); rooms.push((await response.json()).data)
  }
  const [a, b] = rooms
  await go('#/classrooms'); await page.locator('#keyword').fill(a.name)
  await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click()
  const row = page.locator(`tr[data-id="${a.id}"]`); await row.waitFor()
  check(await row.getByRole('link', { name: 'Sửa', exact: true }).getAttribute('href') === `#/classrooms/edit?id=${a.id}`, 'filtered real list links Edit to correct room ID')
  await row.getByRole('link', { name: 'Sửa', exact: true }).click(); await page.locator('#edit-name:enabled').waitFor()
  check(await page.locator('#edit-name').inputValue() === a.name, 'GET pre-fills selected ID')
  await page.locator('#edit-name').fill('  NO4 Browser Updated  ')
  await page.locator('#edit-description').fill('  Mô tả cập nhật thật  ')
  await page.locator('#edit-avatar').setInputFiles(fixture)
  const beforeValidate = await room(a.id)
  await confirm()
  check((await room(a.id)).name === beforeValidate.name && (await room(a.id)).avatar === a.avatar, 'validate with new File writes neither text nor avatar')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#edit-name').inputValue() === 'NO4 Browser Updated', 'Sửa lại retains normalized text draft')
  check(await page.locator('#edit-avatar').evaluate(el => el.files.length === 1) && await page.locator('img[alt="Xem trước avatar phòng học mới"]').isVisible(), 'Sửa lại retains File and preview')
  await confirm(); await complete()
  const saved = await room(a.id)
  check(saved.name === 'NO4 Browser Updated' && saved.description === 'Mô tả cập nhật thật' && saved.avatar !== a.avatar, 'real update commits text and replacement avatar')
  await page.getByRole('link', { name: 'Xem danh sách phòng học', exact: true }).click()
  await page.locator('#keyword').fill(saved.name); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click(); await row.waitFor()
  const image = row.locator('img'); await image.evaluate(el => el.decode())
  check((await image.getAttribute('src')).endsWith(saved.avatar) && await image.evaluate(el => el.naturalWidth > 0), 'filtered list reload displays saved thumbnail')
  await edit(a.id); await confirm(); await complete()
  check((await room(a.id)).avatar === saved.avatar, 'no-op browser update succeeds and keeps old avatar')
  await edit(a.id); await page.locator('#edit-name').fill('Refresh must discard draft'); await page.locator('#edit-avatar').setInputFiles(fixture)
  await page.reload(); await page.locator('#edit-name:enabled').waitFor()
  check(await page.locator('#edit-name').inputValue() === saved.name && await page.locator('#edit-avatar').evaluate(el => el.files.length === 0), 'refresh reloads DB state, not text/File draft')
  await page.locator('#edit-name').fill('Cancel must not save'); const beforeCancel = posts
  await page.getByRole('link', { name: 'Hủy', exact: true }).click(); await page.locator('#keyword').waitFor()
  check(posts === beforeCancel && (await room(a.id)).name === saved.name, 'Cancel sends no POST and changes no DB data')
  await edit(a.id); await page.locator('#edit-name').fill('Wrong room must not save'); await go(`#/classrooms/edit?id=${b.id}`)
  await page.waitForFunction(name => document.querySelector('#edit-name')?.value === name, b.name)
  check(await page.locator('#edit-name').inputValue() === b.name, 'switching ID discards old draft and loads target room')
  await confirm(); await complete()
  check((await room(a.id)).name === saved.name && (await room(b.id)).name === b.name, 'switching ID cannot write old draft into either room')
  await edit(a.id)
  for (const [button, stepName] of [['Xác nhận', 'validate'], ['Cập nhật', 'update']]) {
    const entered = deferred(), release = deferred(); let intercepted = 0
    const pattern = '**/app/controller/classrooms.php?id=*'
    const handler = async route => {
      if (route.request().method() !== 'POST') return route.continue()
      intercepted++; const response = await route.fetch(); entered.resolve(); await release.promise; await route.fulfill({ response })
    }
    await page.route(pattern, handler)
    await page.getByRole('button', { name: button, exact: true }).evaluate(el => { el.click(); el.click() })
    await entered.promise; check(intercepted === 1, `double click sends one real ${stepName} request`)
    release.resolve()
    if (stepName === 'validate') await page.getByRole('button', { name: 'Cập nhật', exact: true }).waitFor()
    else { await page.getByRole('dialog', { name: 'Cập nhật phòng học thành công', exact: true }).waitFor(); await page.getByRole('button', { name: 'Đóng', exact: true }).click() }
    await page.unroute(pattern, handler)
  }
  await edit(a.id); await page.setViewportSize({ width: 375, height: 812 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px edit form has no horizontal overflow')
  await screenshot('no4-mobile.png'); await confirm()
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '375px confirmation has no horizontal overflow')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click(); await page.setViewportSize({ width: 1440, height: 1000 }); await screenshot('no4-desktop.png')
  // A delayed real GET must not restore the previous room after route disposal.
  await go('#/admin'); await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  const entered = deferred(), release = deferred(), delivered = deferred()
  const latePattern = `**/app/controller/classrooms.php?id=${a.id}`
  await page.route(latePattern, async route => { const response = await route.fetch(); entered.resolve(); await release.promise; await route.fulfill({ response }); delivered.resolve() })
  await go(`#/classrooms/edit?id=${a.id}`); await entered.promise; await go('#/admin'); await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  release.resolve(); await delivered.promise; await page.unroute(latePattern)
  check(await page.locator('#edit-name').count() === 0, 'delayed real GET cannot restore form after leaving route')
  await edit(b.id); check(await page.locator('#edit-name').inputValue() === b.name, 'next edit has no protected data from delayed response')
  await go('#/classrooms/edit?id=99999999'); await page.getByText('Không tìm thấy phòng học.', { exact: true }).waitFor()
  check(await page.locator('#edit-name').count() === 0, 'real 404 shows safe return links without form')
  await go('#/classrooms/edit?id=01'); await page.getByText('ID phòng học không hợp lệ.', { exact: true }).waitFor()
  check(await page.locator('#edit-name').count() === 0, 'malformed route ID never loads edit form')
  await edit(a.id); await page.locator('#edit-name').fill('Revoked draft'); await page.locator('#edit-avatar').setInputFiles(fixture)
  const csrf = await token(); assert.equal((await context.request.post(api + 'logout.php', { headers: { 'X-CSRF-Token': csrf }, data: {} })).status(), 200)
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByText('Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.', { exact: true }).waitFor()
  check(await page.locator('#edit-name').count() === 0 && await page.locator('img.preview').count() === 0, 'real revoked session 403 clears text/File/preview without retry')
  await page.reload(); await page.waitForURL('**/#/login'); await login(); await edit(a.id)
  check(await page.locator('#edit-name').inputValue() === saved.name, 'new login cannot restore revoked draft')
  await page.locator('#edit-name').fill('Logout draft'); await logout(); await login(); await edit(a.id)
  check(await page.locator('#edit-name').inputValue() === saved.name && await page.locator('#edit-avatar').evaluate(el => el.files.length === 0), 'Header logout/relogin discards draft and File')
  // Strict validation contract: a 2xx envelope alone must not advance to write.
  const editPattern = '**/app/controller/classrooms.php?id=*'
  for (const [code, data] of [[200, { valid: false }], [201, { valid: true }], [200, null]]) {
    await page.route(editPattern, async route => {
      if (route.request().method() !== 'POST') return route.continue()
      await route.fulfill({ status: code, json: { success: true, code, message: 'Malformed validation probe', data, errors: {} } })
    })
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.getByRole('alert').filter({ hasText: /không đúng hợp đồng/i }).waitFor()
    check(await page.getByRole('dialog', { name: 'Xác nhận cập nhật phòng học', exact: true }).count() === 0, `validate ${code}/${JSON.stringify(data)} cannot advance`)
    await page.unroute(editPattern)
  }
  // Lost update response is LOCKED against manual retry, escape and Sửa lại.
  // A successful fresh GET discards File/draft and shows DB state, not fake success.
  await page.locator('#edit-name').fill('NO4 Lost Response Committed')
  await page.locator('#edit-avatar').setInputFiles(fixture)
  await confirm(); const beforeLost = posts
  await page.route(editPattern, async route => { if (route.request().method() !== 'POST') return route.continue(); await route.fetch(); await route.abort('failed') })
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click(); await page.getByRole('alert').filter({ hasText: /Không thể xác định/i }).waitFor()
  const updateButton = page.getByRole('button', { name: 'Cập nhật', exact: true })
  check(posts === beforeLost + 1 && await updateButton.isDisabled() && await page.getByRole('button', { name: 'Sửa lại', exact: true }).isDisabled(), 'lost response disables update and draft-edit retry')
  await updateButton.evaluate(el => { el.click(); el.click() }); await page.keyboard.press('Escape')
  check(posts === beforeLost + 1 && await page.getByRole('dialog', { name: 'Xác nhận cập nhật phòng học', exact: true }).isVisible(), 'uncertain write cannot be retried or escaped back into submit')
  await page.unroute(editPattern)
  // A failed reconciliation must not unlock POST either.
  await page.route(editPattern, route => route.abort('failed'))
  await page.getByRole('button', { name: 'Tải dữ liệu hiện tại', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: /Cập nhật vẫn bị khóa/i }).waitFor()
  check(await updateButton.isDisabled() && posts === beforeLost + 1, 'failed reconciliation keeps write locked without another POST')
  await page.unroute(editPattern)
  await page.getByRole('button', { name: 'Tải dữ liệu hiện tại', exact: true }).click(); await page.locator('#edit-name:enabled').waitFor()
  check(await page.locator('#edit-name').inputValue() === (await room(a.id)).name
    && await page.locator('#edit-avatar').evaluate(el => el.files.length === 0)
    && await page.getByRole('heading', { name: '3. Hoàn tất', exact: true }).count() === 0,
  'fresh GET reconciles actual commit and discards text/File draft without asserting success')
  // Malformed update success codes, missing fields and wrong-room IDs are also uncertain.
  for (const [code, mutate] of [[201, r => r], [200, r => ({ ...r, id: b.id })], [200, r => ({ id: r.id })]]) {
    await confirm(); const beforeMalformed = posts
    await page.route(editPattern, async route => {
      if (route.request().method() !== 'POST') return route.continue()
      const response = await route.fetch(), json = await response.json()
      await route.fulfill({ status: code, json: { ...json, code, data: mutate(json.data) } })
    })
    await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
    await page.getByRole('alert').filter({ hasText: /Không thể xác định/i }).waitFor()
    check(await updateButton.isDisabled() && posts === beforeMalformed + 1
      && await page.getByRole('heading', { name: '3. Hoàn tất', exact: true }).count() === 0,
    `malformed update ${code} is uncertain, never success or retry`)
    await page.unroute(editPattern)
    await page.getByRole('button', { name: 'Tải dữ liệu hiện tại', exact: true }).click(); await page.locator('#edit-name:enabled').waitFor()
  }
  await logout(); await login('user'); await go(`#/classrooms/edit?id=${a.id}`); await page.waitForURL('**/#/user')
  check((await context.request.get(api + `classrooms.php?id=${a.id}`)).status() === 403, 'User route guard does not weaken real API authorization')
  await logout(); await login()
  check(errors.length === 0, `no browser runtime exceptions: ${errors.join('; ')}`)
  console.log(`Completed ${checks} No4 browser checks (real API/DB; delayed/error transport probes explicitly marked).`)
} finally {
  try { for (const item of rooms) { const response = await context.request.delete(api + `classrooms.php?id=${item.id}`, { headers: { 'X-CSRF-Token': await token() } }); assert.ok([200, 202, 404].includes(response.status()), 'fixture cleanup'); } } finally { await context.close(); await browser.close() }
}
