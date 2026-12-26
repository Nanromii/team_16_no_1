import { computed, reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'
import {
  buildRegistrationFormData,
  maskPasswordForConfirmation,
  unicodeLength,
  validateRegistrationDraft,
} from '../utils/registerValidation.js'

/*
 * Manage the three-step No13 registration flow with single-flight guards,
 * draft/File preservation on Back, password clearing on completion/unmount, and zero write auto-retries.
 */
export function createRegisterState({
  api,
  isSessionLoading = () => false,
  createPreviewUrl = (file) => (typeof URL !== 'undefined' && URL.createObjectURL ? URL.createObjectURL(file) : ''),
  revokePreviewUrl = (url) => {
    if (url && typeof URL !== 'undefined' && URL.revokeObjectURL) {
      URL.revokeObjectURL(url)
    }
  },
}) {
  const step = ref(1)
  const submitting = ref(false)
  const uncertainWrite = ref(false)
  const requestError = ref('')
  const completedEmail = ref('')
  const completedMessage = ref('')
  const errors = reactive({})

  const form = reactive({
    email: '',
    password: '',
    password_confirmation: '',
    name: '',
    introduction: '',
  })
  const avatarFile = ref(null)
  const avatarPreviewUrl = ref('')
  let requestRevision = 0
  let disposed = false

  const introCharCount = computed(() => unicodeLength(form.introduction))
  const maskedPassword = computed(() => maskPasswordForConfirmation(form.password))

  function clearFieldErrors() {
    for (const key of Object.keys(errors)) {
      delete errors[key]
    }
  }

  function selectAvatarFile(file) {
    if (submitting.value) return
    if (avatarPreviewUrl.value) {
      revokePreviewUrl(avatarPreviewUrl.value)
    }
    avatarFile.value = file ?? null
    avatarPreviewUrl.value = file ? createPreviewUrl(file) : ''
    delete errors.avatar
  }

  function clearAvatarSelection() {
    if (submitting.value) return
    if (avatarPreviewUrl.value) {
      revokePreviewUrl(avatarPreviewUrl.value)
    }
    avatarFile.value = null
    avatarPreviewUrl.value = ''
    delete errors.avatar
  }

  /*
   * Map server HTTP errors cleanly without retrying write requests.
   * Returns to Step 1 automatically when server validation rejects field values (HTTP 422).
   */
  function applyServerError(error) {
    if (error instanceof ApiError && error.kind === 'http') {
      requestError.value = error.message
      if (error.status === 422) {
        clearFieldErrors()
        for (const [field, message] of Object.entries(error.errors || {})) {
          if (typeof message === 'string') {
            errors[field] = message
          }
        }
        if (Object.keys(errors).length > 0) {
          step.value = 1
        }
      }
      return
    }

    requestError.value = formatApiErrorMessage(error)
  }

  /*
   * Step 1 -> Step 2: run local checks, then call read-only POST register.php (step=validate).
   */
  async function submitValidate() {
    if (disposed || submitting.value || uncertainWrite.value || isSessionLoading() || step.value !== 1) return

    requestError.value = ''
    clearFieldErrors()

    const localCheck = validateRegistrationDraft(form, avatarFile.value)
    if (!localCheck.valid) {
      Object.assign(errors, localCheck.errors)
      return
    }

    const revision = ++requestRevision
    submitting.value = true

    try {
      const body = buildRegistrationFormData('validate', localCheck.normalized, avatarFile.value)
      const response = await api.post('register.php', body)

      if (disposed || revision !== requestRevision) return
      if (response?.code !== 200 || response?.data?.valid !== true) {
        throw new ApiError('Phản hồi kiểm tra đăng ký không đúng hợp đồng.', { kind: 'response', status: response?.code || 200 })
      }

      form.email = localCheck.normalized.email
      form.name = localCheck.normalized.name
      form.introduction = localCheck.normalized.introduction
      step.value = 2
    } catch (error) {
      if (!disposed && revision === requestRevision) {
        applyServerError(error)
      }
    } finally {
      if (!disposed && revision === requestRevision) {
        submitting.value = false
      }
    }
  }

  /*
   * Step 2 -> Step 1: return to edit mode keeping all entered inputs and selected File object in memory.
   */
  function backToEdit() {
    if (disposed || submitting.value || uncertainWrite.value) return
    requestError.value = ''
    step.value = 1
  }

  /*
   * Step 2 -> Step 3: submit final creation request (step=create), then clear passwords from memory on success.
   */
  async function submitCreate() {
    if (disposed || submitting.value || uncertainWrite.value || isSessionLoading() || step.value !== 2) return

    requestError.value = ''
    const revision = ++requestRevision
    submitting.value = true

    try {
      const body = buildRegistrationFormData('create', {
        email: form.email,
        password: form.password,
        password_confirmation: form.password_confirmation,
        name: form.name,
        introduction: form.introduction,
      }, avatarFile.value)

      const response = await api.post('register.php', body)

      if (disposed || revision !== requestRevision) return

      if (response?.code !== 201 || response?.data?.email !== form.email || response?.data?.status !== 0) {
        throw new ApiError('Phản hồi đăng ký không đúng hợp đồng.', { kind: 'response', status: response?.code || 200 })
      }
      completedEmail.value = response.data.email
      completedMessage.value = response?.message
        || `Đăng ký thành công. Email kích hoạt đã được gửi tới ${completedEmail.value}. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ.`

      // Clear sensitive password values from memory immediately after successful submission.
      form.password = ''
      form.password_confirmation = ''
      step.value = 3
    } catch (error) {
      if (!disposed && revision === requestRevision) {
        applyServerError(error)
        if (!(error instanceof ApiError) || error.kind !== 'http' || error.status >= 500) {
          uncertainWrite.value = true
          form.password = ''
          form.password_confirmation = ''
          if (avatarPreviewUrl.value) revokePreviewUrl(avatarPreviewUrl.value)
          avatarPreviewUrl.value = ''
          avatarFile.value = null
          requestError.value = 'Chưa xác định được kết quả đăng ký. Không gửi lại ngay; hãy kiểm tra email kích hoạt hoặc liên hệ quản trị viên.'
        }
      }
    } finally {
      if (!disposed && revision === requestRevision) {
        submitting.value = false
      }
    }
  }

  /*
   * Cancel in-flight callbacks, wipe passwords from memory, and release object URLs on unmount.
   */
  function dispose() {
    disposed = true
    ++requestRevision
    submitting.value = false
    form.password = ''
    form.password_confirmation = ''
    if (avatarPreviewUrl.value) {
      revokePreviewUrl(avatarPreviewUrl.value)
      avatarPreviewUrl.value = ''
    }
  }

  return {
    step,
    submitting,
    uncertainWrite,
    requestError,
    completedEmail,
    completedMessage,
    errors,
    form,
    avatarFile,
    avatarPreviewUrl,
    introCharCount,
    maskedPassword,
    selectAvatarFile,
    clearAvatarSelection,
    submitValidate,
    backToEdit,
    submitCreate,
    dispose,
  }
}
