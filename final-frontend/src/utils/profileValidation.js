export const PROFILE_MAX_AVATAR_BYTES = 2 * 1024 * 1024
export const PROFILE_ALLOWED_AVATAR_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif']
export const PROFILE_ALLOWED_AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/gif']

/*
 * Normalize Unicode text fields (name, introduction) matching PHP NFC + whitespace trim + LF newlines.
 */
export function normalizeProfileText(value) {
  return typeof value === 'string'
    ? value.replace(/\r\n?/g, '\n').normalize('NFC').trim()
    : ''
}

/*
 * Count Unicode code points accurately for Vietnamese strings and surrogate-pair characters.
 */
export function unicodeLength(value) {
  return Array.from(typeof value === 'string' ? value : '').length
}

/*
 * Validate No15 self-profile inputs locally before sending POST /app/controller/my_profile.php.
 */
export function validateProfileDraft(draft, avatarFile = null) {
  const errors = {}
  const name = normalizeProfileText(draft?.name)
  const introduction = normalizeProfileText(draft?.introduction)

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
      !PROFILE_ALLOWED_AVATAR_EXTENSIONS.includes(extension)
      || (avatarFile.type && !PROFILE_ALLOWED_AVATAR_TYPES.includes(avatarFile.type))
    ) {
      errors.avatar = 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'
    } else if (typeof avatarFile.size === 'number' && avatarFile.size > PROFILE_MAX_AVATAR_BYTES) {
      errors.avatar = 'Avatar không vượt quá 2MB.'
    }
  }

  return {
    valid: Object.keys(errors).length === 0,
    errors,
    normalized: {
      name,
      introduction,
    },
  }
}

/*
 * Build multipart FormData for POST /app/controller/my_profile.php (never sends email, id, or status).
 */
export function buildProfileFormData(normalized, avatarFile = null) {
  const formData = new FormData()
  formData.set('name', normalized.name)
  formData.set('introduction', normalized.introduction)

  if (avatarFile) {
    formData.set('avatar', avatarFile)
  }

  return formData
}

/*
 * Validate No15 password change inputs locally without trimming any password value.
 */
export function validatePasswordChangeDraft(draft) {
  const errors = {}
  const currentPassword = typeof draft?.current_password === 'string' ? draft.current_password : ''
  const newPassword = typeof draft?.password === 'string' ? draft.password : ''
  const confirmation = typeof draft?.password_confirmation === 'string' ? draft.password_confirmation : ''

  if (currentPassword === '') {
    errors.current_password = 'Hãy nhập mật khẩu hiện tại.'
  } else if (/[\r\n\0]/.test(currentPassword)) {
    errors.current_password = 'Mật khẩu hiện tại không đúng.'
  }

  if (newPassword === '') {
    errors.password = 'Hãy nhập mật khẩu mới.'
  } else {
    const length = unicodeLength(newPassword)
    if (length < 8 || length > 32) {
      errors.password = 'Mật khẩu từ 8 đến 32 ký tự.'
    } else if (/[\r\n\0]/.test(newPassword) || !/\p{L}/u.test(newPassword) || !/[0-9]/.test(newPassword)) {
      errors.password = 'Mật khẩu phải có cả chữ và số.'
    } else if (currentPassword !== '' && newPassword === currentPassword) {
      errors.password = 'Mật khẩu mới phải khác mật khẩu hiện tại.'
    }
  }

  if (confirmation === '') {
    errors.password_confirmation = 'Hãy nhập lại mật khẩu mới.'
  } else if (newPassword !== '' && confirmation !== newPassword) {
    errors.password_confirmation = 'Mật khẩu nhập lại không khớp.'
  }

  return {
    valid: Object.keys(errors).length === 0,
    errors,
    payload: {
      current_password: currentPassword,
      password: newPassword,
      password_confirmation: confirmation,
    },
  }
}
