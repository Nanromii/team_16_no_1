<script setup>
import { onBeforeUnmount, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession } from '../services/authSession.js'

const buildings = ['A5', 'T3', 'T4', 'T5']
const maxAvatarBytes = 2 * 1024 * 1024
const allowedAvatarTypes = ['image/jpeg', 'image/png', 'image/gif']
const allowedAvatarExtensions = ['jpg', 'jpeg', 'png', 'gif']

const step = ref(1)
const submitting = ref(false)
const requestError = ref('')
const errors = reactive({})
const form = reactive({
  name: '',
  building: '',
  description: '',
})
const avatar = ref(null)
const avatarPreview = ref('')
const avatarInput = ref(null)
const createdClassroom = ref(null)
let createRequestRevision = 0

function normalizeUnicode(value) {
  return value.normalize('NFC').trim()
}

function unicodeLength(value) {
  return Array.from(value).length
}

function clearErrors() {
  for (const key of Object.keys(errors)) delete errors[key]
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

  if (!avatar.value) {
    errors.avatar = 'Hãy chọn avatar.'
  } else {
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
  if (submitting.value) return
  const file = event.target.files?.[0] ?? null
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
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
  body.set('avatar', draft.avatar)
  return body
}

async function submitValidate() {
  if (submitting.value || step.value !== 1) return
  requestError.value = ''
  const draft = validateForm()
  if (!draft) return

  const revision = ++createRequestRevision
  submitting.value = true
  try {
    await api.post('classrooms.php', buildFormData('validate', draft))
    if (revision !== createRequestRevision) return
    form.name = draft.name
    form.building = draft.building
    form.description = draft.description
    step.value = 2
  } catch (error) {
    if (revision === createRequestRevision) {
      applyRequestError(error)
    }
  } finally {
    if (revision === createRequestRevision) submitting.value = false
  }
}

async function submitCreate() {
  if (submitting.value || step.value !== 2) return
  requestError.value = ''
  if (!avatar.value) {
    errors.avatar = 'Hãy chọn avatar.'
    step.value = 1
    return
  }

  submitting.value = true
  const revision = ++createRequestRevision
  try {
    const response = await api.post('classrooms.php', buildFormData('create', {
      name: form.name,
      building: form.building,
      description: form.description,
      avatar: avatar.value,
    }))
    if (revision !== createRequestRevision) return
    createdClassroom.value = response.data
    step.value = 3
  } catch (error) {
    if (revision === createRequestRevision) {
      applyRequestError(error)
    }
  } finally {
    if (revision === createRequestRevision) submitting.value = false
  }
}

function applyRequestError(error) {
  if (!(error instanceof ApiError)) {
    requestError.value = 'Không thể kết nối tới API.'
    return
  }

  requestError.value = error.message
  if (error.status === 422) {
    clearErrors()
    for (const [field, message] of Object.entries(error.errors)) {
      errors[field] = message
    }
    if (Object.keys(error.errors).length > 0) step.value = 1
  }
}

function resetCreateDraft() {
  ++createRequestRevision
  submitting.value = false
  step.value = 1
  requestError.value = ''
  createdClassroom.value = null
  form.name = ''
  form.building = ''
  form.description = ''
  avatar.value = null
  if (avatarInput.value) avatarInput.value.value = ''
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  avatarPreview.value = ''
  clearErrors()
}

// A server-verified identity change invalidates drafts and pending responses even
// when another tab changes accounts without changing this tab's route.
watch(
  () => `${authSession.authenticated}:${authSession.role}:${authSession.account?.id ?? ''}`,
  resetCreateDraft,
  { flush: 'sync' },
)

onBeforeUnmount(resetCreateDraft)
</script>

<template>
  <main class="page">
    <h1>Đăng ký phòng học</h1>

    <section v-if="step === 1" aria-labelledby="input-title">
      <h2 id="input-title">1. Nhập thông tin</h2>
      <form novalidate @submit.prevent="submitValidate">
        <label for="name">Tên phòng học</label>
        <input id="name" v-model="form.name" type="text" :disabled="submitting" />
        <p v-if="errors.name" class="error">{{ errors.name }}</p>

        <label for="building">Tòa nhà</label>
        <select id="building" v-model="form.building" :disabled="submitting">
          <option value="">-- Chọn tòa nhà --</option>
          <option v-for="building in buildings" :key="building" :value="building">
            {{ building }}
          </option>
        </select>
        <p v-if="errors.building" class="error">{{ errors.building }}</p>

        <label for="description">Mô tả chi tiết</label>
        <textarea
          id="description"
          v-model="form.description"
          rows="5"
          :disabled="submitting"
        ></textarea>
        <p v-if="errors.description" class="error">{{ errors.description }}</p>

        <label for="avatar">Avatar</label>
        <input
          id="avatar"
          ref="avatarInput"
          type="file"
          accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
          :disabled="submitting"
          @change="onAvatarChange"
        />
        <p v-if="errors.avatar" class="error">{{ errors.avatar }}</p>
        <img v-if="avatarPreview" class="preview" :src="avatarPreview" alt="Xem trước avatar phòng học" />

        <p v-if="requestError" class="error">{{ requestError }}</p>
        <button type="submit" :disabled="submitting">Xác nhận</button>
      </form>
    </section>

    <section v-else-if="step === 2" aria-labelledby="confirm-title">
      <h2 id="confirm-title">2. Xác nhận thông tin</h2>
      <dl>
        <dt>Tên phòng học</dt>
        <dd>{{ form.name }}</dd>
        <dt>Tòa nhà</dt>
        <dd>{{ form.building }}</dd>
        <dt>Mô tả chi tiết</dt>
        <dd>{{ form.description }}</dd>
        <dt>Avatar</dt>
        <dd>
          <img v-if="avatarPreview" class="preview" :src="avatarPreview" alt="Avatar phòng học đã chọn" />
        </dd>
      </dl>
      <p v-if="requestError" class="error">{{ requestError }}</p>
      <button type="button" :disabled="submitting" @click="step = 1">Sửa lại</button>
      <button type="button" :disabled="submitting" @click="submitCreate">Đăng ký</button>
    </section>

    <section v-else aria-labelledby="complete-title">
      <h2 id="complete-title">3. Hoàn tất</h2>
      <p>Bạn đã đăng ký thành công phòng học.</p>
      <p v-if="createdClassroom">
        {{ createdClassroom.name }} — {{ createdClassroom.building }}
      </p>
      <a href="#/admin">Trở về trang chủ</a>
    </section>
  </main>
</template>

<style scoped>
.page {
  max-width: 680px;
  margin: 2rem auto;
  padding: 0 1rem;
  font-family: Arial, sans-serif;
}

form,
dl {
  display: grid;
  gap: .75rem;
}

label {
  font-weight: 700;
}

input,
select,
textarea,
button {
  font: inherit;
}

button {
  margin-top: .75rem;
  padding: .55rem .9rem;
}

.error {
  color: #b00020;
  margin: 0;
}

.preview {
  display: block;
  max-width: 240px;
  max-height: 240px;
  object-fit: contain;
}

dt {
  font-weight: 700;
}

dd {
  margin: 0 0 .75rem;
  white-space: pre-wrap;
}

</style>
