<script setup>
import { computed, nextTick, onUnmounted, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'

const props = defineProps({ id: { type: Number, required: true } })
const emit = defineEmits(['not-found'])
const steps = { edit: 'Nhập thông tin', confirm: 'Xác nhận thông tin', done: 'Hoàn tất' }
const labels = { code: 'Mã loại', name: 'Tên loại', max_hours: 'Số giờ mượn tối đa', description: 'Mô tả' }
const hints = { code: 'Đúng 2 chữ in hoa A–Z, ví dụ MC.', name: 'Tên riêng cho mỗi loại, tối đa 50 ký tự.', max_hours: 'Từ 1 đến 168 giờ (7 ngày), chỉ áp dụng cho lượt mượn tương lai.' }
const form = reactive({ code: '', name: '', max_hours: '', description: '' })
const step = ref('edit'), errors = ref({}), notice = ref(''), busy = ref(false)
const loaded = ref(false), needsReload = ref(false), deviceCount = ref(0)
const title = ref(null), alert = ref(null), formElement = ref(null)
let revision = 0, active = true, owner = null
const identity = () => authSession.authenticated && authSession.role === 'admin'
  ? `${authSession.account?.id}:${authSession.account?.logged_in_at}` : null
const descriptionLength = computed(() => [...form.description.trim()].length)
const live = ticket => active && ticket === revision && identity() === owner
  && window.location.hash === `#/device-types/${props.id}/edit`
function focus(target, ticket = revision) { nextTick(() => { if (live(ticket)) target.value?.focus() }) }
function clearDraft() {
  revision++; loaded.value = false; busy.value = false; needsReload.value = true
  Object.assign(form, { code: '', name: '', max_hours: '', description: '' })
  errors.value = {}; step.value = 'edit'; deviceCount.value = 0
}
watch(identity, (value, previous) => {
  if (previous !== undefined && value !== previous) {
    clearDraft(); notice.value = 'Phiên hoặc danh tính đã thay đổi. Hãy tải lại dữ liệu để bắt đầu mới.'
  }
}, { flush: 'sync' })
onUnmounted(() => { active = false; clearDraft() })
function publicItem(data) {
  return data && data.id === props.id && Number.isInteger(data.max_hours) && data.max_hours >= 1 && data.max_hours <= 168
    && Number.isInteger(data.device_count) && data.device_count >= 0 && /^[A-Z]{2}$/.test(data.code)
    && typeof data.name === 'string' && typeof data.description === 'string'
}
async function load() {
  clearDraft(); owner = identity(); const ticket = revision
  busy.value = true; notice.value = ''
  try {
    await syncSession()
    if (!live(ticket)) return
    const { code, data } = await api.get('device_types.php', { id: props.id })
    if (!live(ticket)) return
    if (code !== 200 || !publicItem(data)) throw new ApiError('Dữ liệu không hợp lệ.', { kind: 'response' })
    Object.assign(form, { code: data.code, name: data.name, max_hours: String(data.max_hours), description: data.description })
    deviceCount.value = data.device_count; loaded.value = true; needsReload.value = false
    focus(title, ticket)
  } catch (error) {
    if (!live(ticket)) return
    if (error.status === 404 && error.kind === 'http') return emit('not-found')
    notice.value = error.kind === 'network' ? 'Không thể kết nối để tải loại thiết bị. Hãy thử tải lại.' : 'Không thể tải dữ liệu loại thiết bị. Hãy kiểm tra phiên và thử tải lại.'
    focus(alert, ticket)
  } finally { if (live(ticket)) busy.value = false }
}
watch(() => props.id, load, { immediate: true })
function edit(issues = {}) {
  step.value = 'edit'; errors.value = issues; notice.value = ''
  const ticket = revision
  nextTick(() => {
    if (live(ticket)) formElement.value?.elements.namedItem(Object.keys(issues)[0] || (deviceCount.value ? 'name' : 'code'))?.focus()
  })
}
function validate() {
  const issues = {}
  if (!form.code) issues.code = 'Hãy nhập mã loại.'
  else if (!/^[A-Z]{2}$/.test(form.code)) issues.code = 'Mã loại phải gồm đúng 2 chữ in hoa.'
  if (!form.name.trim()) issues.name = 'Hãy nhập tên loại.'
  else if ([...form.name.trim()].length > 50) issues.name = 'Không nhập quá 50 ký tự.'
  if (!form.max_hours) issues.max_hours = 'Hãy nhập số giờ mượn tối đa.'
  else if (!/^\d+$/.test(form.max_hours) || Number(form.max_hours) < 1 || Number(form.max_hours) > 168) issues.max_hours = 'Số giờ phải là số nguyên từ 1 đến 168 (7 ngày).'
  if (descriptionLength.value > 500) issues.description = 'Không nhập quá 500 ký tự.'
  return issues
}
async function submit() {
  if (busy.value || !loaded.value || needsReload.value || identity() !== owner || step.value === 'done') return
  const issues = validate()
  if (Object.keys(issues).length) return edit(issues)
  const updating = step.value === 'confirm', ticket = revision, id = props.id
  const payload = { step: updating ? 'update' : 'validate', code: form.code, name: form.name.trim(), max_hours: Number(form.max_hours), description: form.description.trim() }
  busy.value = true; notice.value = ''; errors.value = {}
  try {
    // Same ordered lifecycle as App/login/logout; never send a previous identity's draft.
    await syncSession()
    if (!live(ticket)) return
    const { code, data } = await api.put('device_types.php', payload, { id })
    if (!live(ticket)) return
    if (code !== 200 || (updating ? !publicItem(data) || ['code', 'name', 'max_hours', 'description'].some(key => data[key] !== payload[key]) : data?.valid !== true)) {
      throw new ApiError('Phản hồi không hợp lệ.', { kind: 'response' })
    }
    step.value = updating ? 'done' : 'confirm'; focus(title, ticket)
  } catch (error) {
    if (!live(ticket)) return
    if (error.kind === 'http' && error.status === 422) {
      const fields = Object.fromEntries(Object.entries(error.errors).filter(([key, value]) => key in labels && typeof value === 'string'))
      edit(fields); notice.value = 'Vui lòng kiểm tra lại thông tin.'
      return // Keep focus on the invalid field, not a later generic alert.
    } else if (error.kind === 'http' && error.status === 404) {
      needsReload.value = true; notice.value = 'Loại thiết bị đã bị xóa. Hãy tải lại dữ liệu để trở về tìm kiếm.'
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
      <nav aria-label="Đường dẫn"><a href="#/">Trang chủ</a><span aria-hidden="true">/</span><a href="#/device-types">Loại thiết bị</a><span aria-hidden="true">/</span><span aria-current="page">Sửa</span></nav>
      <h1>Sửa loại thiết bị</h1>
      <section class="panel" :aria-busy="busy">
        <ol aria-label="Các bước sửa"><li v-for="(label, key, i) in steps" :key="key" :aria-current="step === key ? 'step' : undefined"><span aria-hidden="true">{{ i + 1 }}</span>{{ label }}</li></ol>
        <div class="content">
          <h2 ref="title" tabindex="-1">{{ steps[step] }}</h2>
          <p v-if="notice" ref="alert" role="alert" tabindex="-1">{{ notice }}</p>
          <p v-if="busy && !loaded" role="status">Đang tải dữ liệu…</p>
          <button v-if="(!loaded || needsReload) && !busy" type="button" @click="load">Tải lại dữ liệu</button>
          <form v-if="loaded && !needsReload && step === 'edit'" ref="formElement" novalidate @submit.prevent="submit">
            <div class="fields">
              <div v-for="(hint, key) in hints" :key="key" :class="key">
                <label :for="key">{{ labels[key] }} <span aria-hidden="true">*</span></label>
                <input :id="key" v-model="form[key]" :name="key" type="text" required :disabled="busy || (key === 'code' && deviceCount > 0)" :inputmode="key === 'max_hours' ? 'numeric' : 'text'" autocapitalize="off" autocomplete="off" :spellcheck="false" :aria-invalid="!!errors[key]" :aria-describedby="errors[key] ? `${key}-error` : `${key}-hint`" @input="delete errors[key]">
                <p v-if="errors[key]" :id="`${key}-error`" class="error">{{ errors[key] }}</p>
                <p v-else :id="`${key}-hint`" class="hint">{{ key === 'code' && deviceCount > 0 ? 'Loại đang có thiết bị nên không thể đổi mã. Các trường khác vẫn sửa được.' : hint }}</p>
              </div>
              <div class="description"><label for="description">Mô tả <small>(không bắt buộc)</small></label><textarea id="description" v-model="form.description" name="description" rows="5" :disabled="busy" :aria-invalid="!!errors.description" :aria-describedby="errors.description ? 'description-error' : 'description-hint'" @input="delete errors.description"></textarea><p v-if="errors.description" id="description-error" class="error">{{ errors.description }}</p><p v-else id="description-hint" class="hint" :class="{ error: descriptionLength > 500 }">{{ descriptionLength }} / 500 ký tự</p></div>
            </div>
            <div class="actions"><a href="#/device-types">Hủy</a><button type="submit" :disabled="busy">{{ busy ? 'Đang kiểm tra…' : 'Xác nhận' }}</button></div>
          </form>
          <template v-else-if="loaded && !needsReload && step === 'confirm'">
            <dl><dt>Mã loại</dt><dd>{{ form.code }}</dd><dt>Tên loại</dt><dd>{{ form.name.trim() }}</dd><dt>Số giờ mượn tối đa</dt><dd>{{ Number(form.max_hours) }} giờ</dd><dt>Mô tả</dt><dd>{{ form.description.trim() || 'Không có mô tả' }}</dd></dl>
            <div class="actions"><a href="#/device-types">Hủy</a><button class="secondary" type="button" :disabled="busy" @click="edit()">Sửa lại</button><button type="button" :disabled="busy" @click="submit">{{ busy ? 'Đang cập nhật…' : 'Cập nhật' }}</button></div>
          </template>
          <template v-else-if="loaded && step === 'done'"><p class="success" role="status">Bạn đã cập nhật thành công loại thiết bị.</p><a href="#/device-types">Xem danh sách</a> · <a href="#/">Trở về trang chủ</a></template>
          <p v-if="needsReload && !busy"><a href="#/device-types">Quay về tìm kiếm</a></p>
        </div>
      </section>
    </div>
  </main>
</template>
<style scoped src="../assets/device-type-form.css"></style>
