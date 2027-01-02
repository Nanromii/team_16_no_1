<script setup>
import { computed, ref, watch } from 'vue'
import { resolveBackendOrigin } from '../utils/navigation.js'
import ImageViewer from './ImageViewer.vue'
const props = defineProps({ filename: String, name: String })
const failed = ref(false)
watch(() => props.filename, () => { failed.value = false })
const url = computed(() => {
  const name = props.filename
  return typeof name === 'string' && /^[a-zA-Z0-9_-]+\.(png|jpe?g|gif)$/i.test(name)
    ? `${resolveBackendOrigin()}/web/avatar/${encodeURIComponent(name)}` : ''
})
</script>
<template>
  <ImageViewer v-if="url && !failed" :src="url" :alt="`Ảnh ${name}`" :title="`Ảnh phòng học: ${name}`">
    <img class="room-avatar" :src="url" :alt="`Ảnh ${name}`" width="72" height="54" loading="lazy" @error="failed = true">
  </ImageViewer>
  <span v-else class="room-avatar fallback" role="img" :aria-label="`Chưa có ảnh ${name}`">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 11 9-8 9 8M5 9v12h14V9M9 21v-8h6v8" /></svg>
    <small>Chưa có ảnh</small>
  </span>
</template>
<style scoped>
.room-avatar { display: block; width: 72px; height: 54px; border: 1px solid #d8e3ef; border-radius: 8px; object-fit: cover; background: #edf4fb; }
.fallback { display: flex; flex-direction: column; align-items: center; justify-content: center; color: #527293; }
small { font: 10px/1.2 system-ui, sans-serif; }
</style>
