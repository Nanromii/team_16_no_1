<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import api from '../services/api.js'
import { createClassroomState } from '../composables/classroomState.js'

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

const busy = computed(() => loading.value || deletingId.value !== null)
onMounted(() => load())
onUnmounted(dispose)
</script>

<template>
  <main class="page">
    <h1>Quản lý phòng học</h1>

    <form class="filters" @submit.prevent="search">
      <label>
        Tòa nhà
        <select id="building" v-model="filters.building" :disabled="permissionDenied">
          <option value="">Tất cả</option>
          <option v-for="building in buildings" :key="building" :value="building">
            {{ building }}
          </option>
        </select>
      </label>
      <label>
        Từ khóa
        <input id="keyword" v-model="filters.keyword" type="text" maxlength="100"
          :disabled="permissionDenied" />
      </label>
      <button type="submit" :disabled="busy || permissionDenied">Tìm kiếm</button>
    </form>

    <p v-if="error" role="alert" class="error">{{ error }}</p>
    <p v-if="cleanupPending" class="notice">
      Phòng đã xóa; avatar đang chờ dọn. Không cần thử xóa lại.
    </p>
    <p v-if="loading">Đang tải...</p>
    <p v-else-if="!permissionDenied && (items.length || !error)">Số phòng học tìm thấy: {{ pagination.total }}</p>

    <div class="per-page">
      <label for="per-page">Số dòng mỗi trang</label>
      <select id="per-page" v-model.number="perPageDraft" @change="changePerPage"
        :disabled="busy || permissionDenied">
        <option :value="10">10</option>
        <option :value="20">20</option>
      </select>
    </div>

    <div v-if="!permissionDenied" class="table-wrap">
      <table>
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
              <button type="button" :disabled="busy"
                @click="remove(classroom)">
                Xóa
              </button>
            </td>
          </tr>
          <tr v-if="!loading && !error && items.length === 0">
            <td colspan="5">Không có phòng học phù hợp.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav v-if="!permissionDenied && pagination.total_pages > 1" aria-label="Phân trang">
      <button type="button" :disabled="page <= 1 || busy" @click="goToPage(page - 1)">
        Trang trước
      </button>
      <span>Trang {{ page }} / {{ pagination.total_pages }}</span>
      <button type="button" :disabled="page >= pagination.total_pages || busy" @click="goToPage(page + 1)">
        Trang sau
      </button>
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
  flex-wrap: wrap;
  align-items: center;
  gap: .75rem;
  margin: 1rem 0;
}

.table-wrap {
  overflow-x: auto;
}

table {
  min-width: 38rem;
  overflow-wrap: anywhere;
  width: 100%;
  border-collapse: collapse;
}

th,
td:first-child,
td:last-child {
  white-space: nowrap;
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
