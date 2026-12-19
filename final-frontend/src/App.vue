<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import ClassroomListView from './views/ClassroomListView.vue'
import DeviceTypeCreateView from './views/DeviceTypeCreateView.vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'

const hash = ref(window.location.hash)
function syncHash() {
  hash.value = window.location.hash
}

onMounted(() => window.addEventListener('hashchange', syncHash))
onUnmounted(() => window.removeEventListener('hashchange', syncHash))
</script>

<template>
  <DeviceTypeCreateView v-if="hash === '#/device-types/create'" />
  <DeviceTypeListView v-else-if="hash === '#/device-types'" />
  <ClassroomListView v-else-if="hash === '#/classrooms'" />
  <main v-else>
    <h1>No1 — Quản lý mượn và trả thiết bị</h1>
    <nav aria-label="Chức năng loại thiết bị">
      <a href="#/device-types">Danh sách loại thiết bị</a>
      · <a href="#/device-types/create">Đăng ký loại thiết bị</a>
    </nav>
  </main>
</template>
