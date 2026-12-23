<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import api from '../services/api.js'
import { createDeviceState } from '../composables/deviceState.js'
import { useConfirmDialog } from '../composables/confirmDialog.js'
import AppDialog from '../components/AppDialog.vue'
import AppPagination from '../components/AppPagination.vue'
import DeviceImage from '../components/DeviceImage.vue'

const { message, confirm, finish } = useConfirmDialog()
const {
  draftFilters: filters, items, loading, error, cleanupPending, permissionDenied,
  deletingId, page, perPageDraft, pagination, paginationOffset,
  load, search, changePerPage, goToPage, remove, dispose,
} = createDeviceState({ api, confirm })
const busy = computed(() => loading.value || deletingId.value !== null)
onMounted(() => load())
onUnmounted(dispose)

function editDevice(id) {
  if (!deletingId.value && !loading.value) window.location.hash = `#/devices/${id}/edit`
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
        <label for="device-keyword">Từ khóa<input id="device-keyword" v-model="filters.q" type="search" maxlength="100" placeholder="Mã, tên hoặc mô tả thiết bị" :disabled="permissionDenied"></label>
        <label for="device-type">Loại<select id="device-type" v-model="filters.device_type_id" :disabled="permissionDenied"><option value="">Tất cả loại</option></select></label>
        <label class="checkbox-row" for="avail-0"><input id="avail-0" type="checkbox" name="available_flags[]" value="0" v-model="filters.available_flags" :disabled="permissionDenied"> <span>Hỏng</span></label>
        <label class="checkbox-row" for="avail-1"><input id="avail-1" type="checkbox" name="available_flags[]" value="1" v-model="filters.available_flags" :disabled="permissionDenied"> <span>Không hỏng</span></label>
        <label class="checkbox-row" for="loan-free"><input id="loan-free" type="checkbox" name="loan_statuses[]" value="free" v-model="filters.loan_statuses" :disabled="permissionDenied"> <span>Đang rảnh</span></label>
        <label class="checkbox-row" for="loan-borrowed"><input id="loan-borrowed" type="checkbox" name="loan_statuses[]" value="borrowed" v-model="filters.loan_statuses" :disabled="permissionDenied"> <span>Đang mượn</span></label>
        <button class="ui-button primary" type="submit" :disabled="busy || permissionDenied">Tìm kiếm</button>
      </form>
      <p v-if="error" role="alert" class="ui-alert">{{ error }}</p>
      <p v-if="cleanupPending" class="ui-notice">Thiết bị đã xóa; ảnh đang chờ dọn. Không cần thử xóa lại.</p>
      <div class="catalog-summary">
        <p role="status">{{ loading ? 'Đang tải...' : `Số thiết bị tìm thấy: ${pagination.total}` }}</p>
        <label for="per-page">Số dòng mỗi trang<select id="per-page" v-model.number="perPageDraft" :disabled="busy || permissionDenied" @change="changePerPage"><option :value="10">10</option><option :value="20">20</option></select></label>
      </div>
      <div v-if="!permissionDenied" class="catalog-table-wrap">
        <table class="catalog-table" aria-label="Danh sách thiết bị">
          <thead>
            <tr><th>STT</th><th>Ảnh</th><th>Mã / Tên thiết bị</th><th>Loại</th><th>Tình trạng</th><th>Thao tác</th></tr>
          </thead>
          <tbody>
            <tr v-for="(device, index) in items" :key="device.id" :data-id="device.id">
              <td>{{ paginationOffset + index + 1 }}</td>
              <td><DeviceImage :filename="device.image?.file_name" :name="device.name" /></td>
              <td><strong>{{ device.code }}</strong><p>{{ device.name }}</p><small>{{ device.description }}</small></td>
              <td>{{ device.device_type.name }} ({{ device.device_type.code }})<p>Tối đa {{ device.device_type.max_hours }} giờ</p></td>
              <td><span class="loan-badge" :class="device.loan_status">{{ device.loan_status === 'borrowed' ? 'Đang mượn' : 'Đang rảnh' }}</span> {{ device.available_flag === 0 ? '— Hỏng' : '— Không hỏng' }}</td>
              <td><div class="row-actions"><button class="ui-button" type="button" :disabled="busy" @click="editDevice(device.id)">Sửa</button><button class="ui-button danger-outline" type="button" :disabled="busy" @click="remove(device)">Xóa</button></div></td>
            </tr>
            <tr v-if="!loading && !error && items.length === 0"><td colspan="6" class="empty">Không có thiết bị phù hợp.</td></tr>
          </tbody>
        </table>
      </div>
      <AppPagination v-if="!permissionDenied && pagination.total_pages > 1" :page="page" :total-pages="pagination.total_pages" :disabled="busy" label="Phân trang thiết bị" @change="goToPage" />
    </section>
    <AppDialog v-if="message" title="Xóa thiết bị?" kind="danger" @close="finish(false)">
      <p>{{ message }}</p><p class="dialog-hint">Thiết bị đã có lịch sử mượn sẽ được bảo vệ. Thao tác này không thể hoàn tác.</p>
      <template #actions><button autofocus type="button" @click="finish(false)">Hủy</button><button type="button" class="danger" @click="finish(true)">Xóa thiết bị</button></template>
    </AppDialog>
  </main>
</template>

<style scoped>
.catalog-page { padding: 24px 16px; min-height: calc(100vh - 64px); background: #eaf4fc; font: 15px/1.5 "Segoe UI", Arial, sans-serif; }
.catalog-page, .catalog-page * { box-sizing: border-box; }
.catalog-panel { max-width: 1120px; margin: auto; border: 1px solid #c3dff2; padding: clamp(14px, 2.5vw, 32px); border-radius: 12px; background: white; box-shadow: 0 4px 16px #1a609f12; }
.catalog-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-bottom: 18px; border-bottom: 1px solid #c3dff2; flex-wrap: wrap; }
.catalog-heading .eyebrow { margin: 0; font-size: 0.8rem; color: #649dca; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.catalog-heading h1 { margin: 0; color: #1a609f; font-size: clamp(20px, 3vw, 26px); }
.catalog-heading h1 span { margin: 0 4px; color: #649dca; }
.catalog-add { background: var(--blue, #1a609f); border-color: var(--blue, #1a609f); color: white; }
.catalog-filters { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 22px; align-items: end; }
.catalog-filters label { font-weight: 600; display: flex; align-items: center; gap: 6px; white-space: nowrap; }
.catalog-filters input[type="search"] { min-width: 0; flex: 1; max-width: 320px; }
.catalog-filters select, .catalog-filters input { min-height: 38px; border: 1px solid #80add0; border-radius: 6px; padding: 7px 12px; font: inherit; background: white; color: inherit; }
.catalog-filters button { min-height: 38px; }
.checkbox-row { gap: 8px; font-weight: 500; }
.catalog-summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin: 22px 0 12px; }
.catalog-summary label { font-size: 14px; color: #365778; }
.catalog-table { width: 100%; border-spacing: 0; font-variant-numeric: tabular-nums; }
.catalog-table th, .catalog-table td { padding: 8px 12px; text-align: center; border-bottom: 1px solid #dcebf6; }
.catalog-table th { background: #1c6eb1; color: white; font-weight: 600; }
.catalog-table th:first-child { border-radius: 6px 0 0 0; }
.catalog-table th:last-child { border-radius: 0 6px 0 0; }
.catalog-table td:nth-child(3) { text-align: left; }
.catalog-table small { display: block; color: #6b7280; font-size: 0.85rem; margin-top: 2px; }
.catalog-table .loan-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; font-weight: 600; }
.catalog-table .loan-badge.borrowed { background: #fdecea; color: #a52c37; }
.catalog-table .loan-badge.free { background: #e4f7ef; color: #10745a; }
.row-actions { display: flex; gap: 6px; justify-content: center; }
.row-actions button { min-height: 34px; padding: 4px 12px; font-size: 14px; }
.ui-alert, .ui-notice { border-radius: 6px; padding: 10px 14px; margin: 10px 0; }
.ui-alert { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
.ui-notice { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
.empty { margin: 0; padding: 32px 8px; text-align: center; color: #365778; }

@media (max-width: 760px) {
  .catalog-filters { flex-direction: column; align-items: stretch; }
  .catalog-filters label { width: 100%; justify-content: space-between; }
  .catalog-filters input[type="search"] { width: 100%; }
  thead { position: absolute; width: 1px; height: 1px; clip-path: inset(50%); overflow: hidden; }
  table, tbody { display: block; }
  tbody tr { display: grid; border: 1px solid #c3dff2; border-radius: 8px; padding: 10px 14px; }
  tbody tr + tr { margin-top: 12px; }
  td { display: grid; grid-template-columns: 45% 1fr; gap: 6px; width: auto; text-align: right; padding: 4px 0; border: 0; }
  td::before { content: attr(data-label); text-align: left; color: #365778; font-weight: 600; }
  .row-actions { justify-content: flex-end; margin-top: 6px; }
}
</style>
