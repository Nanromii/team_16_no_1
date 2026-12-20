// Successful deletion with applied filters and a pending draft keyword; disposable DB only.
import assert from 'node:assert/strict'
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core')
const browser = await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH})
const context = await browser.newContext()
const page = await context.newPage()
let id
try {
  await page.goto(`${process.env.FRONTEND_URL || 'http://127.0.0.1:5173'}/#/login`)
  await page.locator('#login-field').fill('admin001'); await page.locator('#password-field').fill('AdminDemo123')
  await page.getByRole('button',{name:'Đăng nhập',exact:true}).click(); await page.waitForURL('**/#/admin')
  const name=`UX_DELETE_${Date.now()}`
  id=await page.evaluate(async name=>{
    const {default:api}=await import('/src/services/api.js')
    const {data}=await api.post('device_types.php',{step:'create',code:'ZX',name,max_hours:8,description:''})
    return data.id
  },name)
  await page.evaluate(()=>{location.hash='#/device-types'})
  await page.locator('#type-keyword').fill(name); await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click()
  await page.getByRole('cell',{name,exact:true}).waitFor()
  await page.locator('#type-keyword').fill('UNSUBMITTED-DRAFT')
  const requests=[]
  page.on('request',r=>{if(r.url().includes('device_types.php')) requests.push({method:r.method(),url:r.url()})})
  await page.locator(`tr[data-id="${id}"]`).getByRole('button',{name:/^Xóa /}).click()
  await page.getByRole('dialog').getByRole('button',{name:'Xóa loại thiết bị',exact:true}).click()
  await page.getByText('Không tìm thấy loại thiết bị nào.').waitFor()
  assert.equal(requests.filter(r=>r.method==='DELETE').length,1)
  assert.equal(new URL(requests.find(r=>r.method==='GET').url).searchParams.get('q'),name)
  assert.equal(await page.locator('#type-keyword').inputValue(),'UNSUBMITTED-DRAFT')
  assert.equal(await page.getByRole('button',{name:'Tải lại danh sách',exact:true}).count(),0)
  id=null
  console.log('PASS: successful styled-modal delete sends once, automatically reloads applied keyword, preserves unsent draft and has no redundant reload button (4 checks).')
} finally {
  if(id) await page.evaluate(async id=>{
    const {default:api}=await import('/src/services/api.js'); await api.refreshSession()
    try { await api.delete('device_types.php',{id}) } catch(error) { if(error.status !== 404) throw error }
  },id)
  await context.close();await browser.close()
}
