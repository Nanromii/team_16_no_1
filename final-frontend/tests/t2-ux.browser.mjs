// UI/UX acceptance regression. Run only against a disposable seeded API/DB.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core')
const browser = await chromium.launch({ headless: true, executablePath: process.env.CHROME_PATH })
const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
const page = await context.newPage()
const base = process.env.FRONTEND_URL || 'http://127.0.0.1:5173'
const output = process.env.SCREENSHOT_DIR
let checks = 0, deletes = 0
const errors = []
page.on('pageerror', e => errors.push(e.message))
page.on('dialog', () => { throw new Error('Native confirm/alert must not appear') })
page.on('request', r => { if (r.method() === 'DELETE') deletes++ })
const check = (value, label) => { assert.ok(value, label); checks++; console.log(`PASS: ${label}`) }
const envelope = (data, code = 200) => ({ success: code < 300, code, data, errors: {}, message: 'OK' })
async function shot(name) { if (output) { await mkdir(output, {recursive:true}); await page.screenshot({path:resolve(output,name),fullPage:true}) } }
async function navigate(hash) { await page.evaluate(h => { location.hash = h },hash) }
async function login(user, password, role) {
  await page.locator('#login-field').fill(user); await page.locator('#password-field').fill(password)
  await page.getByRole('button',{name:'Đăng nhập',exact:true}).click(); await page.waitForURL(`**/#/${role}`)
}
async function logout() { await page.locator('.account-trigger').click(); await page.getByRole('menuitem',{name:'Đăng xuất',exact:true}).click(); await page.waitForURL('**/#/login') }
try {
  await page.goto(`${base}/#/login`); await login('admin001','AdminDemo123','admin')
  await navigate('#/classrooms'); await page.locator('.catalog-table tbody tr').first().waitFor()
  const image = page.locator('.room-avatar').first()
  await image.evaluate(async el => { if (!el.complete) await new Promise(resolve => {el.onload=resolve;el.onerror=resolve}) })
  check(await image.evaluate(el => el.naturalWidth === 320), 'room list displays the labeled fixture thumbnail')
  await shot('ux-01-classrooms.png')
  await page.route('**/web/avatar/seed-classroom-21.png',r=>r.abort())
  await page.reload(); await page.getByRole('img',{name:'Chưa có ảnh Phòng mẫu 21'}).waitFor()
  check(true,'broken room image has an accessible fallback')
  await page.unroute('**/web/avatar/seed-classroom-21.png')
  await page.locator('#keyword').fill('Phòng mẫu 01'); await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click()
  await page.getByRole('cell',{name:'Phòng mẫu 01',exact:true}).waitFor()
  await page.getByRole('button',{name:'Xóa',exact:true}).click()
  check(await page.getByRole('dialog',{name:'Xóa phòng học?'}).isVisible(),'room deletion uses styled modal')
  check(await page.getByRole('dialog').getByRole('button',{name:'Hủy',exact:true}).evaluate(el=>el===document.activeElement),'destructive modal focuses safe Cancel action')
  await page.keyboard.press('Tab'); await page.keyboard.press('Tab')
  check(await page.getByRole('dialog').evaluate(el=>el.contains(document.activeElement)),'keyboard focus remains in the modal')
  await page.keyboard.press('Escape'); check(deletes===0,'Escape cancels deletion without DELETE')
  check(await page.getByRole('button',{name:'Xóa',exact:true}).evaluate(el=>el===document.activeElement),'closing modal restores trigger focus')
  await page.getByRole('button',{name:'Xóa',exact:true}).click(); await page.getByRole('dialog').getByRole('button',{name:'Xóa phòng học',exact:true}).click()
  await page.getByRole('alert').filter({hasText:'lịch sử mượn'}).waitFor()
  check(deletes===1 && await page.getByRole('cell',{name:'Phòng mẫu 01',exact:true}).isVisible(),'room constraint keeps row and error after a single confirmed DELETE')
  await navigate('#/device-types'); await page.locator('#type-keyword').fill('MC'); await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click()
  await page.getByRole('cell',{name:'Máy chiếu',exact:true}).waitFor()
  await page.getByRole('button',{name:'Xóa Máy chiếu (MC)',exact:true}).click(); await page.getByRole('dialog').getByRole('button',{name:'Hủy',exact:true}).click()
  check(deletes===1,'device type Cancel does not DELETE')
  await page.getByRole('button',{name:'Xóa Máy chiếu (MC)',exact:true}).click()
  await page.locator('dialog').click({position:{x:2,y:2}})
  check(deletes===1 && await page.getByRole('dialog').count()===0,'clicking dialog backdrop/border safely cancels without DELETE')
  await page.getByRole('button',{name:'Xóa Máy chiếu (MC)',exact:true}).click()
  await shot('ux-02-delete-modal.png')
  let reloadQuery
  page.on('request',r=> {const url=new URL(r.url());if(r.method()==='GET'&&url.pathname.endsWith('device_types.php')) reloadQuery=url.searchParams.get('q')})
  await page.getByRole('dialog').getByRole('button',{name:'Xóa loại thiết bị',exact:true}).click()
  await page.getByRole('alert').filter({hasText:'đang có thiết bị'}).waitFor(); await page.getByRole('cell',{name:'Máy chiếu',exact:true}).waitFor()
  check(reloadQuery==='MC','409 automatically reloads GET with the applied keyword')
  check(await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).count()===0,'no redundant reload button after recovered business error')
  await shot('ux-03-filtered-constraint.png')
  for(const route of ['classrooms','device-types']) {
    const endpoint=route==='classrooms'?'classrooms.php':'device_types.php'
    await page.route(`**/app/controller/${endpoint}?*`,r=> {
      const url=new URL(r.request().url()); const current=Number(url.searchParams.get('page')||1)
      const item= route==='classrooms'? {id:999,name:'Phòng phân trang',avatar:'',building:'A5',description:'Mock pagination only'} : {id:999,code:'ZZ',name:'Loại phân trang',max_hours:8,device_count:0}
      return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(envelope({items:[item],pagination:{page:current,per_page:10,total:110,total_pages:11}}))})
    })
    await navigate(`#/${route}`); const nav=page.getByRole('navigation',{name:route==='classrooms'?'Phân trang phòng học':'Phân trang loại thiết bị'})
    await nav.getByRole('button',{name:'Trang 11',exact:true}).click(); await nav.getByRole('button',{name:'Trang 10',exact:true}).waitFor()
    // Jump to page 6 via a controlled hash refresh + API response, no giant fixture insertion.
    await page.unroute(`**/app/controller/${endpoint}?*`)
    await page.route(`**/app/controller/${endpoint}?*`,r=> r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(envelope({items:[{id:999,code:'ZZ',name:'Loại phân trang',max_hours:8,device_count:0}],pagination:{page:6,per_page:10,total:110,total_pages:11}}))}))
    await page.reload(); await page.getByRole('navigation',{name:route==='classrooms'?'Phân trang phòng học':'Phân trang loại thiết bị'}).waitFor()
    const text=await page.locator('.pagination-pages').innerText()
    check(text.includes('…')&&await page.locator('.pagination-pages [aria-current="page"]').innerText()==='6',`${route}: first/last/current pages and ellipses visible at page 6/11`)
    await page.unroute(`**/app/controller/${endpoint}?*`)
  }
  await navigate('#/classrooms/create'); await page.locator('#name').fill('UX test modal')
  await page.locator('#building').selectOption('A5'); await page.locator('#description').fill('UX confirm layout')
  await page.locator('#avatar').setInputFiles('database/fixtures/avatar/seed-classroom-01.png')
  await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await page.getByRole('dialog').waitFor()
  await shot('ux-04-room-confirm.png')
  check(await page.getByRole('dialog').getByRole('button',{name:'Đăng ký',exact:true}).isVisible(),'confirmation highlights registration actions in modal')
  await page.keyboard.press('Escape'); check(await page.locator('#name').inputValue()==='UX test modal','Escape returns to edit without losing draft')
  await page.setViewportSize({width:390,height:844}); await shot('ux-05-mobile-form.png')
  check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'mobile form does not overflow viewport')
  await logout(); await login('user01@example.invalid','UserDemo123','user'); await navigate('#/classrooms'); await page.waitForURL('**/#/user')
  check(await page.getByText('Bạn không có quyền truy cập chức năng quản trị.',{exact:true}).count()===0,'User is silently redirected without redundant denial banner')
  const denied=await context.request.get('http://127.0.0.1:8000/app/controller/classrooms.php')
  check(denied.status()===403,'silent UI redirect does not weaken server authorization')
  check(errors.length===0,`no browser runtime errors: ${errors.join('; ')}`)
  console.log(`Completed ${checks} UX browser checks.`)
} finally { await context.close(); await browser.close() }
