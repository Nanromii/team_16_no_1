// Real A02 -> PHP/DB No16; mocked sections explicitly cover transport/race/image failures only.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core')
const browser = await chromium.launch({ headless: true, ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}) })
const base = process.env.FRONTEND_URL || 'http://127.0.0.1:5173'
const api = process.env.NO1_TEST_API_URL || 'http://127.0.0.1:8000/app/controller'
const output = process.env.SCREENSHOT_DIR
let checks = 0
const errors = [], writes = [], reads = []
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${++checks}: ${label}`) }
const context = await browser.newContext({ viewport: { width: 1360, height: 1000 } })
const page = await context.newPage()
page.on('pageerror', (e) => errors.push(e.message))
page.on('request', (r) => {
  if (r.url().includes('/user_devices.php')) reads.push(r.url())
  if (/\/(borrow|return|borrow_options|user_devices)\.php/.test(r.url()) && r.method() !== 'GET') writes.push(r.url())
})
async function shot(name) { if (output) { await mkdir(output, { recursive: true }); await page.screenshot({ path: resolve(output, name), fullPage: true }) } }
async function ready() { await page.locator('[data-testid=device-count]').waitFor() }
async function go(hash) { await page.evaluate((h) => { location.hash = h }, hash) }
async function login(user='user01@example.invalid') {
  await page.locator('#login-field:enabled').fill(user)
  await page.locator('#password-field').fill(user === 'admin001' ? 'AdminDemo123' : 'UserDemo123')
  await page.getByRole('button', { name:'Đăng nhập',exact:true }).click()
  await page.waitForURL(user === 'admin001' ? '**/#/admin' : '**/#/user')
  await page.locator('.account-trigger').waitFor()
}
async function logout() {
  await page.locator('.account-trigger').click()
  await page.getByRole('menuitem',{name:'Đăng xuất',exact:true}).click()
  await page.locator('#login-field:enabled').waitFor()
}
async function search(q) {
  await page.locator('#device-keyword').fill(q)
  const response = page.waitForResponse((r) => r.url().includes('user_devices.php') && r.request().method()==='GET')
  await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click()
  await response; await ready()
}
const rows = () => page.locator('tbody tr[data-id]')
const row = (id) => page.locator(`tr[data-id="${id}"]`)
async function count(n) { await page.getByTestId('device-count').filter({hasText:`Số thiết bị tìm thấy: ${n}`}).waitFor() }
try {
  await page.goto(`${base}/#/user/devices`); await page.locator('#login-field:enabled').waitFor()
  check(await page.locator('.user-devices').count()===0,'guest direct No16 guarded')
  check((await context.request.get(`${api}/user_devices.php?id=1`)).status()===403,'guest direct detail API 403')
  await login('admin001'); await go('#/user/devices'); await page.waitForURL('**/#/admin')
  check(await page.locator('.user-devices').count()===0,'Admin cannot enter User route')
  check((await context.request.get(`${api}/user_devices.php`)).status()===403,'Admin API 403')
  await logout(); await login()
  await page.getByRole('link',{name:'Tìm kiếm thiết bị',exact:true}).click(); await ready(); await count(23)
  check(await rows().count()===10,'Home -> No16 real PHP/DB default10 count23')
  check(await page.locator('.app-header').count()===1,'No16 under one shared Header')
  check(await row(23).locator('td').first().innerText()==='1','DESC id and STT1')
  await page.locator('img.device-image').first().evaluate((img) => img.decode())
  check((await page.locator('img.device-image').first().getAttribute('src')).startsWith('http://127.0.0.1:8000/web/device/'),'real backend device image, not avatar/frontend path')
  await shot('01-list.png')
  await page.getByRole('button',{name:'Trang 3',exact:true}).click(); await ready()
  check(await rows().count()===3 && await row(3).locator('td').first().innerText()==='21','last page and STT21')
  check((await row(1).innerText()).includes('Đang mượn (tôi)') && await row(1).getByRole('button',{name:'Trả',exact:true}).isEnabled(),'User01 own loan has enabled Return route')
  check((await row(2).innerText()).includes('Đang mượn') && await row(2).getByRole('button').count()===0,'other borrower no unauthorized action')
  check(await row(3).getByRole('button',{name:'Mượn',exact:true}).isEnabled(),'free device Borrow route enabled by C03')
  await shot('02-other-borrower.png')
  await page.getByLabel('Thiết bị tôi đang mượn',{exact:true}).check(); await search(''); await count(1)
  check(await row(1).count()===1 && await rows().count()===1,'mine is User01 only')
  await shot('03-mine.png')
  await page.getByLabel('Đang rảnh',{exact:true}).check(); await search(''); await count(0)
  check(await page.getByText('Không có thiết bị phù hợp bộ lọc.').isVisible(),'mine AND free empty, no filter silently removed')
  await page.getByLabel('Thiết bị tôi đang mượn',{exact:true}).uncheck(); await page.getByLabel('Đang rảnh',{exact:true}).uncheck()
  await search('Máy chiếu'); await count(2)
  check(await row(21).count()===1 && await row(1).count()===1,'Unicode real name search')
  await search('quan hệ'); await count(23)
  await page.locator('#device-keyword').fill('draft-not-applied')
  await page.getByRole('button',{name:'Trang 2',exact:true}).click(); await ready()
  check(new URL(reads.at(-1)).searchParams.get('q')==='quan hệ','page uses applied, not draft keyword')
  await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click(); await ready()
  check(new URL(reads.at(-1)).searchParams.get('q')==='quan hệ' && await page.locator('#device-keyword').inputValue()==='draft-not-applied','reload retains applied plus untouched draft')
  await page.locator('select[name=per_page]').selectOption('20'); await ready()
  check(await rows().count()===20 && new URL(reads.at(-1)).searchParams.get('page')==='1','size20 resets page1 with applied')
  await page.reload(); await ready()
  check(await page.locator('#device-keyword').inputValue()==='quan hệ' && await rows().count()===20,'F5 restores only applied preferences')
  await page.locator('#device-keyword').focus(); await page.keyboard.press('Control+A'); await page.keyboard.type('not-found'); await page.keyboard.press('Enter'); await count(0)
  check(await page.locator('#device-keyword').evaluate((el)=>el===document.activeElement),'keyboard search retains focus')
  await search('MC0001'); await count(1)
  const response=await (await context.request.get(`${api}/user_devices.php?id=2`)).json()
  check(response.data.is_mine===false && response.data.current_transaction_id===null && !/user_id|email|borrow_note/.test(JSON.stringify(response)),'entire other-user JSON private, not only hidden UI')
  for (const endpoint of ['classrooms.php','device_types.php','device_type_options.php']) check((await context.request.get(`${api}/${endpoint}`)).status()===403,`User Admin API ${endpoint} denied`)
  await go('#/device-types'); await page.waitForURL('**/#/user')
  check(await page.locator('.user-devices').count()===0,'User Admin hash guarded')
  await go('#/user/devices'); await ready()
  await logout(); await login('user02@example.invalid'); await go('#/user/devices'); await ready()
  await search(''); await page.getByLabel('Thiết bị tôi đang mượn',{exact:true}).check(); await search(''); await count(1)
  check(await row(2).count()===1 && await row(1).count()===0,'User02 ownership reverses after real logout/login')
  await page.getByLabel('Thiết bị tôi đang mượn',{exact:true}).uncheck(); await search('Laptop')
  await page.setViewportSize({width:390,height:844})
  check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'mobile no horizontal overflow')
  await shot('04-mobile.png'); await page.setViewportSize({width:1360,height:1000})
  check(writes.length===0,'No16 reads never send loan writes without user action')

  // Fault injections below do NOT constitute DB business evidence.
  await search('')
  for (const mode of ['network','500','envelope']) {
    await page.route(`${api}/user_devices.php*`, route => mode==='network' ? route.abort('failed') : route.fulfill({status:mode==='500'?500:200,contentType:'application/json',
      body:JSON.stringify(mode==='500'?{success:false,code:500,message:'Injected',data:null,errors:{}}:{oops:true})}),{times:1})
    await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click()
    await page.locator('.user-devices [role=alert]').waitFor()
    check(await rows().count()===0 && await page.getByTestId('device-count').count()===0,`${mode} clears rows/count/actions consistently`)
    await shot(`05-error-${mode}.png`)
    await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click(); await ready()
  }
  await page.route(`${api}/user_devices.php*`,async route=>{
    const response=await route.fetch(); const payload=await response.json()
    payload.data.items[0].image=null
    payload.data.items[1].image={id:999,file_name:'no16-missing.png',sort_order:1}
    payload.data.items[2].image={id:1000,file_name:'../private.png',sort_order:1}
    await route.fulfill({response,json:payload})
  },{times:1})
  await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click(); await ready()
  await page.locator('.device-image.fallback').nth(2).waitFor()
  check(await page.locator('.device-image.fallback').count()>=3,'null/404/unsafe basename image fallback')
  await shot('06-image-fallback.png')
  // Delayed page read after a newer filter; old rows/pagination must not win.
  let release, captured
  let held=new Promise(r=>{release=r}), started=new Promise(r=>{captured=r})
  await page.route(`${api}/user_devices.php*`,async route=>{const response=await route.fetch();captured();await held;await route.fulfill({response})},{times:1})
  await page.getByRole('button',{name:'Trang 2',exact:true}).click(); await started
  await search('LT0001'); await count(1); release()
  check(await row(2).count()===1 && await rows().count()===1,'late page response cannot overwrite newer applied filter/page')
  // Delayed read from old filter after a newer successful search.
  held=new Promise(r=>{release=r}); started=new Promise(r=>{captured=r})
  await page.route(`${api}/user_devices.php*`,async route=>{const response=await route.fetch();captured();await held;await route.fulfill({response})},{times:1})
  await page.locator('#device-keyword').fill('MC0001'); await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click(); await started
  await search('LT0001'); await count(1); release()
  await page.waitForFunction(()=>document.querySelector('tr[data-id="2"]'))
  check(await row(1).count()===0 && await row(2).count()===1,'late filter response cannot overwrite newer filter')
  // Capture User02 rows, leave route, logout, login User01 before releasing.
  held=new Promise(r=>{release=r}); started=new Promise(r=>{captured=r})
  await page.route(`${api}/user_devices.php*`,async route=>{const response=await route.fetch();captured();await held;await route.fulfill({response})},{times:1})
  await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click(); await started
  await go('#/user'); await page.getByRole('heading',{name:'Trang chủ người dùng',exact:true}).waitFor()
  await logout(); await login(); await go('#/user/devices'); await ready(); release()
  await count(23) // C03 follow-up clears search preferences on logout/account switch.
  check(await page.locator('#device-keyword').inputValue()==='', 'new User does not inherit previous User search')
  await search('LT0001'); await count(1)
  check(await row(2).getByRole('button').count()===0 && !(await row(2).innerText()).includes('(tôi)'), 'late pre-unmount/logout/User02 data cannot restore ownership in User01')
  // An injected No16 403 immediately removes protected rows even when session endpoint still says User.
  await page.route(`${api}/user_devices.php*`,route=>route.fulfill({status:403,contentType:'application/json',body:JSON.stringify({success:false,code:403,message:'Denied',data:null,errors:{}})}),{times:1})
  await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click(); await page.locator('.user-devices [role=alert]').waitFor()
  check(await rows().count()===0 && await page.getByTestId('device-count').count()===0,'403 clears protected content before re-verification')
  await page.getByRole('button',{name:'Kiểm tra phiên và tải lại',exact:true}).click(); await ready()
  // Real server logout outside SPA: next read revokes shell via shared lifecycle.
  const session=(await (await context.request.get(`${api}/session.php`)).json()).data
  await context.request.post(`${api}/logout.php`,{headers:{'X-CSRF-Token':session.csrf_token},data:{}})
  await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).click(); await page.locator('#login-field:enabled').waitFor()
  check(await page.locator('.user-devices').count()===0,'real revoked session removes No16 shell/data')
  check(errors.length===0,`no browser JS errors: ${errors.join('; ')}`)
  console.log(`PASS FINAL: ${checks} browser checks; real PHP/DB scenarios and explicitly separated injections.`)
} finally { await context.close(); await browser.close() }
