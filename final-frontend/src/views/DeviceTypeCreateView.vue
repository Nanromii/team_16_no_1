<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'

const steps = { edit: 'Nhập thông tin', confirm: 'Xác nhận thông tin', done: 'Hoàn tất' }
const labels = {
  code: 'Mã loại', name: 'Tên loại', max_hours: 'Số giờ mượn tối đa', description: 'Mô tả',
}
const hints = {
  code: 'Đúng 2 chữ in hoa A–Z, ví dụ MC.',
  name: 'Tên riêng cho mỗi loại, tối đa 50 ký tự.',
  max_hours: 'Từ 1 đến 168 giờ (7 ngày) cho mỗi lượt mượn.',
}
const form = reactive({ code: '', name: '', max_hours: '', description: '' })
const step = ref('edit')
const errors = ref({})
const notice = ref('')
const busy = ref(false)
const authorized = ref(false)
let draftOwner = null
let unmounted = false
const formElement = ref(null)
onUnmounted(() => { unmounted = true })
const title = ref(null)
const alert = ref(null)
const lengthOf = text => [...text].length
const descriptionLength = computed(() => lengthOf(form.description.trim()))

async function checkSession() {
  if (busy.value) return
  busy.value = true
  notice.value = ''
  try {
    const data = await syncSession()
    if (unmounted) return
    const id = data?.account?.id
    authorized.value = data?.authenticated === true && data.role === 'admin'
      && Number.isInteger(id) && id > 0
    if (!authorized.value) {
      notice.value = 'Vui lòng đăng nhập bằng tài khoản quản trị viên để đăng ký loại thiết bị.'
    } else if (draftOwner !== null && id !== draftOwner) {
      authorized.value = false
      notice.value = 'Hãy đăng nhập lại đúng tài khoản đã nhập thông tin, hoặc tải lại trang để bắt đầu đăng ký mới.'
    } else {
      draftOwner = id
    }
  } catch {
    notice.value = 'Không thể kiểm tra phiên đăng nhập. Vui lòng kiểm tra kết nối và thử lại.'
  } finally {
    busy.value = false
    await nextTick()
    if (authorized.value) title.value?.focus()
    else alert.value?.focus()
  }
}
onMounted(checkSession)
watch(() => `${authSession.role}:${authSession.account?.id}:${authSession.account?.logged_in_at}`, () => {
  authorized.value = false
  Object.assign(form, { code: '', name: '', max_hours: '', description: '' })
  step.value = 'edit'
}, { flush: 'sync' })

function validate() {
  const issues = {}
  if (!form.code) issues.code = 'Hãy nhập mã loại.'
  else if (!/^[A-Z]{2}$/.test(form.code)) issues.code = 'Mã loại phải gồm đúng 2 chữ in hoa.'

  const name = form.name.trim()
  if (!name) issues.name = 'Hãy nhập tên loại.'
  else if (lengthOf(name) > 50) issues.name = 'Không nhập quá 50 ký tự.'

  // Giữ nguyên chuỗi khi nhập để không biến 8.0 hay 8e0 thành 8 trước khi kiểm tra.
  const hours = form.max_hours
  if (!hours) issues.max_hours = 'Hãy nhập số giờ mượn tối đa.'
  else if (!/^\d+$/.test(hours) || Number(hours) < 1 || Number(hours) > 168) {
    issues.max_hours = 'Số giờ phải là số nguyên từ 1 đến 168 (7 ngày).'
  }
  if (descriptionLength.value > 500) issues.description = 'Không nhập quá 500 ký tự.'
  return issues
}

function edit(issues = {}) {
  step.value = 'edit'
  errors.value = issues
  notice.value = ''
  const field = Object.keys(labels).find(key => issues[key])
  nextTick(() => {
    if (!unmounted) formElement.value?.elements.namedItem(field || 'code')?.focus()
  })
}

function handleFailure(error, creating) {
  if (error instanceof ApiError && error.status === 403) {
    // Không tự gửi lại POST hoặc xóa bản nháp khi phiên/token hết hiệu lực.
    authorized.value = false
    step.value = 'edit'
    notice.value = 'Phiên đăng nhập hoặc quyền truy cập không hợp lệ. Hãy kiểm tra lại phiên trước khi xác nhận.'
  } else if (error instanceof ApiError && error.status === 422) {
    const issues = {}
    for (const key of Object.keys(labels)) {
      const message = error.errors[key]
      if (typeof message === 'string' && message.trim()) issues[key] = message
    }
    if (Object.keys(issues).length) return edit(issues)
    notice.value = 'Không thể xác nhận dữ liệu. Vui lòng kiểm tra lại thông tin.'
  } else if (creating) {
    notice.value = 'Chưa xác định được kết quả đăng ký. Hãy kiểm tra danh sách loại thiết bị trước khi gửi lại.'
  } else {
    notice.value = error.kind === 'network'
      ? 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra kết nối và thử lại.'
      : 'Không thể xác nhận thông tin lúc này. Vui lòng thử lại sau.'
  }
  nextTick(() => alert.value?.focus())
}

// C01 chỉ trả envelope khi code trùng HTTP status và success khớp response.ok.
async function submit() {
  if (busy.value || !authorized.value || step.value === 'done') return
  const issues = validate()
  if (Object.keys(issues).length) return edit(issues)

  const creating = step.value === 'confirm'
  const payload = {
    step: creating ? 'create' : 'validate',
    code: form.code,
    name: form.name.trim(),
    max_hours: Number(form.max_hours),
    description: form.description.trim(),
  }
  busy.value = true
  notice.value = ''
  errors.value = {}
  try {
    const { code, data } = await api.post('device_types.php', payload)
    if (unmounted) return
    if (creating) {
      if (code !== 201 || !Number.isInteger(data?.id) || data.id <= 0 || data.device_count !== 0
        || data.code !== payload.code || data.name !== payload.name
        || data.max_hours !== payload.max_hours || data.description !== payload.description) {
        throw new ApiError('Phản hồi đăng ký không hợp lệ.', { kind: 'response' })
      }
      step.value = 'done'
    } else {
      if (code !== 200 || data?.valid !== true) {
        throw new ApiError('Phản hồi xác nhận không hợp lệ.', { kind: 'response' })
      }
      step.value = 'confirm'
    }
    nextTick(() => title.value?.focus())
  } catch (error) {
    if (!unmounted) handleFailure(error, creating)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <main class="registration" :data-step="step">
    <div class="page">
      <nav aria-label="Đường dẫn">
        <a href="#/">Trang chủ</a><span aria-hidden="true">/</span>
        <a href="#/device-types">Loại thiết bị</a><span aria-hidden="true">/</span>
        <span aria-current="page">Đăng ký</span>
      </nav>
      <h1>Đăng ký loại thiết bị</h1>
      <section class="panel" :aria-busy="busy">
        <ol aria-label="Các bước đăng ký">
          <li v-for="(label, key, i) in steps" :key="key" :aria-current="step === key ? 'step' : undefined">
            <span aria-hidden="true">{{ i + 1 }}</span>{{ label }}
          </li>
        </ol>
        <div class="content">
          <h2 ref="title" tabindex="-1">{{ steps[step] }}</h2>
          <p v-if="notice" ref="alert" role="alert" tabindex="-1">{{ notice }}</p>
          <template v-if="!authorized">
            <p v-if="busy" role="status">Đang kiểm tra phiên đăng nhập…</p>
            <button v-else type="button" @click="checkSession">Kiểm tra lại phiên</button>
          </template>

          <form v-else-if="step === 'edit'" ref="formElement" novalidate @submit.prevent="submit">
            <div class="fields">
              <div v-for="(hint, key) in hints" :key="key" :class="key">
                <label :for="key">{{ labels[key] }} <span aria-hidden="true">*</span></label>
                <input
                  :id="key" v-model="form[key]" :name="key" type="text" required :disabled="busy"
                  :inputmode="key === 'max_hours' ? 'numeric' : 'text'"
                  autocapitalize="off" autocomplete="off" :spellcheck="false"
                  :aria-invalid="!!errors[key]" :aria-describedby="errors[key] ? `${key}-error` : `${key}-hint`"
                  @input="delete errors[key]"
                >
                <p v-if="errors[key]" :id="`${key}-error`" class="error">{{ errors[key] }}</p>
                <p v-else :id="`${key}-hint`" class="hint">{{ hint }}</p>
              </div>
              <div class="description">
                <label for="description">Mô tả <small>(không bắt buộc)</small></label>
                <textarea
                  id="description" v-model="form.description" name="description" rows="5" :disabled="busy"
                  :aria-invalid="!!errors.description" :aria-describedby="errors.description ? 'description-error' : 'description-hint'"
                  @input="delete errors.description"
                ></textarea>
                <p v-if="errors.description" id="description-error" class="error">{{ errors.description }}</p>
                <p v-else id="description-hint" class="hint" :class="{ error: descriptionLength > 500 }">
                  {{ descriptionLength }} / 500 ký tự
                </p>
              </div>
            </div>
            <div class="actions">
              <button type="submit" :disabled="busy">{{ busy ? 'Đang kiểm tra…' : 'Xác nhận' }}</button>
            </div>
          </form>

          <template v-else-if="step === 'confirm'">
            <dl>
              <dt>Mã loại</dt><dd>{{ form.code }}</dd>
              <dt>Tên loại</dt><dd>{{ form.name.trim() }}</dd>
              <dt>Số giờ mượn tối đa</dt><dd>{{ Number(form.max_hours) }} giờ</dd>
              <dt>Mô tả</dt><dd>{{ form.description.trim() || 'Không có mô tả' }}</dd>
            </dl>
            <div class="actions">
              <button class="secondary" type="button" :disabled="busy" @click="edit()">Sửa lại</button>
              <button type="button" :disabled="busy" @click="submit">{{ busy ? 'Đang đăng ký…' : 'Đăng ký' }}</button>
            </div>
          </template>

          <template v-else>
            <p class="success" role="status">Bạn đã đăng ký thành công loại thiết bị.</p>
            <a href="#/">Trở về trang chủ</a>
          </template>
        </div>
      </section>
    </div>
  </main>
</template>

<style scoped src="../assets/device-type-form.css"></style>
