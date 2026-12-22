<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import api from '../services/api.js'
import {
  createUserManagementState,
  formatUserCreatedAt,
  getUserStatusLabel,
} from '../composables/userManagementState.js'
import AppDialog from '../components/AppDialog.vue'
import AppPagination from '../components/AppPagination.vue'
import UserAvatar from '../components/UserAvatar.vue'

const activeDialog = ref(null)
let resolveDialog = null
const previewImage = ref(null)

/*
 * Open one structured confirmation dialog and resolve true on OK or false on Cancel/Escape.
 */
function confirmAction(config) {
  return new Promise((resolve) => {
    resolveDialog = resolve
    activeDialog.value = config
  })
}

function finishDialog(accepted) {
  const resolver = resolveDialog
  resolveDialog = null
  activeDialog.value = null
  if (resolver) resolver(accepted)
}

function openImagePreview(imageInfo) {
  previewImage.value = imageInfo
}

function closeImagePreview() {
  previewImage.value = null
}

const {
  draftFilters: filters,
  items,
  loading,
  busy,
  error,
  notice,
  cleanupPending,
  permissionDenied,
  page,
  perPageDraft,
  pagination,
  paginationOffset,
  load,
  search,
  changePerPage,
  goToPage,
  toggleStatus,
  removeUser,
  resetPassword,
  dispose,
} = createUserManagementState({ api, confirm: confirmAction })

onMounted(() => load())
onUnmounted(() => {
  finishDialog(false)
  dispose()
})
</script>

<template>
  <main class="catalog-page">
    <section class="catalog-panel">
      <header class="catalog-heading">
        <div>
          <p class="eyebrow">QUẢN TRỊ TÀI KHOẢN</p>
          <h1>Quản lý user <span>› Tìm kiếm</span></h1>
        </div>
      </header>

      <form class="catalog-filters" role="search" @submit.prevent="search">
        <label for="user-status-filter">
          Trạng thái
          <select id="user-status-filter" v-model="filters.status" :disabled="permissionDenied">
            <option value="">Tất cả</option>
            <option value="0">Chưa kích hoạt</option>
            <option value="1">Hoạt động</option>
            <option value="2">Bị khóa</option>
          </select>
        </label>

        <label class="grow" for="user-keyword-filter">
          Từ khóa
          <input
            id="user-keyword-filter"
            v-model="filters.keyword"
            type="search"
            maxlength="100"
            placeholder="Email hoặc tên hiển thị"
            :disabled="permissionDenied"
          />
        </label>

        <label class="checkbox-filter" for="user-reset-filter">
          <input
            id="user-reset-filter"
            v-model="filters.resetRequested"
            type="checkbox"
            :disabled="permissionDenied"
          />
          <span>Yêu cầu reset</span>
        </label>

        <button class="ui-button primary" type="submit" :disabled="busy || permissionDenied">
          Tìm kiếm
        </button>
      </form>

      <p v-if="error" role="alert" class="ui-alert">{{ error }}</p>
      <p v-if="notice" role="status" class="ui-notice">{{ notice }}</p>
      <p v-if="cleanupPending" class="ui-notice">
        Tài khoản đã xóa; ảnh đại diện đang chờ dọn. Không cần thử xóa lại.
      </p>

      <div class="catalog-summary">
        <p role="status">{{ loading ? 'Đang tải...' : `Số user tìm thấy: ${pagination.total}` }}</p>
        <label for="user-per-page">
          Số dòng mỗi trang
          <select
            id="user-per-page"
            v-model.number="perPageDraft"
            :disabled="busy || permissionDenied"
            @change="changePerPage"
          >
            <option :value="10">10</option>
            <option :value="20">20</option>
          </select>
        </label>
      </div>

      <div v-if="!permissionDenied" class="catalog-table-wrap">
        <table class="catalog-table" aria-label="Danh sách người dùng">
          <thead>
            <tr>
              <th>STT</th>
              <th>Avatar</th>
              <th>Email</th>
              <th>Tên hiển thị</th>
              <th>Trạng thái</th>
              <th>Ngày đăng ký</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(user, index) in items" :key="user.id" :data-id="user.id">
              <td>{{ paginationOffset + index + 1 }}</td>
              <td>
                <UserAvatar :filename="user.avatar" :name="user.name" @preview="openImagePreview" />
              </td>
              <td class="email-cell">
                <span>{{ user.email }}</span>
                <span v-if="user.reset_requested === 1" class="reset-badge">Yêu cầu reset</span>
              </td>
              <td><strong>{{ user.name }}</strong></td>
              <td>
                <span class="status-badge" :class="`status-${user.status}`">
                  {{ getUserStatusLabel(user.status) }}
                </span>
              </td>
              <td class="created-cell">{{ formatUserCreatedAt(user.created) }}</td>
              <td>
                <div class="row-actions wrap-actions">
                  <button
                    v-if="user.reset_requested === 1"
                    class="ui-button"
                    type="button"
                    :disabled="busy"
                    @click="resetPassword(user)"
                  >
                    Reset mật khẩu
                  </button>
                  <button
                    v-if="user.status === 1 || user.status === 2"
                    class="ui-button"
                    type="button"
                    :disabled="busy"
                    @click="toggleStatus(user)"
                  >
                    {{ user.status === 1 ? 'Khóa' : 'Mở khóa' }}
                  </button>
                  <button
                    class="ui-button danger-outline"
                    type="button"
                    :disabled="busy"
                    @click="removeUser(user)"
                  >
                    Xóa
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && !error && items.length === 0">
              <td colspan="7" class="empty">Không có người dùng phù hợp.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <AppPagination
        v-if="!permissionDenied && pagination.total_pages > 1"
        :page="page"
        :total-pages="pagination.total_pages"
        :disabled="busy"
        label="Phân trang người dùng"
        @change="goToPage"
      />
    </section>

    <AppDialog
      v-if="activeDialog"
      :title="activeDialog.title"
      :kind="activeDialog.kind"
      @close="finishDialog(false)"
    >
      <p>{{ activeDialog.message }}</p>
      <p v-if="activeDialog.hint" class="dialog-hint">{{ activeDialog.hint }}</p>
      <template #actions>
        <button autofocus type="button" @click="finishDialog(false)">Hủy</button>
        <button
          type="button"
          :class="activeDialog.kind === 'danger' ? 'danger' : 'primary'"
          @click="finishDialog(true)"
        >
          {{ activeDialog.confirmLabel }}
        </button>
      </template>
    </AppDialog>

    <AppDialog
      v-if="previewImage"
      :title="`Ảnh đại diện — ${previewImage.name}`"
      kind="info"
      @close="closeImagePreview"
    >
      <div class="preview-frame">
        <img :src="previewImage.url" :alt="`Ảnh đại diện gốc của ${previewImage.name}`" class="preview-image" />
      </div>
      <template #actions>
        <button autofocus type="button" @click="closeImagePreview">Đóng</button>
      </template>
    </AppDialog>
  </main>
</template>

<style scoped>
.checkbox-filter {
  display: inline-flex !important;
  flex-direction: row;
  align-items: center;
  gap: 8px;
  min-height: 42px;
  padding: 0 12px;
  border: 1px solid #b9cde1;
  border-radius: 7px;
  background: #ffffff;
  color: #17324d;
  cursor: pointer;
}

.checkbox-filter input[type='checkbox'] {
  width: 16px;
  height: 16px;
  min-height: auto;
  margin: 0;
}

.email-cell {
  display: flex;
  flex-direction: column;
  gap: 4px;
  overflow-wrap: anywhere;
}

.created-cell {
  white-space: nowrap;
  color: #52667b;
}

.wrap-actions {
  flex-wrap: wrap;
}

.status-badge,
.reset-badge {
  display: inline-block;
  width: fit-content;
  padding: 3px 9px;
  border-radius: 5px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.status-0 {
  background: #fff7e6;
  color: #9a5b00;
}

.status-1 {
  background: #e8f7f1;
  color: #10745a;
}

.status-2 {
  background: #fff1ef;
  color: #a52c37;
}

.reset-badge {
  background: #eaf3fb;
  color: #1a609f;
}

.preview-frame {
  display: flex;
  justify-content: center;
  align-items: center;
}

.preview-image {
  max-width: 100%;
  max-height: 65dvh;
  border-radius: 10px;
  border: 1px solid #d8e3ef;
  object-fit: contain;
}
</style>
