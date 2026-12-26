<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'
import AppDialog from '../components/AppDialog.vue'

const successOpen = ref(false)

const maxImageBytes = 2 * 1024 * 1024
const allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif']
const allowedImageExtensions = ['jpg', 'jpeg', 'png', 'gif']

const step = ref(1)
const submitting = ref(false)
const requestError = ref('')
const errors = reactive({})
const form = reactive({
  code: '',
  device_type_id: '',
  name: '',
  description: '',
  available_flag: '1',
})
const image = ref(null)
const imagePreview = ref('')
const imageInput = ref(null)
const createdDevice = ref(null)
let createRequestRevision = 0, optionsRevision = 0, suggestionRevision = 0, codeRevision = 0
let active = true
const deviceTypes = ref([]), optionsLoading = ref(false), optionsError = ref('')
const suggesting = ref(false), suggestionError = ref('')
const blocked = ref(false), uncertain = ref(false)
const identity = () => authSession.authenticated && authSession.role === 'admin'
  ? `${authSession.account?.id}:${authSession.account?.logged_in_at}` : null
let owner = identity()
const live = revision => active && revision === createRequestRevision && owner !== null
  && owner === identity() && window.location.hash === '#/devices/create'
const busy = computed(() => submitting.value || optionsLoading.value)
const formElement = ref(null)
function focusError() {
  const revision = createRequestRevision
  nextTick(() => { if (live(revision)) formElement.value?.elements.namedItem(Object.keys(errors)[0] || 'code')?.focus() })
}

async function verifyForbidden(revision) {
  // Refresh only the shared session/CSRF, never replay the failed write.
  blocked.value = true
  step.value = 1
  requestError.value = 'Phiên, quyền hoặc CSRF không còn hợp lệ. Hãy kiểm tra lại phiên trước khi xác nhận mới.'
  try { await syncSession() } catch { /* The shared store clears an unverifiable identity. */ }
  if (live(revision)) requestError.value = 'Phiên đã được kiểm tra. Hãy kiểm tra lại phiên để xác nhận mới; thao tác không được tự gửi lại.'
}

async function checkSession() {
  if (submitting.value) return
  const revision = createRequestRevision
  submitting.value = true
  try {
    await syncSession()
    if (!live(revision)) return
    blocked.value = false
    requestError.value = ''
    await loadDeviceTypes()
  } catch { if (live(revision)) requestError.value = 'Không thể kiểm tra phiên đăng nhập. Hãy thử lại.' }
  finally { if (live(revision)) submitting.value = false }
}

function normalizeUnicode(value) {
  return value.normalize('NFC').trim()
}

function unicodeLength(value) {
  return Array.from(value).length
}

function clearErrors() {
  for (const key of Object.keys(errors)) delete errors[key]
}

async function loadDeviceTypes() {
  const revision = createRequestRevision, ticket = ++optionsRevision
  if (!live(revision)) return
  optionsLoading.value = true; optionsError.value = ''
  try {
    const { data } = await api.get('device_type_options.php')
    if (!live(revision) || ticket !== optionsRevision) return
    if (!Array.isArray(data?.items) || data.items.some(t => !Number.isInteger(t.id) || !/^[A-Z]{2}$/.test(t.code) || typeof t.name !== 'string')) {
      throw new ApiError('Danh sách loại thiết bị không hợp lệ.', { kind: 'response' })
    }
    deviceTypes.value = data.items
    if (!data.items.length) optionsError.value = 'Chưa có loại thiết bị. Hãy tạo loại thiết bị rồi thử tải lại.'
  } catch (error) {
    if (!live(revision) || ticket !== optionsRevision) return
    deviceTypes.value = []
    if (error.status === 403) await verifyForbidden(revision)
    else optionsError.value = 'Không thể tải loại thiết bị. Dữ liệu nhập vẫn được giữ. Hãy thử tải lại.'
  } finally { if (live(revision) && ticket === optionsRevision) optionsLoading.value = false }
}

async function suggestCode() {
  const revision = createRequestRevision, ticket = ++suggestionRevision
  const typeId = form.device_type_id, previousCode = form.code, inputRevision = codeRevision
  suggestionError.value = ''
  if (!typeId || !live(revision) || blocked.value) { suggesting.value = false; return }
  suggesting.value = true
  try {
    const { data } = await api.get('devices.php', { suggest_code: 1, device_type_id: typeId })
    if (!live(revision) || ticket !== suggestionRevision || typeId !== form.device_type_id) return
    const type = deviceTypes.value.find(t => String(t.id) === typeId)
    if (!/^[A-Z0-9]{6}$/.test(data?.code) || !type || !data.code.startsWith(type.code)) {
      throw new ApiError('Mã gợi ý không hợp lệ.', { kind: 'response' })
    }
    // Never overwrite a suffix typed while the read was pending.
    if (codeRevision === inputRevision && form.code === previousCode) { form.code = data.code; delete errors.code }
  } catch (error) {
    if (!live(revision) || ticket !== suggestionRevision) return
    if (error.status === 403) await verifyForbidden(revision)
    else suggestionError.value = 'Không thể lấy mã gợi ý. Bạn vẫn có thể nhập mã hoặc thử lại.'
  } finally { if (live(revision) && ticket === suggestionRevision) suggesting.value = false }
}

watch(() => form.device_type_id, suggestCode)

function validateForm() {
  clearErrors()
  const code = form.code
  const name = normalizeUnicode(form.name)
  const description = normalizeUnicode(form.description)

  if (code === '') {
    errors.code = 'Hãy nhập mã thiết bị.'
  } else if (!/^[A-Z0-9]{6}$/.test(code)) {
    errors.code = 'Mã thiết bị phải đúng 6 ký tự, chữ in hoa A–Z hoặc chữ số 0–9.'
  }

  const selectedType = deviceTypes.value.find(t => String(t.id) === form.device_type_id)
  if (!selectedType) errors.device_type_id = 'Hãy chọn loại thiết bị.'
  else if (/^[A-Z0-9]{6}$/.test(code) && !code.startsWith(selectedType.code)) errors.code = 'Hai ký tự đầu phải bằng mã loại thiết bị.'

  if (name === '') {
    errors.name = 'Hãy nhập tên thiết bị.'
  } else if (unicodeLength(name) > 100) {
    errors.name = 'Không nhập quá 100 ký tự.'
  }

  if (description === '') {
    errors.description = 'Hãy nhập mô tả.'
  } else if (unicodeLength(description) > 1000) {
    errors.description = 'Không nhập quá 1000 ký tự.'
  }

  if (!['0', '1'].includes(form.available_flag)) {
    errors.available_flag = 'Hãy chọn tình trạng thiết bị.'
  }

  if (!image.value) {
    errors.image = 'Hãy chọn ảnh thiết bị.'
  } else {
    const extension = image.value.name.split('.').pop()?.toLowerCase()
    if (!allowedImageExtensions.includes(extension) || !allowedImageTypes.includes(image.value.type)) {
      errors.image = 'Ảnh thiết bị phải là ảnh jpg, jpeg, png hoặc gif.'
    } else if (image.value.size > maxImageBytes) {
      errors.image = 'Ảnh thiết bị không vượt quá 2MB.'
    }
  }

  if (Object.keys(errors).length !== 0) return null

  return {
    code,
    device_type_id: Number(form.device_type_id),
    name,
    description,
    available_flag: Number(form.available_flag),
    image: image.value,
  }
}

function onImageChange(event) {
  if (submitting.value) return
  const file = event.target.files?.[0] ?? null
  if (!file) return // Cancelling the picker must not discard the selected File.
  if (imagePreview.value) URL.revokeObjectURL(imagePreview.value)
  image.value = file
  imagePreview.value = file ? URL.createObjectURL(file) : ''
  delete errors.image
}

function buildFormData(stepName, draft) {
  const body = new FormData()
  body.set('step', stepName)
  body.set('code', draft.code)
  body.set('device_type_id', String(draft.device_type_id))
  body.set('name', draft.name)
  body.set('description', draft.description)
  body.set('available_flag', String(draft.available_flag))
  body.set('image', draft.image)
  return body
}

async function submitValidate() {
  if (busy.value || suggesting.value || blocked.value || uncertain.value || optionsError.value || !live(createRequestRevision) || step.value !== 1) return
  requestError.value = ''
  const draft = validateForm()
  if (!draft) { focusError(); return }

  const revision = ++createRequestRevision
  submitting.value = true
  try {
    await syncSession()
    if (!live(revision)) return
    const response = await api.post('devices.php', buildFormData('validate', draft))
    if (!live(revision)) return
    if (response.code !== 200 || response.data?.valid !== true) throw new ApiError('Phản hồi xác nhận không hợp lệ.', { kind: 'response' })
    form.code = draft.code
    form.device_type_id = String(draft.device_type_id)
    form.name = draft.name
    form.description = draft.description
    form.available_flag = String(draft.available_flag)
    step.value = 2
  } catch (error) {
    if (live(revision)) await applyRequestError(error, revision, step.value === 2)
  } finally {
    if (live(revision)) submitting.value = false
  }
}

async function submitCreate() {
  if (busy.value || blocked.value || uncertain.value || !live(createRequestRevision) || step.value !== 2) return
  requestError.value = ''
  if (!image.value) {
    errors.image = 'Hãy chọn ảnh thiết bị.'
    step.value = 1
    return
  }

  submitting.value = true
  const revision = ++createRequestRevision
  try {
    await syncSession()
    if (!live(revision)) return
    const response = await api.post('devices.php', buildFormData('create', {
      code: form.code,
      device_type_id: Number(form.device_type_id),
      name: form.name,
      description: form.description,
      available_flag: Number(form.available_flag),
      image: image.value,
    }))
    if (!live(revision)) return
    if (response.code !== 201 || !Number.isInteger(response.data?.id) || response.data.id < 1
      || ['code', 'name', 'description'].some(key => response.data[key] !== form[key])
      || response.data.device_type_id !== Number(form.device_type_id) || response.data.available_flag !== Number(form.available_flag)) {
      throw new ApiError('Phản hồi đăng ký không hợp lệ.', { kind: 'response' })
    }
    createdDevice.value = response.data
    step.value = 3
    successOpen.value = true
  } catch (error) {
    if (live(revision)) await applyRequestError(error, revision, step.value === 2)
  } finally {
    if (live(revision)) submitting.value = false
  }
}

async function applyRequestError(error, revision, creating = false) {
  if (error.status === 403) return verifyForbidden(revision)
  if (error.kind === 'http' && error.status === 422) {
    clearErrors()
    for (const [field, message] of Object.entries(error.errors)) {
      if ((field in form || field === 'image') && typeof message === 'string') errors[field] = message
    }
    step.value = 1; requestError.value = error.message; focusError()
  } else if (error.kind === 'http' && error.status === 409) {
    step.value = 1; requestError.value = `${error.message} Hãy kiểm tra lại và xác nhận mới.`
  } else if (creating) {
    uncertain.value = true; step.value = 1
    requestError.value = 'Chưa xác định được kết quả đăng ký. Không gửi lại tự động. Hãy kiểm tra danh sách trước khi đăng ký mới.'
  } else requestError.value = 'Không thể xác nhận thông tin. Dữ liệu và ảnh đã chọn vẫn được giữ. Hãy thử lại.'
}

function resetCreateDraft() {
  ++createRequestRevision; ++optionsRevision; ++suggestionRevision
  optionsLoading.value = false; suggesting.value = false
  deviceTypes.value = []; optionsError.value = ''; suggestionError.value = ''
  submitting.value = false
  step.value = 1
  successOpen.value = false
  requestError.value = ''
  createdDevice.value = null
  form.code = ''
  form.device_type_id = ''
  form.name = ''
  form.description = ''
  form.available_flag = '1'
  image.value = null
  if (imageInput.value) imageInput.value.value = ''
  if (imagePreview.value) URL.revokeObjectURL(imagePreview.value)
  imagePreview.value = ''
  clearErrors()
}

watch(identity, () => {
  resetCreateDraft(); blocked.value = true
  requestError.value = 'Phiên hoặc danh tính đã thay đổi. Hãy tải lại trang để bắt đầu mới.'
}, { flush: 'sync' })

onMounted(loadDeviceTypes)
onBeforeUnmount(() => { active = false; resetCreateDraft() })
</script>

<template>
  <main class="registration">
    <div class="page">
    <nav class="breadcrumbs" aria-label="Đường dẫn"><a href="#/admin">Trang chủ</a><span>/</span><a href="#/devices">Thiết bị</a><span>/</span><span>Đăng ký</span></nav>
    <h1>Đăng ký thiết bị</h1>
    <ol class="steps" aria-label="Các bước đăng ký"><li v-for="(label, index) in ['Nhập thông tin', 'Xác nhận thông tin', 'Hoàn tất']" :key="label" :aria-current="step === index + 1 ? 'step' : undefined"><span>{{ index + 1 }}</span>{{ label }}</li></ol>

    <p v-if="blocked || uncertain" role="alert">{{ requestError }}</p>
    <div v-if="blocked || uncertain" class="actions"><button v-if="blocked" type="button" :disabled="submitting" @click="checkSession">Kiểm tra lại phiên</button><a class="ui-button" href="#/devices">Kiểm tra danh sách thiết bị</a></div>
    <section v-show="step === 1 && !blocked && !uncertain" aria-labelledby="input-title">
      <h2 id="input-title">1. Nhập thông tin</h2>
      <form ref="formElement" novalidate :aria-busy="busy" @submit.prevent="submitValidate">
        <label for="code">Mã thiết bị</label>
        <input id="code" v-model="form.code" name="code" type="text" maxlength="6" :disabled="submitting" autocapitalize="characters" autocomplete="off" spellcheck="false" :aria-invalid="!!errors.code" :aria-describedby="errors.code ? 'code-error' : 'code-hint'" @input="codeRevision++; delete errors.code" />
        <p v-if="errors.code" id="code-error" class="error">{{ errors.code }}</p>

        <p id="code-hint" class="hint">Đúng 6 ký tự A–Z/0–9, hai ký tự đầu bằng mã loại. Gợi ý không giữ chỗ; bạn có thể sửa bốn ký tự cuối thành chữ hoặc số.</p>
        <p v-if="suggesting" role="status">Đang lấy mã gợi ý…</p>
        <p v-if="suggestionError" role="alert">{{ suggestionError }}</p>
        <button v-if="suggestionError" type="button" :disabled="submitting || suggesting" @click="suggestCode">Thử lại gợi ý mã</button>
        <p v-if="optionsLoading" role="status">Đang tải loại thiết bị…</p>
        <p v-if="optionsError" role="alert">{{ optionsError }}</p>
        <button v-if="optionsError" type="button" :disabled="busy" @click="loadDeviceTypes">Tải lại loại thiết bị</button>
        <label for="device_type_id">Loại thiết bị</label>
        <select id="device_type_id" v-model="form.device_type_id" name="device_type_id" :disabled="busy || !!optionsError">
          <option value="">-- Chọn loại thiết bị --</option>
          <option v-for="type in deviceTypes" :key="type.id" :value="String(type.id)">{{ type.code }} — {{ type.name }}</option>
        </select>
        <p v-if="errors.device_type_id" id="device_type_id-error" class="error">{{ errors.device_type_id }}</p>

        <label for="name">Tên thiết bị</label>
        <input id="name" name="name" v-model="form.name" type="text" maxlength="100" :disabled="submitting" />
        <p v-if="errors.name" class="error">{{ errors.name }}</p>

        <label for="description">Mô tả</label>
        <textarea id="description" name="description" v-model="form.description" rows="5" :disabled="submitting"></textarea>
        <p v-if="errors.description" class="error">{{ errors.description }}</p>

        <label>Tình trạng thiết bị</label>
        <div class="flag-row">
          <label><input type="radio" v-model="form.available_flag" value="1" :disabled="submitting" /> Không hỏng</label>
          <label><input type="radio" v-model="form.available_flag" value="0" :disabled="submitting" /> Hỏng</label>
        </div>
        <p v-if="errors.available_flag" class="error">{{ errors.available_flag }}</p>

        <label for="image">Ảnh thiết bị</label>
        <input
          id="image"
          name="image"
          ref="imageInput"
          type="file"
          accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
          :disabled="submitting"
          @change="onImageChange"
        />
        <p v-if="errors.image" class="error">{{ errors.image }}</p>
        <img v-if="imagePreview" class="preview" :src="imagePreview" alt="Xem trước ảnh thiết bị" />

        <p v-if="requestError" class="error" role="alert">{{ requestError }}</p>
        <div class="actions"><a class="ui-button" href="#/devices">Hủy</a><button type="submit" :disabled="busy || !!optionsError || suggesting">{{ submitting ? 'Đang kiểm tra…' : 'Xác nhận' }}</button></div>
      </form>
    </section>

    <AppDialog v-if="step === 2" title="Xác nhận đăng ký thiết bị" :busy="submitting" @close="step = 1">
    <section aria-labelledby="confirm-title">
      <h2 id="confirm-title">2. Xác nhận thông tin</h2>
      <dl>
        <dt>Mã thiết bị</dt>
        <dd>{{ form.code }}</dd>
        <dt>Loại thiết bị</dt>
        <dd>{{ deviceTypes.find(t => String(t.id) === form.device_type_id)?.code }} — {{ deviceTypes.find(t => String(t.id) === form.device_type_id)?.name }}</dd>
        <dt>Tên thiết bị</dt>
        <dd>{{ form.name }}</dd>
        <dt>Mô tả</dt>
        <dd>{{ form.description }}</dd>
        <dt>Tình trạng</dt>
        <dd>{{ form.available_flag === '1' ? 'Không hỏng' : 'Hỏng' }}</dd>
        <dt>Ảnh thiết bị</dt>
        <dd>
          <img v-if="imagePreview" class="preview" :src="imagePreview" alt="Ảnh thiết bị đã chọn" />
        </dd>
      </dl>
      <p v-if="requestError" class="error">{{ requestError }}</p>
    </section>
      <template #actions><button autofocus type="button" :disabled="submitting" @click="step = 1">Sửa lại</button><button type="button" class="primary" :disabled="submitting" @click="submitCreate">{{ submitting ? 'Đang đăng ký...' : 'Đăng ký' }}</button></template>
    </AppDialog>

    <section v-if="step === 3" aria-labelledby="complete-title">
      <h2 id="complete-title">3. Hoàn tất</h2>
      <p>Bạn đã đăng ký thành công thiết bị.</p>
      <p v-if="createdDevice">
        {{ createdDevice.id }}
      </p>
      <div class="actions"><a class="ui-button primary" href="#/devices">Xem danh sách thiết bị</a><a class="ui-button" href="#/admin">Trở về trang chủ</a></div>
    </section>
    </div>
    <AppDialog v-if="successOpen" title="Đăng ký thiết bị thành công" kind="success" @close="successOpen = false">
      <p role="status">Bạn đã đăng ký thành công thiết bị.</p><p><strong>{{ createdDevice?.id }}</strong></p>
      <template #actions><button type="button" @click="successOpen = false">Đóng</button><a autofocus class="primary" href="#/devices">Xem danh sách thiết bị</a></template>
    </AppDialog>
  </main>
</template>

<style scoped>
.registration { padding: clamp(20px, 4vw, 42px) 16px; color: #17324d; }
.breadcrumbs { display: flex; flex-wrap: wrap; gap: 10px; font-size: 14px; color: #62758c; margin-bottom: 20px; }
.breadcrumbs a { color: #1a609f; }
h1 { color: #164e83; font-size: clamp(24px, 3vw, 30px); }
h2 { font-size: 20px; color: #214d78; }
.steps { display: grid; grid-template-columns: repeat(3, 1fr); padding: 0; margin: 24px 0 0; list-style: none; border: 1px solid #d8e3ef; border-radius: 12px 12px 0 0; background: white; }
.steps li { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 8px; padding: 18px 8px; color: #62758c; font-size: 13px; font-weight: 600; }
.steps li span { border-radius: 50%; width: 26px; line-height: 26px; text-align: center; background: #edf3f9; }
.steps li[aria-current] { color: #1a609f; box-shadow: inset 0 -3px #1a609f; }
.steps li[aria-current] span { background: #1a609f; color: white; }
.page > section { padding: clamp(18px, 4vw, 32px); border: 1px solid #d8e3ef; border-top: 0; border-radius: 0 0 12px 12px; background: white; }
form input, form select, form textarea { width: 100%; padding: 10px 12px; border: 1px solid #b9cde1; border-radius: 7px; color: #17324d; background: white; }
form button { background: #1a609f; color: white; border: 0; border-radius: 8px; font-weight: 600; min-height: 44px; cursor: pointer; justify-self: end; }
.actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; }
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
  overflow-wrap: anywhere;
}

.flag-row input { width: auto; }
.hint { margin: 0; font-size: 13px; color: #52667b; }
@media (max-width: 600px) { .page { padding: 0; margin: 0 auto; } .actions > * { flex: 1 1 100%; } }
.flag-row {
  display: flex;
  gap: 20px;
  align-items: center;
}
</style>
