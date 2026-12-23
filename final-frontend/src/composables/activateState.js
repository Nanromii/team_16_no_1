import { ref } from 'vue'
import { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'

/*
 * Manage No14 email activation request lifecycle with stale-response cancellation
 * on token change or route unmount and zero automatic retries.
 */
export function createActivateState({ api }) {
  const state = ref('loading')
  const message = ref('')
  let activationSeq = 0
  let disposed = false

  /*
   * Execute GET /app/controller/activate.php?token=... once for the supplied token descriptor.
   */
  async function runActivation({ token = '', hasExtraParams = false }) {
    if (disposed) return

    const seq = ++activationSeq
    const rawToken = typeof token === 'string' ? token.trim() : ''

    if (hasExtraParams || rawToken === '') {
      state.value = 'invalid'
      message.value = 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.'
      return
    }

    state.value = 'loading'
    message.value = ''

    try {
      const response = await api.get('activate.php', { token: rawToken })
      if (disposed || seq !== activationSeq) return
      state.value = 'success'
      message.value = response?.message || 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.'
    } catch (error) {
      if (disposed || seq !== activationSeq) return

      if (error instanceof ApiError && error.kind === 'http') {
        if (error.status === 410) {
          state.value = 'expired'
          message.value = error.message || 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.'
          return
        }
        if (error.status === 400 || error.status === 422) {
          state.value = 'invalid'
          message.value = error.message || 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.'
          return
        }
      }

      state.value = 'error'
      message.value = formatApiErrorMessage(error)
    }
  }

  /*
   * Invalidate any in-flight activation response when the view unmounts.
   */
  function dispose() {
    disposed = true
    ++activationSeq
  }

  return {
    state,
    message,
    runActivation,
    dispose,
  }
}
