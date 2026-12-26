export const REGISTER_MAX_AVATAR_BYTES = 2 * 1024 * 1024
export const REGISTER_ALLOWED_AVATAR_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif']
export const REGISTER_ALLOWED_AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/gif']

/*
 * Normalize Unicode text fields (email, name, introduction) without touching passwords.
 * Normalizes CRLF/CR line endings to LF so character counts match backend FormData handling.
 */
export function normalizeUnicodeText(value) {
  return typeof value === 'string'
    ? value.replace(/\r\n?/g, '\n').normalize('NFC').trim()
    : ''
}

/*
 * Check email format parity with PHP FILTER_VALIDATE_EMAIL (no consecutive/edge dots or invalid domain labels).
 */
function isValidEmailFormat(email) {
  if (/[\r\n\0\s]/.test(email)) return false
  const separator = email.lastIndexOf('@')
  if (separator < 1) return false
  const local = email.slice(0, separator)
  const domain = email.slice(separator + 1)
  if (!domain || local.length > 64 || domain.length > 253) return false
  // FILTER_VALIDATE_EMAIL does not accept arbitrary Unicode/comments in the
  // local part. Support its ASCII dot-atom and quoted local forms, including @
  // inside a quoted local part, instead of validating only the domain.
  const dotAtom = /^[a-zA-Z0-9!#$%&'*+\-/=?^_`{|}~]+(?:\.[a-zA-Z0-9!#$%&'*+\-/=?^_`{|}~]+)*$/
  const quotedLocal = /^"(?:[\x21\x23-\x5B\x5D-\x7E]|\\[\x21-\x7E])*"$/
  if (!dotAtom.test(local) && !quotedLocal.test(local)) return false
  if (domain.startsWith('[') && domain.endsWith(']')) {
    const address = domain.slice(1, -1)
    if (address.startsWith('IPv6:')) {
      try { return new URL(`http://[${address.slice(5)}]/`).hostname.startsWith('[') } catch { return false }
    }
    return /^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/.test(address)
      && address.split('.').every((octet) => Number(octet) <= 255)
  }
  if (domain.startsWith('.') || domain.endsWith('.') || domain.includes('..')) return false
  const labels = domain.split('.')
  if (labels.length < 2) return false
  return labels.every((label) => /^[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?$/.test(label))
    && !/^[0-9]+$/.test(labels[labels.length - 1])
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
  } else if (!isValidEmailFormat(email)) {
    errors.email = 'Email không đúng định dạng.'
  }

  if (password === '') {
    errors.password = 'Hãy nhập mật khẩu.'
  } else {
    const pwLen = unicodeLength(password)
    if (pwLen < 8 || pwLen > 32) {
      errors.password = 'Mật khẩu từ 8 đến 32 ký tự.'
    } else if (/[\r\n\0]/.test(password) || !/\p{L}/u.test(password) || !/[0-9]/.test(password)) {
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
  } else if (/[\r\n\0]/.test(name)) {
    errors.name = 'Tên hiển thị chứa ký tự không hợp lệ.'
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
