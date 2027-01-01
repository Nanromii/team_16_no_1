import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'
import {
  buildProfileFormData,
  unicodeLength,
  validatePasswordChangeDraft,
  validateProfileDraft,
} from '../utils/profileValidation.js'

/*
 * Check whether an error indicates an uncertain write outcome (network failure, malformed response, or HTTP 5xx).
 */
function isUncertainWriteError(error) {
  if (!(error instanceof ApiError)) {
    return true
  }
  return error.kind !== 'http' || error.status >= 500
}

/*
 * Validate the public profile response projection returned by my_profile.php.
 */
function isValidProfileProjection(data) {
  return Boolean(
    data
    && typeof data === 'object'
    && typeof data.email === 'string'
    && typeof data.name === 'string'
    && typeof data.avatar === 'string'
    && typeof data.introduction === 'string',
  )
}

/*
 * Manage No15 user self-profile loading, updating, and password changing with strict single-flight guards,
 * uncertainty reconciliation (never auto-replaying writes), late-response cancellation, and memory cleanup.
 */
export function createProfileState({
  api,
  onSessionRefresh = async () => null,
  onAuthLost = async () => {},
  createPreviewUrl = (file) => (typeof URL !== 'undefined' && URL.createObjectURL ? URL.createObjectURL(file) : ''),
  revokePreviewUrl = (url) => {
    if (url && typeof URL !== 'undefined' && URL.revokeObjectURL) {
      URL.revokeObjectURL(url)
    }
  },
}) {
  const loading = ref(false)
  const loadError = ref('')
  const permissionDenied = ref(false)

  const profileEmail = ref('')
  const currentAvatar = ref('')
  const profileForm = reactive({
    name: '',
    introduction: '',
  })
  const savedSnapshot = reactive({
    name: '',
    introduction: '',
    avatar: '',
  })
  const avatarFile = ref(null)
  const avatarPreviewUrl = ref('')

  const savingProfile = ref(false)
  const profileError = ref('')
  const profileNotice = ref('')
  const profileUncertain = ref(false)
  const profileFieldErrors = reactive({})

  const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
  })
  const changingPassword = ref(false)
  const passwordError = ref('')
  const passwordNotice = ref('')
  const passwordUncertain = ref(false)
  const passwordFieldErrors = reactive({})
  const sessionSyncBlocked = ref(false)

  // The two forms share one PHP session and CSRF token. Keep the entire write +
  // session refresh lifecycle exclusive, including failures needing reconciliation.
  const writeBlocked = computed(() => (
    loading.value || savingProfile.value || changingPassword.value
    || profileUncertain.value || passwordUncertain.value || sessionSyncBlocked.value
  ))

  let loadRevision = 0
  let profileWriteRevision = 0
  let passwordWriteRevision = 0
  let disposed = false

  const introCharCount = computed(() => unicodeLength(profileForm.introduction))
  const hasProfileChanges = computed(() => (
    profileForm.name !== savedSnapshot.name
    || profileForm.introduction !== savedSnapshot.introduction
    || avatarFile.value !== null
  ))

  function clearErrorsObject(target) {
    for (const key of Object.keys(target)) {
      delete target[key]
    }
  }

  function clearPasswordInputs() {
    passwordForm.current_password = ''
    passwordForm.password = ''
    passwordForm.password_confirmation = ''
  }

  function clearAvatarSelection() {
    if (avatarPreviewUrl.value) {
      revokePreviewUrl(avatarPreviewUrl.value)
      avatarPreviewUrl.value = ''
    }
    avatarFile.value = null
    delete profileFieldErrors.avatar
  }

  function selectAvatarFile(file) {
    if (disposed || writeBlocked.value || permissionDenied.value) return
    clearAvatarSelection()
    if (file) {
      avatarFile.value = file
      avatarPreviewUrl.value = createPreviewUrl(file)
    }
    profileNotice.value = ''
    profileError.value = ''
  }

  /*
   * Clear sensitive draft data immediately when authorization is lost (HTTP 403).
   */
  async function handleAuthRevoked(error) {
    permissionDenied.value = true
    ++loadRevision
    ++profileWriteRevision
    ++passwordWriteRevision
    loading.value = false
    savingProfile.value = false
    changingPassword.value = false
    clearPasswordInputs()
    clearAvatarSelection()
    clearErrorsObject(profileFieldErrors)
    clearErrorsObject(passwordFieldErrors)
    profileNotice.value = ''
    passwordNotice.value = ''
    loadError.value = error?.errors?.csrf
      ? 'Phiên CSRF đã hết hạn. Đang đồng bộ lại phiên đăng nhập.'
      : 'Phiên đăng nhập không còn hiệu lực. Vui lòng đăng nhập lại.'
    try {
      await onAuthLost()
    } catch {
      // Shell refresh surfaces any transport failure cleanly.
    }
  }

  async function refreshSessionAfterWrite(revision, currentRevision, messageTarget, message) {
    try {
      const session = await onSessionRefresh()
      if (disposed || permissionDenied.value || revision !== currentRevision()) return
      if (session?.authenticated !== true || session?.role !== 'user') {
        sessionSyncBlocked.value = true
        await handleAuthRevoked()
      }
    } catch {
      if (!disposed && !permissionDenied.value && revision === currentRevision()) {
        sessionSyncBlocked.value = true
        clearPasswordInputs()
        clearAvatarSelection()
        messageTarget.value = message
      }
    }
  }

  /*
   * Load the authenticated user's profile from GET /app/controller/my_profile.php.
   * A profile read cannot reconcile a password write or recover a rotated CSRF token.
   */
  async function loadProfile() {
    if (disposed || permissionDenied.value || savingProfile.value || changingPassword.value) return

    const revision = ++loadRevision
    loading.value = true
    loadError.value = ''

    try {
      const response = await api.get('my_profile.php')
      if (disposed || permissionDenied.value || revision !== loadRevision) return

      if (!isValidProfileProjection(response?.data)) {
        throw new ApiError('Máy chủ trả về dữ liệu hồ sơ không hợp lệ.', {
          status: response?.code ?? 200,
          code: response?.code ?? 200,
          kind: 'response',
        })
      }

      const data = response.data
      profileEmail.value = data.email
      currentAvatar.value = data.avatar
      profileForm.name = data.name
      profileForm.introduction = data.introduction
      savedSnapshot.name = data.name
      savedSnapshot.introduction = data.introduction
      savedSnapshot.avatar = data.avatar
      profileUncertain.value = false
      clearAvatarSelection()
    } catch (error) {
      if (disposed || revision !== loadRevision) return
      if (error instanceof ApiError && error.status === 403) {
        await handleAuthRevoked(error)
        return
      }
      loadError.value = formatApiErrorMessage(error)
    } finally {
      if (!disposed && revision === loadRevision) {
        loading.value = false
      }
    }
  }

  /*
   * Validate and submit profile changes via multipart POST /app/controller/my_profile.php.
   */
  async function submitProfileUpdate() {
    if (disposed || permissionDenied.value || writeBlocked.value) {
      return
    }

    profileError.value = ''
    profileNotice.value = ''
    clearErrorsObject(profileFieldErrors)

    const checked = validateProfileDraft(profileForm, avatarFile.value)
    if (!checked.valid) {
      Object.assign(profileFieldErrors, checked.errors)
      return
    }

    const revision = ++profileWriteRevision
    savingProfile.value = true

    try {
      const body = buildProfileFormData(checked.normalized, avatarFile.value)
      const response = await api.post('my_profile.php', body)

      if (disposed || permissionDenied.value || revision !== profileWriteRevision) return

      if (!isValidProfileProjection(response?.data)) {
        throw new ApiError('Máy chủ trả về dữ liệu hồ sơ không hợp lệ.', {
          status: response?.code ?? 200,
          code: response?.code ?? 200,
          kind: 'response',
        })
      }

      const updated = response.data
      profileEmail.value = updated.email
      currentAvatar.value = updated.avatar
      profileForm.name = updated.name
      profileForm.introduction = updated.introduction
      savedSnapshot.name = updated.name
      savedSnapshot.introduction = updated.introduction
      savedSnapshot.avatar = updated.avatar
      clearAvatarSelection()
      profileNotice.value = response?.message || 'Đã cập nhật hồ sơ.'

      await refreshSessionAfterWrite(
        revision,
        () => profileWriteRevision,
        profileError,
        'Đã lưu hồ sơ nhưng chưa đồng bộ lại phiên. Vui lòng tải lại trang trước khi thao tác tiếp.',
      )
    } catch (error) {
      if (disposed || revision !== profileWriteRevision) return

      if (error instanceof ApiError && error.status === 403) {
        await handleAuthRevoked(error)
        return
      }

      if (error instanceof ApiError && error.kind === 'http' && error.status === 422) {
        profileError.value = error.message
        for (const [field, message] of Object.entries(error.errors || {})) {
          if (typeof message === 'string') {
            profileFieldErrors[field] = message
          }
        }
        return
      }

      if (isUncertainWriteError(error)) {
        profileUncertain.value = true
        clearAvatarSelection()
        profileError.value = 'Không thể xác nhận kết quả cập nhật hồ sơ (mất kết nối hoặc lỗi máy chủ). Vui lòng bấm "Tải lại hồ sơ" để đối soát trước khi gửi lại.'
        return
      }

      profileError.value = formatApiErrorMessage(error)
    } finally {
      if (!disposed && revision === profileWriteRevision) {
        savingProfile.value = false
      }
    }
  }

  /*
   * Validate and submit a password change via JSON POST /app/controller/change_password.php.
   * Wipes password inputs immediately on success and refreshes the rotated CSRF token from session.php.
   */
  async function submitPasswordChange() {
    if (disposed || permissionDenied.value || writeBlocked.value) {
      return
    }

    passwordError.value = ''
    passwordNotice.value = ''
    clearErrorsObject(passwordFieldErrors)

    const checked = validatePasswordChangeDraft(passwordForm)
    if (!checked.valid) {
      Object.assign(passwordFieldErrors, checked.errors)
      return
    }

    const revision = ++passwordWriteRevision
    changingPassword.value = true

    try {
      const response = await api.post('change_password.php', checked.payload)

      if (disposed || permissionDenied.value || revision !== passwordWriteRevision) return

      if (response?.data !== null) {
        throw new ApiError('Máy chủ trả về dữ liệu đổi mật khẩu không hợp lệ.', {
          status: response?.code ?? 200,
          kind: 'response',
        })
      }

      clearPasswordInputs()
      passwordNotice.value = response?.message || 'Đã đổi mật khẩu.'

      await refreshSessionAfterWrite(
        revision,
        () => passwordWriteRevision,
        passwordError,
        'Đã đổi mật khẩu nhưng chưa đồng bộ lại mã phiên mới. Vui lòng tải lại trang trước khi thao tác tiếp.',
      )
    } catch (error) {
      if (disposed || revision !== passwordWriteRevision) return

      if (error instanceof ApiError && error.status === 403) {
        await handleAuthRevoked(error)
        return
      }

      if (error instanceof ApiError && error.kind === 'http' && error.status === 422) {
        passwordError.value = error.message
        for (const [field, message] of Object.entries(error.errors || {})) {
          if (typeof message === 'string') {
            passwordFieldErrors[field] = message
          }
        }
        return
      }

      if (isUncertainWriteError(error)) {
        passwordUncertain.value = true
        clearPasswordInputs()
        clearAvatarSelection()
        passwordError.value = 'Không thể xác nhận kết quả đổi mật khẩu (mất kết nối hoặc lỗi máy chủ). Vui lòng tải lại trang hoặc kiểm tra đăng nhập trước khi thử lại.'
        return
      }

      passwordError.value = formatApiErrorMessage(error)
    } finally {
      if (!disposed && revision === passwordWriteRevision) {
        changingPassword.value = false
      }
    }
  }

  /*
   * Cancel in-flight callbacks, wipe all passwords and file references, and revoke preview object URLs.
   */
  function dispose() {
    disposed = true
    ++loadRevision
    ++profileWriteRevision
    ++passwordWriteRevision
    loading.value = false
    savingProfile.value = false
    changingPassword.value = false
    clearPasswordInputs()
    clearAvatarSelection()
  }

  return {
    loading,
    loadError,
    permissionDenied,
    profileEmail,
    currentAvatar,
    profileForm,
    avatarFile,
    avatarPreviewUrl,
    introCharCount,
    hasProfileChanges,
    savingProfile,
    profileError,
    profileNotice,
    profileUncertain,
    profileFieldErrors,
    passwordForm,
    changingPassword,
    passwordError,
    passwordNotice,
    passwordUncertain,
    passwordFieldErrors,
    writeBlocked,
    sessionSyncBlocked,
    loadProfile,
    selectAvatarFile,
    clearAvatarSelection,
    submitProfileUpdate,
    submitPasswordChange,
    dispose,
  }
}
