<script setup>
import { onUnmounted, ref } from 'vue'
import DeviceTypeCreateView from './views/DeviceTypeCreateView.vue'

const hash = ref(window.location.hash)
function updateHash() {
  hash.value = window.location.hash
}
window.addEventListener('hashchange', updateHash)
onUnmounted(() => window.removeEventListener('hashchange', updateHash))
</script>

<template>
  <DeviceTypeCreateView v-if="hash === '#/device-types/create'" />
  <main v-else>
    <h1>No1 — Quản lý mượn và trả thiết bị</h1>
    <a href="#/device-types/create">Đăng ký loại thiết bị</a>
  </main>
</template>
