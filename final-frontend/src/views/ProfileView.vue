<script setup>
import { onMounted, onBeforeUnmount } from 'vue'
import api from '../services/api.js'
import { syncSession } from '../services/authSession.js'
import { createProfileState } from '../composables/profileState.js'
import UserAvatar from '../components/UserAvatar.vue'
const { profile, form, passwords, preview, busy, uncertain, error, notice, errors, denied, load, selectAvatar, save, dispose } = createProfileState({ api, syncSession })
onMounted(load)
onBeforeUnmount(dispose)
</script>

<template>
  <main class="profile-page">
    <h1>Hồ sơ cá nhân</h1>
    <p v-if="busy" role="status">Đang xử lý...</p>
    <p v-if="error" role="alert" class="ui-alert">{{ error }}</p>
    <p v-if="notice" role="status" class="ui-notice">{{ notice }}</p>
    <button v-if="error || uncertain || denied" type="button" :disabled="busy" @click="load">Tải lại hồ sơ / kiểm tra phiên</button>
    <a v-if="denied || uncertain" href="#/login">Đăng nhập lại để đối chiếu</a>
    <template v-if="profile && !denied">
      <form @submit.prevent="save('profile')">
        <h2>Thông tin tài khoản</h2>
        <p>Email: <strong>{{ profile.email }}</strong> (không thay đổi)</p>
        <fieldset :disabled="busy || uncertain">
          <label for="profile-name">Tên hiển thị</label>
          <input id="profile-name" v-model="form.name" required>
          <p v-if="errors.name" role="alert">{{ errors.name }}</p>
          <label for="profile-introduction">Tự giới thiệu</label>
          <textarea id="profile-introduction" v-model="form.introduction" rows="5"></textarea>
          <p v-if="errors.introduction" role="alert">{{ errors.introduction }}</p>
          <UserAvatar :filename="profile.avatar" :name="profile.name" />
          <img v-if="preview" :src="preview" width="80" height="80" alt="Ảnh đại diện mới">
          <label for="profile-avatar">Avatar mới (tùy chọn; bỏ trống giữ ảnh hiện tại)</label>
          <input id="profile-avatar" type="file" accept=".jpg,.jpeg,.png,.gif" @change="selectAvatar($event.target.files?.[0]); $event.target.value = ''">
          <p v-if="errors.avatar" role="alert">{{ errors.avatar }}</p>
          <button class="ui-button primary" type="submit">Cập nhật hồ sơ</button>
        </fieldset>
      </form>
      <form @submit.prevent="save('password')">
        <h2>Đổi mật khẩu</h2>
        <fieldset :disabled="busy || uncertain">
          <label for="profile-current-password">Mật khẩu hiện tại</label>
          <input id="profile-current-password" v-model="passwords.current_password" type="password" autocomplete="current-password" required>
          <p v-if="errors.current_password" role="alert">{{ errors.current_password }}</p>
          <label for="profile-password">Mật khẩu mới (8–32 ký tự, có chữ và số)</label>
          <input id="profile-password" v-model="passwords.password" type="password" autocomplete="new-password" required>
          <p v-if="errors.password" role="alert">{{ errors.password }}</p>
          <label for="profile-password-confirmation">Nhập lại mật khẩu mới</label>
          <input id="profile-password-confirmation" v-model="passwords.password_confirmation" type="password" autocomplete="new-password" required>
          <p v-if="errors.password_confirmation" role="alert">{{ errors.password_confirmation }}</p>
          <button class="ui-button primary" type="submit">Đổi mật khẩu</button>
        </fieldset>
      </form>
    </template>
  </main>
</template>

<style scoped>
.profile-page{max-width:900px;margin:auto;padding:24px 16px;overflow-wrap:anywhere}
form{background:white;border:1px solid #d9e1ec;border-radius:10px;padding:20px;margin:18px 0}
fieldset{border:0;padding:0;display:flex;flex-direction:column;gap:10px;min-width:0}
input,textarea{box-sizing:border-box;max-width:100%;padding:10px;border:1px solid #94a3b8;border-radius:5px;font:inherit}
button{align-self:flex-start;margin-top:10px}a{display:inline-block;margin:12px}img{object-fit:cover}
</style>
