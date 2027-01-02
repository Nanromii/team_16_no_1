<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import api from '../services/api.js'
import { syncSession } from '../services/authSession.js'
import { buildUserAvatarUrl } from '../utils/navigation.js'
import { createProfileState } from '../composables/profileState.js'
import ImageViewer from '../components/ImageViewer.vue'

const emit = defineEmits(['navigate', 'auth-lost'])

const avatarInput = ref(null)
const avatarLoadFailed = ref(false)

const {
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
  loadProfile,
  selectAvatarFile,
  clearAvatarSelection: resetAvatarState,
  submitProfileUpdate,
  submitPasswordChange,
  dispose,
} = createProfileState({
  api,
  onSessionRefresh: () => syncSession(),
  onAuthLost: () => emit('auth-lost'),
})

const currentAvatarUrl = computed(() => buildUserAvatarUrl('user', { avatar: currentAvatar.value }))
const displayedAvatarUrl = computed(() => avatarPreviewUrl.value || (avatarLoadFailed.value ? '' : currentAvatarUrl.value))

function handleAvatarChange(event) {
  avatarLoadFailed.value = false
  selectAvatarFile(event.target.files?.[0] ?? null)
}

function clearAvatarSelection() {
  resetAvatarState()
  if (avatarInput.value) {
    avatarInput.value.value = ''
  }
}

async function handleReloadProfile() {
  avatarLoadFailed.value = false
  if (avatarInput.value) {
    avatarInput.value.value = ''
  }
  await loadProfile()
}

async function handleProfileSubmit() {
  await submitProfileUpdate()
  if (!avatarFile.value && avatarInput.value) {
    avatarInput.value.value = ''
  }
}

// Clearing reactive state must also release the browser's native FileList on
// 403, unknown outcomes and session-sync failures (not only profile submit).
watch(avatarFile, (file) => {
  if (!file && avatarInput.value) avatarInput.value.value = ''
}, { flush: 'sync' })

onMounted(() => {
  loadProfile()
})

onBeforeUnmount(dispose)
</script>

<template>
  <main class="catalog-page">
    <section class="catalog-panel profile-shell">
      <header class="catalog-heading">
        <div>
          <p class="eyebrow">TÀI KHOẢN NGƯỜI DÙNG</p>
          <h1>Hồ sơ cá nhân <span>› Thông tin &amp; Đổi mật khẩu</span></h1>
        </div>
        <button
          type="button"
          class="ui-button"
          :disabled="savingProfile || changingPassword"
          @click="emit('navigate', '#/user')"
        >
          Quay lại trang chủ
        </button>
      </header>

      <p v-if="loading" class="ui-notice profile-banner" role="status">
        Đang tải thông tin hồ sơ cá nhân...
      </p>

      <div v-else-if="loadError" class="ui-alert profile-banner" role="alert">
        <p class="banner-text">{{ loadError }}</p>
        <button
          v-if="!permissionDenied"
          type="button"
          class="ui-button"
          @click="handleReloadProfile"
        >
          Tải lại hồ sơ
        </button>
      </div>

      <div v-else-if="!permissionDenied" class="profile-grid">
        <!-- Section 1: Account profile information -->
        <section class="profile-card" aria-labelledby="profile-info-heading">
          <h2 id="profile-info-heading" class="card-title">1. Thông tin tài khoản</h2>

          <p v-if="profileNotice" class="banner-success" role="status">{{ profileNotice }}</p>
          <div v-if="profileError" class="ui-alert card-banner" role="alert">
            <p class="banner-text">{{ profileError }}</p>
            <button
              v-if="profileUncertain"
              type="button"
              class="ui-button"
              @click="handleReloadProfile"
            >
              Tải lại hồ sơ
            </button>
          </div>

          <form class="profile-form" novalidate @submit.prevent="handleProfileSubmit">
            <div class="field-group">
              <span class="field-label">Email</span>
              <p class="readonly-value" data-testid="profile-email">{{ profileEmail }}</p>
              <small class="field-hint">Email đăng nhập không thể thay đổi.</small>
            </div>

            <div class="field-group">
              <label class="field-label" for="profile-name">
                Tên hiển thị <span class="required-mark">*</span>
              </label>
              <input
                id="profile-name"
                v-model="profileForm.name"
                type="text"
                name="name"
                autocomplete="name"
                class="field-input"
                :aria-invalid="Boolean(profileFieldErrors.name)"
                :aria-describedby="profileFieldErrors.name ? 'profile-name-error' : undefined"
                :disabled="writeBlocked"
              />
              <p v-if="profileFieldErrors.name" id="profile-name-error" class="field-error" role="alert">
                {{ profileFieldErrors.name }}
              </p>
            </div>

            <div class="field-group">
              <label class="field-label" for="profile-avatar">
                Avatar <small class="field-hint">(tùy chọn — jpg, jpeg, png, gif, tối đa 2MB; bỏ trống để giữ ảnh cũ)</small>
              </label>
              <div class="avatar-row">
                <span class="avatar-preview-frame">
                  <ImageViewer
                    v-if="displayedAvatarUrl"
                    :src="displayedAvatarUrl"
                    :alt="`Ảnh đại diện của ${profileForm.name || profileEmail}`"
                    :title="`Ảnh đại diện: ${profileForm.name || profileEmail}`"
                  >
                    <img
                      :src="displayedAvatarUrl"
                      :alt="`Ảnh đại diện của ${profileForm.name || profileEmail}`"
                      class="avatar-preview-img"
                      width="64"
                      height="64"
                      @error="avatarLoadFailed = true"
                    />
                  </ImageViewer>
                  <svg
                    v-else
                    viewBox="0 0 40 40"
                    width="64"
                    height="64"
                    class="avatar-preview-fallback"
                  >
                    <rect width="40" height="40" fill="#c9ced6" />
                    <circle cx="20" cy="15.5" r="7.5" fill="#ffffff" fill-opacity="0.88" />
                    <path d="M5 40c1.2-9 7.6-13.5 15-13.5S33.8 31 35 40z" fill="#ffffff" fill-opacity="0.88" />
                  </svg>
                </span>

                <div class="avatar-controls">
                  <input
                    id="profile-avatar"
                    ref="avatarInput"
                    type="file"
                    name="avatar"
                    accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
                    :aria-invalid="Boolean(profileFieldErrors.avatar)"
                    :aria-describedby="profileFieldErrors.avatar ? 'profile-avatar-error' : undefined"
                    :disabled="writeBlocked"
                    @change="handleAvatarChange"
                  />
                  <button
                    v-if="avatarFile"
                    type="button"
                    class="ui-button"
                    :disabled="writeBlocked"
                    @click="clearAvatarSelection"
                  >
                    Bỏ chọn ảnh mới
                  </button>
                </div>
              </div>
              <p v-if="profileFieldErrors.avatar" id="profile-avatar-error" class="field-error" role="alert">
                {{ profileFieldErrors.avatar }}
              </p>
            </div>

            <div class="field-group">
              <label class="field-label" for="profile-introduction">
                Tự giới thiệu <small class="field-hint">({{ introCharCount }}/1000 ký tự)</small>
              </label>
              <textarea
                id="profile-introduction"
                v-model="profileForm.introduction"
                name="introduction"
                rows="4"
                class="field-input field-textarea"
                placeholder="Giới thiệu ngắn về chuyên môn, bộ môn phụ trách..."
                :aria-invalid="Boolean(profileFieldErrors.introduction)"
                :aria-describedby="profileFieldErrors.introduction ? 'profile-intro-error' : undefined"
                :disabled="writeBlocked"
              ></textarea>
              <p v-if="profileFieldErrors.introduction" id="profile-intro-error" class="field-error" role="alert">
                {{ profileFieldErrors.introduction }}
              </p>
            </div>

            <div class="form-actions">
              <span v-if="!hasProfileChanges && !savingProfile" class="noop-hint">
                Chưa có thay đổi mới (vẫn có thể bấm Cập nhật để kiểm tra lưu).
              </span>
              <button
                type="submit"
                class="ui-button primary"
                :disabled="writeBlocked"
              >
                {{ savingProfile ? 'Đang cập nhật...' : 'Cập nhật' }}
              </button>
            </div>
          </form>
        </section>

        <!-- Section 2: Change password -->
        <section class="profile-card" aria-labelledby="change-password-heading">
          <h2 id="change-password-heading" class="card-title">2. Đổi mật khẩu</h2>

          <p v-if="passwordNotice" class="banner-success" role="status">{{ passwordNotice }}</p>
          <div v-if="passwordError" class="ui-alert card-banner" role="alert">
            <p class="banner-text">{{ passwordError }}</p>
            <p v-if="passwordUncertain" class="field-hint">
              Tải lại toàn bộ trang hoặc đăng nhập lại để xác minh phiên và mật khẩu; tải lại hồ sơ không xác minh được kết quả đổi mật khẩu.
            </p>
          </div>

          <form class="profile-form" novalidate @submit.prevent="submitPasswordChange">
            <div class="field-group">
              <label class="field-label" for="current-password">
                Mật khẩu hiện tại <span class="required-mark">*</span>
              </label>
              <input
                id="current-password"
                v-model="passwordForm.current_password"
                type="password"
                name="current_password"
                autocomplete="current-password"
                class="field-input"
                :aria-invalid="Boolean(passwordFieldErrors.current_password)"
                :aria-describedby="passwordFieldErrors.current_password ? 'current-password-error' : undefined"
                :disabled="writeBlocked"
              />
              <p v-if="passwordFieldErrors.current_password" id="current-password-error" class="field-error" role="alert">
                {{ passwordFieldErrors.current_password }}
              </p>
            </div>

            <div class="field-group">
              <label class="field-label" for="new-password">
                Mật khẩu mới <span class="required-mark">*</span>
              </label>
              <input
                id="new-password"
                v-model="passwordForm.password"
                type="password"
                name="password"
                autocomplete="new-password"
                placeholder="8–32 ký tự gồm cả chữ và số"
                class="field-input"
                :aria-invalid="Boolean(passwordFieldErrors.password)"
                :aria-describedby="passwordFieldErrors.password ? 'new-password-error' : undefined"
                :disabled="writeBlocked"
              />
              <p v-if="passwordFieldErrors.password" id="new-password-error" class="field-error" role="alert">
                {{ passwordFieldErrors.password }}
              </p>
            </div>

            <div class="field-group">
              <label class="field-label" for="confirm-new-password">
                Nhập lại mật khẩu mới <span class="required-mark">*</span>
              </label>
              <input
                id="confirm-new-password"
                v-model="passwordForm.password_confirmation"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                class="field-input"
                :aria-invalid="Boolean(passwordFieldErrors.password_confirmation)"
                :aria-describedby="passwordFieldErrors.password_confirmation ? 'confirm-password-error' : undefined"
                :disabled="writeBlocked"
              />
              <p v-if="passwordFieldErrors.password_confirmation" id="confirm-password-error" class="field-error" role="alert">
                {{ passwordFieldErrors.password_confirmation }}
              </p>
            </div>

            <div class="form-actions">
              <button
                type="submit"
                class="ui-button primary"
                :disabled="writeBlocked"
              >
                {{ changingPassword ? 'Đang đổi mật khẩu...' : 'Đổi mật khẩu' }}
              </button>
            </div>
          </form>
        </section>
      </div>
    </section>
  </main>
</template>

<style scoped>
.profile-shell {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.profile-banner {
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
  align-items: start;
}

.profile-card {
  padding: 20px;
  border: 1px solid #d6e2ef;
  border-radius: 10px;
  background: #fbfdff;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.card-title {
  margin: 0;
  font-size: 1.1rem;
  color: #164e83;
}

.card-banner {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.banner-text {
  margin: 0;
}

.banner-success {
  margin: 0;
  padding: 12px 14px;
  border-radius: 8px;
  border: 1px solid #a7f3d0;
  background: #e8f7f1;
  color: #10745a;
  font-weight: 500;
}

.profile-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.field-label {
  font-size: 0.94rem;
  font-weight: 600;
  color: #17324d;
}

.required-mark {
  color: #b91c1c;
}

.field-hint {
  color: #52667b;
  font-size: 0.84rem;
  font-weight: 400;
}

.readonly-value {
  margin: 0;
  padding: 10px 12px;
  border: 1px solid #d6e2ef;
  border-radius: 7px;
  background: #eef4fa;
  color: #17324d;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.field-input {
  width: 100%;
  min-height: 42px;
  padding: 9px 12px;
  border: 1px solid #b9cde1;
  border-radius: 7px;
  background: #ffffff;
  color: #17324d;
}

.field-textarea {
  min-height: 112px;
  resize: vertical;
}

.field-error {
  margin: 0;
  color: #b91c1c;
  font-size: 0.88rem;
}

.avatar-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
}

.avatar-preview-frame {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  overflow: hidden;
  border: 1px solid #cbd5e1;
  background: #c9ced6;
  flex-shrink: 0;
  display: inline-flex;
}

.avatar-preview-img,
.avatar-preview-fallback {
  width: 64px;
  height: 64px;
  object-fit: cover;
  display: block;
}

.avatar-controls {
  flex: 1;
  min-width: 200px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.form-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 12px;
  padding-top: 4px;
}

.noop-hint {
  margin-right: auto;
  font-size: 0.82rem;
  color: #62758c;
}

@media (max-width: 820px) {
  .profile-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
