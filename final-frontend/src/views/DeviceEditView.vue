<script setup>
import { computed, nextTick, onUnmounted, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'
import AppDialog from '../components/AppDialog.vue'
import { resolveBackendOrigin } from '../utils/navigation.js'

const props = defineProps({ id: { type: Number, required: true } })
const emit = defineEmits(['not-found'])

const steps = { edit: 'Nhập thông tin', confirm: 'Xác nhận thông tin', done: 'Hoàn tất' }
const labels = { code: 'Mã thiết bị', device_type_id: 'Loại thiết bị', name: 'Tên thiết bị', description: 'Mô tả', available_flag: 'Tình trạng' }
const hints = { code: 'Đúng 6 ký tự, chữ in hoa A–Z hoặc chữ số 0–9.', device_type_id: 'Chọn loại thiết bị.', name: 'Tên riêng cho mỗi thiết bị, tối đa 100 ký tự.', description: 'Mô tả chi tiết, tối đa 1000 ký tự.', available_flag: 'Không hỏng: có thể mượn; Hỏng: không thể mượn.' }
const form = reactive({ code: '', device_type_id: '', name: '', description: '', available_flag: '1' })
const step = ref('edit'), errors = ref({}), notice = ref(''), busy = ref(false)
const loaded = ref(false), needsReload = ref(false), deviceTypes = ref([])
const title = ref(null), alert = ref(null), formElement = ref(null)
const currentImage = ref(null)
const newImage = ref(null)
const newImagePreview = ref('')
const newImageInput = ref(null)
const backendOrigin = resolveBackendOrigin()
let revision = 0, active = true, owner = null
const identity = () => authSession.authenticated && authSession.role === 'admin'
  ? `${authSession.account?.id}:${authSession.account?.logged_in_at}` : null
const descriptionLength = computed(() => [...form.description.trim()].length)
const live = ticket => active && ticket === revision && identity() === owner
  && window.location.hash.startsWith('#/devices/edit?id=')
function focus(target, ticket = revision) { nextTick(() => { if (live(ticket)) target.value?.focus() }) }
function clearDraft() {
  revision++; loaded.value = false; busy.value = false; needsReload.value = true
  Object.assign(form, { code: '', device_type_id: '', name: '', description: '', available_flag: '1' })
  errors.value = {}; step.value = 'edit'; currentImage.value = null; newImage.value = null; newImagePreview.value = ''
}
watch(identity, (value, previous) => {
  if (previous !== undefined && value !== previous) {
    clearDraft(); notice.value = 'Phiên hoặc danh tính đã thay đổi. Hãy tải lại dữ liệu để bắt đầu mới.'
  }
}, { flush: 'sync' })
onUnmounted(() => { active = false; clearDraft() })

async function loadDeviceTypes() {
  try {
    const { data } = await api.get('device_type_options.php')
    deviceTypes.value = Array.isArray(data?.items) ? data.items : []
  } catch {
    deviceTypes.value = []
  }
}

function publicItem(data) {
  return data && data.id === props.id && typeof data.code === 'string'
    && /^[A-Z0-9]{6}$/.test(data.code) && typeof data.name === 'string'
    && typeof data.description === 'string' && (data.available_flag === 0 || data.available_flag === 1)
    && data.device_type && typeof data.device_type.id === 'number'
}

async function load() {
  clearDraft(); owner = identity(); const ticket = revision
  busy.value = true; notice.value = ''
  try {
    await syncSession()
    if (!live(ticket)) return
    await loadDeviceTypes()
    if (!live(ticket)) return
    const { code, data } = await api.get('devices.php', { id: props.id })
    if (!live(ticket)) return
    if (code !== 200 || !publicItem(data)) throw new ApiError('Dữ liệu không hợp lệ.', { kind: 'response' })
    Object.assign(form, {
      code: data.code,
      device_type_id: String(data.device_type_id),
      name: data.name,
      description: data.description,
      available_flag: String(data.available_flag),
    })
    currentImage.value = data.image?.file_name ?? null
    loaded.value = true; needsReload.value = false
    focus(title, ticket)
  } catch (error) {
    if (!live(ticket)) return
    if (error.status === 404 && error.kind === 'http') return emit('not-found')
    notice.value = error.kind === 'network' ? 'Không thể kết nối để tải thiết bị. Hãy thử tải lại.' : 'Không thể tải dữ liệu thiết bị. Hãy kiểm tra phiên và thử tải lại.'
    focus(alert, ticket)
  } finally { if (live(ticket)) busy.value = false }
}
watch(() => props.id, load, { immediate: true })

function edit(issues = {}) {
  step.value = 'edit'; errors.value = issues; notice.value = ''
  const ticket = revision
  nextTick(() => {
    if (live(ticket)) formElement.value?.elements.namedItem(Object.keys(issues)[0] || 'code')?.focus()
  })
}

function validate() {
  const issues = {}
  if (!form.code) issues.code = 'Hãy nhập mã thiết bị.'
  else if (!/^[A-Z0-9]{6}$/.test(form.code)) issues.code = 'Mã thiết bị phải đúng 6 ký tự, chữ in hoa A–Z hoặc chữ số 0–9.'
  if (!form.device_type_id || !deviceTypes.value.some(t => String(t.id) === form.device_type_id)) issues.device_type_id = 'Hãy chọn loại thiết bị.'
  if (!form.name.trim()) issues.name = 'Hãy nhập tên thiết bị.'
  else if ([...form.name.trim()].length > 100) issues.name = 'Không nhập quá 100 ký tự.'
  if (descriptionLength.value > 1000) issues.description = 'Không nhập quá 1000 ký tự.'
  if (!['0', '1'].includes(form.available_flag)) issues.available_flag = 'Hãy chọn tình trạng thiết bị.'
  return issues
}

function onNewImageChange(event) {
  if (busy.value) return
  const file = event.target.files?.[0] ?? null
  if (newImagePreview.value) URL.revokeObjectURL(newImagePreview.value)
  newImage.value = file
  newImagePreview.value = file ? URL.createObjectURL(file) : ''
  delete errors.image
}

async function submit() {
  if (busy.value || !loaded.value || needsReload.value || identity() !== owner || step.value === 'done') return
  const issues = validate()
  if (Object.keys(issues).length) return edit(issues)

  const updating = step.value === 'confirm', ticket = revision, id = props.id
  const payload = new FormData()
  payload.set('step', updating ? 'update' : 'validate')
  payload.set('code', form.code)
  payload.set('device_type_id', form.device_type_id)
  payload.set('name', form.name.trim())
  payload.set('description', form.description.trim())
  payload.set('available_flag', form.available_flag)
  if (newImage.value) payload.set('image', newImage.value)

  busy.value = true; notice.value = ''; errors.value = {}
  try {
    await syncSession()
    if (!live(ticket)) return
    const { code, data } = updating
      ? await api.post('devices.php', payload, { id })
      : await api.post('devices.php', payload)
    if (!live(ticket)) return
    if (code !== 200 && code !== 201) {
      throw new ApiError('Phản hồi không hợp lệ.', { kind: 'response' })
    }
    if (updating) {
      step.value = 'done'; focus(title, ticket)
    } else {
      step.value = 'confirm'; focus(title, ticket)
    }
  } catch (error) {
    if (!live(ticket)) return
    if (error.kind === 'http' && error.status === 422) {
      const fields = Object.fromEntries(Object.entries(error.errors).filter(([key, value]) => key in labels && typeof value === 'string'))
      edit(fields); notice.value = 'Vui lòng kiểm tra lại thông tin.'
      return
    } else if (error.kind === 'http' && error.status === 404) {
      needsReload.value = true; notice.value = 'Thiết bị đã bị xóa. Hãy tải lại dữ liệu để trở về tìm kiếm.'
    } else if (error.kind === 'http' && error.status === 409) {
      needsReload.value = true; notice.value = `${error.message} Hãy tải lại dữ liệu hiện hành trước khi sửa tiếp.`
      errors.value = error.errors
    } else if (error.kind === 'http' && error.status === 403) {
      needsReload.value = true; notice.value = 'Phiên, quyền hoặc CSRF không còn hợp lệ. Hãy tải lại dữ liệu và xác nhận mới; thao tác không được tự gửi lại.'
    } else if (updating) {
      needsReload.value = true; notice.value = 'Chưa xác định được kết quả cập nhật. Không gửi lại tự động. Hãy tải lại dữ liệu (chỉ đọc) hoặc kiểm tra danh sách trước khi sửa tiếp.'
    } else {
      notice.value = error.kind === 'network' ? 'Không thể kết nối tới máy chủ. Dữ liệu nhập vẫn được giữ.' : 'Không thể xác nhận thông tin lúc này. Dữ liệu nhập vẫn được giữ.'
    }
    focus(alert, ticket)
  } finally { if (live(ticket)) busy.value = false }
}
</script>

<template>
  <main class="registration" :data-step="step">
    <div class="page">
      <nav aria-label="Đường dẫn"><a href="#/">Trang chủ</a><span aria-hidden="true">/</span><a href="#/devices">Thiết bị</a><span aria-hidden="true">/</span><span aria-current="page">Sửa</span></nav>
      <h1>Sửa thiết bị</h1>
      <section class="panel" :aria-busy="busy">
        <ol aria-label="Các bước sửa"><li v-for="(label, key, i) in steps" :key="key" :aria-current="step === key ? 'step' : undefined"><span aria-hidden="true">{{ i + 1 }}</span>{{ label }}</li></ol>
        <div class="content">
          <h2 ref="title" tabindex="-1">{{ steps[step] }}</h2>
          <p v-if="notice" ref="alert" role="alert" tabindex="-1">{{ notice }}</p>
          <p v-if="busy && !loaded" role="status">Đang tải dữ liệu…</p>
          <button v-if="(!loaded || needsReload) && !busy" type="button" @click="load">Tải lại dữ liệu</button>

          <form v-if="loaded && !needsReload && step === 'edit'" ref="formElement" novalidate @submit.prevent="submit">
            <div class="fields">
              <div>
                <label for="code">{{ labels.code }} <span aria-hidden="true">*</span></label>
                <input id="code" v-model="form.code" :name="code" type="text" maxlength="6" :disabled="busy || loaded" autocapitalize="characters" autocomplete="off" spellcheck="false" :aria-invalid="!!errors.code" :aria-describedby="errors.code ? 'code-error' : 'code-hint'" @input="delete errors.code">
                <p v-if="errors.code" :id="code-error" class="error">{{ errors.code }}</p>
                <p v-else :id="code-hint" class="hint">{{ hints.code }}</p>
              </div>
              <div>
                <label for="device_type_id">{{ labels.device_type_id }} <span aria-hidden="true">*</span></label>
                <select id="device_type_id" v-model="form.device_type_id" :name="device_type_id" :disabled="busy" :aria-invalid="!!errors.device_type_id" :aria-describedby="errors.device_type_id ? 'device_type_id-error' : 'device_type_id-hint'" @input="delete errors.device_type_id">
                  <option value="">-- Chọn loại thiết bị --</option>
                  <option v-for="type in deviceTypes" :key="type.id" :value="type.id">{{ type.code }} — {{ type.name }}</option>
                </select>
                <p v-if="errors.device_type_id" :id="device_type_id-error" class="error">{{ errors.device_type_id }}</p>
                <p v-else :id="device_type_id-hint" class="hint">{{ hints.device_type_id }}</p>
              </div>
              <div>
                <label for="name">{{ labels.name }} <span aria-hidden="true">*</span></label>
                <input id="name" v-model="form.name" :name="name" type="text" maxlength="100" :disabled="busy" :aria-invalid="!!errors.name" :aria-describedby="errors.name ? 'name-error' : 'name-hint'" @input="delete errors.name">
                <p v-if="errors.name" :id="name-error" class="error">{{ errors.name }}</p>
                <p v-else :id="name-hint" class="hint">{{ hints.name }}</p>
              </div>
              <div>
                <label for="description">{{ labels.description }}</label>
                <textarea id="description" v-model="form.description" :name="description" rows="5" :disabled="busy" :aria-invalid="!!errors.description" :aria-describedby="errors.description ? 'description-error' : 'description-hint'" @input="delete errors.description"></textarea>
                <p v-if="errors.description" :id="description-error" class="error">{{ errors.description }}</p>
                <p v-else :id="description-hint" class="hint">{{ descriptionLength }} / 1000 ký tự</p>
              </div>
              <div>
                <label>{{ labels.available_flag }} <span aria-hidden="true">*</span></label>
                <div class="flag-row">
                  <label><input type="radio" v-model="form.available_flag" value="1" :disabled="busy" :aria-invalid="!!errors.available_flag" /> Không hỏng</label>
                  <label><input type="radio" v-model="form.available_flag" value="0" :disabled="busy" :aria-invalid="!!errors.available_flag" /> Hỏng</label>
                </div>
                <p v-if="errors.available_flag" class="error">{{ errors.available_flag }}</p>
                <p v-else class="hint">{{ hints.available_flag }}</p>
              </div>
              <div>
                <label for="current_image">Ảnh hiện tại</label>
                <div v-if="currentImage" class="image-row"><img class="preview" :src="`${backendOrigin}/web/device/${encodeURIComponent(currentImage)}`" :alt="`Ảnh hiện tại ${form.name}`" /><span class="image-label">{{ currentImage }}</span></div>
                <div v-else class="image-empty">Chưa có ảnh</div>
              </div>
              <div>
                <label for="new_image">Ảnh mới (để trống để giữ ảnh hiện tại)</label>
                <input id="new_image" ref="newImageInput" type="file" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif" :disabled="busy" @change="onNewImageChange" />
                <p v-if="errors.image" class="error">{{ errors.image }}</p>
                <img v-if="newImagePreview" class="preview" :src="newImagePreview" alt="Xem trước ảnh mới" />
              </div>
            </div>
            <div class="actions"><a href="#/devices">Hủy</a><button type="submit" :disabled="busy">{{ busy ? 'Đang kiểm tra…' : 'Xác nhận' }}</button></div>
          </form>

          <template v-else-if="loaded && !needsReload && step === 'confirm'">
            <dl>
              <dt>Mã thiết bị</dt><dd>{{ form.code }}</dd>
              <dt>Loại thiết bị</dt><dd>{{ deviceTypes.find(t => String(t.id) === form.device_type_id)?.code }} — {{ deviceTypes.find(t => String(t.id) === form.device_type_id)?.name }}</dd>
              <dt>Tên thiết bị</dt><dd>{{ form.name.trim() }}</dd>
              <dt>Mô tả</dt><dd>{{ form.description.trim() || 'Không có mô tả' }}</dd>
              <dt>Tình trạng</dt><dd>{{ form.available_flag === '1' ? 'Không hỏng' : 'Hỏng' }}</dd>
              <dt>Ảnh mới</dt><dd>{{ newImagePreview ? 'Đã chọn ảnh mới (sẽ thay thế ảnh hiện tại)' : 'Giữ ảnh hiện tại' }}</dd>
            </dl>
            <div class="actions"><a href="#/devices">Hủy</a><button class="secondary" type="button" :disabled="busy" @click="edit()">Sửa lại</button><button type="button" :disabled="busy" @click="submit">{{ busy ? 'Đang cập nhật…' : 'Cập nhật' }}</button></div>
          </template>
          <template v-else-if="loaded && step === 'done'"><p class="success" role="status">Bạn đã cập nhật thành công thiết bị.</p><a href="#/devices">Xem danh sách</a> · <a href="#/">Trở về trang chủ</a></template>
          <p v-if="needsReload && !busy"><a href="#/devices">Quay về tìm kiếm</a></p>
        </div>
      </section>
    </div>
  </main>
</template>

<style scoped>
.registration { padding: clamp(20px, 4vw, 42px) 16px; color: #17324d; }
.page {
  max-width: 680px;
  margin: 2rem auto;
  padding: 0 1rem;
  font-family: Arial, sans-serif;
}
.breadcrumbs { display: flex; flex-wrap: wrap; gap: 10px; font-size: 14px; color: #62758c; margin-bottom: 20px; }
.breadcrumbs a { color: #1a609f; }
h1 { color: #164e83; font-size: clamp(24px, 3vw, 30px); }
h2 { font-size: 20px; color: #214d78; }
.panel { padding: clamp(18px, 4vw, 32px); border: 1px solid #d8e3ef; border-radius: 12px; background: white; }
.fields { display: grid; gap: 1rem; }
.form-row, .fields > div { display: flex; flex-direction: column; gap: 4px; }
input, select, textarea { width: 100%; padding: 10px 12px; border: 1px solid #b9cde1; border-radius: 7px; color: #17324d; background: white; font: inherit; }
.flag-row { display: flex; gap: 20px; align-items: center; }
.image-row { display: flex; align-items: center; gap: 10px; }
.image-row img.preview { width: 80px; height: 60px; object-fit: cover; border: 1px solid #d8e3ef; border-radius: 8px; background: #edf4fb; }
.image-label { font-size: 0.85rem; color: #4b5563; word-break: break-all; }
.image-empty { font-size: 0.85rem; color: #6b7280; }
.actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 1rem; }
button { margin-top: .75rem; padding: .55rem .9rem; }
.error { color: #b00020; margin: 0; font-size: 0.85rem; }
.hint { font-size: 0.8rem; color: #6b7280; margin-top: 2px; }
.preview { max-width: 240px; max-height: 240px; object-fit: contain; }
dt { font-weight: 700; }
dd { margin: 0 0 .75rem; white-space: pre-wrap; }
.success { color: #10745a; background: #e4f7ef; padding: 10px 14px; border-radius: 6px; margin: 1rem 0; }
</style>
