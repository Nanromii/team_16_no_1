// T5-SH01 real browser smoke: no app dependency or fixture write is added.
// Run with NO1_PLAYWRIGHT_MODULE and NO1_CHROME_PATH environment variables.
import assert from 'node:assert/strict'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'

const playwrightModule = process.env.NO1_PLAYWRIGHT_MODULE
if (!playwrightModule) throw new Error('Set NO1_PLAYWRIGHT_MODULE to external playwright/index.mjs')
const { chromium } = await import(
  playwrightModule.startsWith('file:')
    ? playwrightModule
    : pathToFileURL(resolve(playwrightModule)).href
)

const browser = await chromium.launch({
  headless: true,
  ...(process.env.NO1_CHROME_PATH ? { executablePath: process.env.NO1_CHROME_PATH } : {}),
})
const context = await browser.newContext({ viewport: { width: 375, height: 812 } })
const page = await context.newPage()
const base = process.env.NO1_BROWSER_URL || 'http://127.0.0.1:5173'
const errors = []
let checks = 0

page.on('pageerror', (error) => errors.push(error.message))
const check = (condition, label) => {
  assert.ok(condition, label)
  checks++
  console.log(`PASS ${checks}: ${label}`)
}

try {
  await page.goto(`${base}/#/login`)
  await page.getByLabel('Người dùng').fill('admin001')
  await page.getByLabel('Mật khẩu', { exact: true }).fill('AdminDemo123')
  await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click()
  await page.waitForURL('**/#/admin')

  await page.evaluate(() => { window.location.hash = '#/classrooms/create' })
  await page.locator('#avatar').waitFor()
  await page.locator('#avatar').setInputFiles(
    resolve('database/fixtures/avatar/seed-classroom-20.png'),
  )

  const trigger = page.getByRole('button', { name: 'Xem ảnh lớn: Xem trước avatar phòng học' })
  await trigger.waitFor()
  check(await trigger.isVisible(), 'thumbnail preview is visible at 375px')

  await trigger.click()
  await page.locator('dialog.image-viewer').waitFor()
  check(await page.locator('dialog.image-viewer[open]').isVisible(), 'large image viewer opens')
  await page.keyboard.press('Escape')
  await page.waitForTimeout(100)
  check(await page.locator('dialog.image-viewer[open]').count() === 0, 'Escape closes viewer')
  check(await trigger.evaluate((element) => document.activeElement === element), 'Escape returns trigger focus')

  await trigger.click()
  await page.keyboard.press('Tab')
  check(await page.locator('dialog.image-viewer').evaluate((dialog) =>
    dialog.contains(document.activeElement),
  ), 'Tab keeps keyboard focus inside viewer')
  await page.getByRole('button', { name: /Đóng Xem trước avatar phòng học/ }).click()
  await page.waitForTimeout(100)
  check(await page.locator('dialog.image-viewer[open]').count() === 0, 'Close button closes viewer')

  await trigger.click()
  await page.mouse.click(3, 3)
  await page.waitForTimeout(100)
  check(await page.locator('dialog.image-viewer[open]').count() === 0, 'backdrop closes viewer')

  await trigger.click()
  await page.evaluate(() => { window.location.hash = '#/classrooms' })
  await page.waitForTimeout(100)
  check(await page.locator('dialog.image-viewer').count() === 0, 'route change disposes viewer')
  check(errors.length === 0, 'browser has no page errors')
} finally {
  await browser.close()
}
