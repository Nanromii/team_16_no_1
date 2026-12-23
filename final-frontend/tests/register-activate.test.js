import test from 'node:test'
import assert from 'node:assert/strict'
import {
  buildRegistrationFormData,
  maskPasswordForConfirmation,
  validateRegistrationDraft,
} from '../src/utils/registerValidation.js'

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
    email: 'invalid-email',
    password: 'OnlyLetters',
    password_confirmation: 'Different1',
    name: 'a'.repeat(51),
    introduction: 'b'.repeat(1001),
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

test('validateRegistrationDraft rejects avatar larger than 2 MiB and preserves untrimmed password spaces', () => {
  const bigAvatar = validateRegistrationDraft({
    email: 'teacher@example.com',
    password: ' Pass1234 ',
    password_confirmation: ' Pass1234 ',
    name: '  Nguyễn Văn A  ',
    introduction: '  Bộ môn Toán  ',
  }, {
    name: 'photo.png',
    type: 'image/png',
    size: 2 * 1024 * 1024 + 1,
  })
  assert.equal(bigAvatar.valid, false)
  assert.equal(bigAvatar.errors.avatar, 'Avatar không vượt quá 2MB.')
  assert.equal(bigAvatar.normalized.password, ' Pass1234 ')
  assert.equal(bigAvatar.normalized.name, 'Nguyễn Văn A')
  assert.equal(bigAvatar.normalized.introduction, 'Bộ môn Toán')
})

test('maskPasswordForConfirmation hides plaintext and buildRegistrationFormData preserves fields and optional file', () => {
  const masked = maskPasswordForConfirmation('Secret1234')
  assert.equal(masked.includes('Secret'), false)
  assert.match(masked, /^•{8,16}$/)

  const check = validateRegistrationDraft({
    email: 'teacher@example.com',
    password: 'Secret1234',
    password_confirmation: 'Secret1234',
    name: 'Nguyễn Thị B',
    introduction: 'Giáo viên Vật lý',
  })
  assert.equal(check.valid, true)

  const formData = buildRegistrationFormData('validate', check.normalized, null)
  assert.equal(formData.get('step'), 'validate')
  assert.equal(formData.get('email'), 'teacher@example.com')
  assert.equal(formData.get('password'), 'Secret1234')
  assert.equal(formData.get('avatar'), null)
})
