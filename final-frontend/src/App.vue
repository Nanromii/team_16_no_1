<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'
import api, { ApiError } from './services/api.js'

const hash = ref(window.location.hash)
function syncHash() {
  hash.value = window.location.hash
  if (hash.value === '#/classrooms') load()
}

const buildings = ['A5', 'T3', 'T4', 'T5']
const filters = reactive({ building: '', keyword: '' })
const items = ref([])
const loading = ref(false)
const error = ref('')
const deletingId = ref(null)
const page = ref(1)
const perPage = ref(10)
const pagination = reactive({ total: 0, total_pages: 1 })
const paginationOffset = computed(() => (page.value - 1) * perPage.value)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const response = await api.get('classrooms.php', {
      building: filters.building,
      q: filters.keyword,
      page: page.value,
      per_page: perPage.value,
    })
    items.value = response.data.items
    pagination.total = response.data.pagination.total
    pagination.total_pages = response.data.pagination.total_pages

    if (page.value > pagination.total_pages && page.value > 1) {
      page.value = Math.max(1, pagination.total_pages)
      await load()
    }
  } catch (requestError) {
    applyError(requestError)
  } finally {
    loading.value = false
  }
}

function search() {
  page.value = 1
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

function goToPage(targetPage) {
  page.value = targetPage
  load()
}

async function remove(classroom) {
  const confirmed = window.confirm(
    `Bạn có chắc chắn muốn xóa phòng học ${classroom.name} (${classroom.building})?`
  )
  if (!confirmed) return

  deletingId.value = classroom.id
  error.value = ''
  try {
    await api.delete('classrooms.php', { id: classroom.id })
    await load()
  } catch (requestError) {
    applyError(requestError)
  } finally {
    deletingId.value = null
  }
}

function applyError(requestError) {
  if (requestError instanceof ApiError) {
    error.value = requestError.message
  } else {
    error.value = 'Không thể kết nối tới API.'
  }
}

onMounted(() => {
  window.addEventListener('hashchange', syncHash)
  if (hash.value === '#/classrooms') load()
})
onUnmounted(() => window.removeEventListener('hashchange', syncHash))
</script>

<template>
  <DeviceTypeListView v-if="hash === '#/device-types'" />

  <main v-else-if="hash === '#/classrooms'" class="page">
    <h1>Quản lý phòng học</h1>

    <form class="filters" @submit.prevent="search">
      <label for="building">Tòa nhà</label>
      <select id="building" v-model="filters.building">
        <option value="">Tất cả</option>
        <option v-for="building in buildings" :key="building" :value="building">
          {{ building }}
        </option>
      </select>

      <label for="keyword">Từ khóa</label>
      <input id="keyword" v-model="filters.keyword" type="text" maxlength="100" />
      <button type="submit" :disabled="loading">Tìm kiếm</button>
    </form>

    <p v-if="error" class="error">{{ error }}</p>
    <p v-else-if="loading">Đang tải...</p>
    <p v-else>Số phòng học tìm thấy: {{ pagination.total }}</p>

    <div class="per-page">
      <label for="per-page">Số dòng mỗi trang</label>
      <select id="per-page" v-model.number="perPage" @change="changePerPage">
        <option :value="10">10</option>
        <option :value="20">20</option>
      </select>
    </div>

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
            <button type="button" :disabled="deletingId === classroom.id" @click="remove(classroom)">
              Xóa
            </button>
          </td>
        </tr>
        <tr v-if="!loading && items.length === 0">
          <td colspan="5">Không có phòng học phù hợp.</td>
        </tr>
      </tbody>
    </table>

    <nav v-if="pagination.total_pages > 1" aria-label="Phân trang">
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
    <p>Bộ khung Vue. Chưa triển khai chức năng nghiệp vụ.</p>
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
</style>
