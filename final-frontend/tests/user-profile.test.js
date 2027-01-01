import test from 'node:test'
import assert from 'node:assert/strict'
import { ApiError } from '../src/services/api.js'
import {
  buildProfileFormData,
  validatePasswordChangeDraft,
  validateProfileDraft,
} from '../src/utils/profileValidation.js'
import { createProfileState } from '../src/composables/profileState.js'

function createDeferred() {
  let resolve
  let reject
  const promise = new Promise((res, rej) => {
    resolve = res
    reject = rej
  })
  return { promise, resolve, reject }
}

test('validateProfileDraft enforces No15 boundaries, Unicode normalization, and optional avatar rules', () => {
  const empty = validateProfileDraft({ name: '  \u00A0\u3000  ', introduction: '' })
  assert.equal(empty.valid, false)
  assert.equal(empty.errors.name, 'Hãy nhập tên hiển thị.')

  const maxValid = validateProfileDraft({
    name: `  ${'Á'.repeat(50)}  `,
    introduction: `${'Đ'.repeat(998)}\r\nX`,
  }, {
    name: 'avatar.png',
    type: 'image/png',
    size: 2 * 1024 * 1024,
  })
  assert.equal(maxValid.valid, true)
  assert.equal(maxValid.normalized.name, 'Á'.repeat(50))
  assert.equal(maxValid.normalized.introduction, `${'Đ'.repeat(998)}\nX`)

  const decomposed = validateProfileDraft({ name: 'A\u0301'.repeat(50), introduction: 'e\u0301' })
  assert.equal(decomposed.valid, true)
  assert.equal(decomposed.normalized.name, 'Á'.repeat(50))
  assert.equal(decomposed.normalized.introduction, 'é')

  const overLimits = validateProfileDraft({
    name: 'Á'.repeat(51),
    introduction: 'Đ'.repeat(1001),
  }, {
    name: 'big.png',
    type: 'image/png',
    size: 2 * 1024 * 1024 + 1,
  })
  assert.equal(overLimits.valid, false)
  assert.equal(overLimits.errors.name, 'Không nhập quá 50 ký tự.')
  assert.equal(overLimits.errors.introduction, 'Không nhập quá 1000 ký tự.')
  assert.equal(overLimits.errors.avatar, 'Avatar không vượt quá 2MB.')

  const badType = validateProfileDraft({
    name: 'Giáo\nViên',
    introduction: '',
  }, {
    name: 'doc.pdf',
    type: 'application/pdf',
    size: 120,
  })
  assert.equal(badType.valid, false)
  assert.equal(badType.errors.name, 'Tên hiển thị chứa ký tự không hợp lệ.')
  assert.equal(badType.errors.avatar, 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.')

  const formData = buildProfileFormData(maxValid.normalized, null)
  assert.equal(formData.get('name'), 'Á'.repeat(50))
  assert.equal(formData.get('avatar'), null)
  assert.equal(formData.get('email'), null)
  assert.equal(formData.get('id'), null)
})

test('validatePasswordChangeDraft enforces No15 rules, preserves spaces, and accepts 32-char Unicode >72 bytes', () => {
  const empty = validatePasswordChangeDraft({ current_password: '', password: '', password_confirmation: '' })
  assert.equal(empty.valid, false)
  assert.equal(empty.errors.current_password, 'Hãy nhập mật khẩu hiện tại.')
  assert.equal(empty.errors.password, 'Hãy nhập mật khẩu mới.')
  assert.equal(empty.errors.password_confirmation, 'Hãy nhập lại mật khẩu mới.')

  const shortAndSame = validatePasswordChangeDraft({
    current_password: 'OldPass1',
    password: 'OldPass1',
    password_confirmation: 'Mismatch1',
  })
  assert.equal(shortAndSame.valid, false)
  assert.equal(shortAndSame.errors.password, 'Mật khẩu mới phải khác mật khẩu hiện tại.')
  assert.equal(shortAndSame.errors.password_confirmation, 'Mật khẩu nhập lại không khớp.')

  assert.equal(validatePasswordChangeDraft({
    current_password: 'OldPass1',
    password: 'Pass123',
    password_confirmation: 'Pass123',
  }).errors.password, 'Mật khẩu từ 8 đến 32 ký tự.')

  assert.equal(validatePasswordChangeDraft({
    current_password: 'OldPass1',
    password: `${'a'.repeat(32)}1`,
    password_confirmation: `${'a'.repeat(32)}1`,
  }).errors.password, 'Mật khẩu từ 8 đến 32 ký tự.')

  assert.equal(validatePasswordChangeDraft({
    current_password: 'OldPass1',
    password: 'OnlyLetters',
    password_confirmation: 'OnlyLetters',
  }).errors.password, 'Mật khẩu phải có cả chữ và số.')

  // 32 Vietnamese Unicode code points (> 72 UTF-8 bytes) plus leading/trailing spaces must pass untrimmed.
  const unicode32 = `${'ệ'.repeat(30)} 1`
  assert.equal(Buffer.byteLength(unicode32, 'utf8') > 72, true)
  const validUnicode = validatePasswordChangeDraft({
    current_password: ' OldPass1 ',
    password: unicode32,
    password_confirmation: unicode32,
  })
  assert.equal(validUnicode.valid, true)
  assert.equal(validUnicode.payload.current_password, ' OldPass1 ')
  assert.equal(validUnicode.payload.password, unicode32)
})

test('createProfileState loads, updates profile, changes password, clears secrets, and refreshes session/Header', async () => {
  let sessionRefreshCount = 0
  const postCalls = []
  const revokedUrls = []
  const sampleFile = new File(['png'], 'new-avatar.png', { type: 'image/png' })

  const api = {
    async get(endpoint) {
      assert.equal(endpoint, 'my_profile.php')
      return {
        success: true,
        code: 200,
        message: 'Đã tải hồ sơ cá nhân.',
        data: {
          email: 'user01@example.invalid',
          name: 'Giáo viên mẫu 01',
          avatar: 'seed-user-01.png',
          introduction: 'Giới thiệu ban đầu',
        },
        errors: {},
      }
    },
    async post(endpoint, body) {
      postCalls.push({ endpoint, body })
      if (endpoint === 'my_profile.php') {
        return {
          success: true,
          code: 200,
          message: 'Đã cập nhật hồ sơ.',
          data: {
            email: 'user01@example.invalid',
            name: 'Giáo viên mới',
            avatar: '0123456789abcdef0123456789abcdef.png',
            introduction: 'Đã cập nhật',
          },
          errors: {},
        }
      }
      return {
        success: true,
        code: 200,
        message: 'Đã đổi mật khẩu.',
        data: null,
        errors: {},
      }
    },
  }

  const state = createProfileState({
    api,
    onSessionRefresh: async () => {
      sessionRefreshCount += 1
      return { authenticated: true, role: 'user' }
    },
    createPreviewUrl: () => 'blob:profile-avatar',
    revokePreviewUrl: (url) => { revokedUrls.push(url) },
  })

  await state.loadProfile()
  assert.equal(state.profileEmail.value, 'user01@example.invalid')
  assert.equal(state.profileForm.name, 'Giáo viên mẫu 01')

  state.profileForm.name = '  Giáo viên mới  '
  state.profileForm.introduction = '  Đã cập nhật  '
  state.selectAvatarFile(sampleFile)
  await state.submitProfileUpdate()

  assert.equal(state.profileNotice.value, 'Đã cập nhật hồ sơ.')
  assert.equal(state.currentAvatar.value, '0123456789abcdef0123456789abcdef.png')
  assert.equal(state.avatarFile.value, null)
  assert.equal(sessionRefreshCount, 1)
  assert.deepEqual(revokedUrls, ['blob:profile-avatar'])

  state.passwordForm.current_password = 'OldPass123'
  state.passwordForm.password = 'NewPass123'
  state.passwordForm.password_confirmation = 'NewPass123'
  await state.submitPasswordChange()

  assert.equal(state.passwordNotice.value, 'Đã đổi mật khẩu.')
  assert.equal(state.passwordForm.current_password, '')
  assert.equal(state.passwordForm.password, '')
  assert.equal(state.passwordForm.password_confirmation, '')
  assert.equal(sessionRefreshCount, 2)
  assert.equal(postCalls.length, 2)
})

test('createProfileState blocks double submit, locks unknown write errors without retry, and clears drafts on 403/dispose', async () => {
  const pendingProfilePost = createDeferred()
  let profilePostCalls = 0
  let authLostCalls = 0

  const api = {
    async get() {
      return {
        success: true,
        code: 200,
        message: 'OK',
        data: { email: 'u@example.com', name: 'Tên cũ', avatar: '', introduction: '' },
        errors: {},
      }
    },
    post(endpoint) {
      if (endpoint === 'my_profile.php') {
        profilePostCalls += 1
        return pendingProfilePost.promise
      }
      return Promise.reject(new ApiError('Phiên đăng nhập không còn hợp lệ.', { status: 403, code: 403, kind: 'http' }))
    },
  }

  const state = createProfileState({
    api,
    onAuthLost: async () => { authLostCalls += 1 },
    createPreviewUrl: () => 'blob:temp',
    revokePreviewUrl: () => {},
  })

  await state.loadProfile()
  state.selectAvatarFile(new File(['x'], 'a.png', { type: 'image/png' }))

  // Double submit sends strictly one POST request.
  const click1 = state.submitProfileUpdate()
  const click2 = state.submitProfileUpdate()
  assert.equal(profilePostCalls, 1)

  pendingProfilePost.reject(new ApiError('Mất kết nối mạng.', { status: 0, code: 0, kind: 'network' }))
  await Promise.all([click1, click2])

  // Network/500 failure enters uncertain lock, wipes file draft, and blocks blind replay.
  assert.equal(state.profileUncertain.value, true)
  assert.equal(state.avatarFile.value, null)
  await state.submitProfileUpdate()
  assert.equal(profilePostCalls, 1)

  // Explicitly reconcile the profile before allowing any further write.
  await state.loadProfile()
  assert.equal(state.profileUncertain.value, false)

  // HTTP 403 on password change wipes all passwords immediately and triggers auth-lost handler.
  state.passwordForm.current_password = 'OldPass123'
  state.passwordForm.password = 'NewPass123'
  state.passwordForm.password_confirmation = 'NewPass123'
  await state.submitPasswordChange()

  assert.equal(state.permissionDenied.value, true)
  assert.equal(state.passwordForm.current_password, '')
  assert.equal(state.passwordForm.password, '')
  assert.equal(state.passwordForm.password_confirmation, '')
  assert.equal(authLostCalls, 1)
})

test('createProfileState ignores late GET response after dispose and wipes sensitive drafts', async () => {
  const slowGet = createDeferred()
  const revoked = []
  const state = createProfileState({
    api: { get: () => slowGet.promise },
    createPreviewUrl: () => 'blob:late-avatar',
    revokePreviewUrl: (url) => { revoked.push(url) },
  })

  state.passwordForm.current_password = 'Secret123'
  state.selectAvatarFile(new File(['x'], 'a.png', { type: 'image/png' }))
  const pendingLoad = state.loadProfile()

  state.dispose()
  assert.equal(state.passwordForm.current_password, '')
  assert.equal(state.avatarFile.value, null)
  assert.deepEqual(revoked, ['blob:late-avatar'])

  slowGet.resolve({
    success: true,
    code: 200,
    message: 'OK',
    data: { email: 'late@example.com', name: 'Late', avatar: '', introduction: '' },
    errors: {},
  })
  await pendingLoad

  assert.equal(state.profileEmail.value, '')
})

const profileData = { email: 'u@example.com', name: 'Saved', avatar: '', introduction: '' }
function fillPasswords(state) {
  Object.assign(state.passwordForm, {
    current_password: 'OldPass123', password: 'NewPass123', password_confirmation: 'NewPass123',
  })
}

test('both forms and profile reload stay single-flight through POST and session refresh', async () => {
  for (const first of ['profile', 'password']) {
    const post = createDeferred()
    const refresh = createDeferred()
    const calls = []
    let gets = 0
    const state = createProfileState({
      api: {
        get: async () => { gets += 1; return { data: profileData } },
        post: (endpoint) => { calls.push(endpoint); return post.promise },
      },
      onSessionRefresh: () => refresh.promise,
    })
    await state.loadProfile()
    fillPasswords(state)
    const submit = first === 'profile' ? state.submitProfileUpdate : state.submitPasswordChange
    const pending = submit()
    await state.submitProfileUpdate()
    await state.submitPasswordChange()
    await state.loadProfile()
    assert.equal(calls.length, 1)
    assert.equal(gets, 1)
    post.resolve({ data: first === 'profile' ? profileData : null })
    await Promise.resolve()
    await Promise.resolve()
    assert.equal(state.writeBlocked.value, true)
    await state.submitProfileUpdate()
    await state.submitPasswordChange()
    await state.loadProfile()
    assert.equal(calls.length, 1)
    assert.equal(gets, 1)
    refresh.resolve({ authenticated: true, role: 'user' })
    await pending
    assert.equal(state.writeBlocked.value, false)
  }
})

test('a pending profile GET blocks writes and late responses cannot overwrite a saved profile', async () => {
  const get = createDeferred()
  let posts = 0
  const state = createProfileState({ api: {
    get: () => get.promise,
    post: async () => { posts += 1; return { data: { ...profileData, name: 'Updated' } } },
  }, onSessionRefresh: async () => ({ authenticated: true, role: 'user' }) })
  state.profileForm.name = 'Draft'
  fillPasswords(state)
  const loading = state.loadProfile()
  await state.submitProfileUpdate()
  await state.submitPasswordChange()
  assert.equal(posts, 0)
  get.resolve({ data: profileData })
  await loading
  state.profileForm.name = 'Updated'
  await state.submitProfileUpdate()
  assert.equal(state.profileForm.name, 'Updated')
})

test('uncertain password outcomes and malformed success cannot be unlocked by a profile GET', async () => {
  for (const malformed of [false, true]) {
    let posts = 0
    let refreshes = 0
    const state = createProfileState({
      api: {
        get: async () => ({ data: profileData }),
        post: async () => {
          posts += 1
          if (malformed) return { data: { unexpected: true } }
          throw new ApiError('Lost reply', { kind: 'network' })
        },
      },
      onSessionRefresh: async () => { refreshes += 1; return { authenticated: true, role: 'user' } },
      createPreviewUrl: () => 'blob:unknown-draft',
      revokePreviewUrl: () => {},
    })
    await state.loadProfile()
    state.selectAvatarFile(new File(['x'], 'draft.png', { type: 'image/png' }))
    fillPasswords(state)
    await state.submitPasswordChange()
    assert.equal(state.passwordUncertain.value, true)
    assert.equal(state.passwordForm.password, '')
    assert.equal(state.avatarFile.value, null)
    assert.equal(state.avatarPreviewUrl.value, '')
    await state.loadProfile()
    assert.equal(state.passwordUncertain.value, true)
    fillPasswords(state)
    await state.submitPasswordChange()
    await state.submitProfileUpdate()
    assert.equal(posts, 1)
    assert.equal(refreshes, 0)
  }
})

test('failed or unauthenticated post-write session sync blocks both forms and clears private drafts', async () => {
  for (const failure of ['network', 'guest', 'admin', 'malformed']) {
    let posts = 0
    let authLost = 0
    const revoked = []
    const state = createProfileState({
      api: {
        get: async () => ({ data: profileData }),
        post: async () => { posts += 1; return { data: null } },
      },
      onSessionRefresh: async () => {
        if (failure === 'network') throw new Error('offline')
        if (failure === 'malformed') return undefined
        return { authenticated: failure !== 'guest', role: failure === 'admin' ? 'admin' : null }
      },
      onAuthLost: async () => { authLost += 1 },
      createPreviewUrl: () => 'blob:private',
      revokePreviewUrl: url => revoked.push(url),
    })
    await state.loadProfile()
    state.selectAvatarFile(new File(['x'], 'a.png', { type: 'image/png' }))
    fillPasswords(state)
    await state.submitPasswordChange()
    assert.equal(state.sessionSyncBlocked.value, true)
    assert.equal(state.avatarFile.value, null)
    assert.equal(state.passwordForm.password, '')
    assert.deepEqual(revoked, ['blob:private'])
    assert.equal(authLost, failure === 'network' ? 0 : 1)
    await state.loadProfile()
    fillPasswords(state)
    await state.submitProfileUpdate()
    await state.submitPasswordChange()
    assert.equal(posts, 1)
  }
})

test('late POST and session-sync callbacks after dispose cannot restore state or secrets', async () => {
  for (const phase of ['post', 'refresh']) {
    const pending = createDeferred()
    let refreshes = 0
    const state = createProfileState({
      api: {
        get: async () => ({ data: profileData }),
        post: () => phase === 'post' ? pending.promise : Promise.resolve({ data: { ...profileData, name: 'Updated' } }),
      },
      onSessionRefresh: () => { refreshes += 1; return pending.promise },
    })
    await state.loadProfile()
    fillPasswords(state)
    const write = state.submitProfileUpdate()
    await Promise.resolve()
    await Promise.resolve()
    state.dispose()
    const before = state.profileForm.name
    pending.resolve(phase === 'post' ? { data: { ...profileData, name: 'Late' } } : { authenticated: false, role: null })
    await write
    assert.equal(state.profileForm.name, before)
    assert.equal(state.passwordForm.password, '')
    assert.equal(state.permissionDenied.value, false)
    assert.equal(refreshes, phase === 'post' ? 0 : 1)
  }
})
