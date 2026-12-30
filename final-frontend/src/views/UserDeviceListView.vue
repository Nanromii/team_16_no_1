<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import api from '../services/api.js'
import { authSession, syncSession } from '../services/authSession.js'
import { createUserDeviceState, userDeviceAction } from '../composables/userDeviceState.js'
import AppPagination from '../components/AppPagination.vue'
import DeviceImage from '../components/DeviceImage.vue'
import AppDialog from '../components/AppDialog.vue'
import LoanActionView from './LoanActionView.vue'

defineProps({ notice: { type: String, default: '' } })
const identity = () => authSession.authenticated && authSession.role === 'user'
  ? `${authSession.account?.id}:${authSession.account?.logged_in_at}` : ''
let storage
try { storage = window.sessionStorage } catch { /* Optional search preferences only. */ }
const state = createUserDeviceState({ api, verifySession: syncSession, identity, storage })
const { draft, applied, result, loading, error, fieldError, denied, offset } = state
const summary = ref(null)
const loanAction = ref(null)
const popupLocked = ref(false)
const localNotice = ref('')
let trigger
let active = true
function openAction(item) {
  const action = userDeviceAction(item)
  if (!action || loanAction.value) return
  trigger = { id: item.id }
  popupLocked.value = true
  loanAction.value = { action: action.action, id: action.device_id ?? action.transaction_id }
  localNotice.value = ''
}
function closeLoan() { if (!popupLocked.value) loanAction.value = null }
async function finishLoan(message) {
  loanAction.value = null
  popupLocked.value = false
  localNotice.value = message
  const owner = identity()
  await state.load() // Reads applied filters, never the unsubmitted search draft.
  await nextTick()
  if (!active || !owner || identity() !== owner) return
  const action = document.querySelector(`.user-devices tr[data-id="${trigger?.id}"] button[data-action]`)
  ;(action || summary.value)?.focus()
}
function reconcileLoan() {
  // Explicit uncertainty recovery, not Cancel/close and never a writer retry.
  finishLoan('Đã yêu cầu đối soát. Kiểm tra tình trạng thiết bị; không gửi lại thao tác mượn/trả chưa xác định.')
}
const appliedLabel = computed(() => [applied.q ? `Từ khóa: “${applied.q}”` : 'Mọi từ khóa',
  applied.loan_statuses.length === 1 ? (applied.loan_statuses[0] === 'free' ? 'Đang rảnh' : 'Đang mượn') : 'Mọi tình trạng',
  applied.mine ? 'Chỉ thiết bị tôi đang mượn' : 'Tất cả thiết bị khả dụng'].join(' · '))
function statusLabel(item) {
  return item.loan_status === 'free' ? 'Đang rảnh' : item.is_mine ? 'Đang mượn (tôi)' : 'Đang mượn'
}
async function changePage(page) {
  await state.goToPage(page)
  await nextTick()
  summary.value?.focus()
}
watch(identity, () => { loanAction.value = null; popupLocked.value = false; localNotice.value = ''; state.invalidate() }, { flush: 'sync' })
onMounted(state.load)
onUnmounted(() => { active = false; state.dispose() })
</script>

<template>
  <main class="catalog-page user-devices">
    <section class="catalog-panel">
      <div class="catalog-heading">
        <div><p class="eyebrow">NGƯỜI DÙNG · NO16</p><h1>Thiết bị <span>› Tìm kiếm</span></h1></div>
        <a class="ui-button" href="#/user">Trang chủ người dùng</a>
      </div>
      <p class="hint">Thiết bị khả dụng là thiết bị không hỏng, bao gồm cả thiết bị đang được mượn.</p>
      <form class="search-form" role="search" aria-label="Tìm kiếm thiết bị" @submit.prevent="state.search">
        <label class="keyword" for="device-keyword">Từ khóa
          <input id="device-keyword" v-model="draft.q" type="search" placeholder="Mã, tên hoặc mô tả thiết bị"
            :aria-invalid="!!fieldError" :aria-describedby="fieldError ? 'device-keyword-error' : undefined" @input="fieldError = ''">
        </label>
        <fieldset><legend>Tình trạng</legend>
          <label><input v-model="draft.loan_statuses" type="checkbox" value="free"> Đang rảnh</label>
          <label><input v-model="draft.loan_statuses" type="checkbox" value="borrowed"> Đang mượn</label>
        </fieldset>
        <label class="check"><input v-model="draft.mine" type="checkbox" :true-value="1" :false-value="0"> Thiết bị tôi đang mượn</label>
        <button class="ui-button primary" type="submit">Tìm kiếm</button>
      </form>
      <p v-if="fieldError" id="device-keyword-error" class="ui-alert" role="alert">{{ fieldError }}</p>
      <p v-if="localNotice || notice" class="ui-notice" role="status">{{ localNotice || notice }}</p>
      <p v-if="error" class="ui-alert" role="alert">{{ error }}</p>
      <div class="catalog-summary">
        <div ref="summary" tabindex="-1" role="status" aria-live="polite">
          <p v-if="loading">Đang tải danh sách…</p>
          <p v-else-if="result" data-testid="device-count">Số thiết bị tìm thấy: {{ result.pagination.total }}</p>
          <p v-else>Chưa có dữ liệu đã xác minh.</p>
          <small v-if="result">{{ appliedLabel }}</small>
        </div>
        <div class="summary-actions">
          <label>Số dòng mỗi trang
            <select name="per_page" :value="applied.per_page" :disabled="loading" @change="state.changePerPage(Number($event.target.value))">
              <option :value="10">10</option><option :value="20">20</option>
            </select>
          </label>
          <button type="button" class="ui-button" :disabled="loading" @click="state.load">{{ denied ? 'Kiểm tra phiên và tải lại' : 'Tải lại danh sách' }}</button>
        </div>
      </div>
      <table v-if="result" class="catalog-table device-table" aria-label="Danh sách thiết bị">
        <thead><tr><th scope="col">STT</th><th scope="col">Ảnh</th><th scope="col">Mã / Tên thiết bị</th><th scope="col">Loại / Giờ tối đa</th><th scope="col">Tình trạng</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
          <tr v-for="(item, index) in result.items" :key="item.id" :data-id="item.id">
            <td data-label="STT">{{ offset + index + 1 }}</td>
            <td data-label="Ảnh"><DeviceImage :filename="item.image?.file_name" :name="item.name" /></td>
            <td data-label="Thiết bị"><strong>{{ item.code }}</strong><p>{{ item.name }}</p><small>{{ item.description }}</small></td>
            <td data-label="Loại / Giờ tối đa">{{ item.device_type.name }}<p>Tối đa {{ item.device_type.max_hours }} giờ</p></td>
            <td data-label="Tình trạng"><span class="loan-badge" :class="{ free: item.loan_status === 'free', mine: item.is_mine }">{{ statusLabel(item) }}</span></td>
            <td data-label="Thao tác">
              <button v-if="userDeviceAction(item)" class="ui-button" type="button" :disabled="loading || denied"
                :data-action="userDeviceAction(item).action" @click="openAction(item)">{{ item.loan_status === 'free' ? 'Mượn' : 'Trả' }}</button>
              <span v-else class="hint">Không có thao tác</span>
            </td>
          </tr>
          <tr v-if="!result.items.length"><td colspan="6" class="empty">Không có thiết bị phù hợp bộ lọc.</td></tr>
        </tbody>
      </table>
      <AppPagination v-if="result" :page="applied.page" :total-pages="result.pagination.total_pages" :disabled="loading" @change="changePage" />
    </section>
    <AppDialog v-if="loanAction" class="borrow-dialog" :title="loanAction.action === 'borrow' ? 'Mượn thiết bị' : 'Trả thiết bị'" :busy="popupLocked" @close="closeLoan">
      <LoanActionView :key="`${loanAction.action}:${loanAction.id}`" :action="loanAction.action" :id="loanAction.id" modal @locked="popupLocked = $event"
        @cancel="closeLoan" @complete="finishLoan" @reconcile="reconcileLoan" />
    </AppDialog>
  </main>
</template>

<style scoped>
.borrow-dialog { width: min(800px, calc(100% - 32px)); }
.hint, small { color: #52667b; }
.search-form { display: flex; flex-wrap: wrap; align-items: end; gap: 18px; margin: 24px 0; }
.keyword { display: grid; gap: 8px; flex: 1 1 260px; font-weight: 600; }
input[type=search] { width: 100%; min-width: 0; min-height: 42px; border: 1px solid #b9cde1; border-radius: 7px; padding: 8px 12px; }
fieldset { border: 1px solid #d6e2ef; border-radius: 7px; margin: 0; padding: 8px 12px; }
fieldset label { display: inline-flex; align-items: center; gap: 4px; margin-right: 10px; }
.check { display: flex; gap: 6px; align-items: center; min-height: 42px; }
input[type=checkbox] { width: 18px; height: 18px; accent-color: #1a609f; }
.summary-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.device-table { table-layout: fixed; }
.device-table th:nth-child(1) { width: 6%; }.device-table th:nth-child(2) { width: 12%; }.device-table th:nth-child(3) { width: 29%; }
.device-table th:nth-child(4) { width: 20%; }.device-table th:nth-child(5) { width: 18%; }.device-table th:nth-child(6) { width: 15%; }
.device-table td { overflow-wrap: anywhere; }.device-table p { margin: 5px 0; }
.loan-badge { display: inline-block; background: #fff2dc; color: #805300; border-radius: 6px; padding: 5px 8px; font-weight: 600; }
.loan-badge.free { background: #e6f6ef; color: #176746; }.loan-badge.mine { background: #eaf0ff; color: #254da2; }
@media(max-width: 760px) {
  .device-table, .device-table tbody, .device-table tr, .device-table td { display: block; width: 100%; }
  .device-table thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
  .device-table tr { border: 1px solid #d6e2ef; border-radius: 8px; margin-bottom: 14px; }
  .device-table td { display: flex; align-items: start; gap: 12px; border: 0; padding: 9px 12px; flex-wrap: wrap; }
  .device-table td::before { content: attr(data-label); min-width: 100px; font-weight: 600; }
  .device-table td[data-label='Thiết bị'] { display: block; }.device-table td[data-label='Thiết bị']::before { display: block; margin-bottom: 5px; }
  .search-form > *, .summary-actions { width: 100%; }.keyword { flex-basis: 100%; }.catalog-panel { min-width: 0; }
}
</style>
