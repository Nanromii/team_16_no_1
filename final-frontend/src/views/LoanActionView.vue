<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import api from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'
import { createLoanState } from '../composables/loanState.js'
import DeviceImage from '../components/DeviceImage.vue'
import ImageViewer from '../components/ImageViewer.vue'
import { resolveBackendOrigin } from '../utils/navigation.js'
const props = defineProps({ action: { type: String, required: true }, id: { type: Number, required: true }, modal: Boolean })
const emit = defineEmits(['complete', 'cancel', 'locked', 'reconcile'])
const identity = () => authSession.authenticated && authSession.role === 'user'
  ? `${authSession.account?.id}:${authSession.account?.logged_in_at}` : ''
const borrowing = computed(() => props.action === 'borrow')
const multipleImages = computed(() => props.modal)
const state = createLoanState({ action: props.action, id: props.id, api, verifySession: syncSession, identity,
  onSuccess: (message) => emit('complete', message), multipleImages: multipleImages.value })
const { detail, busy, error, errors, needsRead, uncertain, draft } = state
watch(() => busy.value || uncertain.value, (locked) => emit('locked', locked), { immediate: true, flush: 'sync' })
const title = computed(() => borrowing.value ? 'Mượn thiết bị' : 'Trả thiết bị')
const noteField = computed(() => borrowing.value ? 'borrow_note' : 'return_note')
const previews = ref([])
const imageError = computed(() => errors.value.image || errors.value.images || Object.entries(errors.value).find(([key]) => key.startsWith('images.'))?.[1])
const selectedFiles = computed(() => multipleImages.value ? draft.images : (draft.image ? [draft.image] : []))
const originalImages = computed(() => detail.value?.borrow_images || (detail.value?.borrow_image ? [detail.value.borrow_image] : []))
const failedOriginals = ref([])
watch(detail, () => { failedOriginals.value = [] })
function loanImageUrl(filename) {
  return typeof filename === 'string' && /^[a-zA-Z0-9_-]+\.(png|jpe?g)$/i.test(filename)
    ? `${resolveBackendOrigin()}/web/borrow/${encodeURIComponent(filename)}` : ''
}
const imageInput = ref(null)
const form = ref(null)
function releasePreview() { for (const item of previews.value) URL.revokeObjectURL(item.url); previews.value = [] }
watch(selectedFiles, (files) => {
  releasePreview()
  previews.value = files.map((file) => ({ name: file.name, url: URL.createObjectURL(file), broken: false }))
  if (!files.length && imageInput.value) imageInput.value.value = ''
})
watch(identity, state.invalidate, { flush: 'sync' })
function clearFieldError(field) {
  const remaining = { ...errors.value }
  delete remaining[field]
  errors.value = remaining
}
function selectImage(event) {
  if (multipleImages.value) draft.images = Array.from(event.target.files || [])
  else draft.image = event.target.files?.[0] || null
  errors.value = Object.fromEntries(Object.entries(errors.value).filter(([key]) => key !== 'image' && !key.startsWith('images')))
}
async function submit() {
  await state.submit()
  await nextTick()
  if (Object.keys(errors.value).length) form.value?.querySelector('[aria-invalid="true"]')?.focus()
}
onMounted(state.load)
onUnmounted(() => { state.dispose(); releasePreview() })
</script>

<template>
  <component :is="modal ? 'div' : 'main'" class="catalog-page loan-page" :class="{ 'modal-loan': modal }">
    <section class="catalog-panel" :aria-busy="busy">
      <div v-if="!modal" class="catalog-heading"><div><p class="eyebrow">NGƯỜI DÙNG · {{ borrowing ? 'NO17' : 'NO18' }}</p><h1>{{ title }}</h1></div>
        <button type="button" class="ui-button" @click="emit('cancel')">Về danh sách</button></div>
      <p v-if="busy" role="status">Đang {{ detail ? 'xử lý' : 'tải thông tin' }}…</p>
      <p v-if="error" class="ui-alert" role="alert">{{ error }}</p>
      <div v-if="!busy && needsRead && !uncertain" class="recovery">
        <p>Thông tin cần được xác minh lại. Quay về danh sách để kiểm tra kết quả trước khi thực hiện thao tác mới.</p>
        <button type="button" class="ui-button" @click="state.load">Đọc lại thông tin</button>
      </div>
      <div v-if="modal && uncertain" class="recovery">
        <p>Popup đang khóa để tránh gửi lặp. Đối soát sẽ xóa draft và đọc lại danh sách, không gửi lại yêu cầu mượn/trả.</p>
        <button type="button" class="ui-button" @click="emit('reconcile')">Đối soát danh sách</button>
      </div>
      <template v-if="detail">
        <section class="loan-summary" aria-label="Thông tin đã xác minh">
          <div v-if="borrowing" class="image-gallery">
            <DeviceImage v-for="image in (detail.device.images?.length ? detail.device.images : [detail.device.image])" :key="image?.id || 'empty'" :filename="image?.file_name" :name="detail.device.name" />
          </div>
          <div><h2>{{ detail.device.code }} — {{ detail.device.name }}</h2>
            <p v-if="borrowing">Người mượn: {{ detail.user.name }} · {{ detail.device.device_type.name }} · <strong>Mượn tối đa {{ detail.device.device_type.max_hours }} giờ</strong></p>
            <p v-else>Người mượn: {{ authSession.account?.name }} · Lượt #{{ detail.id }}</p>
          </div>
        </section>
        <div v-if="!borrowing" class="original-loan" aria-label="Thông tin lúc mượn chỉ đọc">
          <h3>Thông tin lúc mượn (chỉ đọc)</h3>
          <dl><dt>Phòng học</dt><dd>{{ detail.classroom.name }} ({{ detail.classroom.building }})</dd>
            <dt>Bắt đầu (UTC+7)</dt><dd>{{ detail.start_transaction_plan }}</dd>
            <dt>Kết thúc (UTC+7)</dt><dd>{{ detail.end_transaction_plan }}</dd>
            <dt>Ghi chú lúc mượn</dt><dd class="note-text">{{ detail.borrow_note || 'Không có ghi chú' }}</dd></dl>
          <p>Ảnh lúc mượn</p>
          <div v-if="originalImages.length" class="image-gallery">
            <template v-for="(image, index) in originalImages" :key="image.id">
              <ImageViewer v-if="!failedOriginals.includes(image.id)" :src="loanImageUrl(image.file_name)" :alt="`Ảnh thiết bị lúc mượn ${index + 1}`" :title="`Ảnh thiết bị lúc mượn ${index + 1}`">
                <img class="preview" :src="loanImageUrl(image.file_name)" :alt="`Ảnh thiết bị lúc mượn ${index + 1}`" @error="failedOriginals.push(image.id)">
              </ImageViewer>
              <p v-else role="img" aria-label="Không tải được ảnh lúc mượn">Không tải được ảnh {{ index + 1 }}</p>
            </template>
          </div>
          <p v-else role="img" aria-label="Không tải được ảnh lúc mượn">Không có ảnh xem được</p>
          <p>Thời điểm trả do máy chủ ghi nhận; không sửa thông tin mượn gốc.</p>
        </div>
        <form ref="form" novalidate @submit.prevent="submit">
          <fieldset :disabled="busy || needsRead"><legend>{{ borrowing ? 'Thông tin mượn' : 'Thông tin khi trả' }}</legend>
            <template v-if="borrowing">
              <label for="loan-classroom">Phòng học <span aria-hidden="true">*</span></label>
              <select id="loan-classroom" v-model="draft.classroom_id" required :aria-invalid="!!errors.classroom_id" :aria-describedby="errors.classroom_id ? 'loan-room-error' : undefined" @change="clearFieldError('classroom_id')">
                <option value="">Chọn phòng học</option><option v-for="room in detail.classrooms.items" :key="room.id" :value="String(room.id)">{{ room.name }} ({{ room.building }})</option>
              </select>
              <p v-if="!detail.classrooms.items.length">Chưa có phòng học. Không thể mượn lúc này.</p>
              <p v-if="errors.classroom_id" id="loan-room-error" class="field-error">{{ errors.classroom_id }}</p>
              <div class="date-grid"><div v-for="(label, field) in { start_transaction_plan: 'Thời gian bắt đầu', end_transaction_plan: 'Thời gian kết thúc' }" :key="field">
                <label :for="`loan-${field}`">{{ label }} (UTC+7) *</label>
                <input :id="`loan-${field}`" v-model="draft[field]" type="datetime-local" step="1" required :aria-invalid="!!errors[field]" :aria-describedby="errors[field] ? `error-${field}` : undefined" @input="clearFieldError(field)">
                <p v-if="errors[field]" :id="`error-${field}`" class="field-error">{{ errors[field] }}</p>
              </div></div>
            </template>
            <label for="loan-note">{{ borrowing ? 'Ghi chú lúc mượn' : 'Ghi chú lúc trả' }}</label>
            <textarea id="loan-note" v-model="draft.note" rows="4" :aria-invalid="!!errors[noteField]" :aria-describedby="errors[noteField] ? 'loan-note-count loan-note-error' : 'loan-note-count'" @input="clearFieldError(noteField)"></textarea>
            <small id="loan-note-count" :class="{ 'field-error': [...draft.note.trim()].length > 1000 }">{{ [...draft.note.trim()].length }}/1000 ký tự</small>
            <p v-if="errors[noteField]" id="loan-note-error" class="field-error">{{ errors[noteField] }}</p>
            <label for="loan-image">Ảnh {{ borrowing ? 'lúc mượn' : 'khi trả' }} *</label>
            <input id="loan-image" ref="imageInput" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" :multiple="multipleImages" required :aria-invalid="!!imageError" :aria-describedby="imageError ? 'loan-image-rule loan-image-error' : 'loan-image-rule'" @change="selectImage">
            <small id="loan-image-rule">{{ multipleImages ? 'Từ 1 đến 5 ảnh' : 'Một ảnh' }} jpg/jpeg/png, mỗi ảnh tối đa 5 MiB. Có thể chụp hoặc chọn ảnh trên điện thoại.</small>
            <p v-if="imageError" id="loan-image-error" class="field-error">{{ imageError }}</p>
            <div class="image-gallery">
              <figure v-for="(item, index) in previews" :key="item.url">
                <ImageViewer v-if="!item.broken" :src="item.url" :alt="`Xem trước ảnh ${index + 1}`" :title="`Ảnh xem trước ${index + 1}`">
                  <img class="preview" :src="item.url" :alt="`Xem trước ảnh ${index + 1}`" @error="item.broken = true">
                </ImageViewer>
                <p v-else>Không xem trước được ảnh. Hãy chọn lại ảnh hợp lệ.</p>
                <figcaption>{{ index + 1 }}. {{ item.name }}</figcaption>
              </figure>
            </div>
            <button type="submit" class="ui-button primary" :disabled="borrowing && !detail.classrooms.items.length">{{ borrowing ? 'Mượn' : 'Trả' }}</button>
          </fieldset>
          <button class="ui-button cancel" type="button" :disabled="modal && (busy || uncertain)" @click="emit('cancel')">Hủy</button>
          <p v-if="busy && detail" class="hint">Rời trang không hủy request đã gửi. Hãy đọc lại danh sách trước khi thao tác tiếp.</p>
        </form>
      </template>
    </section>
  </component>
</template>

<style scoped>
.modal-loan { padding: 0; }.modal-loan .catalog-panel { padding: 0; border: 0; box-shadow: none; }
.image-gallery { display: flex; flex-wrap: wrap; gap: 12px; min-width: 0; }figure { margin: 0; max-width: 100%; }figcaption { max-width: 200px; overflow-wrap: anywhere; font-size: 13px; }
.modal-loan { width: 100%; min-width: 0; }.modal-loan fieldset { min-width: 0; }.loan-summary > div:last-child { min-width: 0; }
.loan-page { max-width: 1000px; margin: auto; }.loan-summary { display: flex; align-items: center; gap: 18px; margin: 24px 0; }
h2 { font-size: 20px; overflow-wrap: anywhere; }fieldset { display: grid; gap: 10px; border: 1px solid #d6e2ef; border-radius: 8px; padding: 20px; }
label { display: block; font-weight: 600; margin-top: 8px; }input, select, textarea { width: 100%; min-width: 0; padding: 10px; border: 1px solid #b9cde1; border-radius: 7px; font: inherit; }
input[aria-invalid=true], textarea[aria-invalid=true], select[aria-invalid=true] { border-color: #b91c1c; }.field-error { color: #b91c1c; margin: 2px 0; }
.date-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }.preview { width: 200px; max-width: 100%; height: 150px; object-fit: contain; border: 1px solid #d6e2ef; }
.original-loan { background: #f1f6fc; padding: 16px; margin-bottom: 20px; border-radius: 8px; }dl { display: grid; grid-template-columns: 180px 1fr; gap: 10px; }dd { margin: 0; overflow-wrap: anywhere; }.note-text { white-space: pre-wrap; }.cancel { margin-top: 16px; }.hint, small { color: #52667b; }
@media(max-width: 760px) { .date-grid { grid-template-columns: 1fr; }dl { grid-template-columns: 1fr; }.loan-summary { flex-wrap: wrap; }fieldset { padding: 12px; }.catalog-panel { min-width: 0; } }
</style>
