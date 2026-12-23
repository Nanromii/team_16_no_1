<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import api, { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'
import {
  buildRegistrationFormData,
  maskPasswordForConfirmation,
  unicodeLength,
  validateRegistrationDraft,
} from '../utils/registerValidation.js'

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

const step = ref(1)
const submitting = ref(false)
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
const avatarInput = ref(null)
let requestRevision = 0

const introCharCount = computed(() => unicodeLength(form.introduction))
const maskedPassword = computed(() => maskPasswordForConfirmation(form.password))

/*
 * Clear previous field-level validation messages.
 */
function clearFieldErrors() {
  for (const key of Object.keys(errors)) {
    delete errors[key]
  }
}

/*
 * Handle optional avatar selection and update local object URL preview safely.
 */
function handleAvatarChange(event) {
  if (submitting.value) return
  const selected = event.target.files?.[0] ?? null
  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value)
  }
  avatarFile.value = selected
  avatarPreviewUrl.value = selected ? URL.createObjectURL(selected) : ''
  delete errors.avatar
}

/*
 * Clear the optionally chosen avatar file and reset the native file input.
 */
function clearAvatarSelection() {
  if (submitting.value) return
  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value)
  }
  avatarFile.value = null
  avatarPreviewUrl.value = ''
  if (avatarInput.value) {
    avatarInput.value.value = ''
  }
  delete errors.avatar
}

/*
 * Map server HTTP errors cleanly without retrying write requests.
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
  if (submitting.value || props.sessionLoading || step.value !== 1) return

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
    await api.post('register.php', body)

    if (revision !== requestRevision) return

    form.email = localCheck.normalized.email
    form.name = localCheck.normalized.name
    form.introduction = localCheck.normalized.introduction
    step.value = 2
  } catch (error) {
    if (revision === requestRevision) {
      applyServerError(error)
    }
  } finally {
    if (revision === requestRevision) {
      submitting.value = false
    }
  }
}

/*
 * Step 2 -> Step 1: return to edit mode keeping all entered inputs and selected File object in memory.
 */
function backToEdit() {
  if (submitting.value) return
  requestError.value = ''
  step.value = 1
}

/*
 * Step 2 -> Step 3: submit final creation request (step=create), then clear passwords from memory on success.
 */
async function submitCreate() {
  if (submitting.value || props.sessionLoading || step.value !== 2) return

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

    if (revision !== requestRevision) return

    completedEmail.value = response?.data?.email || form.email
    completedMessage.value = response?.message
      || `Đăng ký thành công. Email kích hoạt đã được gửi tới ${completedEmail.value}. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ.`

    // Clear sensitive password values from memory immediately after successful submission.
    form.password = ''
    form.password_confirmation = ''
    step.value = 3
  } catch (error) {
    if (revision === requestRevision) {
      applyServerError(error)
    }
  } finally {
    if (revision === requestRevision) {
      submitting.value = false
    }
  }
}

/*
 * Release memory and object URLs when leaving the registration view.
 */
function cleanupDraft() {
  ++requestRevision
  form.password = ''
  form.password_confirmation = ''
  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value)
    avatarPreviewUrl.value = ''
  }
}

onBeforeUnmount(cleanupDraft)
</script>

<template>
  <main class="registration">
    <div class="page">
      <nav aria-label="Đường dẫn">
        <a href="#/login" @click.prevent="emit('navigate', '#/login')">Đăng nhập</a>
        <span>/</span>
        <span>Đăng ký tài khoản</span>
      </nav>

      <h1>Đăng ký tài khoản người dùng</h1>

      <section class="panel">
        <ol aria-label="Các bước đăng ký">
          <li :aria-current="step === 1 ? 'step' : undefined">
            <span>1</span>Nhập thông tin
          </li>
          <li :aria-current="step === 2 ? 'step' : undefined">
            <span>2</span>Xác nhận thông tin
          </li>
          <li :aria-current="step === 3 ? 'step' : undefined">
            <span>3</span>Hoàn tất
          </li>
        </ol>

        <div class="content">
          <div v-if="props.errorMessage" role="alert" class="top-banner">
            <p>{{ props.errorMessage }}</p>
            <button
              type="button"
              class="secondary"
              :disabled="props.sessionLoading || submitting"
              @click="emit('retry-session')"
            >
              Kiểm tra lại phiên
            </button>
          </div>

          <p v-if="requestError" role="alert" class="top-banner">{{ requestError }}</p>

          <!-- Step 1: Input form (kept mounted with v-show so Back preserves File selection cleanly). -->
          <section v-show="step === 1" aria-labelledby="register-step1-heading">
            <h2 id="register-step1-heading">1. Nhập thông tin tài khoản</h2>

            <form novalidate @submit.prevent="submitValidate">
              <div class="register-grid">
                <div class="field-full">
                  <label for="register-email">Email <span>*</span></label>
                  <input
                    id="register-email"
                    v-model="form.email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    maxlength="100"
                    placeholder="Ví dụ: giaovien@truong.edu.vn"
                    :aria-invalid="Boolean(errors.email)"
                    :disabled="submitting || props.sessionLoading"
                  />
                  <p v-if="errors.email" class="error" role="alert">{{ errors.email }}</p>
                </div>

                <div>
                  <label for="register-password">Mật khẩu <span>*</span></label>
                  <input
                    id="register-password"
                    v-model="form.password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    maxlength="32"
                    placeholder="8–32 ký tự gồm cả chữ và số"
                    :aria-invalid="Boolean(errors.password)"
                    :disabled="submitting || props.sessionLoading"
                  />
                  <p v-if="errors.password" class="error" role="alert">{{ errors.password }}</p>
                </div>

                <div>
                  <label for="register-password-confirm">Nhập lại mật khẩu <span>*</span></label>
                  <input
                    id="register-password-confirm"
                    v-model="form.password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    maxlength="32"
                    placeholder="Nhập lại mật khẩu"
                    :aria-invalid="Boolean(errors.password_confirmation)"
                    :disabled="submitting || props.sessionLoading"
                  />
                  <p v-if="errors.password_confirmation" class="error" role="alert">
                    {{ errors.password_confirmation }}
                  </p>
                </div>

                <div class="field-full">
                  <label for="register-name">Tên hiển thị <span>*</span></label>
                  <input
                    id="register-name"
                    v-model="form.name"
                    type="text"
                    name="name"
                    autocomplete="name"
                    maxlength="50"
                    placeholder="Họ và tên hiển thị"
                    :aria-invalid="Boolean(errors.name)"
                    :disabled="submitting || props.sessionLoading"
                  />
                  <p v-if="errors.name" class="error" role="alert">{{ errors.name }}</p>
                </div>

                <div class="field-full">
                  <label for="register-avatar">Avatar <small>(tùy chọn — jpg, jpeg, png, gif, tối đa 2MB)</small></label>
                  <div class="avatar-picker">
                    <input
                      id="register-avatar"
                      ref="avatarInput"
                      type="file"
                      name="avatar"
                      accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
                      :aria-invalid="Boolean(errors.avatar)"
                      :disabled="submitting || props.sessionLoading"
                      @change="handleAvatarChange"
                    />
                    <button
                      v-if="avatarFile"
                      type="button"
                      class="secondary clear-file-btn"
                      :disabled="submitting"
                      @click="clearAvatarSelection"
                    >
                      Bỏ chọn ảnh
                    </button>
                  </div>
                  <p v-if="errors.avatar" class="error" role="alert">{{ errors.avatar }}</p>
                  <div v-if="avatarPreviewUrl" class="avatar-preview-box">
                    <img :src="avatarPreviewUrl" alt="Xem trước ảnh đại diện" class="avatar-preview" />
                    <small>{{ avatarFile?.name }}</small>
                  </div>
                </div>

                <div class="field-full">
                  <label for="register-intro">
                    Tự giới thiệu <small>(tùy chọn — {{ introCharCount }}/1000 ký tự)</small>
                  </label>
                  <textarea
                    id="register-intro"
                    v-model="form.introduction"
                    name="introduction"
                    rows="4"
                    maxlength="1000"
                    placeholder="Giới thiệu ngắn về chuyên môn, bộ môn phụ trách..."
                    :aria-invalid="Boolean(errors.introduction)"
                    :disabled="submitting || props.sessionLoading"
                  ></textarea>
                  <p v-if="errors.introduction" class="error" role="alert">{{ errors.introduction }}</p>
                </div>
              </div>

              <div class="actions">
                <button
                  type="button"
                  class="secondary"
                  :disabled="submitting"
                  @click="emit('navigate', '#/login')"
                >
                  Quay lại đăng nhập
                </button>
                <button type="submit" :disabled="submitting || props.sessionLoading">
                  {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
                </button>
              </div>
            </form>
          </section>

          <!-- Step 2: Read-only confirmation with masked passwords and Back button keeping draft/File. -->
          <section v-if="step === 2" aria-labelledby="register-step2-heading">
            <h2 id="register-step2-heading">2. Xác nhận thông tin đăng ký</h2>

            <dl>
              <dt>Email</dt>
              <dd>{{ form.email }}</dd>

              <dt>Mật khẩu</dt>
              <dd>{{ maskedPassword }}</dd>

              <dt>Nhập lại mật khẩu</dt>
              <dd>{{ maskedPassword }}</dd>

              <dt>Tên hiển thị</dt>
              <dd>{{ form.name }}</dd>

              <dt>Avatar</dt>
              <dd>
                <div v-if="avatarPreviewUrl" class="avatar-preview-box">
                  <img :src="avatarPreviewUrl" alt="Xem trước ảnh đại diện đã chọn" class="avatar-preview" />
                  <span>{{ avatarFile?.name }}</span>
                </div>
                <span v-else class="muted-text">Chưa chọn ảnh</span>
              </dd>

              <dt>Tự giới thiệu</dt>
              <dd>{{ form.introduction || 'Không có' }}</dd>
            </dl>

            <div class="actions">
              <button type="button" class="secondary" :disabled="submitting" @click="backToEdit">
                Sửa lại
              </button>
              <button type="button" :disabled="submitting || props.sessionLoading" @click="submitCreate">
                {{ submitting ? 'Đang đăng ký & gửi email...' : 'Đăng ký' }}
              </button>
            </div>
          </section>

          <!-- Step 3: Completion message and link to login. -->
          <section v-if="step === 3" aria-labelledby="register-step3-heading">
            <h2 id="register-step3-heading">3. Hoàn tất đăng ký</h2>
            <p class="success" role="status">{{ completedMessage }}</p>
            <div class="actions">
              <button type="button" @click="emit('navigate', '#/login')">
                Đến trang đăng nhập
              </button>
            </div>
          </section>
        </div>
      </section>
    </div>
  </main>
</template>

<style scoped src="../assets/device-type-form.css"></style>
<style scoped>
.top-banner {
  margin: 0 0 1.25rem;
}

.register-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.15rem;
}

.field-full {
  grid-column: 1 / -1;
}

.avatar-picker {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}

.avatar-picker input[type='file'] {
  flex: 1;
  min-width: 200px;
}

.clear-file-btn {
  padding: 0.5rem 0.9rem;
}

.avatar-preview-box {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-top: 0.6rem;
}

.avatar-preview {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  border: 1px solid #d8e3ef;
  object-fit: cover;
  background: #edf4fb;
}

.muted-text {
  color: #52667b;
  font-weight: 400;
}

@media (max-width: 40rem) {
  .register-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
