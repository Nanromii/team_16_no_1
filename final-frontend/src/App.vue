<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import DeviceTypeListView from './views/DeviceTypeListView.vue'

const hash = ref(window.location.hash)
function syncHash() {
  hash.value = window.location.hash
}

onMounted(() => window.addEventListener('hashchange', syncHash))
onUnmounted(() => window.removeEventListener('hashchange', syncHash))
</script>

<template>
  <DeviceTypeListView v-if="hash === '#/device-types'" />
  <main v-else>
    <h1>No1 — Quản lý mượn và trả thiết bị</h1>
    <p>Bộ khung Vue. Chưa triển khai chức năng nghiệp vụ.</p>
  </main>
</template>
