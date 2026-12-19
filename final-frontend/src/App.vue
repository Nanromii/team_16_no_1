<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import DeviceTypeCreateView from './views/DeviceTypeCreateView.vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'
import api from './services/api.js'
import { createClassroomState } from './composables/classroomState.js'

const hash = ref(window.location.hash)
function syncHash() {
  hash.value = window.location.hash
  if (hash.value === '#/classrooms') load()
}

const buildings = ['A5', 'T3', 'T4', 'T5']
const {
  draftFilters: filters,
  items,
  loading,
  error,
  cleanupPending,
  permissionDenied,
  deletingId,
  page,
  perPage,
  perPageDraft,
  pagination,
  paginationOffset,
  load,
  search,
  changePerPage,
  goToPage,
  remove,
  dispose,
} = createClassroomState({ api, confirm: window.confirm.bind(window) })

onMounted(() => {
  window.addEventListener('hashchange', syncHash)
  if (hash.value === '#/classrooms') load()
})
onUnmounted(() => {
  window.removeEventListener('hashchange', syncHash)
  dispose()
})
</script>

<template>
  <DeviceTypeCreateView v-if="hash === '#/device-types/create'" />
  <DeviceTypeListView v-else-if="hash === '#/device-types'" />

  <main v-else-if="hash === '#/classrooms'" class="page">
    <h1>Quản lý phòng học</h1>

    <form class="filters" @submit.prevent="search">
      <label for="building">Tòa nhà</label>
      <select id="building" v-model="filters.building" :disabled="permissionDenied">
        <option value="">Tất cả</option>
        <option v-for="building in buildings" :key="building" :value="building">
          {{ building }}
        </option>
      </select>

      <label for="keyword">Từ khóa</label>
      <input id="keyword" v-model="filters.keyword" type="text" maxlength="100"
        :disabled="permissionDenied" />
      <button type="submit" :disabled="loading || permissionDenied">Tìm kiếm</button>
    </form>

    <p v-if="error" class="error">{{ error }}</p>
    <p v-else-if="cleanupPending" class="notice">
      Phòng đã xóa; avatar đang chờ dọn. Không cần thử xóa lại.
    </p>
    <p v-else-if="loading">Đang tải...</p>
    <p v-else>Số phòng học tìm thấy: {{ pagination.total }}</p>

    <div class="per-page">
      <label for="per-page">Số dòng mỗi trang</label>
      <select id="per-page" v-model.number="perPageDraft" @change="changePerPage"
        :disabled="permissionDenied">
        <option :value="10">10</option>
        <option :value="20">20</option>
      </select>
    </div>

    <table v-if="!permissionDenied">
      <thead>
        <tr>
          <th>STT</th>
          <th>Tên phòng học</th>
          <th>Tòa nhà</th>
          <th>Mô tả chi tiết</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(classroom, index) in items" :key="classroom.id">
          <td>{{ paginationOffset + index + 1 }}</td>
          <td>{{ classroom.name }}</td>
          <td>{{ classroom.building }}</td>
          <td>{{ classroom.description }}</td>
          <td>
            <button type="button" disabled title="Chức năng sửa chưa triển khai">Sửa</button>
            <button type="button" :disabled="deletingId === classroom.id"
              @click="remove(classroom)">
              Xóa
            </button>
          </td>
        </tr>
        <tr v-if="!loading && items.length === 0">
          <td colspan="5">Không có phòng học phù hợp.</td>
        </tr>
      </tbody>
    </table>

    <nav v-if="!permissionDenied && pagination.total_pages > 1" aria-label="Phân trang">
      <button type="button" :disabled="page <= 1 || loading" @click="goToPage(page - 1)">
        Trang trước
      </button>
      <span>Trang {{ page }} / {{ pagination.total_pages }}</span>
      <button type="button" :disabled="page >= pagination.total_pages || loading" @click="goToPage(page + 1)">
        Trang sau
      </button>
    </nav>
  </main>

  <main v-else>
    <h1>No1 — Quản lý mượn và trả thiết bị</h1>
    <nav aria-label="Chức năng loại thiết bị">
      <a href="#/device-types">Danh sách loại thiết bị</a>
      · <a href="#/device-types/create">Đăng ký loại thiết bị</a>
    </nav>
  </main>
</template>

<style scoped>
.page {
  max-width: 960px;
  margin: 2rem auto;
  padding: 0 1rem;
  font-family: Arial, sans-serif;
}

.filters,
.per-page,
nav {
  display: flex;
  align-items: center;
  gap: .75rem;
  margin: 1rem 0;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  border: 1px solid #ccc;
  padding: .55rem;
  text-align: left;
  vertical-align: top;
}

button {
  padding: .45rem .75rem;
}

.error {
  color: #b00020;
}

.notice {
  color: #8a5a00;
}
</style>
