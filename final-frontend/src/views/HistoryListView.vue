<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import api, { ApiError } from '../services/api.js'
import { createHistoryState } from '../composables/historyState.js'
import AppPagination from '../components/AppPagination.vue'
import DeviceImage from '../components/DeviceImage.vue'

const props = defineProps({ storageKey: String, routeOverdue: { type: String, default: null } })
const emit = defineEmits(['retry-session'])
let storage
try { storage = window.sessionStorage } catch { /* Optional preferences. */ }
const {
  draftFilters: filters, items, loading, error, permissionDenied,
  page, perPageDraft, pagination, paginationOffset, appliedFilters,
  load, search, changePerPage, goToPage, dispose,
} = createHistoryState({ api, storage, storageKey: props.storageKey, routeOverdue: props.routeOverdue })
const busy = computed(() => loading.value)
const exportBusy = computed(() => exporting.value)
const exporting = ref(false)
const exportError = ref('')
onMounted(() => load())
onUnmounted(dispose)

function submitSearch() {
  // Keep an overview deep link truthful after toggling its checkbox, including F5.
  if (props.routeOverdue !== null) {
    window.history.replaceState(null, '', `#/history?overdue=${filters.overdue === '1' ? '1' : '0'}`)
  }
  return search()
}

function overdueLabel(item) {
  if (item.returned_date !== null) return 'Đã trả'
  return item.is_overdue ? 'Quá hạn' : 'Đang mượn'
}

function overdueClass(item) {
  if (item.returned_date !== null) return 'returned'
  return item.is_overdue ? 'overdue' : 'borrowed'
}

async function exportCsv() {
  if (exporting.value || busy.value || permissionDenied.value) return
  exporting.value = true
  exportError.value = ''
  try {
    const download = await api.download('history_csv.php', appliedFilters.value)
    const url = URL.createObjectURL(download.blob)
    const link = document.createElement('a')
    link.href = url
    link.download = download.filename
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  } catch (requestError) {
    exportError.value = requestError instanceof ApiError
      ? requestError.message
      : 'Không thể tải tệp CSV.'
  } finally {
    exporting.value = false
  }
}
</script>

<template>
  <main class="catalog-page">
    <section class="catalog-panel">
      <header class="catalog-heading">
        <div><p class="eyebrow">QUẢN TRỊ LỊCH SỬ</p><h1>Lịch sử mượn <span>› Tra cứu</span></h1></div>
      </header>
      <form class="catalog-filters" role="search" @submit.prevent="submitSearch">
        <label for="history-device">Thiết bị (mã/tên)
          <input id="history-device" v-model="filters.device_q" type="search" maxlength="100"
            placeholder="Mã hoặc tên thiết bị" :disabled="permissionDenied">
        </label>
        <label for="history-borrower">Người mượn (tên/email)
          <input id="history-borrower" v-model="filters.borrower_q" type="search" maxlength="100"
            placeholder="Tên hoặc email người mượn" :disabled="permissionDenied">
        </label>
        <label class="check" for="history-overdue">
          <input id="history-overdue" v-model="filters.overdue" type="checkbox" true-value="1" false-value="" :disabled="permissionDenied">
          Chỉ quá hạn
        </label>
        <button class="ui-button primary" type="submit" :disabled="busy || permissionDenied">Tìm kiếm</button>
      </form>
      <p v-if="error" role="alert" class="ui-alert">{{ error }}</p>
      <p v-if="exportError" role="alert" class="ui-alert">{{ exportError }}</p>
      <button v-if="permissionDenied" type="button" @click="emit('retry-session')">Kiểm tra lại phiên đăng nhập</button>
      <button v-else-if="error" type="button" :disabled="busy" @click="load()">Tải lại danh sách</button>
      <div class="catalog-summary">
        <p role="status">{{ loading ? 'Đang tải...' : `Số lượt mượn tìm thấy: ${pagination.total}` }}</p>
        <div class="history-summary-actions">
          <button type="button" class="ui-button" :disabled="busy || exportBusy || permissionDenied" @click="exportCsv">{{ exportBusy ? 'Đang xuất...' : 'Export CSV' }}</button>
          <label for="per-page">Số dòng mỗi trang
            <select id="per-page" v-model.number="perPageDraft" :disabled="busy || permissionDenied" @change="changePerPage">
              <option :value="10">10</option><option :value="20">20</option>
            </select>
          </label>
        </div>
      </div>
      <div v-if="!permissionDenied" class="catalog-table-wrap">
        <table class="catalog-table history-table" aria-label="Danh sách lịch sử mượn">
          <thead><tr><th>STT</th><th>Thiết bị</th><th>Ảnh mượn</th><th>Ảnh trả</th><th>Người mượn</th><th>Phòng học</th><th>Thời gian dự kiến</th><th>Ngày trả</th><th>Tình trạng</th></tr></thead>
          <tbody>
            <tr v-for="(item, index) in items" :key="item.id" :data-id="item.id">
              <td data-label="STT">{{ paginationOffset + index + 1 }}</td>
              <td data-label="Thiết bị"><strong>{{ item.device.code }}</strong><p>{{ item.device.name }}</p></td>
              <td data-label="Ảnh mượn"><DeviceImage directory="borrow" :filename="item.borrow_image?.file_name" :name="`${item.device.name} lúc mượn`" /></td>
              <td data-label="Ảnh trả"><DeviceImage v-if="item.returned_date && item.return_image" directory="borrow" :filename="item.return_image.file_name" :name="`${item.device.name} lúc trả`" /><span v-else>—</span></td>
              <td data-label="Người mượn">{{ item.user.name }}<p>{{ item.user.email }}</p></td>
              <td data-label="Phòng học">{{ item.classroom.name }}<p>{{ item.classroom.building }}</p></td>
              <td data-label="Thời gian dự kiến">{{ item.start_transaction_plan }} – {{ item.end_transaction_plan }}</td>
              <td data-label="Ngày trả">{{ item.returned_date || 'Đang mượn' }}</td>
              <td data-label="Tình trạng"><span class="loan-badge" :class="overdueClass(item)">{{ overdueLabel(item) }}</span></td>
            </tr>
            <tr v-if="!loading && !error && items.length === 0"><td colspan="9" class="empty">Không có lịch sử mượn phù hợp bộ lọc.</td></tr>
          </tbody>
        </table>
      </div>
      <AppPagination v-if="!permissionDenied && pagination.total_pages > 1" :page="page" :total-pages="pagination.total_pages" :disabled="busy" label="Phân trang lịch sử" @change="goToPage" />
    </section>
  </main>
</template>

<style scoped>
.history-table { table-layout: fixed; }
.history-table th:nth-child(1) { width: 4%; }.history-table th:nth-child(2) { width: 16%; }
.history-table th:nth-child(3) { width: 12%; }.history-table th:nth-child(4) { width: 12%; }
.history-table th:nth-child(5) { width: 16%; }.history-table th:nth-child(6) { width: 12%; }
.history-table th:nth-child(7) { width: 16%; }.history-table th:nth-child(8) { width: 12%; }
.history-table th:nth-child(9) { width: 12%; }
.history-table td { overflow-wrap: anywhere; }
.history-table td p { margin: 4px 0 0; }
.history-table td small { color: #52667b; display: block; margin-top: 2px; }
.loan-badge { display: inline-block; border-radius: 6px; padding: 4px 8px; font-weight: 600; font-size: 0.85rem; }
.loan-badge.borrowed { background: #eaf0ff; color: #254da2; }
.loan-badge.overdue { background: #fdecea; color: #a52c37; }
.loan-badge.returned { background: #e6f6ef; color: #176746; }
.catalog-filters .check { display: inline-flex; align-items: center; gap: 6px; margin-right: 12px; }
.catalog-filters .check input { width: 18px; height: 18px; accent-color: #1a609f; }
.history-summary-actions { display: flex; align-items: center; gap: 12px; }
@media(max-width: 760px) {
  .history-table, .history-table tbody, .history-table tr, .history-table td { display: block; width: 100%; }
  .history-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
  .history-table tr { border: 1px solid #d6e2ef; border-radius: 8px; margin-bottom: 14px; }
  .history-table td { display: flex; align-items: start; gap: 12px; border: 0; padding: 9px 12px; flex-wrap: wrap; }
  .history-table td::before { content: attr(data-label); display: block; font-weight: 600; color: #4b5563; font-size: 0.8rem; margin-bottom: 2px; }
  .catalog-filters > *, .catalog-summary { width: 100%; }
  .catalog-panel { min-width: 0; }
}
</style>
