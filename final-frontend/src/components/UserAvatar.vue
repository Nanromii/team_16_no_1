<script setup>
import { computed, ref, watch } from 'vue'
import { resolveBackendOrigin } from '../utils/navigation.js'

const props = defineProps({
  filename: {
    type: String,
    default: '',
  },
  name: {
    type: String,
    default: '',
  },
})
const emit = defineEmits(['preview'])

const failed = ref(false)
watch(() => props.filename, () => {
  failed.value = false
})

const imageUrl = computed(() => {
  const file = props.filename.trim()
  return /^[a-zA-Z0-9_-]+\.(png|jpe?g|gif)$/i.test(file)
    ? `${resolveBackendOrigin()}/web/avatar/${encodeURIComponent(file)}`
    : ''
})

function openPreview() {
  if (!imageUrl.value || failed.value) return
  emit('preview', { url: imageUrl.value, name: props.name })
}
</script>

<template>
  <button
    v-if="imageUrl && !failed"
    type="button"
    class="avatar-button"
    :aria-label="`Xem ảnh đại diện của ${props.name}`"
    @click="openPreview"
  >
    <img
      class="user-avatar"
      :src="imageUrl"
      :alt="`Ảnh đại diện ${props.name}`"
      width="44"
      height="44"
      loading="lazy"
      @error="failed = true"
    />
  </button>
  <span v-else class="user-avatar fallback" role="img" :aria-label="`Chưa có ảnh đại diện ${props.name}`">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
      <circle cx="12" cy="8" r="4" />
      <path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6" />
    </svg>
  </span>
</template>

<style scoped>
.avatar-button {
  display: inline-flex;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: transparent;
  cursor: pointer;
}

.user-avatar {
  display: block;
  width: 44px;
  height: 44px;
  border: 1px solid #d8e3ef;
  border-radius: 50%;
  object-fit: cover;
  background: #edf4fb;
}

.fallback {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #527293;
}
</style>
