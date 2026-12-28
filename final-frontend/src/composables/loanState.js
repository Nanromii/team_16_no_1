import { reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'
import { formatApiErrorMessage } from '../services/authSession.js'

export function localLoanDate(value) {
  if (typeof value !== 'string' || !/^[1-9]\d{3}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/.test(value)) return ''
  const formatted = value.replace('T', ' ') + (value.length === 16 ? ':00' : '')
  const date = new Date(formatted.replace(' ', 'T') + '+07:00')
  if (!Number.isFinite(date.getTime())) return ''
  return new Date(date.getTime() + 7 * 3600000).toISOString().slice(0, 19).replace('T', ' ') === formatted ? formatted : ''
}

export function createLoanState({ action, id, api, verifySession, identity, onSuccess, multipleImages = false }) {
  const detail = ref(null)
  const busy = ref(false)
  const error = ref('')
  const errors = ref({})
  const needsRead = ref(true)
  const uncertain = ref(false)
  const draft = reactive({ classroom_id: '', start_transaction_plan: '', end_transaction_plan: '', note: '', image: null, images: [] })
  let revision = 0
  let active = true
  const owner = identity()
  const current = (ticket) => active && ticket === revision && !!owner && owner === identity()
  function clearDraft() {
    Object.assign(draft, { classroom_id: '', start_transaction_plan: '', end_transaction_plan: '', note: '', image: null, images: [] })
  }
  function invalidate() {
    ++revision
    clearDraft()
    detail.value = null
    busy.value = false
    needsRead.value = true
    uncertain.value = false
    errors.value = {}
    error.value = ''
  }
  async function verify(ticket) {
    const session = await verifySession()
    if (!current(ticket)) return false
    if (!session.authenticated || session.role !== 'user') throw new ApiError('Phiên không còn hợp lệ.', { status: 403 })
    return true
  }
  async function denied(ticket) {
    clearDraft()
    detail.value = null
    needsRead.value = true
    try { await verifySession() } catch { /* Auth lifecycle clears shell. */ }
    if (current(ticket)) error.value = 'Không còn quyền thao tác. Hãy đọc lại phiên và trạng thái.'
  }
  async function load() {
    if (!active || busy.value || uncertain.value) return
    const ticket = ++revision
    busy.value = true
    detail.value = null
    error.value = ''
    errors.value = {}
    needsRead.value = true
    try {
      if (!await verify(ticket)) return
      const { data } = await api.get(action === 'borrow' ? 'borrow_options.php' : 'return.php',
        action === 'borrow' ? { device_id: id } : { transaction_id: id })
      if (!current(ticket)) return
      if (action === 'borrow' ? data?.device?.id !== id || !Number.isInteger(data?.device?.device_type?.max_hours)
        || !Array.isArray(data?.classrooms?.items) || !data?.user?.name
        : data?.id !== id || !data?.device || data.returned_date !== null || typeof data.borrow_note !== 'string') {
        throw new ApiError('Dữ liệu không hợp lệ.', { kind: 'response' })
      }
      detail.value = data
      needsRead.value = false
    } catch (failure) {
      if (!current(ticket)) return
      error.value = formatApiErrorMessage(failure)
      if (failure.status === 403) await denied(ticket)
    } finally { if (current(ticket)) busy.value = false }
  }
  function validate() {
    const issues = {}
    if ([...draft.note.trim()].length > 1000) issues[action === 'borrow' ? 'borrow_note' : 'return_note'] = 'Không nhập quá 1000 ký tự.'
    const files = multipleImages ? draft.images : (draft.image ? [draft.image] : [])
    const imageField = multipleImages ? 'images' : 'image'
    if (files.length < 1 || files.length > (multipleImages ? 5 : 1)) issues[imageField] = multipleImages ? 'Hãy chọn từ 1 đến 5 ảnh thiết bị.' : 'Hãy chọn một ảnh thiết bị.'
    for (const file of files) {
      if (!/\.(jpe?g|png)$/i.test(file.name) || !['image/jpeg', 'image/png'].includes(file.type)
        || file.size > 5 * 1024 * 1024 || file.size < 1) issues[imageField] = 'Mỗi ảnh phải là jpg, jpeg, png và không quá 5 MiB.'
    }
    if (action === 'borrow') {
      if (!detail.value?.classrooms.items.some((room) => String(room.id) === String(draft.classroom_id))) issues.classroom_id = 'Hãy chọn phòng học.'
      const start = localLoanDate(draft.start_transaction_plan)
      const end = localLoanDate(draft.end_transaction_plan)
      if (!start) issues.start_transaction_plan = 'Hãy nhập thời gian bắt đầu hợp lệ (UTC+7).'
      if (!end) issues.end_transaction_plan = 'Hãy nhập thời gian kết thúc hợp lệ (UTC+7).'
      if (start && end) {
        const seconds = (Date.parse(end.replace(' ', 'T') + '+07:00') - Date.parse(start.replace(' ', 'T') + '+07:00')) / 1000
        if (seconds <= 0) issues.end_transaction_plan = 'Thời gian kết thúc phải sau thời gian bắt đầu.'
        else if (seconds > detail.value.device.device_type.max_hours * 3600) issues.end_transaction_plan = `Chỉ được mượn tối đa ${detail.value.device.device_type.max_hours} giờ.`
      }
    }
    errors.value = issues
    return Object.keys(issues).length === 0
  }
  async function submit() {
    if (!active || busy.value || needsRead.value || !detail.value || !validate()) return
    const ticket = ++revision
    busy.value = true // Before first await: double click cannot enqueue another POST.
    error.value = ''
    let sent = false
    try {
      if (!await verify(ticket)) return
      const form = new FormData()
      if (multipleImages) for (const file of draft.images) form.append('images[]', file)
      else form.set('image', draft.image)
      if (action === 'borrow') {
        form.set('device_id', String(id))
        form.set('classroom_id', String(draft.classroom_id))
        form.set('start_transaction_plan', localLoanDate(draft.start_transaction_plan))
        form.set('end_transaction_plan', localLoanDate(draft.end_transaction_plan))
        form.set('borrow_note', draft.note.trim())
      } else {
        form.set('transaction_id', String(id))
        form.set('return_note', draft.note.trim())
      }
      sent = true
      const result = await api.post(action === 'borrow' ? 'borrow.php' : 'return.php', form)
      if (!current(ticket)) return
      if (result.code !== (action === 'borrow' ? 201 : 200) || !Number.isInteger(result.data?.id)
        || (action === 'return' && typeof result.data.returned_date !== 'string')) {
        throw new ApiError('Dữ liệu không hợp lệ.', { kind: 'response' })
      }
      clearDraft()
      onSuccess(result.message)
    } catch (failure) {
      if (!current(ticket)) return
      errors.value = failure.errors || {}
      error.value = formatApiErrorMessage(failure)
      if (failure.status === 403) await denied(ticket)
      else if (sent && (failure.kind === 'network' || failure.kind === 'response' || failure.status >= 500 || !(failure instanceof ApiError))) {
        needsRead.value = true
        uncertain.value = true
        error.value = 'Chưa xác định thao tác đã được lưu hay chưa. Không gửi lại; hãy đối soát danh sách trước khi tiếp tục.'
      } else if ([404, 409].includes(failure.status)) needsRead.value = true
    } finally { if (current(ticket)) busy.value = false }
  }
  return { detail, busy, error, errors, needsRead, uncertain, draft, load, submit, invalidate,
    dispose: () => { active = false; invalidate() } }
}
