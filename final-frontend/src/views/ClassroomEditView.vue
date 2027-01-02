<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession } from '../services/authSession.js'
import AppDialog from '../components/AppDialog.vue'
import ClassroomAvatar from '../components/ClassroomAvatar.vue'
import ImageViewer from '../components/ImageViewer.vue'

const props = defineProps({
  classroomId: {
    type: Number,
    default: null,
  },
  invalidRouteMessage: {
    type: String,
    default: '',
  },
})

const buildings = ['A5', 'T3', 'T4', 'T5']
const maxAvatarBytes = 2 * 1024 * 1024
const allowedAvatarTypes = ['image/jpeg', 'image/png', 'image/gif']
const allowedAvatarExtensions = ['jpg', 'jpeg', 'png', 'gif']

const step = ref(1)
const loading = ref(false)
const submitting = ref(false)
const uncertainWrite = ref(false)
const permissionDenied = ref(false)
const notFound = ref(false)
const loadError = ref('')
const requestError = ref('')
const successOpen = ref(false)
const errors = reactive({})

const loadedClassroom = ref(null)
const updatedClassroom = ref(null)
const currentAvatar = ref('')
const form = reactive({
  name: '',
  building: '',
  description: '',
})
const avatar = ref(null)
const avatarPreview = ref('')
const avatarInput = ref(null)

let requestRevision = 0
let active = true

const busy = computed(() => loading.value || submitting.value)
const invalidRoute = computed(() => props.classroomId === null)
const blockedMessage = computed(() => {
  if (permissionDenied.value) return loadError.value || requestError.value
  if (invalidRoute.value) return props.invalidRouteMessage || 'ID phòng học không hợp lệ.'
  if (notFound.value) return loadError.value || requestError.value || 'Không tìm thấy phòng học.'
  return ''
})

function normalizeUnicode(value) {
  return value.normalize('NFC').trim()
}

function unicodeLength(value) {
  return Array.from(value).length
}

function clearErrors() {
  for (const key of Object.keys(errors)) delete errors[key]
}

function clearNewAvatar() {
  avatar.value = null
  if (avatarInput.value) avatarInput.value.value = ''
  if (avatarPreview.value) {
    URL.revokeObjectURL(avatarPreview.value)
    avatarPreview.value = ''
  }
  delete errors.avatar
}

function clearProtectedData() {
  loadedClassroom.value = null
  updatedClassroom.value = null
  currentAvatar.value = ''
  form.name = ''
  form.building = ''
  form.description = ''
  clearNewAvatar()
  clearErrors()
  step.value = 1
  successOpen.value = false
}

function resetState() {
  ++requestRevision
  loading.value = false
  submitting.value = false
  uncertainWrite.value = false
  permissionDenied.value = false
  notFound.value = false
  loadError.value = ''
  requestError.value = ''
  clearProtectedData()
}

function validateForm() {
  clearErrors()
  const name = normalizeUnicode(form.name)
  const description = normalizeUnicode(form.description)

  if (name === '') {
    errors.name = 'Hãy nhập tên phòng học.'
  } else if (unicodeLength(name) > 100) {
    errors.name = 'Không nhập quá 100 ký tự.'
  }

  if (!buildings.includes(form.building)) {
    errors.building = 'Hãy chọn tòa nhà.'
  }

  if (description === '') {
    errors.description = 'Hãy nhập mô tả chi tiết.'
  } else if (unicodeLength(description) > 1000) {
    errors.description = 'Không nhập quá 1000 ký tự.'
  }

  if (avatar.value) {
    const extension = avatar.value.name.split('.').pop()?.toLowerCase()
    if (!allowedAvatarExtensions.includes(extension)
      || !allowedAvatarTypes.includes(avatar.value.type)) {
      errors.avatar = 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'
    } else if (avatar.value.size > maxAvatarBytes) {
      errors.avatar = 'Avatar không vượt quá 2MB.'
    }
  }

  if (Object.keys(errors).length !== 0) return null

  return {
    name,
    building: form.building,
    description,
    avatar: avatar.value,
  }
}

function onAvatarChange(event) {
  if (busy.value) return
  const file = event.target.files?.[0] ?? null
  if (avatarPreview.value) {
    URL.revokeObjectURL(avatarPreview.value)
    avatarPreview.value = ''
  }
  avatar.value = file
  avatarPreview.value = file ? URL.createObjectURL(file) : ''
  delete errors.avatar
}

function buildFormData(stepName, draft) {
  const body = new FormData()
  body.set('step', stepName)
  body.set('name', draft.name)
  body.set('building', draft.building)
  body.set('description', draft.description)
  if (draft.avatar) {
    body.set('avatar', draft.avatar)
  }
  return body
}

function requireClassroom(response, targetId) {
  const room = response?.data
  if (response?.code !== 200 || !room || Array.isArray(room)
    || !Number.isSafeInteger(room.id) || room.id !== targetId
    || typeof room.name !== 'string' || !room.name.trim() || unicodeLength(room.name) > 100
    || !buildings.includes(room.building)
    || typeof room.description !== 'string' || !room.description.trim() || unicodeLength(room.description) > 1000
    || typeof room.avatar !== 'string' || !room.avatar.trim() || /[/\\\\]/.test(room.avatar)) {
    throw new ApiError('Response phòng học không đúng hợp đồng.', { kind: 'response' })
  }
  return room
}

function applyApiError(error, targetRef) {
  if (!(error instanceof ApiError)) {
    targetRef.value = 'Không thể kết nối tới API.'
    return
  }

  if (error.status === 403) {
    permissionDenied.value = true
    clearProtectedData()
    targetRef.value = error.errors.csrf
      ? 'Phiên CSRF đã hết hạn. Hãy kiểm tra lại phiên đăng nhập admin.'
      : 'Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.'
    return
  }

  if (error.status === 404) {
    notFound.value = true
    clearProtectedData()
    targetRef.value = error.message || 'Không tìm thấy phòng học.'
    return
  }

  targetRef.value = error.message
  if (error.status === 422) {
    clearErrors()
    for (const [field, message] of Object.entries(error.errors)) {
      errors[field] = message
    }
    if (Object.keys(error.errors).length > 0) step.value = 1
  }
}

async function loadClassroom() {
  resetState()
  if (!active || props.classroomId === null) return

  const targetId = props.classroomId
  const revision = ++requestRevision
  loading.value = true
  try {
    const response = await api.get('classrooms.php', { id: targetId })
    if (!active || revision !== requestRevision) return

    const classroom = requireClassroom(response, targetId)
    loadedClassroom.value = classroom
    currentAvatar.value = classroom.avatar
    form.name = classroom.name
    form.building = classroom.building
    form.description = classroom.description
  } catch (error) {
    if (active && revision === requestRevision) {
      applyApiError(error, loadError)
    }
  } finally {
    if (active && revision === requestRevision) {
      loading.value = false
    }
  }
}

async function submitValidate() {
  if (busy.value || uncertainWrite.value || step.value !== 1 || !loadedClassroom.value || props.classroomId === null) return
  requestError.value = ''
  const draft = validateForm()
  if (!draft) return

  const revision = ++requestRevision
  submitting.value = true
  try {
    const response = await api.post('classrooms.php', buildFormData('validate', draft), { id: props.classroomId })
    if (!active || revision !== requestRevision) return
    if (response.code !== 200 || response.data?.valid !== true) {
      throw new ApiError('Response kiểm tra phòng học không đúng hợp đồng.', { kind: 'response' })
    }
    form.name = draft.name
    form.building = draft.building
    form.description = draft.description
    step.value = 2
  } catch (error) {
    if (active && revision === requestRevision) {
      applyApiError(error, requestError)
    }
  } finally {
    if (active && revision === requestRevision) {
      submitting.value = false
    }
  }
}

async function submitUpdate() {
  if (busy.value || uncertainWrite.value || step.value !== 2 || !loadedClassroom.value || props.classroomId === null) return
  requestError.value = ''

  const revision = ++requestRevision
  submitting.value = true
  try {
    const response = await api.post(
      'classrooms.php',
      buildFormData('update', {
        name: form.name,
        building: form.building,
        description: form.description,
        avatar: avatar.value,
      }),
      { id: props.classroomId },
    )
    if (!active || revision !== requestRevision) return

    const saved = requireClassroom(response, props.classroomId)
    updatedClassroom.value = saved
    loadedClassroom.value = saved
    currentAvatar.value = saved.avatar
    form.name = saved.name
    form.building = saved.building
    form.description = saved.description
    clearNewAvatar()
    step.value = 3
    successOpen.value = true
  } catch (error) {
    if (active && revision === requestRevision) {
      // Only a well-formed explicit rejection proves this write did not commit.
      // Network/JSON/shape/5xx failures are uncertain and must never unlock POST.
      const rejected = error instanceof ApiError && error.kind === 'http'
        && [403, 404, 409, 413, 415, 422].includes(error.status)
      if (rejected) {
        applyApiError(error, requestError)
      } else {
        uncertainWrite.value = true
        requestError.value = 'Không thể xác định kết quả cập nhật do mất kết nối hoặc response không hợp lệ. Không gửi lại; hãy tải dữ liệu hiện tại để đối chiếu.'
      }
    }
  } finally {
    if (active && revision === requestRevision) {
      submitting.value = false
    }
  }
}

async function reconcileUpdate() {
  if (busy.value || !uncertainWrite.value || props.classroomId === null) return
  const targetId = props.classroomId
  const revision = ++requestRevision
  submitting.value = true
  try {
    const response = await api.get('classrooms.php', { id: targetId })
    if (!active || revision !== requestRevision) return
    const current = requireClassroom(response, targetId)
    loadedClassroom.value = current
    currentAvatar.value = current.avatar
    form.name = current.name
    form.building = current.building
    form.description = current.description
    clearNewAvatar()
    clearErrors()
    uncertainWrite.value = false
    step.value = 1
    requestError.value = 'Đã tải dữ liệu hiện tại để đối chiếu. Bản nháp và ảnh đã chọn đã bỏ; hãy kiểm tra trước khi xác nhận thay đổi mới.'
  } catch (error) {
    if (active && revision === requestRevision) {
      if (error instanceof ApiError && error.kind === 'http' && [403, 404].includes(error.status)) {
        applyApiError(error, requestError)
      } else {
        requestError.value = 'Chưa đối chiếu được dữ liệu hiện tại. Cập nhật vẫn bị khóa; hãy thử tải dữ liệu lại.'
      }
    }
  } finally {
    if (active && revision === requestRevision) submitting.value = false
  }
}

watch(
  () => `${authSession.authenticated}:${authSession.role}:${authSession.account?.id ?? ''}`,
  resetState,
  { flush: 'sync' },
)

watch(
  [() => props.classroomId, () => props.invalidRouteMessage],
  loadClassroom,
  { immediate: true },
)

onBeforeUnmount(() => {
  active = false
  resetState()
})
</script>

<template>
  <main class="registration">
    <div class="page">
      <nav class="breadcrumbs" aria-label="Đường dẫn">
        <a href="#/admin">Trang chủ</a>
        <span>/</span>
        <a href="#/classrooms">Phòng học</a>
        <span>/</span>
        <span>Sửa phòng học</span>
      </nav>

      <h1>Sửa phòng học</h1>

      <section v-if="blockedMessage" class="panel-card" role="alert">
        <p class="ui-alert">{{ blockedMessage }}</p>
        <div class="actions">
          <a v-if="!permissionDenied" class="ui-button primary" href="#/classrooms">Quay lại danh sách phòng học</a>
          <a class="ui-button" href="#/admin">Trở về trang chủ</a>
        </div>
      </section>

      <section v-else-if="loading" class="panel-card">
        <p role="status">Đang tải thông tin phòng học...</p>
      </section>

      <section v-else-if="loadError" class="panel-card" role="alert">
        <p class="ui-alert">{{ loadError }}</p>
        <div class="actions">
          <button type="button" class="ui-button primary" @click="loadClassroom">Tải lại</button>
          <a class="ui-button" href="#/classrooms">Quay lại danh sách phòng học</a>
        </div>
      </section>

      <template v-else-if="loadedClassroom">
        <ol class="steps" aria-label="Các bước sửa phòng học">
          <li
            v-for="(label, index) in ['Nhập thông tin', 'Xác nhận thông tin', 'Hoàn tất']"
            :key="label"
            :aria-current="step === index + 1 ? 'step' : undefined"
          >
            <span>{{ index + 1 }}</span>{{ label }}
          </li>
        </ol>

        <section v-show="step === 1" class="step-panel" aria-labelledby="edit-input-title">
          <h2 id="edit-input-title">1. Nhập thông tin</h2>
          <form novalidate @submit.prevent="submitValidate">
            <label for="edit-name">Tên phòng học</label>
            <input id="edit-name" v-model="form.name" type="text" :disabled="busy" />
            <p v-if="errors.name" class="error">{{ errors.name }}</p>

            <label for="edit-building">Tòa nhà</label>
            <select id="edit-building" v-model="form.building" :disabled="busy">
              <option value="">-- Chọn tòa nhà --</option>
              <option v-for="building in buildings" :key="building" :value="building">
                {{ building }}
              </option>
            </select>
            <p v-if="errors.building" class="error">{{ errors.building }}</p>

            <label for="edit-description">Mô tả chi tiết</label>
            <textarea
              id="edit-description"
              v-model="form.description"
              rows="5"
              :disabled="busy"
            ></textarea>
            <p v-if="errors.description" class="error">{{ errors.description }}</p>

            <div class="avatar-current">
              <span class="field-label">Avatar hiện tại</span>
              <ClassroomAvatar :filename="currentAvatar" :name="form.name || loadedClassroom.name" />
              <p class="hint">Không chọn ảnh mới để giữ nguyên ảnh hiện tại.</p>
            </div>

            <label for="edit-avatar">Chọn avatar mới (tùy chọn)</label>
            <input
              id="edit-avatar"
              ref="avatarInput"
              type="file"
              accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
              :disabled="busy"
              @change="onAvatarChange"
            />
            <p v-if="errors.avatar" class="error">{{ errors.avatar }}</p>

            <div v-if="avatarPreview" class="avatar-preview-wrap">
              <ImageViewer :src="avatarPreview" alt="Xem trước avatar phòng học mới" title="Avatar phòng học mới">
                <img class="preview" :src="avatarPreview" alt="Xem trước avatar phòng học mới" />
              </ImageViewer>
              <button
                type="button"
                class="ui-button clear-avatar"
                :disabled="busy"
                @click="clearNewAvatar"
              >
                Bỏ chọn ảnh mới
              </button>
            </div>

            <p v-if="requestError" class="error" role="alert">{{ requestError }}</p>

            <div class="form-actions">
              <a v-if="!busy" class="ui-button" href="#/classrooms">Hủy</a>
              <button v-else type="button" class="ui-button" disabled>Hủy</button>
              <button type="submit" class="ui-button primary" :disabled="busy">
                {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
              </button>
            </div>
          </form>
        </section>

        <AppDialog
          v-if="step === 2"
          title="Xác nhận cập nhật phòng học"
          :busy="submitting || uncertainWrite"
          @close="step = 1"
        >
          <section aria-labelledby="edit-confirm-title">
            <h2 id="edit-confirm-title">2. Xác nhận thông tin</h2>
            <dl>
              <dt>Tên phòng học</dt>
              <dd>{{ form.name }}</dd>
              <dt>Tòa nhà</dt>
              <dd>{{ form.building }}</dd>
              <dt>Mô tả chi tiết</dt>
              <dd>{{ form.description }}</dd>
              <dt>Avatar</dt>
              <dd>
                <template v-if="avatarPreview">
                  <ImageViewer :src="avatarPreview" alt="Avatar phòng học mới đã chọn" title="Avatar phòng học mới đã chọn">
                    <img class="preview" :src="avatarPreview" alt="Avatar phòng học mới đã chọn" />
                  </ImageViewer>
                  <p class="hint">Ảnh mới sẽ thay thế ảnh hiện tại.</p>
                </template>
                <template v-else>
                  <ClassroomAvatar :filename="currentAvatar" :name="form.name" />
                  <p class="hint">Giữ nguyên ảnh hiện tại.</p>
                </template>
              </dd>
            </dl>
            <p v-if="requestError" class="error" role="alert">{{ requestError }}</p>
          </section>
          <template #actions>
            <button v-if="uncertainWrite" type="button" class="primary" :disabled="submitting" @click="reconcileUpdate">Tải dữ liệu hiện tại</button>
            <button autofocus type="button" :disabled="submitting || uncertainWrite" @click="step = 1">Sửa lại</button>
            <button type="button" class="primary" :disabled="submitting || uncertainWrite" @click="submitUpdate">
              {{ submitting ? 'Đang cập nhật...' : 'Cập nhật' }}
            </button>
          </template>
        </AppDialog>

        <section v-if="step === 3" class="step-panel" aria-labelledby="edit-complete-title">
          <h2 id="edit-complete-title">3. Hoàn tất</h2>
          <p>Bạn đã cập nhật thành công phòng học.</p>
          <p v-if="updatedClassroom" class="complete-summary">
            <ClassroomAvatar :filename="updatedClassroom.avatar" :name="updatedClassroom.name" />
            <span><strong>{{ updatedClassroom.name }}</strong> — {{ updatedClassroom.building }}</span>
          </p>
          <div class="actions">
            <a class="ui-button primary" href="#/classrooms">Xem danh sách phòng học</a>
            <a class="ui-button" href="#/admin">Trở về trang chủ</a>
          </div>
        </section>

        <AppDialog
          v-if="successOpen"
          title="Cập nhật phòng học thành công"
          kind="success"
          @close="successOpen = false"
        >
          <p role="status">Bạn đã cập nhật thành công phòng học.</p>
          <p v-if="updatedClassroom">
            <strong>{{ updatedClassroom.name }}</strong> — {{ updatedClassroom.building }}
          </p>
          <template #actions>
            <button type="button" @click="successOpen = false">Đóng</button>
            <a autofocus class="primary" href="#/classrooms">Xem danh sách phòng học</a>
          </template>
        </AppDialog>
      </template>
    </div>
  </main>
</template>

<style scoped>
.registration {
  padding: clamp(20px, 4vw, 42px) 16px;
  color: #17324d;
}

.page {
  max-width: 680px;
  margin: 0 auto;
}

.breadcrumbs {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  font-size: 14px;
  color: #62758c;
  margin-bottom: 20px;
}

.breadcrumbs a {
  color: #1a609f;
}

h1 {
  color: #164e83;
  font-size: clamp(24px, 3vw, 30px);
  margin: 0;
}

h2 {
  font-size: 20px;
  color: #214d78;
  margin-top: 0;
}

.panel-card {
  margin-top: 24px;
  padding: clamp(18px, 4vw, 32px);
  border: 1px solid #d8e3ef;
  border-radius: 12px;
  background: white;
}

.steps {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  padding: 0;
  margin: 24px 0 0;
  list-style: none;
  border: 1px solid #d8e3ef;
  border-radius: 12px 12px 0 0;
  background: white;
}

.steps li {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 8px;
  padding: 18px 8px;
  color: #62758c;
  font-size: 13px;
  font-weight: 600;
  text-align: center;
}

.steps li span {
  border-radius: 50%;
  width: 26px;
  line-height: 26px;
  text-align: center;
  background: #edf3f9;
}

.steps li[aria-current] {
  color: #1a609f;
  box-shadow: inset 0 -3px #1a609f;
}

.steps li[aria-current] span {
  background: #1a609f;
  color: white;
}

.step-panel {
  padding: clamp(18px, 4vw, 32px);
  border: 1px solid #d8e3ef;
  border-top: 0;
  border-radius: 0 0 12px 12px;
  background: white;
}

form,
dl {
  display: grid;
  gap: 0.75rem;
}

label,
.field-label,
dt {
  font-weight: 700;
}

form input,
form select,
form textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #b9cde1;
  border-radius: 7px;
  color: #17324d;
  background: white;
}

form input:disabled,
form select:disabled,
form textarea:disabled {
  background: #f3f6f9;
  color: #62758c;
}

.avatar-current {
  display: grid;
  gap: 8px;
  justify-items: start;
  padding: 12px;
  border: 1px solid #e1e9f3;
  border-radius: 8px;
  background: #f8fbff;
}

.avatar-preview-wrap {
  display: grid;
  gap: 8px;
  justify-items: start;
}

.clear-avatar {
  min-height: 36px;
  padding: 6px 12px;
  font-size: 13px;
}

.preview {
  display: block;
  max-width: 240px;
  max-height: 240px;
  object-fit: contain;
  border-radius: 8px;
  border: 1px solid #d8e3ef;
}

.hint {
  margin: 0;
  font-size: 13px;
  color: #52667b;
}

.error {
  color: #b00020;
  margin: 0;
}

.form-actions,
.actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 16px;
}

.panel-card .actions,
.step-panel > .actions {
  justify-content: flex-start;
}

.complete-summary {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

dd {
  margin: 0 0 0.75rem;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

@media (max-width: 600px) {
  .registration {
    padding: 16px 10px;
  }

  .form-actions > *,
  .actions > * {
    flex: 1 1 100%;
  }
}
</style>
