import { reactive, ref } from 'vue'
import { ApiError } from '../services/api.js'

export function createProfileState({ api, syncSession, createUrl = URL.createObjectURL, revokeUrl = URL.revokeObjectURL }) {
  const profile = ref(null), form = reactive({ name: '', introduction: '' })
  const passwords = reactive({ current_password: '', password: '', password_confirmation: '' })
  const avatar = ref(null), preview = ref(''), busy = ref(false), uncertain = ref(false)
  const error = ref(''), notice = ref(''), errors = ref({}), denied = ref(false)
  let active = true, revision = 0
  function clearPasswords() { for (const key of Object.keys(passwords)) passwords[key] = '' }
  function clearFile() { if (preview.value) revokeUrl(preview.value); preview.value = ''; avatar.value = null }
  function accept(data) {
    if (!data || !Number.isSafeInteger(data.id) || ['email','name','avatar','introduction'].some(k => typeof data[k] !== 'string')) throw new ApiError('Hồ sơ trả về không hợp lệ.', { kind: 'response' })
    profile.value = data; form.name = data.name; form.introduction = data.introduction
  }
  function fail(e, writing) {
    errors.value = e instanceof ApiError ? e.errors : {}
    error.value = e instanceof ApiError ? e.message : 'Không thể kết nối tới máy chủ.'
    if (e instanceof ApiError && e.status === 403) {
      denied.value = true; profile.value = null; form.name = ''; form.introduction = ''; clearFile(); clearPasswords()
    } else if (writing && (!(e instanceof ApiError) || e.kind !== 'http' || e.status >= 500)) {
      uncertain.value = true; clearFile()
      error.value = 'Chưa xác định kết quả cập nhật. Không gửi lại; hãy tải lại hồ sơ. Với đổi mật khẩu, đăng nhập lại để đối chiếu.'
    }
  }
  async function load() {
    if (!active || busy.value) return
    busy.value = true; error.value = ''; notice.value = ''; const id = ++revision
    try {
      await syncSession()
      const r = await api.get('my_profile.php')
      if (!active || id !== revision) return
      if (r.code !== 200) throw new ApiError('Phản hồi không hợp lệ.', { kind: 'response' })
      accept(r.data); clearFile(); clearPasswords(); errors.value = {}; uncertain.value = false; denied.value = false
    } catch (e) { if (active && id === revision) fail(e, false) }
    finally { if (active && id === revision) busy.value = false }
  }
  function selectAvatar(file) {
    clearFile(); errors.value = {}
    if (!file) return
    if (!/\.(jpe?g|png|gif)$/i.test(file.name) || file.size > 2 * 1024 * 1024) { errors.value = { avatar: 'Chọn ảnh jpg, jpeg, png, gif tối đa 2MiB.' }; return }
    avatar.value = file; preview.value = createUrl(file)
  }
  async function save(kind) {
    if (!active || busy.value || uncertain.value || denied.value || !profile.value) return
    busy.value = true; error.value = ''; notice.value = ''; errors.value = {}; const id = ++revision
    try {
      let response
      if (kind === 'password') {
        response = await api.post('change_password.php', { ...passwords })
        if (response.code !== 200 || response.data?.changed !== true) throw new ApiError('Phản hồi không hợp lệ.', { kind: 'response' })
      } else {
        const body = new FormData(); body.append('name', form.name); body.append('introduction', form.introduction)
        if (avatar.value) body.append('avatar', avatar.value)
        response = await api.post('my_profile.php', body)
        if (response.code !== 200 || response.data?.profile?.id !== profile.value.id) throw new ApiError('Phản hồi không hợp lệ.', { kind: 'response' })
      }
      if (!active || id !== revision) return
      if (kind !== 'password') { accept(response.data.profile); clearFile() }
      await syncSession()
      if (!active || id !== revision) return
      notice.value = response.message + (response.data?.cleanup_pending ? ' Ảnh cũ đang chờ dọn, không cần gửi lại.' : '')
    } catch (e) { if (active && id === revision) fail(e, true) }
    finally { clearPasswords(); if (active && id === revision) busy.value = false }
  }
  function dispose() { active = false; revision++; profile.value = null; form.name = ''; form.introduction = ''; clearPasswords(); clearFile() }
  return { profile, form, passwords, avatar, preview, busy, uncertain, error, notice, errors, denied, load, selectAvatar, save, dispose }
}
