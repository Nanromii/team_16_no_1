<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import api from '../services/api.js'
import { createClassroomState } from '../composables/classroomState.js'
import { useConfirmDialog } from '../composables/confirmDialog.js'
import { buildClassroomEditHash } from '../utils/navigation.js'
import AppDialog from '../components/AppDialog.vue'
import AppPagination from '../components/AppPagination.vue'
import ClassroomAvatar from '../components/ClassroomAvatar.vue'

const buildings = ['A5', 'T3', 'T4', 'T5']
const { message, confirm, finish } = useConfirmDialog()
const {
  draftFilters: filters, items, loading, error, cleanupPending, permissionDenied,
  deletingId, page, perPageDraft, pagination, paginationOffset,
  load, search, changePerPage, goToPage, remove, dispose,
} = createClassroomState({ api, confirm })
const busy = computed(() => loading.value || deletingId.value !== null)
onMounted(() => load())
onUnmounted(dispose)
</script>

<template>
  <main class="catalog-page">
    <section class="catalog-panel">
      <header class="catalog-heading">
        <div><p class="eyebrow">QUẢN TRỊ DANH MỤC</p><h1>Phòng học <span>› Tìm kiếm</span></h1></div>
        <a v-if="!permissionDenied" class="ui-button catalog-add" href="#/classrooms/create">+ Thêm phòng học</a>
      </header>
      <form class="catalog-filters" role="search" @submit.prevent="search">
        <label for="building">Tòa nhà<select id="building" v-model="filters.building" :disabled="permissionDenied"><option value="">Tất cả</option><option v-for="building in buildings" :key="building" :value="building">{{ building }}</option></select></label>
        <label class="grow" for="keyword">Từ khóa<input id="keyword" v-model="filters.keyword" type="search" maxlength="100" placeholder="Tên phòng hoặc mô tả" :disabled="permissionDenied"></label>
        <button class="ui-button primary" type="submit" :disabled="busy || permissionDenied">Tìm kiếm</button>
      </form>
      <p v-if="error" role="alert" class="ui-alert">{{ error }}</p>
      <p v-if="cleanupPending" class="ui-notice">Phòng đã xóa; avatar đang chờ dọn. Không cần thử xóa lại.</p>
      <div class="catalog-summary">
        <p role="status">{{ loading ? 'Đang tải...' : `Số phòng học tìm thấy: ${pagination.total}` }}</p>
        <label for="per-page">Số dòng mỗi trang<select id="per-page" v-model.number="perPageDraft" :disabled="busy || permissionDenied" @change="changePerPage"><option :value="10">10</option><option :value="20">20</option></select></label>
      </div>
      <div v-if="!permissionDenied" class="catalog-table-wrap">
        <table class="catalog-table" aria-label="Danh sách phòng học">
          <thead><tr><th>STT</th><th>Ảnh</th><th>Tên phòng học</th><th>Tòa nhà</th><th>Mô tả chi tiết</th><th>Thao tác</th></tr></thead>
          <tbody>
            <tr v-for="(classroom, index) in items" :key="classroom.id" :data-id="classroom.id">
              <td>{{ paginationOffset + index + 1 }}</td>
              <td><ClassroomAvatar :filename="classroom.avatar" :name="classroom.name" /></td>
              <td><strong>{{ classroom.name }}</strong></td><td><span class="building-badge">{{ classroom.building }}</span></td><td class="description">{{ classroom.description }}</td>
              <td><div class="row-actions"><a class="ui-button" :href="buildClassroomEditHash(classroom.id)">Sửa</a><button class="ui-button danger-outline" type="button" :disabled="busy" @click="remove(classroom)">Xóa</button></div></td>
            </tr>
            <tr v-if="!loading && !error && items.length === 0"><td colspan="6" class="empty">Không có phòng học phù hợp.</td></tr>
          </tbody>
        </table>
      </div>
      <AppPagination v-if="!permissionDenied && pagination.total_pages > 1" :page="page" :total-pages="pagination.total_pages" :disabled="busy" label="Phân trang phòng học" @change="goToPage" />
    </section>
    <AppDialog v-if="message" title="Xóa phòng học?" kind="danger" @close="finish(false)">
      <p>{{ message }}</p><p class="dialog-hint">Thao tác này không thể hoàn tác. Phòng có lịch sử mượn sẽ được bảo vệ.</p>
      <template #actions><button autofocus type="button" @click="finish(false)">Hủy</button><button type="button" class="danger" @click="finish(true)">Xóa phòng học</button></template>
    </AppDialog>
  </main>
</template>
