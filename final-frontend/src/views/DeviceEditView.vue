<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'
import AppDialog from '../components/AppDialog.vue'
import ImageViewer from '../components/ImageViewer.vue'
import { parseDeviceEditHash, resolveBackendOrigin } from '../utils/navigation.js'

const props = defineProps({ id: { type: Number, default: null }, invalidRouteMessage: { type: String, default: '' } })
const emit = defineEmits(['not-found'])

const steps = { edit: 'Nhập thông tin', confirm: 'Xác nhận thông tin', done: 'Hoàn tất' }
const labels = { code: 'Mã thiết bị', device_type_id: 'Loại thiết bị', name: 'Tên thiết bị', description: 'Mô tả', available_flag: 'Tình trạng' }
const hints = { code: 'Đúng 6 ký tự A–Z/0–9, hai ký tự đầu bằng mã loại; bốn ký tự cuối có thể là chữ hoặc số.', device_type_id: 'Chọn loại thiết bị.', name: 'Tên riêng cho mỗi thiết bị, tối đa 100 ký tự.', description: 'Mô tả chi tiết, tối đa 1000 ký tự.', available_flag: 'Không hỏng: có thể mượn; Hỏng: không thể mượn.' }
const form = reactive({ code: '', device_type_id: '', name: '', description: '', available_flag: '1' })
const step = ref('edit'), errors = ref({}), notice = ref(''), busy = ref(false)
const loaded = ref(false), needsReload = ref(false), deviceTypes = ref([])
const optionsLoading = ref(false), optionsError = ref(''), blocked = ref(false)
let optionsRevision = 0
const suggestionError = ref(''), suggesting = ref(false)
let suggestionRevision = 0, codeRevision = 0
const title = ref(null), alert = ref(null), formElement = ref(null)
const existingImages = ref([])
const deletedImageIds = ref([])
const newImages = ref([])
const newImagePreviews = ref([])
const newImageInput = ref(null)
const retainedImages = computed(() => existingImages.value.filter(image => !deletedImageIds.value.includes(image.id)))
const finalImageCount = computed(() => retainedImages.value.length + newImages.value.length)
const imageError = computed(() => errors.value.images || errors.value.image || errors.value.delete_image_ids)
const backendOrigin = resolveBackendOrigin()
let revision = 0, active = true, owner = null
const identity = () => authSession.authenticated && authSession.role === 'admin'
  ? `${authSession.account?.id}:${authSession.account?.logged_in_at}` : null
function revokeNewImagePreviews() {
  for (const preview of newImagePreviews.value) URL.revokeObjectURL(preview)
  newImagePreviews.value = []
}
const descriptionLength = computed(() => [...form.description.normalize('NFC').trim()].length)
const live = ticket => active && ticket === revision && identity() === owner
  && owner !== null && parseDeviceEditHash(window.location.hash).id === props.id
function focus(target, ticket = revision) { nextTick(() => { if (live(ticket)) target.value?.focus() }) }
function clearDraft() {
  revision++; optionsRevision++; suggestionRevision++; suggesting.value = false; suggestionError.value = ''
  loaded.value = false; busy.value = false; needsReload.value = true
  optionsLoading.value = false; optionsError.value = ''; deviceTypes.value = []
  Object.assign(form, { code: '', device_type_id: '', name: '', description: '', available_flag: '1' })
  revokeNewImagePreviews()
  existingImages.value = []
  deletedImageIds.value = []
  newImages.value = []
  newImagePreviews.value = []
  if (newImageInput.value) newImageInput.value.value = ''
  errors.value = {}; step.value = 'edit'
}
watch(identity, (value, previous) => {
  if (previous !== undefined && value !== previous) {
    clearDraft(); notice.value = 'Phiên hoặc danh tính đã thay đổi. Hãy tải lại dữ liệu để bắt đầu mới.'
  }
}, { flush: 'sync' })
onBeforeUnmount(() => { active = false; clearDraft() })

async function verifyForbidden(ticket) {
  blocked.value = true; step.value = 'edit'
  notice.value = 'Phiên, quyền hoặc CSRF không còn hợp lệ. Hãy kiểm tra lại phiên trước khi xác nhận mới; thao tác không được tự gửi lại.'
  try { await syncSession() } catch { /* The shared store clears an unverifiable identity. */ }
  if (live(ticket)) focus(alert, ticket)
}
async function checkSession() {
  if (busy.value) return
  const ticket = revision
  busy.value = true
  try {
    await syncSession()
    if (!live(ticket)) return
    blocked.value = false; notice.value = ''
    if (!loaded.value) { busy.value = false; return load() }
  } catch { if (live(ticket)) notice.value = 'Không thể kiểm tra phiên. Hãy thử lại.' }
  finally { if (live(ticket)) busy.value = false }
}

async function loadDeviceTypes() {
  const ticket = revision, optionsTicket = ++optionsRevision
  optionsLoading.value = true; optionsError.value = ''
  try {
    const { data } = await api.get('device_type_options.php')
    if (!live(ticket) || optionsTicket !== optionsRevision) return
    if (!Array.isArray(data?.items) || data.items.some(t => !Number.isInteger(t.id) || !/^[A-Z]{2}$/.test(t.code) || typeof t.name !== 'string')) throw new ApiError('Danh sách loại không hợp lệ.', { kind: 'response' })
    deviceTypes.value = data.items
    if (!data.items.length) optionsError.value = 'Chưa có loại thiết bị. Hãy tạo loại rồi thử tải lại.'
  } catch (error) {
    if (!live(ticket) || optionsTicket !== optionsRevision) return
    if (error.status === 403) await verifyForbidden(ticket)
    else optionsError.value = 'Không thể tải loại thiết bị. Dữ liệu và ảnh đã chọn vẫn được giữ. Hãy thử tải lại.'
  } finally { if (live(ticket) && optionsTicket === optionsRevision) optionsLoading.value = false }
}

function publicItem(data) {
  return data && data.id === props.id && typeof data.code === 'string'
    && /^[A-Z0-9]{6}$/.test(data.code) && typeof data.name === 'string'
    && typeof data.description === 'string' && (data.available_flag === 0 || data.available_flag === 1)
    && Number.isInteger(data.device_type_id) && data.device_type_id > 0
    && ['free', 'borrowed'].includes(data.loan_status)
    && Array.isArray(data.images)
    && data.images.length <= 10
    && new Set(data.images.map(image => image?.id)).size === data.images.length
    && data.images.every((image, index) => image && Number.isSafeInteger(image.id) && image.id > 0
      && typeof image.file_name === 'string' && /^[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)$/i.test(image.file_name)
      && Number.isSafeInteger(image.sort_order) && image.sort_order > 0
      && (index === 0 || data.images[index - 1].sort_order < image.sort_order))
    && (data.images.length === 0 ? data.image === null : data.image
      && ['id', 'file_name', 'sort_order'].every(key => data.image[key] === data.images[0][key]))
}

function matchingUpdatedImages(images) {
  const retained = retainedImages.value, originalIds = new Set(existingImages.value.map(image => image.id))
  const maxOrder = Math.max(0, ...existingImages.value.map(image => image.sort_order))
  return images.length === finalImageCount.value && images.every((image, index) => index < retained.length
    ? ['id', 'file_name', 'sort_order'].every(key => image[key] === retained[index][key])
    : !originalIds.has(image.id) && image.sort_order === maxOrder + index - retained.length + 1)
}

async function load() {
  clearDraft(); owner = identity(); blocked.value = false; const ticket = revision
  if (props.id === null || !live(ticket)) return
  busy.value = true; notice.value = ''
  try {
    await syncSession()
    if (!live(ticket)) return
    await loadDeviceTypes()
    if (!live(ticket) || blocked.value) return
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
    existingImages.value = data.images.map(image => ({ ...image }))
    deletedImageIds.value = []
    newImages.value = []
    revokeNewImagePreviews()
    loaded.value = true; needsReload.value = false
    focus(title, ticket)
  } catch (error) {
    if (!live(ticket)) return
    if (error.status === 404 && error.kind === 'http') return emit('not-found')
    if (error.status === 403) return await verifyForbidden(ticket)
    notice.value = error.kind === 'network' ? 'Không thể kết nối để tải thiết bị. Hãy thử tải lại.' : 'Không thể tải dữ liệu thiết bị. Hãy kiểm tra phiên và thử tải lại.'
    focus(alert, ticket)
  } finally { if (live(ticket)) busy.value = false }
}
watch(() => props.id, load, { immediate: true })
async function suggestCode() {
  const ticket = revision, request = ++suggestionRevision, inputRevision = codeRevision, typeId = form.device_type_id
  if (!loaded.value || !live(ticket) || !typeId) { suggesting.value = false; suggestionError.value = ''; return }
  suggesting.value = true; suggestionError.value = ''
  try {
    const { data } = await api.get('devices.php', { suggest_code: 1, device_type_id: typeId })
    if (!live(ticket) || request !== suggestionRevision || form.device_type_id !== typeId) return
    if (!/^[A-Z0-9]{6}$/.test(data?.code) || !data.code.startsWith(deviceTypes.value.find(t => String(t.id) === typeId)?.code)) throw new ApiError('Mã gợi ý không hợp lệ.', { kind: 'response' })
    if (codeRevision === inputRevision) { form.code = data.code; delete errors.value.code }
  } catch (error) {
    if (!live(ticket) || request !== suggestionRevision) return
    if (error.status === 403) await verifyForbidden(ticket)
    else suggestionError.value = 'Không thể lấy mã gợi ý. Bạn có thể tự nhập mã hoặc thử lại.'
  } finally { if (live(ticket) && request === suggestionRevision) suggesting.value = false }
}

function edit(issues = {}) {
  step.value = 'edit'; errors.value = issues; notice.value = ''
  const ticket = revision
  nextTick(() => {
    if (!live(ticket)) return
    const field = Object.keys(issues)[0] || 'code'
    const name = ['images', 'image', 'delete_image_ids'].includes(field) ? 'images[]' : field
    const control = formElement.value?.elements.namedItem(name)
    if (typeof control?.focus === 'function') control.focus()
    else control?.[0]?.focus()
  })
}

function validate() {
  const issues = {}
  if (!form.code) issues.code = 'Hãy nhập mã thiết bị.'
  else if (!/^[A-Z0-9]{6}$/.test(form.code)) issues.code = 'Mã thiết bị phải đúng 6 ký tự, chữ in hoa A–Z hoặc chữ số 0–9.'
  const type = deviceTypes.value.find(t => String(t.id) === form.device_type_id)
  if (!type) issues.device_type_id = 'Hãy chọn loại thiết bị.'
  else if (/^[A-Z0-9]{6}$/.test(form.code) && !form.code.startsWith(type.code)) issues.code = 'Hai ký tự đầu phải bằng mã loại thiết bị.'
  const name = form.name.normalize('NFC').trim()
  if (!name) issues.name = 'Hãy nhập tên thiết bị.'
  else if ([...name].length > 100) issues.name = 'Không nhập quá 100 ký tự.'
  if (!form.description.trim()) issues.description = 'Hãy nhập mô tả.'
  else if (descriptionLength.value > 1000) issues.description = 'Không nhập quá 1000 ký tự.'
  const finalCount = finalImageCount.value
  if (new Set(deletedImageIds.value).size !== deletedImageIds.value.length
    || deletedImageIds.value.some(id => !Number.isSafeInteger(id) || !existingImages.value.some(image => image.id === id))) issues.delete_image_ids = 'Lựa chọn ảnh cần xóa không hợp lệ. Hãy kiểm tra lại.'
  if (finalCount < 1) issues.images = 'Thiết bị phải giữ hoặc thêm ít nhất 1 ảnh.'
  else if (finalCount > 10) issues.images = 'Thiết bị chỉ được giữ hoặc thêm tối đa 10 ảnh.'
  for (let index = 0; index < newImages.value.length; index++) {
    const file = newImages.value[index], extension = file.name.split('.').pop()?.toLowerCase()
    if (!['jpg', 'jpeg', 'png', 'gif'].includes(extension) || !['image/jpeg', 'image/png', 'image/gif'].includes(file.type)) issues.images = `Ảnh thứ ${index + 1}: phải là ảnh jpg, jpeg, png hoặc gif.`
    else if (file.size < 1) issues.images = `Ảnh thứ ${index + 1}: dung lượng ảnh không hợp lệ.`
    else if (file.size > 2 * 1024 * 1024) issues.images = `Ảnh thứ ${index + 1}: không vượt quá 2 MiB.`
  }
  if (!['0', '1'].includes(form.available_flag)) issues.available_flag = 'Hãy chọn tình trạng thiết bị.'
  return issues
}

function onNewImageChange(event) {
  if (busy.value) return
  revokeNewImagePreviews()
  newImages.value = Array.from(event.target.files ?? [])
  newImagePreviews.value = newImages.value.map(file => URL.createObjectURL(file))
  delete errors.value.images
  delete errors.value.image
}

function toggleDeleteImage(imageId) {
  if (busy.value || !Number.isSafeInteger(imageId) || !existingImages.value.some(image => image.id === imageId)) return
  const index = deletedImageIds.value.indexOf(imageId)
  if (index >= 0) deletedImageIds.value.splice(index, 1)
  else deletedImageIds.value.push(imageId)
  delete errors.value.images
  delete errors.value.delete_image_ids
}

async function submit() {
  if (busy.value || suggesting.value || optionsLoading.value || optionsError.value || blocked.value || !live(revision) || !loaded.value || needsReload.value || step.value === 'done') return
  const issues = validate()
  if (Object.keys(issues).length) return edit(issues)

  const updating = step.value === 'confirm', ticket = revision, id = props.id
  const payload = new FormData()
  payload.set('step', updating ? 'update' : 'validate')
  payload.set('code', form.code)
  payload.set('device_type_id', form.device_type_id)
  payload.set('name', form.name.normalize('NFC').trim())
  payload.set('description', form.description.normalize('NFC').trim())
  payload.set('available_flag', form.available_flag)
  for (const id of deletedImageIds.value) payload.append('delete_image_ids[]', String(id))
  for (const file of newImages.value) payload.append('images[]', file)

  busy.value = true; notice.value = ''; errors.value = {}
  try {
    await syncSession()
    if (!live(ticket)) return
    const { code, data } = await api.post('devices.php', payload, { id })
    if (!live(ticket)) return
    if (code !== 200 || (updating ? !publicItem(data)
      || ['code', 'name', 'description', 'device_type_id', 'available_flag'].some(key => String(data[key]) !== payload.get(key))
      || !matchingUpdatedImages(data.images)
      : data?.valid !== true)) {
      throw new ApiError('Phản hồi không hợp lệ.', { kind: 'response' })
    }
    if (updating) {
      revokeNewImagePreviews()
      newImages.value = []
      deletedImageIds.value = []
      step.value = 'done'; focus(title, ticket)
    } else {
      form.name = payload.get('name'); form.description = payload.get('description')
      step.value = 'confirm'; focus(title, ticket)
    }
  } catch (error) {
    if (!live(ticket)) return
    if (error.kind === 'http' && error.status === 422) {
      const fields = Object.fromEntries(Object.entries(error.errors).filter(([key, value]) => (key in labels || ['image', 'images', 'delete_image_ids'].includes(key)) && typeof value === 'string'))
      edit(fields); notice.value = 'Vui lòng kiểm tra lại thông tin.'
      return
    } else if (error.kind === 'http' && error.status === 404) {
      needsReload.value = true; notice.value = 'Thiết bị đã bị xóa. Hãy tải lại dữ liệu để trở về tìm kiếm.'
    } else if (error.kind === 'http' && error.status === 409) {
      needsReload.value = true; notice.value = `${error.message} Hãy tải lại dữ liệu hiện hành trước khi sửa tiếp.`
      errors.value = error.errors
    } else if (error.status === 403) {
      await verifyForbidden(ticket); return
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
      <nav class="breadcrumbs" aria-label="Đường dẫn"><a href="#/">Trang chủ</a><span aria-hidden="true">/</span><a href="#/devices">Thiết bị</a><span aria-hidden="true">/</span><span aria-current="page">Sửa</span></nav>
      <h1>Sửa thiết bị</h1>
      <section v-if="id === null" class="panel" role="alert"><p>{{ invalidRouteMessage || 'ID thiết bị không hợp lệ.' }}</p><a href="#/devices">Quay về tìm kiếm</a></section>
      <section v-else class="panel" :aria-busy="busy">
        <ol aria-label="Các bước sửa"><li v-for="(label, key, i) in steps" :key="key" :aria-current="step === key ? 'step' : undefined"><span aria-hidden="true">{{ i + 1 }}</span>{{ label }}</li></ol>
        <div class="content">
          <h2 ref="title" tabindex="-1">{{ steps[step] }}</h2>
          <p v-if="notice" ref="alert" role="alert" tabindex="-1">{{ notice }}</p>
          <p v-if="busy && !loaded" role="status">Đang tải dữ liệu…</p>
          <button v-if="blocked && !busy" type="button" @click="checkSession">Kiểm tra lại phiên</button>
          <button v-else-if="(!loaded || needsReload) && !busy" type="button" @click="load">Tải lại dữ liệu</button>
          <p v-if="optionsLoading" role="status">Đang tải loại thiết bị…</p>
          <p v-if="optionsError" role="alert">{{ optionsError }}</p>
          <button v-if="optionsError && !blocked" type="button" :disabled="optionsLoading || busy" @click="loadDeviceTypes">Tải lại loại thiết bị</button>

          <form v-if="loaded" v-show="!needsReload && !blocked && step === 'edit'" ref="formElement" novalidate @submit.prevent="submit">
            <div class="fields">
              <div>
                <label for="code">{{ labels.code }} <span aria-hidden="true">*</span></label>
                <input id="code" v-model="form.code" name="code" type="text" maxlength="6" :disabled="busy" autocapitalize="characters" autocomplete="off" spellcheck="false" :aria-invalid="!!errors.code" :aria-describedby="errors.code ? 'code-error' : 'code-hint'" @input="codeRevision++; delete errors.code">
                <p v-if="errors.code" id="code-error" class="error">{{ errors.code }}</p>
                <p v-else id="code-hint" class="hint">{{ hints.code }} Gợi ý không giữ chỗ.</p>
                <p v-if="suggesting" role="status">Đang lấy mã gợi ý…</p><p v-if="suggestionError" role="alert">{{ suggestionError }}</p>
                <button v-if="suggestionError" type="button" :disabled="busy || suggesting" @click="suggestCode">Thử lại gợi ý mã</button>
              </div>
              <div>
                <label for="device_type_id">{{ labels.device_type_id }} <span aria-hidden="true">*</span></label>
                <select id="device_type_id" v-model="form.device_type_id" name="device_type_id" :disabled="busy || optionsLoading || !!optionsError" :aria-invalid="!!errors.device_type_id" :aria-describedby="errors.device_type_id ? 'device_type_id-error' : 'device_type_id-hint'" @change="delete errors.device_type_id; suggestCode()">
                  <option value="">-- Chọn loại thiết bị --</option>
                  <option v-for="type in deviceTypes" :key="type.id" :value="String(type.id)">{{ type.code }} — {{ type.name }}</option>
                </select>
                <p v-if="errors.device_type_id" id="device_type_id-error" class="error">{{ errors.device_type_id }}</p>
                <p v-else id="device_type_id-hint" class="hint">{{ hints.device_type_id }}</p>
              </div>
              <div>
                <label for="name">{{ labels.name }} <span aria-hidden="true">*</span></label>
                <input id="name" v-model="form.name" name="name" type="text" :disabled="busy" :aria-invalid="!!errors.name" :aria-describedby="errors.name ? 'name-error' : 'name-hint'" @input="delete errors.name">
                <p v-if="errors.name" id="name-error" class="error">{{ errors.name }}</p>
                <p v-else id="name-hint" class="hint">{{ hints.name }}</p>
              </div>
              <div>
                <label for="description">{{ labels.description }}</label>
                <textarea id="description" v-model="form.description" name="description" rows="5" :disabled="busy" :aria-invalid="!!errors.description" :aria-describedby="errors.description ? 'description-error' : 'description-hint'" @input="delete errors.description"></textarea>
                <p v-if="errors.description" id="description-error" class="error">{{ errors.description }}</p>
                <p v-else id="description-hint" class="hint">{{ descriptionLength }} / 1000 ký tự</p>
              </div>
              <div>
                <label>{{ labels.available_flag }} <span aria-hidden="true">*</span></label>
                <div class="flag-row">
                  <label><input type="radio" v-model="form.available_flag" id="available_flag-1" name="available_flag" value="1" :disabled="busy" :aria-invalid="!!errors.available_flag" /> Không hỏng</label>
                  <label><input type="radio" v-model="form.available_flag" id="available_flag-0" name="available_flag" value="0" :disabled="busy" :aria-invalid="!!errors.available_flag" /> Hỏng</label>
                </div>
                <p v-if="errors.available_flag" class="error">{{ errors.available_flag }}</p>
                <p v-else class="hint">{{ hints.available_flag }}</p>
              </div>
              <fieldset :aria-invalid="!!imageError" :aria-describedby="imageError ? 'images-error image-count image-hint' : 'image-count image-hint'">
                <legend>Ảnh thiết bị (tối đa 10 ảnh)</legend>
                <p id="image-hint" class="hint">Chọn Xóa cho từng ảnh. Không thay đổi khi không chọn ảnh mới và không chọn Xóa. Ảnh giữ nguyên thứ tự; ảnh mới được thêm cuối theo thứ tự đã chọn.</p>
                <p id="image-count" role="status">Giữ {{ retainedImages.length }} ảnh; xóa {{ deletedImageIds.length }} ảnh; thêm {{ newImages.length }} ảnh; tổng cuối {{ finalImageCount }} / 10 ảnh.</p>
                <div v-for="image in existingImages" :key="image.id" class="image-row">
                  <ImageViewer :src="`${backendOrigin}/web/device/${encodeURIComponent(image.file_name)}`" :alt="`Ảnh thiết bị ${image.sort_order}`" :title="`Ảnh thiết bị ${image.sort_order}`">
                    <img class="preview" :src="`${backendOrigin}/web/device/${encodeURIComponent(image.file_name)}`" :alt="`Ảnh thiết bị ${image.sort_order}`" />
                  </ImageViewer>
                  <span class="image-label">Ảnh {{ image.sort_order }}</span>
                  <button type="button" class="secondary" :aria-label="`${deletedImageIds.includes(image.id) ? 'Bỏ chọn xóa' : 'Xóa'} ảnh ${image.sort_order}`" :aria-pressed="deletedImageIds.includes(image.id)" :disabled="busy" @click="toggleDeleteImage(image.id)">
                    {{ deletedImageIds.includes(image.id) ? 'Bỏ chọn Xóa' : 'Xóa' }}
                  </button>
                </div>
                <p v-if="!existingImages.length" class="image-empty">Chưa có ảnh</p>
                <label for="new_image">Thêm ảnh mới</label>
                <input id="new_image" name="images[]" ref="newImageInput" type="file" multiple accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif" :disabled="busy" :aria-invalid="!!imageError" :aria-describedby="imageError ? 'images-error image-hint' : 'image-hint'" @change="onNewImageChange" />
                <p v-if="imageError" id="images-error" class="error" role="alert">{{ imageError }}</p>
                <div v-if="newImagePreviews.length" class="new-image-list">
                  <ImageViewer v-for="(preview, index) in newImagePreviews" :key="preview" :src="preview" :alt="`Xem trước ảnh mới ${index + 1}`" :title="`Ảnh thiết bị mới ${index + 1}`">
                    <img class="preview" :src="preview" :alt="`Xem trước ảnh mới ${index + 1}`" />
                  </ImageViewer>
                </div>
              </fieldset>
            </div>
            <div class="actions"><a href="#/devices">Hủy</a><button type="submit" :disabled="busy || optionsLoading || !!optionsError || suggesting">{{ busy ? 'Đang kiểm tra…' : 'Xác nhận' }}</button></div>
          </form>

          <AppDialog v-if="loaded && !needsReload && !blocked && step === 'confirm'" title="Xác nhận cập nhật thiết bị" :busy="busy" @close="edit()">
            <dl>
              <dt>Mã thiết bị</dt><dd>{{ form.code }}</dd>
              <dt>Loại thiết bị</dt><dd>{{ deviceTypes.find(t => String(t.id) === form.device_type_id)?.code }} — {{ deviceTypes.find(t => String(t.id) === form.device_type_id)?.name }}</dd>
              <dt>Tên thiết bị</dt><dd>{{ form.name.trim() }}</dd>
              <dt>Mô tả</dt><dd>{{ form.description.trim() || 'Không có mô tả' }}</dd>
              <dt>Tình trạng</dt><dd>{{ form.available_flag === '1' ? 'Không hỏng' : 'Hỏng' }}</dd>
              <dt>Thay đổi ảnh</dt><dd>Giữ {{ retainedImages.length }} ảnh; xóa {{ deletedImageIds.length }} ảnh; thêm {{ newImages.length }} ảnh; tổng cuối {{ finalImageCount }} ảnh</dd>
              <dt>Ảnh giữ lại</dt><dd>{{ retainedImages.map(image => `Ảnh ${image.sort_order}`).join(', ') || 'Không có' }}</dd>
              <dt>Ảnh mới (thêm cuối)</dt><dd>{{ newImages.map(file => file.name).join(', ') || 'Không có' }}</dd>
            </dl>
            <template #actions><button class="secondary" type="button" :disabled="busy" @click="edit()">Sửa lại</button><button type="button" :disabled="busy" @click="submit">{{ busy ? 'Đang cập nhật…' : 'Cập nhật' }}</button></template>
          </AppDialog>
          <template v-if="loaded && step === 'done'"><p class="success" role="status">Bạn đã cập nhật thành công thiết bị.</p><a href="#/devices">Xem danh sách</a> · <a href="#/">Trở về trang chủ</a></template>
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
.fields { display: grid; gap: 1rem; min-width: 0; }
.fields > *, fieldset, input, select, textarea { box-sizing: border-box; min-width: 0; max-width: 100%; }
.flag-row { flex-wrap: wrap; }
button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible, a:focus-visible { outline: 3px solid #2674bf; outline-offset: 3px; }
.form-row, .fields > div { display: flex; flex-direction: column; gap: 4px; }
input, select, textarea { width: 100%; padding: 10px 12px; border: 1px solid #b9cde1; border-radius: 7px; color: #17324d; background: white; font: inherit; }
.flag-row { display: flex; gap: 20px; align-items: center; }
.image-row { display: flex; align-items: center; gap: 10px; }
.image-row img.preview { width: 80px; height: 60px; object-fit: cover; border: 1px solid #d8e3ef; border-radius: 8px; background: #edf4fb; }
.image-label { font-size: 0.85rem; color: #4b5563; word-break: break-all; }
.image-empty { font-size: 0.85rem; color: #6b7280; }
.actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 1rem; }
button { margin-top: .75rem; padding: .55rem .9rem; font: inherit; }
.actions { align-items: center; }
.actions button { margin-top: 0; border: 0; border-radius: 8px; min-height: 44px; background: #1a609f; color: white; font-weight: 600; cursor: pointer; }
.actions a { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: .55rem .9rem; border: 1px solid #b9cde1; border-radius: 8px; text-decoration: none; color: #214d78; }
button:disabled { opacity: .6; cursor: wait; }
.error { color: #b00020; margin: 0; font-size: 0.85rem; }
.hint { font-size: 0.8rem; color: #6b7280; margin-top: 2px; }
.preview { max-width: 240px; max-height: 240px; object-fit: contain; }
dt { font-weight: 700; }
dd { margin: 0 0 .75rem; white-space: pre-wrap; overflow-wrap: anywhere; }
.panel > ol { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); list-style: none; padding: 0; gap: 8px; }
.panel > ol li { padding: 10px 4px; text-align: center; font-size: 13px; border-bottom: 3px solid #edf3f9; }
.panel > ol li[aria-current] { color: #1a609f; border-color: #1a609f; font-weight: 700; }
.panel > ol li span { display: block; }
.flag-row input { width: auto; }
.image-row { flex-wrap: wrap; }
fieldset { border: 1px solid #d8e3ef; border-radius: 8px; padding: 12px; display: grid; gap: 10px; }
fieldset legend { padding: 0 6px; font-weight: 700; color: #214d78; }
.image-row button.secondary { margin: 0; min-height: 44px; border: 1px solid #b9cde1; border-radius: 8px; background: white; color: #214d78; }
.new-image-list { display: flex; flex-wrap: wrap; gap: 10px; }
.new-image-list .preview { width: 120px; height: 90px; border: 1px solid #d8e3ef; border-radius: 8px; }
@media (max-width: 600px) { .page { padding: 0; margin: 0 auto; } .actions > * { flex: 1 1 100%; } }
.success { color: #10745a; background: #e4f7ef; padding: 10px 14px; border-radius: 6px; margin: 1rem 0; }
</style>
