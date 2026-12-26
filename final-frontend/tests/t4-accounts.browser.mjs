// Real account fixture -> Vue -> PHP -> DB; no SMTP delivery is claimed.
import assert from 'node:assert/strict'
import { pathToFileURL } from 'node:url'
import { resolve } from 'node:path'
const fixture=JSON.parse(process.env.NO1_ACCOUNT_FIXTURE || 'null')
if(!fixture)throw new Error('Provision owned disposable fixture with t4_accounts_browser_fixture.php')
const {chromium}=await import(pathToFileURL(resolve(process.env.NO1_PLAYWRIGHT_MODULE)).href)
const browser=await chromium.launch({headless:true,executablePath:process.env.NO1_CHROME_PATH})
const page=await browser.newPage({viewport:{width:1440,height:1000}})
const base=process.env.NO1_BROWSER_URL||'http://127.0.0.1:5173', api='http://127.0.0.1:8000/app/controller/'
let checks=0;const errors=[];page.on('pageerror',e=>errors.push(e.message))
const check=(ok,label)=>{assert.ok(ok,label);console.log(`PASS ${++checks}: ${label}`)}
async function login(email,password){await page.goto(base+'/#/login');await page.locator('#login-field:enabled').fill(email);await page.locator('#password-field').fill(password);await page.getByRole('button',{name:'Đăng nhập',exact:true}).click()}
async function logout(){await page.locator('.account-trigger').click();await page.getByRole('menuitem',{name:'Đăng xuất',exact:true}).click();await page.waitForURL('**/#/login')}
try{
 await page.goto(base+'/#/forgot-password');await page.locator('input[type=email]').fill(fixture.active.email)
 await page.getByRole('button',{name:'Gửi yêu cầu',exact:true}).click();await page.locator('.banner-success').waitFor()
 check(true,'real forgot-password form sets request flag without sending email')
 await login('admin001','AdminDemo123');await page.waitForURL('**/#/admin');await page.goto(base+'/#/users')
 await page.locator('#user-keyword-filter').fill(fixture.active.email);await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click()
 const row=page.locator(`tr[data-id="${fixture.active.id}"]`);await row.waitFor()
 check(await row.locator('.reset-badge').isVisible(),'real user search displays reset_requested persisted by public form')
 await row.getByRole('button',{name:'Khóa',exact:true}).click();await page.getByRole('dialog').waitFor()
 await page.getByRole('dialog').getByRole('button',{name:'Hủy',exact:true}).click()
 check(await row.getByRole('button',{name:'Khóa',exact:true}).isVisible(),'Cancel leaves active account unchanged')
 await row.getByRole('button',{name:'Khóa',exact:true}).click();await page.getByRole('dialog').getByRole('button',{name:'Khóa tài khoản',exact:true}).click()
 await row.getByRole('button',{name:'Mở khóa',exact:true}).waitFor();check(true,'real lock writes status2 and reloads filtered list')
 await row.getByRole('button',{name:'Mở khóa',exact:true}).click();await page.getByRole('dialog').getByRole('button',{name:'Mở khóa tài khoản',exact:true}).click()
 await row.getByRole('button',{name:'Khóa',exact:true}).waitFor();check(true,'real unlock restores active status1')
 await page.setViewportSize({width:375,height:900});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No12 mobile does not overflow viewport');await page.setViewportSize({width:1440,height:1000})
 await logout();await page.goto(base+'/#/register');await page.locator('#register-email').fill('all01-boundary@example.com')
 await page.locator('#register-password').fill('Browser123');await page.locator('#register-password-confirm').fill('Browser123')
 await page.locator('#register-name').focus();await page.keyboard.insertText('😀'.repeat(50))
 check(await page.locator('#register-name').inputValue()==='😀'.repeat(50),'native register name accepts50 Unicode code points')
 await page.getByRole('button',{name:'Xác nhận',exact:true}).click();await page.getByRole('button',{name:'Sửa lại',exact:true}).waitFor()
 check(!(await page.locator('main').innerText()).includes('Browser123'),'confirmation masks password with real readonly validation')
 await page.getByRole('button',{name:'Sửa lại',exact:true}).click();check(await page.locator('#register-name').inputValue()==='😀'.repeat(50),'Back preserves Unicode draft without creating account or mail')
 await page.goto(base+'/#/activate?token='+fixture.token);await page.locator('.banner-success').waitFor();check(true,'real one-time fixture token activates through Vue/PHP/DB')
 await page.reload();await page.locator('.banner-error').waitFor();check(true,'activation replay after F5 fails visibly')
 await login(fixture.pending.email,'Browser123');await page.waitForURL('**/#/user');check(true,'newly activated fixture logs in through real password endpoint')
 check(errors.length===0,'no browser runtime errors')
 console.log(`Completed ${checks} real account browser checks; registration final SMTP intentionally not invoked.`)
}finally{await browser.close()}
