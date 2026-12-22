<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import api, { ApiError } from '../services/api.js'
import { syncSession } from '../services/authSession.js'
import AppPagination from '../components/AppPagination.vue'
import AppDialog from '../components/AppDialog.vue'
import { useConfirmDialog } from '../composables/confirmDialog.js'
const { message, confirm, finish } = useConfirmDialog()
defineProps({ notice: { type: String, default: '' } })
function editType(id) {
  if (!deleting.value && !loading.value) window.location.hash = `#/device-types/${id}/edit`
}

// Phân trang và tải lại sau xóa dùng bộ lọc đã gửi, không dùng từ khóa đang gõ.
const keyword = ref('')
const query = ref({ q: '', page: 1, per_page: 10 })
const result = ref(null)
const loading = ref(false)
const deleting = ref(false)
const keywordError = ref('')
const loadError = ref('')
const deleteError = ref('')
const success = ref('')
const summary = ref(null)
let revision = 0
let active = true

const pagination = computed(() => result.value?.pagination)
const offset = computed(() => (pagination.value.page - 1) * pagination.value.per_page)

function errorMessage(error) {
  if (!(error instanceof ApiError) || error.status >= 500) {
    return 'Không thể xử lý yêu cầu. Vui lòng thử lại sau.'
  }
  if (error.kind === 'network') return 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra kết nối.'
  if (error.kind === 'response') return 'Máy chủ trả về dữ liệu không hợp lệ.'
  if (error.status === 403) return `${error.message} Vui lòng đăng nhập lại bằng tài khoản quản trị.`
  if (error.status === 422) return Object.values(error.errors).join(' ') || error.message
  return error.message
}

async function load(page, keepNotice = false, verifySession = false) {
  if (!active) return
  const ticket = ++revision
  if (result.value && page !== query.value.page) summary.value?.focus()
  loading.value = true
  result.value = null
  loadError.value = ''
  keywordError.value = ''
  if (!keepNotice) {
    success.value = ''
    deleteError.value = ''
  }
  try {
    if (verifySession) {
      const session = await syncSession()
      if (ticket !== revision) return
      if (!session.authenticated || session.role !== 'admin') {
        throw new ApiError('Bạn không có quyền quản trị.', { status: 403 })
      }
    }
    // Trang cuối có thể vừa mất dòng cuối cùng. Chỉ lùi theo tổng mới từ API.
    while (true) {
      query.value.page = page
      const { data } = await api.get('device_types.php', query.value)
      if (ticket !== revision) return
      const lastPage = data?.pagination?.total_pages
      if (!Array.isArray(data?.items) || !Number.isInteger(lastPage) || lastPage < 1) {
        throw new ApiError('Dữ liệu phân trang không hợp lệ.', { kind: 'response' })
      }
      if (page <= lastPage) {
        result.value = data
        break
      }
      page = lastPage
    }
  } catch (error) {
    if (ticket !== revision) return
    if (error instanceof ApiError && error.status === 422 && error.errors.q) {
      keywordError.value = error.errors.q
    } else {
      loadError.value = errorMessage(error)
    }
  } finally {
    if (ticket === revision) loading.value = false
  }
}

function search() {
  if (deleting.value) return
  const q = keyword.value.trim()
  if ([...q].length > 100) {
    keywordError.value = 'Từ khóa không được vượt quá 100 ký tự.'
    return
  }
  keyword.value = query.value.q = q
  load(1)
}

async function removeType(item) {
  if (deleting.value || loading.value) return
  const label = `“${item.name}” (${item.code})`
  if (!await confirm(`Bạn có chắc chắn muốn xóa loại thiết bị ${label}?`)) return
  if (!active || deleting.value || loading.value) return

  const ticket = ++revision
  summary.value?.focus()
  deleting.value = true
  success.value = ''
  deleteError.value = ''
  try {
    await api.delete('device_types.php', { id: item.id })
    if (ticket !== revision) return
    success.value = `Đã xóa loại thiết bị ${label}.`
  } catch (error) {
    if (ticket !== revision) return
    deleteError.value = errorMessage(error)
    // Only refresh safe reads after a rejected delete; never retry the write.
    if (error.status === 403 || error.kind === 'network' || error.kind === 'response') {
      result.value = null
      return
    }
  } finally {
    deleting.value = false
  }
  // Refresh safe reads after success or a business error, preserving applied filters.
  load(query.value.page, true)
}

onMounted(() => load(1))
onUnmounted(() => { active = false; revision++ })
</script>

<template>
  <main class="device-types">
    <div class="panel">
      <header>
        <h1>Loại thiết bị <span aria-hidden="true">›</span> Tìm kiếm</h1>
        <a href="#/device-types/create" class="button add catalog-add">
          <span aria-hidden="true">+</span> Thêm loại thiết bị
        </a>
      </header>

      <form role="search" @submit.prevent="search">
        <label for="type-keyword">Từ khóa</label>
        <input id="type-keyword" v-model="keyword" type="search" name="q"
          placeholder="Mã loại hoặc tên loại" :disabled="deleting"
          :aria-invalid="!!keywordError" :aria-describedby="keywordError ? 'keyword-error' : undefined"
          @input="keywordError = ''">
        <button type="submit" class="primary" :disabled="deleting">
          <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="10" cy="10" r="7" /><path d="m15 15 6 6" />
          </svg>
          Tìm kiếm
        </button>
      </form>
      <p v-if="notice" role="status">{{ notice }}</p>
      <p v-if="keywordError" id="keyword-error" role="alert">{{ keywordError }}</p>
      <p v-if="deleteError" role="alert">{{ deleteError }}</p>
      <p v-if="success" class="success" role="status">{{ success }}</p>
      <p v-if="loadError" role="alert">{{ loadError }}</p>
      <button v-if="!loading && (loadError || (!result && deleteError))" type="button"
        @click="load(query.page, false, true)">Tải lại danh sách</button>

      <div ref="summary" class="summary" tabindex="-1">
        <div role="status">
          <span v-if="loading">Đang tải danh sách…</span>
          <span v-else-if="deleting">Đang xóa loại thiết bị…</span>
          <span v-else-if="result" class="count">
            Số loại thiết bị tìm thấy: <strong>{{ pagination.total }}</strong>
            <span v-if="query.q"> với từ khóa “{{ query.q }}”</span>
          </span>
        </div>
        <label>Số dòng mỗi trang
          <select v-model.number="query.per_page" name="per_page" :disabled="deleting" @change="load(1)">
            <option :value="10">10</option>
            <option :value="20">20</option>
          </select>
        </label>
      </div>

      <div v-if="result" :aria-busy="deleting">
        <table role="table" aria-label="Danh sách loại thiết bị">
          <thead role="rowgroup">
            <tr role="row">
              <th scope="col" role="columnheader">STT</th>
              <th scope="col" role="columnheader">Mã loại</th>
              <th scope="col" role="columnheader">Tên loại</th>
              <th scope="col" role="columnheader">Giờ mượn tối đa</th>
              <th scope="col" role="columnheader">Số thiết bị</th>
              <th scope="col" role="columnheader">Thao tác</th>
            </tr>
          </thead>
          <tbody role="rowgroup">
            <tr v-for="(item, index) in result.items" :key="item.id" :data-id="item.id" role="row">
              <td role="cell" data-label="STT">{{ offset + index + 1 }}</td>
              <td role="cell" data-label="Mã loại"><strong>{{ item.code }}</strong></td>
              <td role="cell" data-label="Tên loại">{{ item.name }}</td>
              <td role="cell" data-label="Giờ mượn tối đa">{{ item.max_hours }}</td>
              <td role="cell" data-label="Số thiết bị">{{ item.device_count }}</td>
              <td role="cell">
                <div class="actions">
                  <button type="button" :disabled="deleting || loading" @click="editType(item.id)">Sửa</button>
                  <button type="button" class="delete" :disabled="deleting"
                    :aria-label="`Xóa ${item.name} (${item.code})`" @click="removeType(item)">Xóa</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-if="!result.items.length" class="empty">Không tìm thấy loại thiết bị nào.</p>
        <AppPagination v-else :page="pagination.page" :total-pages="pagination.total_pages" :disabled="deleting || loading" label="Phân trang loại thiết bị" @change="load($event)" />
      </div>
    </div>
    <AppDialog v-if="message" title="Xóa loại thiết bị?" kind="danger" @close="finish(false)">
      <p>{{ message }}</p><p class="dialog-hint">Loại đang có thiết bị sẽ không bị xóa. Thao tác xóa hợp lệ không thể hoàn tác.</p>
      <template #actions><button autofocus type="button" @click="finish(false)">Hủy</button><button type="button" class="danger" @click="finish(true)">Xóa loại thiết bị</button></template>
    </AppDialog>
  </main>
</template>

<style scoped>
.device-types {
  --blue: #1a609f;
  --line: #c3dff2;
  margin: 0;
  min-height: calc(100vh - 64px);
  padding: clamp(12px, 3vw, 42px);
  background: #eaf4fc;
  color: #17324d;
  font: 15px/1.5 "Segoe UI", Arial, sans-serif;
  overflow-wrap: anywhere;
}
.device-types, .device-types * { box-sizing: border-box; }
.panel {
  max-width: 1120px;
  margin: auto;
  border: 1px solid var(--line);
  padding: clamp(14px, 2.5vw, 32px);
  border-radius: 12px;
  background: white;
  box-shadow: 0 4px 16px #1a609f12;
}
header, form, .summary, nav, .pages, .actions, label {
  display: flex;
  align-items: center;
  gap: 10px;
}
header, .summary, nav { justify-content: space-between; flex-wrap: wrap; }
header { padding-bottom: 18px; border-bottom: 1px solid var(--line); }
h1 { margin: 0; color: var(--blue); font-size: clamp(20px, 3vw, 26px); }
h1 span { margin: 0 4px; color: #649dca; }
form { margin-top: 22px; }
form label, .count { font-weight: 600; }
input, select, button, .button {
  background: white;
  color: inherit;
  border: 1px solid #80add0;
  border-radius: 6px;
  padding: 7px 12px;
  min-height: 38px;
  font: inherit;
}
input { min-width: 0; flex: 1; max-width: 480px; }
select { padding-inline: 8px; }
button, .button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  color: var(--blue);
  cursor: pointer;
  font-weight: 600;
  text-decoration: none;
}
button:enabled:hover, .button:hover, tbody tr:hover { background: #f0f8fe; }
.add span { font: 22px/1 Arial, sans-serif; }
.primary, [aria-current], .primary:enabled:hover, [aria-current]:enabled:hover {
  background: var(--blue);
  border-color: var(--blue);
  color: white;
}
.primary:enabled:hover { background: #124a80; }
:disabled { color: #687986; background: #f3f6f8; border-color: #d4e1e9; cursor: not-allowed; }
:focus-visible { outline: 3px solid #134d87; outline-offset: 3px; }
[role="alert"], .success { border-radius: 6px; padding: 10px 14px; }
[role="alert"], .delete:enabled:hover { color: #942020; background: #fff1ef; }
.success { color: #126041; background: #e4f7ef; }
.summary { margin: 22px 0 12px; }
.summary label, nav { font-size: 14px; color: #365778; }
.count strong { color: var(--blue); font-size: 18px; }
.count span { font-weight: 400; }
table { width: 100%; border-spacing: 0; font-variant-numeric: tabular-nums; }
th, td { padding: 8px 12px; text-align: center; }
th { background: #1c6eb1; color: white; font-weight: 600; }
th:first-child { border-radius: 6px 0 0 0; }
th:last-child { border-radius: 0 6px 0 0; }
td { border-bottom: 1px solid #dcebf6; }
th:nth-child(3), td:nth-child(3) { text-align: left; width: 35%; }
.actions { justify-content: center; gap: 6px; }
.actions button { min-height: 34px; padding: 4px 12px; font-size: 14px; }
.delete:enabled { color: #ac3030; border-color: #dbaba9; }
.empty { margin: 0; padding: 32px 8px; text-align: center; color: #365778; }
nav { margin-top: 18px; }
.pages { gap: 5px; flex-wrap: wrap; }
.pages button { min-width: 36px; padding: 5px; }
.pages button:first-child, .pages button:last-child { font-size: 22px; line-height: 1; }

@media (max-width: 760px) {
  form { flex-wrap: wrap; }
  form label { width: 100%; }
  input, select { font-size: 16px; }
  /* Giữ quan hệ tiêu đề/cột cho trình đọc màn hình khi xếp từng dòng thành thẻ. */
  thead { position: absolute; width: 1px; height: 1px; clip-path: inset(50%); overflow: hidden; }
  table, tbody { display: block; }
  tbody tr { display: grid; border: 1px solid var(--line); border-radius: 8px; padding: 10px 14px; }
  tbody tr + tr { margin-top: 12px; }
  td, td:nth-child(3) { width: auto; text-align: right; padding: 4px 0; border: 0; }
  td[data-label] { display: grid; grid-template-columns: 45% 1fr; gap: 6px; }
  td[data-label]::before { content: attr(data-label); text-align: left; color: #365778; }
  .actions { justify-content: flex-end; margin-top: 6px; }
  .actions button { min-height: 40px; padding-inline: 18px; }
}
@media (max-width: 420px) {
  form > * { flex: 1 0 100%; }
  .pages button { min-width: 32px; }
}
</style>
