export const REGISTER_MAX_AVATAR_BYTES = 2 * 1024 * 1024
export const REGISTER_ALLOWED_AVATAR_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif']
export const REGISTER_ALLOWED_AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/gif']

/*
 * Normalize Unicode text fields (email, name, introduction) without touching passwords.
 */
export function normalizeUnicodeText(value) {
  return typeof value === 'string' ? value.normalize('NFC').trim() : ''
}

/*
 * Count Unicode code points accurately for Vietnamese strings.
 */
export function unicodeLength(value) {
  return Array.from(typeof value === 'string' ? value : '').length
}

/*
 * Return a masked placeholder for confirmation display without revealing plaintext passwords.
 */
export function maskPasswordForConfirmation(password) {
  const length = Math.min(Math.max(unicodeLength(password), 8), 16)
  return '•'.repeat(length)
}

/*
 * Validate all No13 registration inputs locally before sending step=validate.
 * Passwords are never trimmed.
 */
export function validateRegistrationDraft(draft, avatarFile = null) {
  const errors = {}
  const email = normalizeUnicodeText(draft.email)
  const password = typeof draft.password === 'string' ? draft.password : ''
  const passwordConfirmation = typeof draft.password_confirmation === 'string' ? draft.password_confirmation : ''
  const name = normalizeUnicodeText(draft.name)
  const introduction = normalizeUnicodeText(draft.introduction)

  if (email === '') {
    errors.email = 'Hãy nhập email.'
  } else if (unicodeLength(email) > 100) {
    errors.email = 'Không nhập quá 100 ký tự.'
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    errors.email = 'Email không đúng định dạng.'
  }

  if (password === '') {
    errors.password = 'Hãy nhập mật khẩu.'
  } else {
    const pwLen = unicodeLength(password)
    if (pwLen < 8 || pwLen > 32) {
      errors.password = 'Mật khẩu từ 8 đến 32 ký tự.'
    } else if (!/\p{L}/u.test(password) || !/[0-9]/.test(password)) {
      errors.password = 'Mật khẩu phải có cả chữ và số.'
    }
  }

  if (passwordConfirmation === '') {
    errors.password_confirmation = 'Hãy nhập lại mật khẩu.'
  } else if (password !== '' && passwordConfirmation !== password) {
    errors.password_confirmation = 'Mật khẩu nhập lại không khớp.'
  }

  if (name === '') {
    errors.name = 'Hãy nhập tên hiển thị.'
  } else if (unicodeLength(name) > 50) {
    errors.name = 'Không nhập quá 50 ký tự.'
  }

  if (unicodeLength(introduction) > 1000) {
    errors.introduction = 'Không nhập quá 1000 ký tự.'
  }

  if (avatarFile) {
    const extension = typeof avatarFile.name === 'string'
      ? avatarFile.name.split('.').pop()?.toLowerCase() ?? ''
      : ''
    if (
      !REGISTER_ALLOWED_AVATAR_EXTENSIONS.includes(extension)
      || (avatarFile.type && !REGISTER_ALLOWED_AVATAR_TYPES.includes(avatarFile.type))
    ) {
      errors.avatar = 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'
    } else if (typeof avatarFile.size === 'number' && avatarFile.size > REGISTER_MAX_AVATAR_BYTES) {
      errors.avatar = 'Avatar không vượt quá 2MB.'
    }
  }

  return {
    valid: Object.keys(errors).length === 0,
    errors,
    normalized: {
      email,
      password,
      password_confirmation: passwordConfirmation,
      name,
      introduction,
    },
  }
}

/*
 * Build multipart FormData for POST /app/controller/register.php without setting Content-Type manually.
 */
export function buildRegistrationFormData(stepName, normalized, avatarFile = null) {
  const formData = new FormData()
  formData.set('step', stepName)
  formData.set('email', normalized.email)
  formData.set('password', normalized.password)
  formData.set('password_confirmation', normalized.password_confirmation)
  formData.set('name', normalized.name)
  formData.set('introduction', normalized.introduction)

  if (avatarFile) {
    formData.set('avatar', avatarFile)
  }

  return formData
}
