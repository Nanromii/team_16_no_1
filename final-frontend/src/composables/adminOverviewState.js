import { ref } from 'vue'
import { ApiError } from '../services/api.js'

export function formatOverdueDuration(seconds) {
  if (seconds < 3600) return 'Dưới 1 giờ'
  const hours = Math.floor(seconds / 3600)
  if (hours < 24) return `${hours} giờ`
  const rest = hours % 24
  return `${Math.floor(hours / 24)} ngày${rest ? ` ${rest} giờ` : ''}`
}

function validOverview(data) {
  const summaryKeys = ['devices_total', 'devices_available', 'devices_broken', 'open_loans', 'overdue_loans', 'loans_today']
  const timestamp = value => typeof value === 'string' && /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(value)
  const count = value => Number.isSafeInteger(value) && value >= 0
  return timestamp(data?.generated_at) && data.timezone === '+07:00'
    && summaryKeys.every(key => count(data.summary?.[key]))
    && Array.isArray(data.overdue_items) && data.overdue_items.length <= 5
    && data.overdue_items.every(item => item && Number.isSafeInteger(item.id) && item.id > 0
      && typeof item.device?.code === 'string' && typeof item.device?.name === 'string'
      && typeof item.user?.name === 'string' && typeof item.classroom?.name === 'string'
      && typeof item.classroom?.building === 'string' && timestamp(item.end_transaction_plan)
      && count(item.overdue_seconds) && item.overdue_seconds > 0)
}

export function createAdminOverviewState({ api }) {
  const data = ref(null)
  const loading = ref(false)
  const error = ref('')
  const permissionDenied = ref(false)
  let active = true
  let revision = 0

  async function load() {
    if (!active || permissionDenied.value) return
    const current = ++revision
    loading.value = true
    error.value = ''
    data.value = null // Never show old numbers as current during a failed refresh.
    try {
      const response = await api.get('dashboard.php')
      if (!active || current !== revision) return
      if (!validOverview(response?.data)) throw new ApiError('Dữ liệu tổng quan không hợp lệ.', { kind: 'response' })
      data.value = response.data
    } catch (failure) {
      if (!active || current !== revision) return
      permissionDenied.value = failure instanceof ApiError && failure.status === 403
      error.value = permissionDenied.value
        ? 'Phiên admin không còn quyền truy cập. Hãy kiểm tra lại phiên đăng nhập.'
        : 'Không thể tải tổng quan. Vui lòng thử lại.'
    } finally {
      if (active && current === revision) loading.value = false
    }
  }

  function dispose() {
    active = false
    ++revision
    data.value = null
    loading.value = false
  }

  return { data, loading, error, permissionDenied, load, dispose }
}
