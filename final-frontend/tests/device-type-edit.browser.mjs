// Disposable seeded API/DB only. Real password login and writes, fault/delay cases explicitly intercepted.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
const modulePath = process.env.NO1_PLAYWRIGHT_MODULE
if (!modulePath) throw new Error('Set NO1_PLAYWRIGHT_MODULE')
const { chromium } = await import(modulePath.startsWith('file:') ? modulePath : pathToFileURL(resolve(modulePath)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
const page = await context.newPage()
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const api = process.env.NO1_API_URL || 'http://127.0.0.1:8000/app/controller/'
const errors = []; page.on('pageerror', e => errors.push(e.message))
let checks = 0, updates = 0, id, secondId
page.on('request', r => { if (r.method() === 'PUT' && r.postDataJSON()?.step === 'update') updates++ })
function check(ok, label) { assert.ok(ok, label); checks++; console.log(`PASS: ${label}`) }
async function go(hash) { await page.evaluate(hash => { location.hash = hash }, hash) }
async function login(user = 'admin001') {
  await page.goto(`${base}/#/login`)
  await page.locator('#login-field').fill(user)
  await page.locator('#password-field').fill(user === 'admin001' ? 'AdminDemo123' : 'UserDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.locator('.account-trigger').waitFor()
}
async function call(endpoint, method = 'GET', body) {
  const data = (await (await context.request.get(`${api}session.php`)).json()).data
  const response = await context.request.fetch(`${api}${endpoint}`, { method, headers: { 'X-CSRF-Token': data.csrf_token }, ...(body ? { data: body } : {}) })
  return { status: response.status(), ...(await response.json()) }
}
async function openEdit(value = id) { await go(`#/device-types/${value}/edit`); await page.locator('#name').waitFor() }
async function confirm() { await page.getByRole('button', { name: 'Xác nhận', exact: true }).click(); await page.getByRole('button', { name: 'Cập nhật', exact: true }).waitFor() }
async function shot(name) {
  if (!process.env.NO1_SCREENSHOTS) return
  await mkdir(process.env.NO1_SCREENSHOTS, { recursive: true })
  await page.screenshot({ path: resolve(process.env.NO1_SCREENSHOTS, name), fullPage: true })
}
const endpointPattern = '**/app/controller/device_types.php*'
try {
  await page.goto(`${base}/#/device-types/21/edit`)
  await page.locator('#login-field').waitFor(); check(await page.locator('#name').count() === 0, 'guest cannot mount No7')
  await login('user01@example.invalid'); await go('#/device-types/21/edit'); await page.waitForURL('**/#/user')
  check(await page.locator('#name').count() === 0, 'User is sent to User Home, no admin draft')
  await page.evaluate(async () => { const { logoutCurrentSession } = await import('/src/services/authSession.js'); await logoutCurrentSession() })
  await login()
  id = (await call('device_types.php', 'POST', { step: 'create', code: 'ZX', name: 'No7 browser original', max_hours: 8, description: '' })).data.id
  secondId = (await call('device_types.php', 'POST', { step: 'create', code: 'ZY', name: 'No7 browser second', max_hours: 8, description: '' })).data.id
  await go('#/device-types'); await page.locator(`tr[data-id="${id}"]`).waitFor()
  await page.locator(`tr[data-id="${id}"]`).getByRole('button', { name: 'Sửa', exact: true }).click()
  await page.locator('#code').waitFor(); check(await page.locator('#name').inputValue() === 'No7 browser original', 'No5 Edit loads detail by URL ID')
  await page.locator('#name').fill('No7 browser saved'); await page.locator('#max_hours').fill('168'); await page.locator('#description').fill('  Mô tả\ngiữ dòng  ')
  await confirm(); check(await page.locator('main.registration input').count() === 0, 'confirmation is read-only')
  check((await call(`device_types.php?id=${id}`)).data.name === 'No7 browser original', 'validate did not write')
  await shot('01-confirm.png')
  await page.getByRole('button', { name: 'Sửa lại', exact: true }).click()
  check(await page.locator('#name').inputValue() === 'No7 browser saved' && await page.locator('#max_hours').inputValue() === '168', 'Sửa lại retains draft')
  await page.locator('#name').focus(); await page.keyboard.press('Tab'); check(await page.locator('#max_hours').evaluate(el => el === document.activeElement), 'keyboard follows field order')
  await page.setViewportSize({ width: 390, height: 844 }); await shot('02-mobile.png')
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'mobile form has no horizontal overflow')
  await page.setViewportSize({ width: 1440, height: 1000 }); await confirm()
  const start = updates
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).evaluate(el => { el.click(); el.click() })
  await page.locator('.success').waitFor(); check(updates === start + 1, 'double click sends exactly one update')
  check((await call(`device_types.php?id=${id}`)).data.max_hours === 168, 'GET persisted update')
  check((await call('device_type_options.php')).data.items.some(t => t.id === id && t.name === 'No7 browser saved'), 'options reflects saved name')
  await shot('03-done.png'); await page.reload(); await page.locator('#name').waitFor()
  check(await page.locator('#name').inputValue() === 'No7 browser saved', 'F5 reloads persisted detail, not draft')
  await openEdit(1); check(await page.locator('#code').isDisabled(), 'used type locks code in UI')
  check((await call('device_types.php?id=1', 'PUT', { step: 'update', code: 'ZZ', name: 'Attempt', max_hours: 8 })).status === 409, 'raw PUT cannot bypass used-code rule')
  await go('#/device-types/999999/edit'); await page.waitForURL('**/#/device-types'); await page.getByRole('status').filter({ hasText: 'Không tìm thấy loại' }).waitFor()
  check(await page.locator('#name').count() === 0, '404 returns to search with notice')
  // Real 422 collision, preserved draft.
  await openEdit(); await page.locator('#name').fill('Máy chiếu'); await page.getByRole('button', { name: 'Xác nhận', exact: true }).click()
  await page.locator('#name-error').waitFor(); check(await page.locator('#name').inputValue() === 'Máy chiếu', '422 preserves input and shows field error')
  await page.locator('#name').fill('No7 browser retry'); await confirm()
  // Rotate CSRF after validate. Update must fail once, then explicit READ recovery.
  // submit syncs through common lifecycle, so force a rotation between sync and PUT using request interception.
  await page.route(endpointPattern, async route => {
    if (route.request().method() === 'PUT') { await call('login.php', 'POST', { login: 'admin001', password: 'AdminDemo123' }); await route.continue() }
    else await route.continue()
  })
  await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: 'CSRF' }).waitFor(); check(!(await page.locator('.success').count()), 'stale CSRF never reports success')
  await page.unroute(endpointPattern); await page.getByRole('button', { name: 'Tải lại dữ liệu', exact: true }).click(); await page.locator('#name').waitFor()
  // Fault cases are mocked transport/server responses, not real DB outages.
  for (const fault of ['network', '500', 'envelope']) {
    await page.locator('#name').fill(`No7 ${fault}`); await confirm()
    await page.route(endpointPattern, route => {
      if (route.request().method() !== 'PUT') return route.continue()
      if (fault === 'network') return route.abort('failed')
      return route.fulfill({ status: fault === '500' ? 500 : 200, contentType: 'application/json', body: fault === '500' ? JSON.stringify({success:false,code:500,message:'safe',data:null,errors:{}}) : '{}' })
    })
    const count = updates; await page.getByRole('button', { name: 'Cập nhật', exact: true }).click()
    await page.getByRole('alert').filter({ hasText: 'Chưa xác định' }).waitFor()
    check(updates === count + 1 && await page.locator('.success').count() === 0, `${fault}: unknown write result, no retry/false success`)
    await page.unroute(endpointPattern); await page.getByRole('button', { name: 'Tải lại dữ liệu', exact: true }).click(); await page.locator('#name').waitFor()
  }
  // GET 500 must not masquerade as 404/search redirect.
  await go('#/device-types'); await page.locator('tbody tr').first().waitFor()
  await page.route(endpointPattern, route => route.request().method() === 'GET' && new URL(route.request().url()).searchParams.has('id')
    ? route.fulfill({ status:500, contentType:'application/json', body:JSON.stringify({success:false,code:500,message:'safe',data:null,errors:{}}) }) : route.continue())
  await go(`#/device-types/${id}/edit`); await page.getByRole('alert').filter({ hasText:'Không thể tải' }).waitFor()
  check(page.url().endsWith(`/${id}/edit`), 'detail 500 stays on edit with retry, not 404 redirect')
  await page.unroute(endpointPattern); await page.getByRole('button', { name:'Tải lại dữ liệu',exact:true }).click(); await page.locator('#name').waitFor()
  // Deterministic promise barriers for late validate responses on route/ID changes.
  for (const target of ['#/device-types', `#/device-types/${secondId}/edit`]) {
    let release, reached; const gate = new Promise(r => { release=r }); const arrival = new Promise(r => { reached=r })
    await page.route(endpointPattern, async route => {
      if(route.request().method()==='PUT') { reached(); await gate; try { await route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({success:true,code:200,message:'OK',data:{valid:true},errors:{}})}) } catch {} }
      else await route.continue()
    })
    await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await arrival
    await go(target)
    if(target.endsWith('/edit')) await page.locator('#name').waitFor(); else await page.locator('tbody tr').first().waitFor()
    const focusBefore = await page.evaluate(() => document.activeElement?.outerHTML)
    release(); await page.unrouteAll({ behavior:'wait' })
    check(await page.getByRole('button',{name:'Cập nhật',exact:true}).count()===0 && focusBefore===await page.evaluate(() => document.activeElement?.outerHTML), 'late validate cannot change new route/ID or steal focus')
    await openEdit()
  }
  // Logout while a validate is pending: protected draft disappears immediately.
  let release, reached; const gate = new Promise(r=>{release=r}); const arrival = new Promise(r=>{reached=r})
  await page.route(endpointPattern, async route=>{
    if(route.request().method()==='PUT') { reached(); await gate; try { await route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({success:true,code:200,message:'OK',data:{valid:true},errors:{}})}) } catch {} }
    else await route.continue()
  })
  await page.locator('#name').fill('Private previous draft'); await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await arrival
  await page.evaluate(async()=>{const {logoutCurrentSession}=await import('/src/services/authSession.js'); await logoutCurrentSession()})
  await page.locator('#login-field').waitFor(); release(); await page.unrouteAll({behavior:'wait'})
  check(!await page.locator('#name').count(), 'logout invalidates pending protected form')
  await login(); await openEdit(); check(await page.locator('#name').inputValue() !== 'Private previous draft','next login cannot send previous draft')
  // A competing delete between validate/update is a REAL HTTP/DB case.
  await confirm(); check((await call(`device_types.php?id=${id}`, 'DELETE')).status === 200, 'competing delete committed')
  await page.getByRole('button',{name:'Cập nhật',exact:true}).click()
  await page.getByRole('alert').filter({hasText:'đã bị xóa'}).waitFor()
  check(await page.locator('.success').count()===0,'deleted after validation: 404, no false completion')
  await page.getByRole('button',{name:'Tải lại dữ liệu',exact:true}).click(); await page.waitForURL('**/#/device-types')
  id = (await call('device_types.php','POST',{step:'create',code:'ZX',name:'No7 browser final',max_hours:8,description:''})).data.id
  await openEdit()
  await page.route(endpointPattern,route=>route.request().method()==='PUT' ? route.abort('failed') : route.continue())
  await page.locator('#name').fill('Keep network input'); await page.getByRole('button',{name:'Xác nhận',exact:true}).click()
  await page.getByRole('alert').filter({hasText:'Không thể kết nối'}).waitFor()
  check(await page.locator('#name').inputValue()==='Keep network input','validate network failure retains editable input')
  await page.unroute(endpointPattern)
  await confirm()
  await page.route(endpointPattern,route=>route.request().method()==='PUT' ? route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({success:false,code:409,message:'Loại thiết bị đang có thiết bị, không thể đổi mã.',data:null,errors:{code:'Không thể đổi mã.'}})}) : route.continue())
  await page.getByRole('button',{name:'Cập nhật',exact:true}).click(); await page.getByRole('alert').filter({hasText:'không thể đổi mã'}).waitFor()
  check(await page.getByRole('button',{name:'Tải lại dữ liệu',exact:true}).isVisible(),'409 competing device fixture requires safe reload')
  await page.unroute(endpointPattern); await page.getByRole('button',{name:'Tải lại dữ liệu',exact:true}).click(); await page.locator('#name').waitFor()
  // Late UPDATE response after abandoning route must not switch screen or focus.
  await confirm()
  let releaseUpdate, updateReached
  const updateGate=new Promise(r=>{releaseUpdate=r}), updateArrival=new Promise(r=>{updateReached=r})
  await page.route(endpointPattern,async route=>{
    if(route.request().method()==='PUT') { const response=await route.fetch(); updateReached(); await updateGate; try{await route.fulfill({response})}catch{} }
    else await route.continue()
  })
  await page.getByRole('button',{name:'Cập nhật',exact:true}).click(); await updateArrival
  await go('#/device-types'); await page.locator('tbody tr').first().waitFor()
  const listFocus=await page.evaluate(()=>document.activeElement?.outerHTML)
  releaseUpdate(); await page.unrouteAll({behavior:'wait'})
  check(await page.locator('.registration').count()===0 && listFocus===await page.evaluate(()=>document.activeElement?.outerHTML),'late committed update does not restore abandoned screen or focus')
  // Explicit identity-change while component remains mounted; only this session response is mocked.
  await openEdit(); await page.locator('#name').fill('Other admin must not send this')
  let changedIdentity = false
  await page.route('**/app/controller/session.php', async route => {
    const response = await route.fetch(), json = await response.json()
    if (changedIdentity) json.data.account = { ...json.data.account, id: 2, login_id: 'other-admin' }
    await route.fulfill({ response, json })
  })
  changedIdentity = true
  const writesBeforeIdentity = updates
  await page.getByRole('button',{name:'Xác nhận',exact:true}).click()
  await page.waitForFunction(() => {
    const field=document.querySelector('#name')
    return field && field.value !== 'Other admin must not send this'
  })
  check(await page.locator('#name').inputValue() !== 'Other admin must not send this' && updates===writesBeforeIdentity,'identity change discards protected draft before a write')
  await page.unrouteAll({behavior:'wait'}); await page.reload(); await page.locator('#name').waitFor()
  // Real No6 regression after using No7, not merely a mocked registration.
  await call(`device_types.php?id=${secondId}`,'DELETE'); secondId=null
  await go('#/device-types/create'); await page.locator('#code').waitFor()
  await page.locator('#code').fill('ZY'); await page.locator('#name').fill('No6 regression after No7'); await page.locator('#max_hours').fill('8')
  await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await page.getByRole('button',{name:'Sửa lại',exact:true}).click()
  check(await page.locator('#name').inputValue()==='No6 regression after No7','real No6 Sửa lại keeps draft with shared lifecycle/styles')
  await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await page.getByRole('button',{name:'Đăng ký',exact:true}).click(); await page.locator('.success').waitFor()
  secondId=(await call('device_types.php?q=ZY')).data.items[0].id
  check((await call(`device_types.php?id=${secondId}`)).data.name==='No6 regression after No7','real No6 POST create persists after No7')
  check(errors.length===0, `no JavaScript errors: ${errors.join('; ')}`)
  console.log(`Completed ${checks} No7 browser checks (real login/API plus explicitly mocked fault/delay cases).`)
} catch(error) {
  console.error('No7 failure screen:', await page.locator('main').innerText().catch(()=>''))
  throw error
} finally {
  await page.unrouteAll({ behavior:'ignoreErrors' })
  // Authenticate through real login for cleanup even after a test failure.
  try { await call('login.php','POST',{login:'admin001',password:'AdminDemo123'}); for(const value of [id,secondId]) if(value) await call(`device_types.php?id=${value}`,'DELETE') } finally { await context.close(); await browser.close() }
}
