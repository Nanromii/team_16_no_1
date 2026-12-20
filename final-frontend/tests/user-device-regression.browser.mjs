// No6 regression for No16 shared-shell changes. Disposable seeded API/DB only;
// public seed credentials, external Playwright installation, cleanup in finally.
import assert from 'node:assert/strict'
const {chromium}=await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core')
const browser=await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH})
const context=await browser.newContext(); const page=await context.newPage(); let id; let checks=0
const check=(ok,label)=>{assert.ok(ok,label);console.log(`PASS ${++checks}: ${label}`)}
try {
 await page.goto('http://127.0.0.1:5173/#/login'); await page.locator('#login-field').fill('admin001'); await page.locator('#password-field').fill('AdminDemo123'); await page.getByRole('button',{name:'Đăng nhập',exact:true}).click(); await page.waitForURL('**/#/admin')
 await page.evaluate(()=>{location.hash='#/device-types/create'})
 await page.locator('#code').fill('zx'); await page.locator('#name').fill('No6 C02 regression'); await page.locator('#max_hours').fill('8'); await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await page.locator('#code-error').waitFor(); check(true,'No6 lowercase validation retained')
 await page.locator('#code').fill('ZX'); await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await page.getByRole('button',{name:'Sửa lại',exact:true}).waitFor(); check(true,'real validate reaches confirmation')
 await page.getByRole('button',{name:'Sửa lại',exact:true}).click(); check(await page.locator('#code').inputValue()==='ZX','Edit retains draft')
 const wait=page.waitForResponse(r=>r.url().includes('device_types.php')&&r.request().method()==='POST'&&r.status()===201)
 await page.getByRole('button',{name:'Xác nhận',exact:true}).click(); await page.getByRole('button',{name:'Đăng ký',exact:true}).click(); const payload=await (await wait).json(); id=payload.data.id; check(Number.isInteger(id),'real No6 create201')
 await page.reload(); await page.locator('#code').waitFor(); await page.evaluate(()=>{location.hash='#/device-types'}); await page.locator('#type-keyword').fill('No6 C02 regression'); await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click(); await page.locator(`tr[data-id="${id}"]`).waitFor(); check(true,'No5 sees created No6 after F5')
 console.log(`PASS FINAL: ${checks} No6 real browser checks`)
} finally {
 if(id) await page.evaluate(async id=>{const {default:api}=await import('/src/services/api.js');await api.refreshSession();await api.delete('device_types.php',{id})},id)
 await context.close();await browser.close()
}
