<script setup>
import { onMounted, onUnmounted } from 'vue'
import api from '../services/api.js'
import { createAdminOverviewState, formatOverdueDuration } from '../composables/adminOverviewState.js'

const emit = defineEmits(['navigate', 'retry-session'])
const { data, loading, error, permissionDenied, load, dispose } = createAdminOverviewState({ api })
onMounted(load)
onUnmounted(dispose)
</script>

<template>
  <section class="admin-overview" aria-labelledby="overview-heading" :aria-busy="loading">
    <header class="overview-heading">
      <div><h2 id="overview-heading">Tổng quan hôm nay</h2>
        <p v-if="data">Cập nhật {{ data.generated_at }} (UTC+7)</p>
      </div>
      <button v-if="!permissionDenied" class="ui-button" type="button" :disabled="loading" @click="load">
        {{ loading ? 'Đang tải...' : 'Tải lại tổng quan' }}
      </button>
    </header>
    <p v-if="loading" role="status">Đang tải số liệu từ máy chủ...</p>
    <p v-if="error" class="ui-alert" role="alert">{{ error }}</p>
    <button v-if="permissionDenied" type="button" class="ui-button" @click="emit('retry-session')">Kiểm tra lại phiên đăng nhập</button>
    <template v-if="data">
      <div class="overview-cards">
        <article class="overview-card"><h3>Thiết bị</h3>
          <p><strong data-kpi="devices_available">{{ data.summary.devices_available }}</strong> khả dụng</p>
          <p><strong data-kpi="devices_broken">{{ data.summary.devices_broken }}</strong> đang hỏng</p>
          <small>Khả dụng theo trạng thái thiết bị, gồm cả thiết bị đang mượn.</small>
        </article>
        <article class="overview-card"><h3>Đang được mượn</h3><strong data-kpi="open_loans">{{ data.summary.open_loans }}</strong><p>Lượt chưa trả</p></article>
        <article class="overview-card"><h3>Quá hạn trả</h3>
          <a href="#/history?overdue=1" class="overdue-link" :aria-label="`${data.summary.overdue_loans} lượt quá hạn — xem lịch sử đã lọc`" @click.prevent="emit('navigate', '#/history?overdue=1')"><strong data-kpi="overdue_loans">{{ data.summary.overdue_loans }}</strong></a>
          <p>Chỉ lượt chưa trả</p>
        </article>
        <article class="overview-card"><h3>Lượt mượn hôm nay</h3><strong data-kpi="loans_today">{{ data.summary.loans_today }}</strong><p>Theo thời điểm tạo lượt mượn (UTC+7)</p></article>
      </div>
      <h3>Đang quá hạn trả</h3>
      <p v-if="data.overdue_items.length === 0" role="status">Không có lượt đang quá hạn trả.</p>
      <div v-else class="overview-table-wrap">
        <table class="overview-table" aria-label="5 lượt quá hạn lâu nhất">
          <thead><tr><th scope="col">Thiết bị</th><th scope="col">Người mượn</th><th scope="col">Phòng</th><th scope="col">Hạn trả (UTC+7)</th><th scope="col">Quá hạn</th></tr></thead>
          <tbody><tr v-for="item in data.overdue_items" :key="item.id" :data-id="item.id">
            <td data-label="Thiết bị"><strong>{{ item.device.code }}</strong><p>{{ item.device.name }}</p></td>
            <td data-label="Người mượn">{{ item.user.name }}</td>
            <td data-label="Phòng">{{ item.classroom.name }} · {{ item.classroom.building }}</td>
            <td data-label="Hạn trả (UTC+7)">{{ item.end_transaction_plan }}</td>
            <td data-label="Quá hạn">{{ formatOverdueDuration(item.overdue_seconds) }}</td>
          </tr></tbody>
        </table>
      </div>
      <p class="overview-note">Tối đa 5 lượt, quá hạn lâu nhất trước. Số liệu được chụp tại thời điểm cập nhật; tải lại để xem thay đổi.</p>
    </template>
  </section>
</template>

<style scoped>
.admin-overview { padding: 20px 24px; background: white; border: 1px solid #d9e1ec; border-radius: 10px; min-width: 0; }
.overview-heading { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; align-items: start; }
h2 { margin: 0 0 8px; font-size: 1.2rem; }
.overview-heading p, .overview-note { font-size: .88rem; color: #475569; }
.overview-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
.overview-card { padding: 16px; background: #f8fafc; border: 1px solid #d9e1ec; border-radius: 8px; overflow-wrap: anywhere; }
.overview-card h3 { font-size: 1rem; margin: 0 0 12px; }
.overview-card strong { font-size: 1.65rem; }
.overview-card p { margin: 8px 0; }
.overview-card small { color: #475569; }
.overdue-link { color: #b91c1c; text-decoration: underline; }
a:focus-visible, button:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 3px; }
.overview-table { border-collapse: collapse; width: 100%; text-align: left; }
.overview-table th, .overview-table td { padding: 12px; border-bottom: 1px solid #d9e1ec; overflow-wrap: anywhere; }
.overview-table td p { margin: 4px 0 0; }
@media (max-width: 900px) { .overview-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) {
  .admin-overview { padding: 16px; }
  .overview-cards { grid-template-columns: 1fr; }
  .overview-table, .overview-table tbody, .overview-table tr, .overview-table td { display: block; }
  .overview-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
  .overview-table tr { border: 1px solid #d9e1ec; border-radius: 8px; margin-bottom: 12px; }
  .overview-table td { border: 0; }
  .overview-table td::before { content: attr(data-label); display: block; font-size: .8rem; font-weight: 600; color: #475569; margin-bottom: 4px; }
}
</style>
