<script setup>
import { onBeforeUnmount, ref } from 'vue'
import api from '../services/api.js'
import { createRegisterState } from '../composables/registerState.js'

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

const avatarInput = ref(null)

const {
  step,
  submitting,
  uncertainWrite,
  requestError,
  completedMessage,
  errors,
  form,
  avatarFile,
  avatarPreviewUrl,
  introCharCount,
  maskedPassword,
  selectAvatarFile,
  clearAvatarSelection: resetAvatarState,
  submitValidate,
  backToEdit,
  submitCreate,
  dispose,
} = createRegisterState({
  api,
  isSessionLoading: () => props.sessionLoading,
})

/*
 * Handle optional avatar selection and update local object URL preview safely.
 */
function handleAvatarChange(event) {
  selectAvatarFile(event.target.files?.[0] ?? null)
}

/*
 * Clear the optionally chosen avatar file and reset the native file input.
 */
function clearAvatarSelection() {
  resetAvatarState()
  if (avatarInput.value) {
    avatarInput.value.value = ''
  }
}

onBeforeUnmount(dispose)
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
                    :disabled="submitting || uncertainWrite || props.sessionLoading"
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
                    placeholder="8–32 ký tự gồm cả chữ và số"
                    :aria-invalid="Boolean(errors.password)"
                    :disabled="submitting || uncertainWrite || props.sessionLoading"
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
                    placeholder="Nhập lại mật khẩu"
                    :aria-invalid="Boolean(errors.password_confirmation)"
                    :disabled="submitting || uncertainWrite || props.sessionLoading"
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
                    placeholder="Họ và tên hiển thị"
                    :aria-invalid="Boolean(errors.name)"
                    :disabled="submitting || uncertainWrite || props.sessionLoading"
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
                      :disabled="submitting || uncertainWrite || props.sessionLoading"
                      @change="handleAvatarChange"
                    />
                    <button
                      v-if="avatarFile"
                      type="button"
                      class="secondary clear-file-btn"
                      :disabled="submitting || uncertainWrite"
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
                    placeholder="Giới thiệu ngắn về chuyên môn, bộ môn phụ trách..."
                    :aria-invalid="Boolean(errors.introduction)"
                    :disabled="submitting || uncertainWrite || props.sessionLoading"
                  ></textarea>
                  <p v-if="errors.introduction" class="error" role="alert">{{ errors.introduction }}</p>
                </div>
              </div>

              <div class="actions">
                <button
                  type="button"
                  class="secondary"
                  :disabled="submitting || uncertainWrite"
                  @click="emit('navigate', '#/login')"
                >
                  Quay lại đăng nhập
                </button>
                <button type="submit" :disabled="submitting || uncertainWrite || props.sessionLoading">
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
              <button type="button" class="secondary" :disabled="submitting || uncertainWrite" @click="backToEdit">
                Sửa lại
              </button>
              <button type="button" :disabled="submitting || uncertainWrite || props.sessionLoading" @click="submitCreate">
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
