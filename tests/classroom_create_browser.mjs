// External test-only Playwright installation; no application dependency needed.
// NO1_PLAYWRIGHT_MODULE: file URL/path to playwright-core/index.mjs.
// NO1_BROWSER_URL: running Vue URL (default http://127.0.0.1:5173).
// NO1_BROWSER_REAL=1 uses real login/API/DB; otherwise responses are mocked.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'

if (!process.env.NO1_PLAYWRIGHT_MODULE) throw new Error('Set NO1_PLAYWRIGHT_MODULE explicitly')
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({
  headless: true,
  ...(process.env.NO1_CHROME_PATH ? { executablePath: process.env.NO1_CHROME_PATH } : {}),
})
const page = await browser.newPage()
const baseUrl = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const real = process.env.NO1_BROWSER_REAL === '1'
const png = Buffer.from(await page.evaluate(() => {
  const canvas = document.createElement('canvas')
  canvas.width = 160; canvas.height = 96
  const context = canvas.getContext('2d')
  context.fillStyle = '#2563eb'; context.fillRect(0, 0, 160, 96)
  context.fillStyle = '#ffffff'; context.font = 'bold 28px sans-serif'
  context.fillText('B03 TEST', 10, 58)
  return canvas.toDataURL('image/png').split(',')[1]
}), 'base64')
const file = { name: 'room.png', mimeType: 'image/png', buffer: png }
const namespace = `B03_BROWSER_${Date.now()}_`
const createdIds = []
let checks = 0
function check(value, label) { assert.ok(value, label); checks++; console.log(`PASS: ${label}`) }
const envelope = (data, code = 200) => ({ success: code < 300, code, message: 'OK', data, errors: {} })
let adminId = 1
let authenticated = true
let validateRequests = 0
let createRequests = 0
let releaseValidate
let releaseCreate
let delayValidate = false
let delayCreate = false
let lastValidate = ''
let lastCreate = ''

async function go(hash) {
  await page.evaluate(hash => { location.hash = hash }, hash)
}
async function blank() {
  await page.getByRole('heading', { name: '1. Nhập thông tin', exact: true }).waitFor()
  check(await page.locator('#name').inputValue() === ''
    && await page.locator('#building').inputValue() === ''
    && await page.locator('#description').inputValue() === ''
    && await page.locator('#avatar').evaluate(el => el.files.length === 0)
    && await page.locator('.preview').count() === 0, 'New registration has empty fields/File/preview')
}
async function fill(name) {
  await page.locator('#name').fill(name)
  await page.locator('#building').selectOption('A5')
  await page.locator('#description').fill('Mô tả phòng học')
  await page.locator('#avatar').setInputFiles(file)
}
async function confirm() {
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.getByRole('heading', { name: '2. Xác nhận thông tin', exact: true }).waitFor()
}
async function screenshot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
}
async function login() {
  await page.locator('#login-field').fill('admin001')
  await page.locator('#password-field').fill('AdminDemo123') // Public local seed only.
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.locator('.account-trigger').waitFor()
}

try {
  if (!real) {
    await page.route('**/app/controller/**', async route => {
      const request = route.request()
      if (request.method() === 'OPTIONS') {
        await route.fulfill({ status: 204 }); return
      }
      const endpoint = new URL(request.url()).pathname.split('/').pop()
      let response
      if (endpoint === 'session.php') response = envelope({
        authenticated, role: authenticated ? 'admin' : null,
        account: authenticated ? { id: adminId, login_id: `admin${adminId}`, role: 'admin' } : null,
        csrf_token: 'a'.repeat(64),
      })
      else if (endpoint === 'logout.php') { authenticated = false; response = envelope(null) }
      else if (endpoint === 'classrooms.php') {
        const body = request.postData() || ''
        if (body.includes('\r\nvalidate\r\n')) {
          validateRequests++; lastValidate = body
          if (delayValidate) await new Promise(resolve => { releaseValidate = resolve })
          response = envelope({ valid: true })
        } else {
          createRequests++; lastCreate = body
          if (delayCreate) await new Promise(resolve => { releaseCreate = resolve })
          response = envelope({ id: 100 + createRequests, name: 'Room', building: 'A5',
            description: 'Description', avatar: 'a'.repeat(32) + '.png' }, 201)
        }
      } else throw new Error(`Unexpected endpoint ${endpoint}`)
      await route.fulfill({ status: response.code, contentType: 'application/json', body: JSON.stringify(response) })
    })
  }
  await page.goto(`${baseUrl}/#/classrooms/create`)
  if (real) {
    await login()
    await go('#/classrooms/create')
  }
  await blank()
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  check(await page.locator('.error').count() === 4, 'Empty input shows all four Vietnamese field errors')
  await fill('ệ'.repeat(101))
  await page.locator('#description').fill('ệ'.repeat(1001))
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  check(await page.getByText('Không nhập quá 100 ký tự.', { exact: true }).isVisible()
    && await page.getByText('Không nhập quá 1000 ký tự.', { exact: true }).isVisible(), 'Unicode 101/1001 rejected by field validation')
  await page.locator('#name').fill('\u00a0\u3000')
  await page.locator('#description').fill('\u2003\ufeff')
  await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  check(await page.getByText('Hãy nhập tên phòng học.', { exact: true }).isVisible()
    && await page.getByText('Hãy nhập mô tả chi tiết.', { exact: true }).isVisible(), 'Unicode whitespace-only rejected by Vue')
  const roomName = namespace + 'one'
  await fill(`\u00a0 ${roomName} \u3000`)

  if (!real) {
    delayValidate = true
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.waitForFunction(() => document.querySelector('#name')?.disabled)
    check(await page.locator('#name,#building,#description,#avatar').evaluateAll(els => els.every(el => el.disabled)), 'All fields locked during delayed validation')
    // Dispatch twice synchronously before Vue can patch disabled DOM state.
    await page.locator('form').evaluate(el => {
      el.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))
      el.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))
    })
    await page.waitForFunction(() => document.querySelector('button[type=submit]').disabled)
    check(validateRequests === 1 && lastValidate.includes(roomName), 'Repeated submit sends only one snapshot validation')
    releaseValidate()
    await page.getByRole('heading', { name: '2. Xác nhận thông tin', exact: true }).waitFor()
    delayValidate = false
  } else {
    const response = page.waitForResponse(r => r.url().endsWith('classrooms.php') && r.request().method() === 'POST')
    await confirm()
    const json = await (await response).json()
    check(json.code === 200 && json.data.valid === true, 'Real PHP validate returns 200 valid=true')
  }
  check(await page.locator('dl').innerText().then(text => text.includes(roomName))
    && await page.locator('dl input,dl textarea,dl select').count() === 0, 'Confirmation is read-only and displays normalized validated data')
  check(await page.locator('dl img').evaluate(img => img.complete && img.naturalWidth > 0), 'Confirmation avatar renders')
  await screenshot(real ? '01-real-confirm.png' : '01-mock-confirm.png')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#name').inputValue() === roomName
    && await page.locator('.preview').count() === 1, 'Edit retains normalized text and avatar preview')
  await confirm() // No re-selection: retained File must reach PHP again.

  if (real) {
    const response = page.waitForResponse(r => r.url().endsWith('classrooms.php') && r.request().method() === 'POST')
    await page.getByRole('button', { name: 'Đăng ký', exact: true }).click()
    const json = await (await response).json()
    createdIds.push(json.data.id)
    check(json.code === 201 && json.data.name === roomName, 'Real create returns 201 and normalized public classroom')
  } else {
    delayCreate = true
    await page.getByRole('button', { name: 'Đăng ký', exact: true }).evaluate(el => { el.click(); el.click() })
    await page.waitForFunction(() => [...document.querySelectorAll('dialog button')].some(el => el.textContent.includes('Đang đăng ký') && el.disabled))
    check(createRequests === 1, 'Synchronous double-click creates only once')
    releaseCreate()
    delayCreate = false
    check(lastCreate.includes(roomName) && lastCreate.includes('room.png'), 'Create sends retained File and confirmed snapshot')
  }
  await page.getByRole('heading', { name: '3. Hoàn tất', exact: true }).waitFor()
  check(await page.getByRole('dialog').getByText('Bạn đã đăng ký thành công phòng học.', { exact: true }).isVisible(), 'Success dialog matches specification')
  await screenshot(real ? '02-real-complete.png' : '02-mock-complete.png')
  await page.getByRole('dialog').getByRole('button', { name: 'Đóng', exact: true }).click()
  await page.getByRole('link', { name: 'Trở về trang chủ', exact: true }).click()
  await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
  await go('#/classrooms/create')
  await blank()

  if (!real) {
    await fill('Discard pending draft')
    delayValidate = true
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    await page.waitForFunction(() => document.querySelector('#name')?.disabled)
    await go('#/admin')
    await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).waitFor()
    await go('#/classrooms/create')
    await blank()
    releaseValidate()
    delayValidate = false
    await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
    check(await page.locator('.error').count() === 4, 'Late validation response cannot restore an abandoned draft')
    await fill('Identity one draft')
    adminId = 2
    // hashchange on the same route triggers an actual session refresh without
    // route teardown, simulating a login in another tab.
    await page.evaluate(() => window.dispatchEvent(new HashChangeEvent('hashchange')))
    await page.waitForFunction(() => document.querySelector('#name')?.value === '')
    await blank()
  } else {
    await fill(namespace + 'two')
    await confirm()
    const response = page.waitForResponse(r => r.url().endsWith('classrooms.php') && r.request().method() === 'POST')
    await page.getByRole('button', { name: 'Đăng ký', exact: true }).click()
    const json = await (await response).json()
    createdIds.push(json.data.id)
    check(json.code === 201 && json.data.name === namespace + 'two', 'Second registration works without reload')
    await page.getByRole('heading', { name: '3. Hoàn tất', exact: true }).waitFor()
    await go('#/classrooms')
    await page.getByRole('heading', { name: /Phòng học.*Tìm kiếm/ }).waitFor()
    await page.getByRole('cell', { name: namespace + 'two', exact: true }).waitFor()
    check(true, 'No2 list sees newly created room from DB')
    await go('#/device-types')
    await page.getByRole('heading', { name: /Loại thiết bị.*Tìm kiếm/ }).waitFor()
    await page.locator('tbody tr').first().waitFor()
    check(await page.locator('tbody tr').count() > 0, 'Device-type list still loads after No3 integration')
    await go('#/classrooms/create')
    await blank()
    await fill(namespace + 'reload')
    await page.reload()
    await blank()
  }
  await fill('Logout draft')
  await page.locator('.account-trigger').click()
  await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
  await page.locator('#login-field').waitFor()
  check(await page.locator('.preview').count() === 0, 'Logout discards avatar preview and draft')
  if (real) await login()
  else { authenticated = true; await page.reload() }
  await go('#/classrooms/create')
  await blank()
  console.log(`PASS: ${checks} browser checks (${real ? 'real Vue/PHP/DB' : 'mock race/lifecycle'})`)
} finally {
  // Delete only records created by this run, via real Admin+CSRF API.
  if (real && createdIds.length) {
    const cleanup = await page.evaluate(async ids => {
      const { default: api } = await import('/src/services/api.js')
      await api.refreshSession()
      for (const id of ids) await api.delete('classrooms.php', { id })
      const result = await api.get('classrooms.php', { q: 'B03_BROWSER_' })
      return result.data.items.filter(room => ids.includes(room.id)).length
    }, createdIds)
    assert.equal(cleanup, 0, 'Browser records cleaned')
    console.log(`CLEANUP: ${createdIds.length} created rooms and avatars deleted`)
  }
  await browser.close()
}
