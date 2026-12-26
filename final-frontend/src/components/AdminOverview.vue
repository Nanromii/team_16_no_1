<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import api, { ApiError } from '../services/api.js'
const emit = defineEmits(['navigate'])
const data = ref(null), loading = ref(false), error = ref('')
let active = true, revision = 0
async function load() {
  const id = ++revision; loading.value = true; error.value = ''; data.value = null
  try {
    const r = await api.get('dashboard.php')
    if (!active || id !== revision) return
    if (r.code !== 200 || !r.data || !Array.isArray(r.data.items) || ['available_devices','broken_devices','borrowed','overdue','borrowed_today'].some(k => !Number.isSafeInteger(r.data[k]) || r.data[k] < 0)) throw new Error('invalid')
    data.value = r.data
  } catch (e) {
    if (active && id === revision) error.value = e instanceof ApiError && e.status === 403 ? 'Không còn quyền quản trị. Hãy đăng nhập lại.' : 'Không thể tải tổng quan. Vui lòng thử lại.'
  } finally { if (active && id === revision) loading.value = false }
}
function overdue(value) { return value >= 86400 ? `${Math.floor(value / 86400)} ngày ${Math.floor(value % 86400 / 3600)} giờ` : `${Math.floor(value / 3600)} giờ ${Math.floor(value % 3600 / 60)} phút` }
onMounted(load)
onBeforeUnmount(() => { active = false; revision++; data.value = null })
</script>
<template>
  <section aria-labelledby="overview-heading" class="overview">
    <h2 id="overview-heading">Tổng quan hôm nay</h2>
    <p v-if="loading" role="status">Đang tải số liệu...</p>
    <p v-if="error" role="alert">{{ error }}</p>
    <button type="button" :disabled="loading" @click="load">Tải lại tổng quan</button>
    <template v-if="data">
      <p>Thời điểm số liệu (UTC+7): {{ data.as_of }}</p>
      <div class="cards">
        <article><h3>Thiết bị</h3><p>Khả dụng: <strong data-count="available_devices">{{ data.available_devices }}</strong></p><p>Đang hỏng: <strong data-count="broken_devices">{{ data.broken_devices }}</strong></p></article>
        <article><h3>Đang được mượn</h3><strong data-count="borrowed">{{ data.borrowed }}</strong></article>
        <article><h3>Quá hạn trả</h3><a href="#/history?overdue=1" @click.prevent="emit('navigate', '#/history?overdue=1')" data-count="overdue">{{ data.overdue }}</a></article>
        <article><h3>Lượt mượn hôm nay</h3><strong data-count="borrowed_today">{{ data.borrowed_today }}</strong></article>
      </div>
      <h3>Đang quá hạn trả (tối đa 5 lượt)</h3>
      <div class="table-wrap"><table><thead><tr><th>Thiết bị</th><th>Người mượn</th><th>Phòng</th><th>Hạn trả</th><th>Quá hạn</th></tr></thead>
        <tbody><tr v-for="item in data.items" :key="item.transaction_id"><td>{{ item.device_code }} — {{ item.device_name }}</td><td>{{ item.borrower_name }}</td><td>{{ item.classroom_name }}</td><td>{{ item.end_transaction_plan }}</td><td>{{ overdue(item.overdue_seconds) }}</td></tr><tr v-if="!data.items.length"><td colspan="5">Không có lượt quá hạn.</td></tr></tbody></table></div>
    </template>
  </section>
</template>
<style scoped>
.overview{padding:20px 24px;background:white;border:1px solid #d9e1ec;border-radius:10px;min-width:0}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}.cards article{padding:12px;background:#eff6ff;border-radius:8px}.cards strong,.cards a{font-size:1.5rem}
.table-wrap{max-width:100%;overflow-x:auto}table{width:100%;border-collapse:collapse}td,th{padding:10px;text-align:left;border-bottom:1px solid #d9e1ec}h2{margin-top:0}
</style>
