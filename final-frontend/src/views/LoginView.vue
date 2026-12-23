<script setup>
import { ref } from 'vue'
import { ApiError } from '../services/api.js'
import { formatApiErrorMessage, loginWithCredentials } from '../services/authSession.js'

const props = defineProps({
    notice: {
        type: String,
        default: '',
    },
    errorMessage: {
        type: String,
        default: '',
    },
    sessionLoading: {
        type: Boolean,
        default: false,
    },
})
const emit = defineEmits(['logged-in', 'retry-session', 'navigate'])
const loginInput = ref('')
const passwordInput = ref('')
const submitting = ref(false)
const fieldErrors = ref({ login: '', password: '' })
const formError = ref('')

/* 
 * Clear previous validation and submission errors before a new login attempt.
 */
function clearErrors() {
    fieldErrors.value = { login: '', password: '' }
    formError.value = ''
}

/* 
 * Validate form inputs locally before sending the request.
 * Login is trimmed; password is never trimmed.
 */
function validateForm() {
    const errors = { login: '', password: '' }
    const trimmedLogin = loginInput.value.trim()
    const rawPassword = passwordInput.value

    if (trimmedLogin === '') {
        errors.login = 'Hãy nhập tên đăng nhập.'
    } else if ([...trimmedLogin].length < 4) {
        errors.login = 'Hãy nhập tên đăng nhập tối thiểu 4 ký tự.'
    }

    if (rawPassword === '') {
        errors.password = 'Hãy nhập mật khẩu.'
    } else if ([...rawPassword].length < 6) {
        errors.password = 'Hãy nhập mật khẩu tối thiểu 6 ký tự.'
    }

    fieldErrors.value = errors

    return errors.login === '' && errors.password === ''
}

/* 
 * Map an ApiError returned by login.php to field-level or form-level messages without retrying or triggering a logout loop.
 */
function handleLoginError(error) {
    if (error instanceof ApiError && error.kind === 'http') {
        const serverErrors = error.errors || {}
        fieldErrors.value = {
            login: typeof serverErrors.login === 'string' ? serverErrors.login : '',
            password: typeof serverErrors.password === 'string' ? serverErrors.password : '',
        }

        if (fieldErrors.value.login === '' && fieldErrors.value.password === '') {
            formError.value = formatApiErrorMessage(error)
        }
        return
    }

    formError.value = formatApiErrorMessage(error)
}

/* 
 * Submit the shared Admin/User login form using C01's API client.
 */
async function submitLogin() {
    if (submitting.value || props.sessionLoading) return

    clearErrors()

    if (!validateForm()) return

    submitting.value = true

    try {
        const session = await loginWithCredentials(loginInput.value, passwordInput.value)
        passwordInput.value = ''
        emit('logged-in', session)
    } catch (error) {
        handleLoginError(error)
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <main class="login-page">
        <section class="login-card" aria-labelledby="login-heading">
            <h1 id="login-heading" class="login-title">Đăng nhập hệ thống</h1>
            <p class="login-subtitle">Quản lý mượn và trả thiết bị</p>

            <p v-if="props.notice" class="banner banner-info" role="status">
                {{ props.notice }}
            </p>

            <div v-if="props.errorMessage" class="banner banner-error" role="alert">
                <p>{{ props.errorMessage }}</p>
                <button type="button" :disabled="props.sessionLoading || submitting" @click="emit('retry-session')">
                    Kiểm tra lại phiên
                </button>
            </div>

            <p v-if="formError" class="banner banner-error" role="alert">
                {{ formError }}
            </p>

            <form class="login-form" novalidate @submit.prevent="submitLogin">
                <div class="form-group">
                    <label class="form-label" for="login-field">Người dùng</label>
                    <p v-if="fieldErrors.login" class="field-error" role="alert">
                        {{ fieldErrors.login }}
                    </p>
                    <input
                        id="login-field"
                        v-model="loginInput"
                        type="text"
                        class="form-input"
                        name="login"
                        autocomplete="username"
                        placeholder="Nhập email hoặc tên đăng nhập"
                        :disabled="submitting || props.sessionLoading"
                    />
                </div>

                <div class="form-group">
                    <label class="form-label" for="password-field">Mật khẩu</label>
                    <p v-if="fieldErrors.password" class="field-error" role="alert">
                        {{ fieldErrors.password }}
                    </p>
                    <input
                        id="password-field"
                        v-model="passwordInput"
                        type="password"
                        class="form-input"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Nhập mật khẩu"
                        :disabled="submitting || props.sessionLoading"
                    />
                </div>

                <button type="submit" class="submit-button" :disabled="submitting || props.sessionLoading">
                    {{ submitting ? 'Đang đăng nhập...' : 'Đăng nhập' }}
                </button>
            </form>

            <p class="auth-footer">
                <a href="#/forgot-password" class="auth-link" @click.prevent="emit('navigate', '#/forgot-password')">
                    Quên mật khẩu?
                </a>
                <span class="auth-separator" aria-hidden="true">·</span>
                <a href="#/register" class="auth-link" @click.prevent="emit('navigate', '#/register')">
                    Đăng ký tài khoản
                </a>
            </p>
        </section>
    </main>
</template>

<style scoped>
.login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    background: #f4f6f9;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.login-card {
    width: 100%;
    max-width: 420px;
    padding: 28px 24px;
    background: #ffffff;
    border: 1px solid #d9e1ec;
    border-radius: 10px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
}

.login-title {
    margin: 0 0 6px;
    font-size: 1.5rem;
    color: #1f2937;
    text-align: center;
}

.login-subtitle {
    margin: 0 0 20px;
    font-size: 0.95rem;
    color: #4b5563;
    text-align: center;
}

.banner {
    margin: 0 0 16px;
    padding: 10px 12px;
    border-radius: 6px;
    font-size: 0.9rem;
}

.banner-info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
}

.banner-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.login-form {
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
    color: #1f2937;
}

.field-error {
    margin: 0;
    font-size: 0.875rem;
    color: #b91c1c;
}

.form-input {
    width: 100%;
    box-sizing: border-box;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 0.95rem;
    color: #111827;
}

.form-input:focus {
    outline: 2px solid #2563eb;
    outline-offset: 1px;
    border-color: #2563eb;
}

.submit-button {
    margin-top: 4px;
    padding: 11px 16px;
    border: none;
    border-radius: 6px;
    background: #1d4ed8;
    color: #ffffff;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
}

.submit-button:hover:not(:disabled) {
    background: #1e40af;
}

.submit-button:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.auth-footer {
    margin: 16px 0 0;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    text-align: center;
}

.auth-separator {
    color: #94a3b8;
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