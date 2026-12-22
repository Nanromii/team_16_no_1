<script setup>
import { ref } from 'vue'
import api, { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'

const props = defineProps({
  errorMessage: {
    type: String,
    default: '',
  },
  sessionLoading: {
    type: Boolean,
    default: false,
  },
})
const emit = defineEmits(['navigate', 'retry-session'])

const emailInput = ref('')
const submitting = ref(false)
const fieldError = ref('')
const formError = ref('')
const successMessage = ref('')

/*
 * Reset validation and response banners before a new request.
 */
function clearMessages() {
  fieldError.value = ''
  formError.value = ''
  successMessage.value = ''
}

/*
 * Validate email locally before sending POST /app/controller/forgot_password.php.
 */
function validateEmail() {
  const trimmed = emailInput.value.trim()

  if (trimmed === '') {
    fieldError.value = 'Hãy nhập email.'
    return false
  }

  if (trimmed.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
    fieldError.value = 'Email không đúng định dạng.'
    return false
  }

  return true
}

/*
 * Map API errors without automatically retrying write requests.
 */
function handleRequestError(error) {
  if (error instanceof ApiError && error.kind === 'http') {
    const serverEmailError = error.errors?.email
    if (typeof serverEmailError === 'string' && serverEmailError !== '') {
      fieldError.value = serverEmailError
      return
    }
    formError.value = formatApiErrorMessage(error)
    return
  }

  formError.value = formatApiErrorMessage(error)
}

/*
 * Submit the password-reset request flag without sending email directly.
 */
async function submitRequest() {
  if (submitting.value || props.sessionLoading) return

  clearMessages()
  if (!validateEmail()) return

  submitting.value = true

  try {
    const response = await api.post('forgot_password.php', {
      email: emailInput.value.trim(),
    })
    successMessage.value = response.message
  } catch (error) {
    handleRequestError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="auth-page">
    <section class="auth-card" aria-labelledby="forgot-heading">
      <h1 id="forgot-heading" class="auth-title">Quên mật khẩu</h1>
      <p class="auth-subtitle">
        Nhập email tài khoản để gửi yêu cầu cấp lại mật khẩu tới quản trị viên
      </p>

      <div v-if="props.errorMessage" class="banner banner-error" role="alert">
        <p>{{ props.errorMessage }}</p>
        <button type="button" class="ui-button" :disabled="props.sessionLoading || submitting" @click="emit('retry-session')">
          Kiểm tra lại phiên
        </button>
      </div>

      <p v-if="successMessage" class="banner banner-success" role="status">
        {{ successMessage }}
      </p>

      <p v-if="formError" class="banner banner-error" role="alert">
        {{ formError }}
      </p>

      <form class="auth-form" novalidate @submit.prevent="submitRequest">
        <div class="form-group">
          <label class="form-label" for="forgot-email-field">Email</label>
          <p v-if="fieldError" class="field-error" role="alert">
            {{ fieldError }}
          </p>
          <input
            id="forgot-email-field"
            v-model="emailInput"
            type="email"
            class="form-input"
            name="email"
            autocomplete="email"
            maxlength="100"
            placeholder="Nhập email đã đăng ký"
            :disabled="submitting || props.sessionLoading"
          />
        </div>

        <button type="submit" class="ui-button primary submit-full" :disabled="submitting || props.sessionLoading">
          {{ submitting ? 'Đang gửi yêu cầu...' : 'Gửi yêu cầu' }}
        </button>
      </form>

      <p class="auth-footer">
        <a href="#/login" class="auth-link" @click.prevent="emit('navigate', '#/login')">
          Đăng nhập
        </a>
      </p>
    </section>
  </main>
</template>

<style scoped>
.auth-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
  background: #f4f6f9;
}

.auth-card {
  width: 100%;
  max-width: 420px;
  padding: 28px 24px;
  background: #ffffff;
  border: 1px solid #d6e2ef;
  border-radius: 14px;
  box-shadow: 0 4px 20px #17324d08;
}

.auth-title {
  margin: 0 0 6px;
  font-size: 1.5rem;
  color: #164e83;
  text-align: center;
}

.auth-subtitle {
  margin: 0 0 20px;
  font-size: 0.94rem;
  color: #52667b;
  text-align: center;
  line-height: 1.5;
}

.banner {
  margin: 0 0 16px;
  padding: 12px 14px;
  border-radius: 8px;
  font-size: 0.9rem;
  line-height: 1.5;
}

.banner-success {
  background: #edf6ff;
  border: 1px solid #bfdbfe;
  color: #164e83;
}

.banner-error {
  background: #fff1ef;
  border: 1px solid #f5c2c0;
  color: #942020;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-label {
  font-size: 0.95rem;
  font-weight: 600;
  color: #17324d;
}

.field-error {
  margin: 0;
  font-size: 0.875rem;
  color: #942020;
}

.form-input {
  width: 100%;
  min-height: 42px;
  padding: 9px 12px;
  border: 1px solid #b9cde1;
  border-radius: 7px;
  font-size: 0.95rem;
  color: #17324d;
}

.submit-full {
  width: 100%;
  min-height: 44px;
}

.auth-footer {
  margin: 16px 0 0;
  text-align: center;
}

.auth-link {
  color: #1a609f;
  font-size: 0.92rem;
  font-weight: 600;
  text-decoration: none;
}

.auth-link:hover {
  text-decoration: underline;
}
</style>
