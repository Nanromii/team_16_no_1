<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import api from '../services/api.js'
import { createDeviceState } from '../composables/deviceState.js'
import { useConfirmDialog } from '../composables/confirmDialog.js'
import AppPagination from '../components/AppPagination.vue'
import DeviceImage from '../components/DeviceImage.vue'
import AppDialog from '../components/AppDialog.vue'

const props = defineProps({ storageKey: String, notice: String })
const emit = defineEmits(['retry-session'])
let storage
try { storage = window.sessionStorage } catch { /* Optional preferences. */ }
const { message: dialogMessage, confirm: dialogConfirm, finish: dialogFinish } = useConfirmDialog()
const {
  draftFilters: filters, deviceTypes, items, loading, error, permissionDenied,
  deletingId, confirming, typesLoading, optionsError, notice, page, perPageDraft, pagination, paginationOffset,
  loadTypes, load, search, changePerPage, goToPage, remove, dispose,
} = createDeviceState({ api, confirm: dialogConfirm, storage, storageKey: props.storageKey })
const busy = computed(() => loading.value || confirming.value || deletingId.value !== null)
onMounted(() => { loadTypes(); load() })
onUnmounted(dispose)

function statusLabel(item) {
  const broken = item.available_flag === 0
  const lent = item.loan_status === 'borrowed'
  if (broken && lent) return 'Hỏng — Đang mượn'
  if (broken) return 'Hỏng — Đang rảnh'
  if (lent) return 'Không hỏng — Đang mượn'
  return 'Không hỏng — Đang rảnh'
}

function statusClass(item) {
  const broken = item.available_flag === 0
  const lent = item.loan_status === 'borrowed'
  if (broken && lent) return 'broken borrowed'
  if (broken) return 'broken free'
  if (lent) return 'free borrowed'
  return 'free free'
}
</script>

<template>
  <main class="catalog-page">
    <section class="catalog-panel">
      <header class="catalog-heading">
        <div><p class="eyebrow">QUẢN TRỊ THIẾT BỊ</p><h1>Thiết bị <span>› Tìm kiếm</span></h1></div>
        <a v-if="!permissionDenied" class="ui-button catalog-add" href="#/devices/create">+ Thêm thiết bị</a>
      </header>
      <form class="catalog-filters" role="search" @submit.prevent="search">
        <label for="device-keyword">Từ khóa
          <input id="device-keyword" v-model="filters.q" type="search" maxlength="100"
            placeholder="Mã, tên hoặc mô tả thiết bị" :disabled="permissionDenied">
        </label>
        <label for="device-type">Loại thiết bị
          <select id="device-type" v-model="filters.device_type_id" :disabled="permissionDenied || typesLoading">
            <option value="">Tất cả loại</option>
            <option v-for="type in deviceTypes" :key="type.id" :value="type.id">{{ type.code }} — {{ type.name }}</option>
          </select>
        </label>
        <fieldset :disabled="permissionDenied">
          <legend>Tình trạng sử dụng</legend>
          <label><input v-model="filters.available_flags" type="checkbox" value="1"> Khả dụng</label>
          <label><input v-model="filters.available_flags" type="checkbox" value="0"> Hỏng</label>
        </fieldset>
        <fieldset :disabled="permissionDenied">
          <legend>Tình trạng mượn</legend>
          <label><input v-model="filters.loan_statuses" type="checkbox" value="free"> Đang rảnh</label>
          <label><input v-model="filters.loan_statuses" type="checkbox" value="borrowed"> Đang mượn</label>
        </fieldset>
        <button class="ui-button primary" type="submit" :disabled="busy || permissionDenied">Tìm kiếm</button>
      </form>
      <p v-if="error" role="alert" class="ui-alert">{{ error }}</p>
      <p v-if="optionsError" role="alert" class="ui-alert">Không tải được loại thiết bị: {{ optionsError }} <button type="button" :disabled="typesLoading" @click="loadTypes">Tải lại loại</button></p>
      <p v-if="props.notice && !permissionDenied" role="status">{{ props.notice }}</p>
      <p v-if="notice" role="status">{{ notice }}</p>
      <button v-if="permissionDenied" type="button" @click="emit('retry-session')">Kiểm tra lại phiên đăng nhập</button>
      <button v-else-if="error" type="button" :disabled="busy" @click="load()">Tải lại danh sách</button>
      <div class="catalog-summary">
        <p role="status">{{ loading ? 'Đang tải...' : `Số thiết bị tìm thấy: ${pagination.total}` }}</p>
        <label for="per-page">Số dòng mỗi trang
          <select id="per-page" v-model.number="perPageDraft" :disabled="busy || permissionDenied" @change="changePerPage">
            <option :value="10">10</option><option :value="20">20</option>
          </select>
        </label>
      </div>
      <div v-if="!permissionDenied" class="catalog-table-wrap">
        <table class="catalog-table device-table" aria-label="Danh sách thiết bị">
          <thead><tr><th>STT</th><th>Ảnh</th><th>Mã / Tên thiết bị</th><th>Loại / Giờ tối đa</th><th>Tình trạng</th><th>Thao tác</th></tr></thead>
          <tbody>
            <tr v-for="(device, index) in items" :key="device.id" :data-id="device.id">
              <td data-label="STT">{{ paginationOffset + index + 1 }}</td>
              <td data-label="Ảnh"><DeviceImage :filename="device.image?.file_name" :name="device.name" /></td>
              <td data-label="Mã / Tên thiết bị"><strong>{{ device.code }}</strong><p>{{ device.name }}</p><small>{{ device.description }}</small></td>
              <td data-label="Loại / Giờ tối đa">{{ device.device_type.name }} ({{ device.device_type.code }})<p>Tối đa {{ device.device_type.max_hours }} giờ</p></td>
              <td data-label="Tình trạng"><span class="loan-badge" :class="statusClass(device)">{{ statusLabel(device) }}</span></td>
              <td data-label="Thao tác">
                <div class="row-actions">
                  <a v-if="device.loan_status === 'free'" class="ui-button" :href="`#/devices/edit?id=${device.id}`">Sửa</a>
                  <button v-if="device.loan_status === 'free'" class="ui-button danger-outline" type="button" :disabled="busy" @click="remove(device)">Xóa</button>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && !error && items.length === 0"><td colspan="6" class="empty">Không có thiết bị phù hợp bộ lọc.</td></tr>
          </tbody>
        </table>
      </div>
      <AppPagination v-if="!permissionDenied && pagination.total_pages > 1" :page="page" :total-pages="pagination.total_pages" :disabled="busy" label="Phân trang thiết bị" @change="goToPage" />
    </section>
    <AppDialog v-if="dialogMessage" title="Xóa thiết bị?" kind="danger" :busy="deletingId !== null" @close="dialogFinish(false)">
      <p>{{ dialogMessage }}</p>
      <p class="dialog-hint">Thiết bị đã có lịch sử mượn sẽ bị bảo vệ và không thể xóa.</p>
      <template #actions>
        <button autofocus type="button" @click="dialogFinish(false)">Hủy</button>
        <button type="button" class="danger" @click="dialogFinish(true)">Xóa thiết bị</button>
      </template>
    </AppDialog>
  </main>
</template>

<style scoped>
.catalog-add { margin-left: auto; }
.device-table { table-layout: fixed; }
.device-table th:nth-child(1) { width: 6%; }.device-table th:nth-child(2) { width: 12%; }
.device-table th:nth-child(3) { width: 29%; }.device-table th:nth-child(4) { width: 20%; }
.device-table th:nth-child(5) { width: 18%; }.device-table th:nth-child(6) { width: 15%; }
.device-table td { overflow-wrap: anywhere; }
.device-table td p { margin: 4px 0 0; }
.device-table td small { color: #52667b; display: block; margin-top: 2px; }
.row-actions { display: flex; gap: 8px; align-items: center; }
.loan-badge { display: inline-block; border-radius: 6px; padding: 4px 8px; font-weight: 600; font-size: 0.85rem; }
.loan-badge.free { background: #e6f6ef; color: #176746; }
.loan-badge.borrowed { background: #fff2dc; color: #805300; }
.loan-badge.broken { background: #fdecea; color: #a52c37; }
.catalog-filters fieldset { border: 1px solid #d6e2ef; border-radius: 7px; margin: 0 0 10px 0; padding: 8px 12px; display: inline-block; }
.catalog-filters fieldset legend { font-size: 0.85rem; color: #4b5563; padding: 0 6px; }
.catalog-filters fieldset label { display: inline-flex; align-items: center; gap: 4px; margin-right: 10px; margin-bottom: 0; }
@media(max-width: 760px) {
  .device-table, .device-table tbody, .device-table tr, .device-table td { display: block; width: 100%; }
  .device-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
  .device-table tr { border: 1px solid #d6e2ef; border-radius: 8px; margin-bottom: 14px; }
  .device-table td { display: flex; align-items: start; gap: 12px; border: 0; padding: 9px 12px; flex-wrap: wrap; }
  .device-table td::before { content: attr(data-label); display: block; font-weight: 600; color: #4b5563; font-size: 0.8rem; margin-bottom: 2px; }
  .device-table td:nth-child(3) { display: block; }
  .device-table td:nth-child(3)::before { display: block; margin-bottom: 5px; }
  .catalog-filters > *, .catalog-summary { width: 100%; }
  .catalog-panel { min-width: 0; }
}
</style>
