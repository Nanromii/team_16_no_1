// Optional browser regression against Vue + PHP + a disposable seeded database.
// No dependencies are added to the application; use an existing Playwright install.
import assert from 'node:assert/strict'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'

const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core')
const browser = await chromium.launch({ headless: true,
    ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}),
})
const base = process.env.FRONTEND_URL || 'http://127.0.0.1:5173'
const api = 'http://127.0.0.1:8000/app/controller/'
const output = process.env.SCREENSHOT_DIR
const errors = []
let checks = 0
function check(condition, label) {
    assert.ok(condition, label)
    console.log(`PASS: ${label}`)
    checks++
}
async function screenshot(page, name) {
    if (!output) return
    await mkdir(output, { recursive: true })
    await page.screenshot({ path: resolve(output, name), fullPage: true })
}
async function go(page, hash) {
    await page.evaluate((value) => { window.location.hash = value }, hash)
    await page.waitForFunction(() => !document.body.textContent.includes('Đang kiểm tra quyền truy cập'))
}
async function login(page, role) {
    await page.locator('#login-field').fill(role === 'admin' ? 'admin001' : 'user01@example.invalid')
    await page.locator('#password-field').fill(role === 'admin' ? 'AdminDemo123' : 'UserDemo123')
    await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
    await page.waitForURL(`**/#/${role}`)
    await page.locator('.account-trigger').waitFor()
}
async function logout(page) {
    await page.locator('.account-trigger').click()
    await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
    await page.waitForURL('**/#/login')
    await page.locator('#login-field:enabled').waitFor()
}
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } })
const page = await context.newPage()
page.on('pageerror', (error) => errors.push(error.message))
try {
    await page.goto(`${base}/#/classrooms`)
    await page.waitForURL('**/#/login')
    check(await page.locator('.app-header').count() === 0, 'guest direct admin URL is guarded')
    const denied = await context.request.get(`${api}classrooms.php`)
    check(denied.status() === 403, 'guest direct API still denied by PHP')

    await login(page, 'admin')
    check(await page.locator('.account-name').innerText() === 'admin001', 'admin name comes from session')
    check(await page.locator('.avatar-fallback').count() === 1, 'admin always uses default avatar')
    const avatarSize = await page.locator('.avatar-fallback').boundingBox()
    check(avatarSize.width === 32 && avatarSize.height === 32, 'header avatar is 32 by 32')
    await page.locator('.account-trigger').click()
    check(await page.getByRole('menuitem').count() === 1, 'admin dropdown has Logout only')
    const loginTime = await page.locator('.dropdown-meta').innerText()
    check(/\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(loginTime), 'real logged_in_at is formatted Y-m-d H:i')
    await page.locator('.account-trigger').click()
    check(await page.getByRole('menu').count() === 0, 'name toggles dropdown closed')
    await page.locator('.account-trigger').click()
    await page.getByRole('heading', { name: 'Trang chủ quản trị', exact: true }).click()
    check(await page.getByRole('menu').count() === 0, 'outside click closes dropdown')
    await page.locator('.account-trigger').click()
    await page.keyboard.press('Escape')
    check(await page.getByRole('menu').count() === 0, 'Escape closes dropdown')
    await page.reload()
    await page.locator('.account-trigger').click()
    check(await page.locator('.dropdown-meta').innerText() === loginTime, 'reload preserves actual login time')
    await page.keyboard.press('Escape')

    await go(page, '#/classrooms')
    await page.locator('tbody tr').first().waitFor()
    check(await page.locator('.app-header').count() === 1, 'B02 classroom screen runs under shared Header')
    await go(page, '#/device-types')
    await page.locator('tbody tr').first().waitFor()
    check(await page.locator('.app-header').count() === 1, 'C02 device types run under shared Header')
    await go(page, '#/device-types/create')
    await page.locator('form').waitFor()
    check(await page.locator('.app-header').count() === 1, 'C03 create screen runs under shared Header')
    await go(page, '#/classrooms/create')
    await page.getByRole('heading', { name: '1. Nhập thông tin', exact: true }).waitFor()
    check(await page.locator('.app-header').count() === 1, 'merged B03 registration runs under shared Header')
    await screenshot(page, '14-review-b03-shared-header.png')
    await logout(page)
    await page.reload()
    await go(page, '#/admin')
    await page.waitForURL('**/#/login')
    check(await page.locator('.app-header').count() === 0, 'logout then reload never restores admin rights')

    await login(page, 'user')
    check(await page.locator('.account-name').innerText() === 'Giáo viên mẫu 01', 'user name comes from real account')
    check(await page.locator('.avatar-fallback').count() === 1, 'empty user avatar falls back')
    check(await page.locator('.primary-nav a').count() === 2
        && JSON.stringify(await page.locator('.primary-nav a').evaluateAll((links) => links.map((a) => a.getAttribute('href'))))
            === JSON.stringify(['#/user', '#/user/devices']), 'user Header has Home and No16 only, no admin navigation')
    await page.locator('.account-trigger').click()
    check(await page.getByRole('menuitem').count() === 2, 'user dropdown has Profile placeholder and Logout')
    await page.keyboard.press('Escape')
    const forbidden = await context.request.get(`${api}device_types.php`)
    check(forbidden.status() === 403, 'user direct admin API still denied by PHP')
    for (const hash of ['#/admin', '#/classrooms', '#/classrooms/create', '#/device-types', '#/device-types/create']) {
        await go(page, hash)
        await page.waitForURL('**/#/user')
        check(await page.locator('.account-name').innerText() === 'Giáo viên mẫu 01', `user cannot enter ${hash}`)
    }
    await go(page, '#/user/profile')
    await page.getByText('Giai đoạn T5 — Chưa triển khai', { exact: true }).waitFor()
    check(await page.locator('form').count() === 0, 'T5 profile remains placeholder without a form')

    const activeSession = (await (await context.request.get(`${api}session.php`)).json()).data
    const externalLogout = await context.request.post(`${api}logout.php`, {
        headers: { 'X-CSRF-Token': activeSession.csrf_token }, data: {},
    })
    check(externalLogout.status() === 200, 'server-side logout outside the SPA succeeds')
    await go(page, '#/user')
    await page.waitForURL('**/#/login')
    await page.getByRole('status').filter({ hasText: 'hết hiệu lực' }).waitFor()
    check(await page.locator('.app-header').count() === 0, 'server-revoked session is detected on next navigation')
    await login(page, 'user')

    // Only avatar metadata is overridden to cover nonempty/missing file fixtures.
    const avatarOverride = async (route) => {
        const response = await route.fetch()
        const payload = await response.json()
        payload.data.account.avatar = 'header-review.png'
        await route.fulfill({ response, json: payload })
    }
    await page.route(`${api}session.php`, avatarOverride)
    await page.route('http://127.0.0.1:8000/web/avatar/header-review.png', (route) => route.fulfill({
        contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', 'base64'),
    }))
    await page.reload()
    await page.locator('.avatar-image').waitFor()
    check(await page.locator('.avatar-image').getAttribute('src') === 'http://127.0.0.1:8000/web/avatar/header-review.png', 'nonempty avatar loads from web/avatar/{avatar}')
    await page.unroute('http://127.0.0.1:8000/web/avatar/header-review.png')
    await page.route('http://127.0.0.1:8000/web/avatar/header-review.png', (route) => route.fulfill({ status: 404, body: '' }))
    await page.reload()
    await page.locator('.avatar-fallback').waitFor()
    check(await page.locator('.avatar-image').count() === 0, 'broken user avatar falls back to default icon')
    await page.unroute(`${api}session.php`, avatarOverride)

    // Inject only transport/server failures; other cases used the real PHP/DB.
    await page.route(`${api}session.php`, (route) => route.abort('failed'))
    await go(page, '#/user/profile')
    await page.waitForURL('**/#/login')
    await page.getByRole('alert').filter({ hasText: 'Không thể kết nối' }).waitFor()
    check(await page.locator('.app-header').count() === 0, 'refresh failure clears protected shell and displays error on login')
    await screenshot(page, '11-review-session-network-error.png')
    await page.unroute(`${api}session.php`)
    await page.getByRole('button', { name: 'Kiểm tra lại phiên' }).click()
    await page.waitForURL('**/#/user')
    check(await page.locator('.account-name').innerText() === 'Giáo viên mẫu 01', 'retry recovers only after server verifies session')

    // Hold an old authenticated response while Logout invalidates that generation.
    let release, captured
    const started = new Promise((resolve) => { captured = resolve })
    const held = new Promise((resolve) => { release = resolve })
    await page.route(`${api}session.php`, async (route) => {
        const response = await route.fetch()
        captured()
        await held
        await route.fulfill({ response })
    }, { times: 1 })
    await page.evaluate(() => { location.hash = '#/user/profile' })
    await started
    await page.locator('.account-trigger').click()
    await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
    await page.locator('#login-field').waitFor()
    release()
    await page.waitForURL('**/#/login')
    await page.locator('#login-field:enabled').waitFor()
    check(await page.locator('.app-header').count() === 0, 'late pre-logout response cannot restore old user')
    await screenshot(page, '12-review-logout-race-guard.png')

    await login(page, 'admin')
    await page.route(`${api}session.php`, (route) => route.fulfill({ status: 500, contentType: 'application/json',
        body: JSON.stringify({ success: false, code: 500, message: 'Internal error', data: null, errors: {} }),
    }), { times: 1 })
    await go(page, '#/classrooms')
    await page.waitForURL('**/#/login')
    await page.getByRole('alert').filter({ hasText: 'Hệ thống đang gặp sự cố' }).waitFor()
    check(true, 'HTTP 500 during navigation is visible after redirect to login')
    await page.getByRole('button', { name: 'Kiểm tra lại phiên' }).click()
    await page.waitForURL('**/#/admin')
    await go(page, '#/device-types')
    await page.locator('tbody tr').first().waitFor()
    await page.route(`${api}logout.php`, (route) => route.fulfill({ status: 403, contentType: 'application/json',
        body: JSON.stringify({ success: false, code: 403, message: 'Mã xác thực phiên đã hết hạn.', data: null, errors: {} }),
    }), { times: 1 })
    await page.locator('.account-trigger').click()
    await page.getByRole('menuitem', { name: 'Đăng xuất', exact: true }).click()
    await page.getByRole('alert').filter({ hasText: 'Mã xác thực phiên đã hết hạn.' }).waitFor()
    check(await page.locator('.app-header').count() === 1, 'logout HTTP error is visible on a T2 feature, not just Home')
    await screenshot(page, '13-review-feature-logout-error.png')
    await logout(page)
    await page.route(`${api}session.php`, (route) => route.abort('failed'), { times: 1 })
    await page.reload()
    await page.getByRole('heading', { name: 'Không thể khởi tạo phiên làm việc' }).waitFor()
    check(await page.getByRole('alert').count() === 1, 'startup network failure shows an explicit retry screen')
    await page.getByRole('button', { name: 'Thử lại', exact: true }).click()
    await page.locator('#login-field:enabled').waitFor()
    check(true, 'startup failure retry restores guest login without old role')
    check(errors.length === 0, `no browser runtime errors: ${errors.join('; ')}`)
    console.log(`Completed ${checks} browser checks against real PHP/DB plus injected failure/race cases.`)
} finally {
    await context.close()
    await browser.close()
}
