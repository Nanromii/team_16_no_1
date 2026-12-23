// Real Vue -> PHP -> DB happy path; network/status/delay injections explicitly labelled.
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { mkdir } from 'node:fs/promises'
import { pathToFileURL } from 'node:url'
const modulePath=process.env.NO1_PLAYWRIGHT_MODULE
if(!modulePath)throw new Error('Set external NO1_PLAYWRIGHT_MODULE')
const {chromium}=await import(modulePath.startsWith('file:')?modulePath:pathToFileURL(resolve(modulePath)).href)
const browser=await chromium.launch({headless:true,executablePath:process.env.NO1_CHROME_PATH})
const page=await browser.newPage({viewport:{width:1440,height:1000}})
const base=process.env.NO1_BROWSER_URL||'http://127.0.0.1:5173'
const api='http://127.0.0.1:8000/app/controller'
const screenshot=process.env.NO1_SCREENSHOTS
const fixture=resolve('database/fixtures/borrow/seed-borrow-01.png')
let checks=0,writes=0,loanId=null
const runtimeErrors=[]
page.on('pageerror',e=>runtimeErrors.push(e.message))
page.on('request',r=>{if(r.method()==='POST'&&/\/(borrow|return)\.php$/.test(new URL(r.url()).pathname))writes++})
function check(ok,label){assert.ok(ok,label);console.log(`PASS ${++checks}: ${label}`)}
async function shot(name){if(screenshot){await mkdir(screenshot,{recursive:true});await page.screenshot({path:resolve(screenshot,name),fullPage:true})}}
async function list(){await page.getByTestId('device-count').waitFor();await page.locator('tr[data-id="23"]').waitFor()}
async function openBorrow(){await page.locator('tr[data-id="23"]').getByRole('button',{name:'Mượn',exact:true}).click();await page.locator('#loan-classroom').waitFor();await page.waitForFunction(()=>!document.querySelector('fieldset')?.disabled)}
async function fill(){await page.locator('#loan-classroom').selectOption('1');await page.locator('#loan-start_transaction_plan').fill('2026-01-01T08:00');await page.locator('#loan-end_transaction_plan').fill('2026-01-01T09:00');await page.locator('#loan-note').fill('C03 browser fixture');await page.locator('#loan-image').setInputFiles(fixture)}
async function go(hash){await page.evaluate(h=>{location.hash=h},hash)}
try{
  // Install before api.js captures fetchImpl; keep native browser multipart bytes intact.
  await page.addInitScript(() => {
    const native=window.fetch.bind(window)
    window.fetch=async(...args)=>{const response=await native(...args)
      if(window.c03Delay && String(args[0]).endsWith('/borrow.php')){window.c03Committed=response.status;await window.c03Held}
      return response}
  })
  await page.goto(`${base}/#/login`)
  await page.getByLabel('Người dùng').fill('user03@example.invalid');await page.getByLabel('Mật khẩu',{exact:true}).fill('UserDemo123');await page.getByRole('button',{name:'Đăng nhập',exact:true}).click()
  await page.getByRole('heading',{name:'Trang chủ người dùng',exact:true}).waitFor();await page.getByRole('link',{name:'Tìm kiếm thiết bị',exact:true}).click();await list()
  check(await page.locator('tr[data-id="23"]').getByRole('button',{name:'Mượn',exact:true}).isEnabled(),'real login/Home/No16 opens enabled borrow action')
  await page.locator('#device-keyword').fill('');await page.getByRole('search').getByRole('button',{name:'Tìm kiếm'}).click();await list()
  await page.getByLabel('Số dòng mỗi trang').selectOption('20');await list()
  await openBorrow();check(page.url().endsWith('#/user/devices/23/borrow'),'No17 route carries device ID')
  const describedIdsExist=()=>page.locator('.loan-page [aria-describedby]').evaluateAll(elements=>elements.every(element=>element.getAttribute('aria-describedby').split(/\s+/).every(id=>document.getElementById(id))))
  check(await describedIdsExist(),'clean form descriptions reference only existing hint elements')
  await page.getByRole('button',{name:'Mượn',exact:true}).click()
  check(await page.locator('#loan-classroom').getAttribute('aria-describedby')==='loan-room-error' && await describedIdsExist(),'invalid fields reference visible errors')
  await page.locator('#loan-classroom').selectOption('1')
  await page.locator('#loan-start_transaction_plan').fill('2026-01-01T08:00')
  await page.locator('#loan-end_transaction_plan').fill('2026-01-01T09:00')
  check(await page.locator('#loan-room-error, #error-start_transaction_plan, #error-end_transaction_plan').count()===0,'editing room and dates clears stale field errors')
  await page.locator('#loan-note').fill('x'.repeat(1001));await page.getByRole('button',{name:'Mượn',exact:true}).click();await page.locator('#loan-note-error').waitFor()
  await fill();check(await page.locator('img[alt="Xem trước ảnh vừa chọn"]').isVisible(),'one selected image preview')
  check(await page.locator('#loan-note-error, #loan-image-error').count()===0 && await describedIdsExist(),'editing note and image clears errors without dangling descriptions')
  const beforeCancel=writes;await page.getByRole('button',{name:'Hủy',exact:true}).click();await list();check(writes===beforeCancel,'Cancel returns/reloads list without write');check(await page.getByLabel('Số dòng mỗi trang').inputValue()==='20','Cancel keeps applied per_page')
  await openBorrow();await fill();await shot('01-borrow-desktop.png')
  const borrowResponse=page.waitForResponse(r=>r.url().endsWith('/borrow.php')&&r.request().method()==='POST')
  await page.getByRole('button',{name:'Mượn',exact:true}).dblclick();const borrowed=await (await borrowResponse).json();loanId=borrowed.data?.id
  assert.equal(borrowed.code,201);await list();check(writes===beforeCancel+1,'double click sends exactly one real borrow POST')
  check(await page.getByText('Đã mượn thiết bị.',{exact:true}).isVisible(),'success notice on reverified No16');check(await page.locator('tr[data-id="23"]').getByRole('button',{name:'Trả',exact:true}).isVisible(),'No16 reload changes own device to Return')
  await page.locator('tr[data-id="23"]').getByRole('button',{name:'Trả',exact:true}).click();await page.locator('#loan-note').waitFor()
  check(page.url().endsWith(`#/user/loans/${loanId}/return`),'No18 uses own transaction ID, not device ID')
  check((await page.locator('.original-loan').innerText()).includes('C03 browser fixture'),'return shows original read-only note/room/dates')
  check(await page.locator('.original-loan img').count()===1,'return displays persisted phase1 image')
  // Injection: a transient image error followed by a conflict requiring the same loan to reload.
  await page.locator('.original-loan img').evaluate(image=>image.dispatchEvent(new Event('error')))
  await page.getByRole('img',{name:'Không tải được ảnh lúc mượn'}).waitFor()
  await page.locator('#loan-image').setInputFiles(fixture)
  await page.route('**/app/controller/return.php',route=>route.request().method()==='POST'
    ?route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({success:false,code:409,message:'Đọc lại lượt mượn.',data:null,errors:{}})}) :route.continue())
  await page.getByRole('button',{name:'Trả',exact:true}).click();await page.getByRole('button',{name:'Đọc lại thông tin',exact:true}).waitFor()
  await page.unroute('**/app/controller/return.php');await page.getByRole('button',{name:'Đọc lại thông tin',exact:true}).click()
  await page.locator('.original-loan img').waitFor();await page.waitForFunction(()=>!document.querySelector('fieldset')?.disabled)
  check(await page.locator('.original-loan img').count()===1,'reload resets a broken persisted image even when the filename is unchanged')
  const beforeReturn=writes
  await page.setViewportSize({width:390,height:844});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'mobile return has no horizontal overflow')
  await page.locator('#loan-note').fill('C03 browser return');await page.locator('#loan-image').setInputFiles(fixture);await shot('02-return-mobile.png')
  const returning=page.waitForResponse(r=>r.url().endsWith('/return.php')&&r.request().method()==='POST');await page.getByRole('button',{name:'Trả',exact:true}).dblclick();assert.equal((await (await returning).json()).code,200);await list()
  check(writes===beforeReturn+1,'double click sends one real return POST');check(await page.locator('tr[data-id="23"]').getByRole('button',{name:'Mượn',exact:true}).isVisible(),'real roundtrip returns device to free');await shot('03-list-after-return.png')
  await page.setViewportSize({width:1440,height:1000})
  // Injection: lost POST response; request is ABORTED, not a real DB failure claim.
  await openBorrow();await fill();const previous=writes
  await page.route('**/app/controller/borrow.php',route=>route.abort('failed'))
  await page.getByRole('button',{name:'Mượn',exact:true}).click();await page.getByRole('alert').filter({hasText:'Chưa xác định'}).waitFor()
  check(await page.getByRole('button',{name:'Mượn',exact:true}).isDisabled(),'lost response locks writer and exposes read-only recovery');check(writes===previous+1,'network injection does not retry POST')
  check(await page.locator('#loan-note').inputValue()==='C03 browser fixture','ordinary unknown outcome preserves in-memory draft');await page.unroute('**/app/controller/borrow.php')
  await page.getByRole('button',{name:'Hủy',exact:true}).click();await list()
  // Injection: field error keeps draft then unmount invalidates delayed read.
  await openBorrow();await fill()
  await page.route('**/app/controller/borrow.php',route=>route.fulfill({status:422,contentType:'application/json',body:JSON.stringify({success:false,code:422,message:'Kiểm tra dữ liệu.',data:null,errors:{borrow_note:'Fixture lỗi ghi chú'}})}))
  await page.getByRole('button',{name:'Mượn',exact:true}).click();await page.getByText('Fixture lỗi ghi chú',{exact:true}).waitFor();check(await page.locator('#loan-note').inputValue()==='C03 browser fixture','422 injection keeps draft and field error');await page.unroute('**/app/controller/borrow.php')
  await page.getByRole('button',{name:'Hủy',exact:true}).click();await list()
  let release;const delayed=new Promise(r=>{release=r})
  await page.route('**/app/controller/borrow_options.php?**',async route=>{const response=await route.fetch();await delayed;await route.fulfill({response})})
  await page.locator('tr[data-id="23"]').getByRole('button',{name:'Mượn',exact:true}).click();await page.getByRole('heading',{name:'Mượn thiết bị',exact:true}).waitFor()
  await page.getByRole('button',{name:'Về danh sách',exact:true}).click();release();await list();await page.unroute('**/app/controller/borrow_options.php?**')
  check(await page.locator('.loan-page').count()===0,'late options after unmount cannot reopen protected form')
  // A real committed POST whose RESPONSE is delayed must not restore a departed form.
  await openBorrow();await fill()
  await page.evaluate(() => {
    window.c03Held=new Promise(resolve=>{window.c03Release=resolve})
    window.c03Delay=true
    window.c03Restore=()=>{window.c03Delay=false}
  })
  const beforeLate=writes
  await page.getByRole('button',{name:'Mượn',exact:true}).click();await page.waitForFunction(()=>window.c03Committed===201)
  await page.getByRole('button',{name:'Hủy',exact:true}).click();await list();await page.evaluate(()=>{window.c03Release();window.c03Restore()})
  check(writes===beforeLate+1 && await page.locator('.loan-page').count()===0,'committed POST late after unmount does not restore route or resubmit')
  check(await page.locator('tr[data-id="23"]').getByRole('button',{name:'Trả',exact:true}).isVisible(),'Cancel after send does not pretend to cancel DB commit; list reads actual borrowed state')
  await page.locator('tr[data-id="23"]').getByRole('button',{name:'Trả',exact:true}).click();await page.locator('#loan-note').waitFor()
  await page.locator('#loan-note').fill('C03 browser return');await page.locator('#loan-image').setInputFiles(fixture)
  await page.getByRole('button',{name:'Trả',exact:true}).click();await list()
  // Real logout destroys draft and preferences; no cross-User storage sharing.
  await openBorrow();await fill()
  await page.locator('.account-trigger').click();await page.getByRole('menuitem',{name:'Đăng xuất',exact:true}).click();await page.getByRole('button',{name:'Đăng nhập',exact:true}).waitFor()
  check(await page.locator('#loan-note').count()===0 && await page.evaluate(()=>sessionStorage.getItem('no16.search.v1'))===null,'real logout clears protected draft and shared-machine search preferences')
  check(runtimeErrors.length===0,`no browser runtime errors: ${runtimeErrors.join(';')}`)
  console.log(`Completed ${checks} C03 browser checks; real roundtrip + explicitly injected network/422/delayed GET/committed POST response. Fixture transaction=${loanId}; remove with isolated DB cleanup.`)
}finally{await browser.close()}
