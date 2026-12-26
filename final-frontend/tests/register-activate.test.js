import test from 'node:test'
import assert from 'node:assert/strict'
import { ApiError } from '../src/services/api.js'
import {
  buildRegistrationFormData,
  maskPasswordForConfirmation,
  validateRegistrationDraft,
} from '../src/utils/registerValidation.js'
import { createRegisterState } from '../src/composables/registerState.js'
import { createActivateState } from '../src/composables/activateState.js'

function createDeferred() {
  let resolve
  let reject
  const promise = new Promise((res, rej) => {
    resolve = res
    reject = rej
  })
  return { promise, resolve, reject }
}

test('validateRegistrationDraft rejects empty fields and boundary violations with No13 Vietnamese messages', () => {
  const empty = validateRegistrationDraft({
    email: '   ',
    password: '',
    password_confirmation: '',
    name: '   ',
    introduction: '',
  })
  assert.equal(empty.valid, false)
  assert.equal(empty.errors.email, 'Hãy nhập email.')
  assert.equal(empty.errors.password, 'Hãy nhập mật khẩu.')
  assert.equal(empty.errors.password_confirmation, 'Hãy nhập lại mật khẩu.')
  assert.equal(empty.errors.name, 'Hãy nhập tên hiển thị.')

  const badRules = validateRegistrationDraft({
    email: 'a..b@example.com',
    password: 'OnlyLetters',
    password_confirmation: 'Different1',
    name: 'Á'.repeat(51),
    introduction: 'Đ'.repeat(1001),
  }, {
    name: 'virus.exe',
    type: 'application/octet-stream',
    size: 100,
  })
  assert.equal(badRules.valid, false)
  assert.equal(badRules.errors.email, 'Email không đúng định dạng.')
  assert.equal(badRules.errors.password, 'Mật khẩu phải có cả chữ và số.')
  assert.equal(badRules.errors.password_confirmation, 'Mật khẩu nhập lại không khớp.')
  assert.equal(badRules.errors.name, 'Không nhập quá 50 ký tự.')
  assert.equal(badRules.errors.introduction, 'Không nhập quá 1000 ký tự.')
  assert.equal(badRules.errors.avatar, 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.')
})

test('validateRegistrationDraft enforces exact boundaries (email 100/101, password 7/8/32/33, name 1/50, intro 1000, avatar 2 MiB, Unicode & spaces)', () => {
  // RFC 5321 limits the local part to <= 64 chars; split 50-char local + 50-char @domain for a valid 100-char email.
  const domain = `@${'b'.repeat(37)}.example.com`
  const email100 = 'a'.repeat(100 - domain.length) + domain
  const email101 = 'a'.repeat(101 - domain.length) + domain

  assert.equal(validateRegistrationDraft({
    email: `\u00A0${email100}\u3000`,
    password: ' Pass12 ',
    password_confirmation: ' Pass12 ',
    name: 'A',
    introduction: `${'Đ'.repeat(998)}\r\nX`,
  }, {
    name: 'ok.png',
    type: 'image/png',
    size: 2 * 1024 * 1024,
  }).valid, true)

  const overEmail = validateRegistrationDraft({
    email: email101,
    password: 'Pass123',
    password_confirmation: 'Pass123',
    name: 'Tên\nXuốngDòng',
    introduction: '',
  }, {
    name: 'photo.png',
    type: 'image/png',
    size: 2 * 1024 * 1024 + 1,
  })
  assert.equal(overEmail.valid, false)
  assert.equal(overEmail.errors.email, 'Không nhập quá 100 ký tự.')
  assert.equal(overEmail.errors.password, 'Mật khẩu từ 8 đến 32 ký tự.')
  assert.equal(overEmail.errors.name, 'Tên hiển thị chứa ký tự không hợp lệ.')
  assert.equal(overEmail.errors.avatar, 'Avatar không vượt quá 2MB.')

  assert.equal(validateRegistrationDraft({
    email: 'teacher@example.com',
    password: `${'a'.repeat(31)}1`,
    password_confirmation: `${'a'.repeat(31)}1`,
    name: 'Nguyễn Thị Hương',
    introduction: '',
  }).valid, true)

  const pw33 = validateRegistrationDraft({
    email: 'teacher@example.com',
    password: `${'a'.repeat(32)}1`,
    password_confirmation: `${'a'.repeat(32)}1`,
    name: 'Nguyễn Thị Hương',
    introduction: '',
  })
  assert.equal(pw33.valid, false)
  assert.equal(pw33.errors.password, 'Mật khẩu từ 8 đến 32 ký tự.')
})

test('registration email syntax matches PHP for local characters, short TLD and address literals', () => {
  const draft = { password: 'Pass1234', password_confirmation: 'Pass1234', name: 'Test', introduction: '' }
  for (const email of ['a(b)@example.com', 'á@example.com', 'a<b>@example.com', 'a..b@example.com']) {
    assert.equal(validateRegistrationDraft({ ...draft, email }).valid, false, email)
  }
  for (const email of ['a@example.c', 'teacher@[127.0.0.1]', 'teacher@[IPv6:::1]', '"a@b"@example.com', 'a!b@example.com']) {
    assert.equal(validateRegistrationDraft({ ...draft, email }).valid, true, email)
  }
})

test('maskPasswordForConfirmation hides plaintext and buildRegistrationFormData preserves fields and optional file', () => {
  const masked = maskPasswordForConfirmation('Secret1234')
  assert.equal(masked.includes('Secret'), false)
  assert.match(masked, /^•{8,16}$/)

  const check = validateRegistrationDraft({
    email: 'teacher@example.com',
    password: ' Secret12 ',
    password_confirmation: ' Secret12 ',
    name: 'Nguyễn Thị B',
    introduction: 'Giáo viên Vật lý',
  })
  assert.equal(check.valid, true)
  assert.equal(check.normalized.password, ' Secret12 ')

  const formData = buildRegistrationFormData('validate', check.normalized, null)
  assert.equal(formData.get('step'), 'validate')
  assert.equal(formData.get('email'), 'teacher@example.com')
  assert.equal(formData.get('password'), ' Secret12 ')
  assert.equal(formData.get('avatar'), null)
})

test('createRegisterState supports 3 steps, Back preserves draft/File, masks password, and wipes password on completion', async () => {
  const postSteps = []
  const fakeFile = new File(['png-bytes'], 'avatar.png', { type: 'image/png' })
  let revokedUrls = []

  const api = {
    async post(endpoint, body) {
      assert.equal(endpoint, 'register.php')
      const stepName = body.get('step')
      postSteps.push({ step: stepName, hasFile: body.get('avatar') instanceof File })
      if (stepName === 'validate') {
        return { success: true, code: 200, message: 'Dữ liệu đăng ký hợp lệ.', data: { valid: true }, errors: {} }
      }
      return {
        success: true,
        code: 201,
        message: 'Đăng ký thành công.',
        data: { email: 'teacher@example.com', status: 0 },
        errors: {},
      }
    },
  }

  const state = createRegisterState({
    api,
    createPreviewUrl: () => 'blob:fake-avatar',
    revokePreviewUrl: (url) => { revokedUrls.push(url) },
  })

  state.form.email = '  teacher@example.com  '
  state.form.password = ' Pass1234 '
  state.form.password_confirmation = ' Pass1234 '
  state.form.name = '  Nguyễn Văn A  '
  state.form.introduction = '  Tin học  '
  state.selectAvatarFile(fakeFile)

  await state.submitValidate()
  assert.equal(state.step.value, 2)
  assert.equal(state.maskedPassword.value.includes('Pass'), false)
  assert.equal(state.avatarFile.value, fakeFile)

  // Back to Step 1 keeps all fields and selected File intact.
  state.backToEdit()
  assert.equal(state.step.value, 1)
  assert.equal(state.form.email, 'teacher@example.com')
  assert.equal(state.form.password, ' Pass1234 ')
  assert.equal(state.avatarFile.value, fakeFile)

  await state.submitValidate()
  assert.equal(state.step.value, 2)

  await state.submitCreate()
  assert.equal(state.step.value, 3)
  assert.equal(state.form.password, '')
  assert.equal(state.form.password_confirmation, '')
  assert.deepEqual(postSteps, [
    { step: 'validate', hasFile: true },
    { step: 'validate', hasFile: true },
    { step: 'create', hasFile: true },
  ])

  state.dispose()
  assert.deepEqual(revokedUrls, ['blob:fake-avatar'])
})

test('createRegisterState blocks double-click submit, returns to Step 1 on 422, and never auto-retries on network error', async () => {
  const pendingCreate = createDeferred()
  let postCount = 0

  const api = {
    post(_endpoint, body) {
      postCount += 1
      if (body.get('step') === 'validate') {
        return Promise.resolve({ success: true, code: 200, message: 'OK', data: { valid: true }, errors: {} })
      }
      return pendingCreate.promise
    },
  }

  const state = createRegisterState({ api, createPreviewUrl: () => '', revokePreviewUrl: () => {} })
  state.form.email = 'double@example.com'
  state.form.password = 'Pass1234'
  state.form.password_confirmation = 'Pass1234'
  state.form.name = 'Double Click'

  await state.submitValidate()
  assert.equal(state.step.value, 2)

  // Rapid double-click on submitCreate must issue strictly 1 POST request.
  const firstClick = state.submitCreate()
  const secondClick = state.submitCreate()
  assert.equal(state.submitting.value, true)
  assert.equal(postCount, 2)

  pendingCreate.reject(new ApiError('Vui lòng kiểm tra dữ liệu.', {
    status: 422,
    code: 422,
    kind: 'http',
    errors: { email: 'Email đã được đăng ký.' },
  }))
  await Promise.all([firstClick, secondClick])

  assert.equal(state.step.value, 1)
  assert.equal(state.errors.email, 'Email đã được đăng ký.')
  assert.equal(state.submitting.value, false)

  // Network failure on step=create keeps Step 2 draft and sends strictly 1 request (zero retry).
  let networkPostCount = 0
  const networkState = createRegisterState({
    api: {
      async post(_endpoint, body) {
        networkPostCount += 1
        if (body.get('step') === 'validate') {
          return { success: true, code: 200, message: 'OK', data: { valid: true }, errors: {} }
        }
        throw new ApiError('Không thể kết nối tới máy chủ.', { status: 0, code: 0, kind: 'network' })
      },
    },
    createPreviewUrl: () => '',
    revokePreviewUrl: () => {},
  })
  networkState.form.email = 'net@example.com'
  networkState.form.password = 'Pass1234'
  networkState.form.password_confirmation = 'Pass1234'
  networkState.form.name = 'Mất Mạng'

  await networkState.submitValidate()
  await networkState.submitCreate()
  assert.equal(networkPostCount, 2)
  assert.equal(networkState.step.value, 2)
  assert.ok(networkState.requestError.value.length > 0)
  assert.equal(networkState.uncertainWrite.value, true)
  assert.equal(networkState.form.password, '')
  networkState.backToEdit()
  await networkState.submitCreate()
  await networkState.submitValidate()
  assert.equal(networkState.step.value, 2)
  assert.equal(networkPostCount, 2, 'manual retry/back cannot replay an uncertain registration')
})

test('registration rejects malformed validate/create success and never reports unknown writes completed', async () => {
  const draft = { email: 'strict@example.com', password: 'Pass1234', password_confirmation: 'Pass1234', name: 'Strict', introduction: '' }
  for (const response of [{ code: 201, data: { valid: true } }, { code: 200, data: { valid: false } }, { code: 200, data: null }]) {
    const state = createRegisterState({ api: { post: async () => response } })
    Object.assign(state.form, draft)
    await state.submitValidate()
    assert.equal(state.step.value, 1)
  }
  for (const response of [{ code: 200, data: { email: draft.email, status: 0 } }, { code: 201, data: { email: 'other@example.com', status: 0 } }, { code: 201, data: null }]) {
    let posts = 0
    const state = createRegisterState({ api: { post: async () => ++posts === 1 ? { code: 200, data: { valid: true } } : response } })
    Object.assign(state.form, draft)
    await state.submitValidate(); await state.submitCreate(); await state.submitCreate()
    assert.equal(state.step.value, 2)
    assert.equal(state.uncertainWrite.value, true)
    assert.equal(state.completedEmail.value, '')
    assert.equal(posts, 2)
  }
})

test('createActivateState handles 200/400/410/409/network, extra params, token switch cancellation, and unmount dispose', async () => {
  // 1. Missing token or extra params sets invalid immediately without calling API.
  let apiCalls = 0
  const invalidState = createActivateState({
    api: {
      async get() {
        apiCalls += 1
        return { success: true, code: 200, message: 'OK', data: { activated: true }, errors: {} }
      },
    },
  })
  await invalidState.runActivation({ token: '', hasExtraParams: false })
  assert.equal(invalidState.state.value, 'invalid')
  await invalidState.runActivation({ token: 'a'.repeat(64), hasExtraParams: true })
  assert.equal(invalidState.state.value, 'invalid')
  assert.equal(apiCalls, 0)

  // 2. Token changes while first request is still pending: stale response from token A must NOT overwrite token B.
  const firstDeferred = createDeferred()
  const secondDeferred = createDeferred()
  let callIndex = 0
  const switchState = createActivateState({
    api: {
      get() {
        callIndex += 1
        return callIndex === 1 ? firstDeferred.promise : secondDeferred.promise
      },
    },
  })

  const runA = switchState.runActivation({ token: 'a'.repeat(64), hasExtraParams: false })
  const runB = switchState.runActivation({ token: 'b'.repeat(64), hasExtraParams: false })

  secondDeferred.reject(new ApiError('Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.', { status: 410, code: 410, kind: 'http' }))
  await runB
  assert.equal(switchState.state.value, 'expired')

  firstDeferred.resolve({ success: true, code: 200, message: 'Kích hoạt tài khoản thành công.', data: { activated: true }, errors: {} })
  await runA
  assert.equal(switchState.state.value, 'expired')

  // 3. HTTP 400, 409, and network error map cleanly without auto-retry.
  const responses = [
    new ApiError('Token không hợp lệ.', { status: 400, code: 400, kind: 'http' }),
    new ApiError('Liên kết kích hoạt đang được xử lý đồng thời.', { status: 409, code: 409, kind: 'http' }),
    new ApiError('Mất kết nối mạng.', { status: 0, code: 0, kind: 'network' }),
  ]
  let idx = 0
  const errState = createActivateState({
    api: {
      async get() {
        throw responses[idx++]
      },
    },
  })

  await errState.runActivation({ token: 'c'.repeat(64), hasExtraParams: false })
  assert.equal(errState.state.value, 'invalid')
  await errState.runActivation({ token: 'd'.repeat(64), hasExtraParams: false })
  assert.equal(errState.state.value, 'error')
  await errState.runActivation({ token: 'e'.repeat(64), hasExtraParams: false })
  assert.equal(errState.state.value, 'error')
  assert.equal(idx, 3)

  // 4. Leaving route (dispose) before API responds prevents stale state mutation.
  const lateDeferred = createDeferred()
  const unmountState = createActivateState({
    api: { get: () => lateDeferred.promise },
  })
  const pendingRun = unmountState.runActivation({ token: 'f'.repeat(64), hasExtraParams: false })
  assert.equal(unmountState.state.value, 'loading')
  unmountState.dispose()
  lateDeferred.resolve({ success: true, code: 200, message: 'OK', data: { activated: true }, errors: {} })
  await pendingRun
  assert.equal(unmountState.state.value, 'loading')
})
