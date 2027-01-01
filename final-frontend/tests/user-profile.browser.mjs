// Real Vue -> PHP -> disposable DB smoke. Provision a dedicated, disposable User first.
// No credentials, cookies, tokens or request payloads are printed or saved.
import assert from 'node:assert/strict'
import { pathToFileURL } from 'node:url'
import { resolve } from 'node:path'

const fixture = JSON.parse(process.env.NO1_PROFILE_FIXTURE || 'null')
if (!fixture?.email || !fixture?.password) throw new Error('NO1_PROFILE_FIXTURE must identify an owned disposable User')
const { chromium } = await import(pathToFileURL(resolve(process.env.NO1_PLAYWRIGHT_MODULE)).href)
const browser = await chromium.launch({ headless: true, executablePath: process.env.NO1_CHROME_PATH })
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const errors = []
page.on('pageerror', error => errors.push(error.message))
let checks = 0
const check = (condition, label) => { assert.ok(condition, label); console.log(`PASS ${++checks}: ${label}`) }
const updatedName = 'Hồ sơ kiểm thử No15'
const unicodePassword = `${'ệ'.repeat(31)}1`
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', 'base64')
const updateButton = () => page.getByRole('button', { name: 'Cập nhật', exact: true })
const passwordButton = () => page.getByRole('button', { name: 'Đổi mật khẩu', exact: true })
async function login(password) {
  await page.goto(`${base}/#/login`)
  await page.locator('#login-field:enabled').fill(fixture.email)
  await page.locator('#password-field').fill(password)
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
}
async function fillPasswords(current, next) {
  await page.locator('#current-password').fill(current)
  await page.locator('#new-password').fill(next)
  await page.locator('#confirm-new-password').fill(next)
}
async function publicSession() {
  return page.evaluate(async () => (await (await fetch('http://127.0.0.1:8000/app/controller/session.php', { credentials: 'include' })).json()).data)
}
try {
  await login(fixture.password)
  await page.waitForURL('**/#/user')
  const initialSession = await publicSession()
  await page.locator('.account-trigger').click()
  await page.getByRole('menuitem', { name: 'Hồ sơ cá nhân', exact: true }).click()
  await page.locator('#profile-name:enabled').waitFor()
  check(await page.getByTestId('profile-email').innerText() === fixture.email, 'own email is displayed read-only')
  check(await page.locator('input[name=email]').count() === 0, 'email has no editable input')
  await page.locator('#profile-name').fill('')
  await updateButton().click()
  await page.locator('#profile-name-error').waitFor()
  check(await page.locator('#profile-name').getAttribute('aria-invalid') === 'true', 'empty name has associated accessible validation')
  await page.locator('#profile-name').fill(updatedName)
  await page.locator('#profile-name').focus()
  await page.keyboard.press('Tab')
  check(await page.locator('#profile-avatar').evaluate(element => element === document.activeElement), 'keyboard Tab reaches labelled avatar picker')
  await page.locator('#profile-avatar').setInputFiles({ name: 'avatar.png', mimeType: 'image/png', buffer: png })
  await page.locator('#profile-introduction').fill('Bộ môn Toán\nKiểm thử No15')
  const profileSaved = page.waitForResponse(response => response.url().endsWith('/my_profile.php') && response.request().method() === 'POST')
  await updateButton().click()
  check((await profileSaved).status() === 200, 'profile upload persists through real HTTP')
  await page.getByText('Đã cập nhật hồ sơ.', { exact: true }).waitFor()
  await page.locator('#profile-name:enabled').waitFor()
  check((await page.locator('.account-trigger').innerText()).includes(updatedName), 'Header name updates immediately')
  check(await page.locator('#profile-avatar').inputValue() === '', 'successful profile update clears native File input')
  const afterProfile = await publicSession()
  check(afterProfile.account.logged_in_at === initialSession.account.logged_in_at, 'profile edit preserves logged_in_at')
  await page.reload()
  await page.locator('#profile-name:enabled').waitFor()
  check(await page.locator('#profile-name').inputValue() === updatedName, 'F5 reloads persisted profile from DB')
  check(await page.locator('#profile-introduction').inputValue() === 'Bộ môn Toán\nKiểm thử No15', 'multiline introduction survives reload')
  await page.setViewportSize({ width: 360, height: 800 })
  check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'mobile 360px has no horizontal overflow')
  await page.setViewportSize({ width: 1440, height: 1000 })
  await fillPasswords('Wrong123', unicodePassword)
  await passwordButton().click()
  await page.locator('#current-password-error').waitFor()
  check((await page.locator('#current-password-error').innerText()).includes('không đúng'), 'wrong current password is rejected without write')
  await fillPasswords(fixture.password, unicodePassword)
  let releasePassword
  let markPasswordReached
  const passwordReached = new Promise(resolveReached => { markPasswordReached = resolveReached })
  const passwordGate = new Promise(resolveGate => { releasePassword = resolveGate })
  await page.route('**/change_password.php', async route => {
    markPasswordReached()
    await passwordGate
    await route.continue()
  })
  await passwordButton().click()
  await passwordReached
  check(await updateButton().isDisabled(), 'profile submit is blocked while password request is pending')
  check(await page.locator('#profile-avatar').isDisabled(), 'File selection is blocked across both forms')
  const passwordSaved = page.waitForResponse(response => response.url().endsWith('/change_password.php'))
  releasePassword()
  check((await passwordSaved).status() === 200, '32-code-point Unicode password succeeds through PHP/DB')
  await page.unroute('**/change_password.php')
  await page.locator('#profile-name:enabled').waitFor()
  check(await page.locator('#current-password').inputValue() === '' && await page.locator('#new-password').inputValue() === '' && await page.locator('#confirm-new-password').inputValue() === '', 'password success clears all three native fields')
  const afterPassword = await publicSession()
  check(afterPassword.csrf_token !== initialSession.csrf_token && afterPassword.account.logged_in_at === initialSession.account.logged_in_at, 'session refresh rotates CSRF without resetting login time')
  await updateButton().click()
  await page.getByText('Đã cập nhật hồ sơ.', { exact: true }).waitFor()
  await page.locator('#profile-name:enabled').waitFor()
  check(true, 'next profile write uses refreshed CSRF successfully')
  // Deliberately lose the response AFTER the real PHP request has committed.
  await page.locator('#profile-avatar').setInputFiles({ name: 'unknown-draft.png', mimeType: 'image/png', buffer: png })
  await fillPasswords(unicodePassword, 'Committed123')
  await page.route('**/change_password.php', async route => { await route.fetch(); await route.abort('failed') })
  await passwordButton().click()
  await page.getByText('Tải lại toàn bộ trang hoặc đăng nhập lại để xác minh phiên và mật khẩu; tải lại hồ sơ không xác minh được kết quả đổi mật khẩu.').waitFor()
  check(await updateButton().isDisabled() && await passwordButton().isDisabled(), 'lost password response blocks both forms without replay')
  check(await page.locator('#new-password').inputValue() === '', 'unknown password outcome wipes password draft')
  check(await page.locator('#profile-avatar').inputValue() === '', 'unknown password outcome releases native FileList draft')
  await page.unroute('**/change_password.php')
  await page.reload()
  await page.locator('#profile-name:enabled').waitFor()
  await page.locator('#profile-avatar').setInputFiles({ name: 'draft.png', mimeType: 'image/png', buffer: png })
  await page.locator('#new-password').fill('Discard123')
  await page.locator('.account-trigger').click()
  await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
  await page.waitForURL('**/#/login')
  await login('Committed123')
  await page.waitForURL('**/#/user')
  await page.goto(`${base}/#/user/profile`)
  await page.locator('#profile-name:enabled').waitFor()
  check(await page.locator('#profile-avatar').inputValue() === '' && await page.locator('#new-password').inputValue() === '', 'logout/remount discards File and password drafts')
  check(errors.length === 0, 'no browser runtime errors')
  console.log(`Completed ${checks} No15 browser checks; lost-response case uses labelled transport fault injection after a real commit.`)
} finally {
  await browser.close()
}
