<script setup>
import { computed, ref, watch } from 'vue'
import { resolveBackendOrigin } from '../utils/navigation.js'
import ImageViewer from './ImageViewer.vue'
const props = defineProps({ filename: String, name: String, directory: { type: String, default: 'device' } })
const failed = ref(false)
watch(() => [props.filename, props.directory], () => { failed.value = false })
const url = computed(() => typeof props.filename === 'string'
  && ['device', 'borrow'].includes(props.directory)
  && /^[a-zA-Z0-9_-]+\.(png|jpe?g|gif)$/i.test(props.filename)
  ? `${resolveBackendOrigin()}/web/${props.directory}/${encodeURIComponent(props.filename)}` : '')
</script>
<template>
  <ImageViewer v-if="url && !failed" :src="url" :alt="`Ảnh ${name}`" :title="`Ảnh thiết bị: ${name}`">
    <img class="device-image" :src="url" :alt="`Ảnh ${name}`" width="80" height="60" loading="lazy" @error="failed = true">
  </ImageViewer>
  <span v-else class="device-image fallback" role="img" :aria-label="`Chưa có ảnh ${name}`">Chưa có ảnh</span>
</template>
<style scoped>
.device-image { display: block; width: 80px; height: 60px; flex-shrink: 0; border: 1px solid #d8e3ef; border-radius: 8px; object-fit: cover; background: #edf4fb; }
.fallback { display: flex; align-items: center; justify-content: center; text-align: center; color: #527293; font-size: 11px; }
</style>
