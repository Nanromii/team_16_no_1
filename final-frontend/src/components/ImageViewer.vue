<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { authSession } from '../services/authSession.js'
import { lockDialogScroll, restoreDialogFocus } from '../utils/dialogScrollLock.js'

const props = defineProps({
  src: { type: String, default: '' },
  alt: { type: String, default: 'Ảnh' },
  title: { type: String, default: 'Xem ảnh lớn' },
  loadingLabel: { type: String, default: 'Đang tải ảnh...' },
  errorLabel: { type: String, default: 'Không thể tải ảnh' },
})

const emit = defineEmits(['close'])
const dialog = ref(null)
const opened = ref(false)
const loading = ref(true)
const failed = ref(false)
let previousFocus = null
let releaseScroll = null
let revision = 0
let disposed = false
const identity = () => `${authSession.authenticated}:${authSession.role}:${authSession.account?.id}:${authSession.account?.logged_in_at}`

watch(() => props.src, close, { flush: 'sync' })
// Invalidate even if the new identity has the same avatar filename and route.
watch(identity, close, { flush: 'sync' })

function trapFocus(event) {
  if (event.key !== 'Tab') return
  const controls = [...(dialog.value?.querySelectorAll(
    'button:not(:disabled), a[href], [tabindex="0"]',
  ) || [])].filter((element) => element.getClientRects().length > 0)
  if (!controls.length) {
    event.preventDefault()
    dialog.value?.focus()
    return
  }
  const first = controls[0]
  const last = controls.at(-1)
  if (event.shiftKey && (document.activeElement === first || !dialog.value?.contains(document.activeElement))) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && (document.activeElement === last || !dialog.value?.contains(document.activeElement))) {
    event.preventDefault()
    first.focus()
  }
}

async function open() {
  if (!props.src || opened.value || disposed) return
  const ticket = ++revision
  previousFocus = document.activeElement
  releaseScroll = lockDialogScroll()
  loading.value = true
  failed.value = false
  opened.value = true
  await nextTick()
  if (disposed || ticket !== revision || !opened.value) return
  dialog.value?.showModal()
  dialog.value?.querySelector('.image-viewer-close')?.focus()
}

function close() {
  revision++
  if (!opened.value) return
  // Remove the protected resource immediately, before Vue's next render.
  dialog.value?.querySelector('img')?.removeAttribute('src')
  dialog.value?.close()
  opened.value = false
  releaseScroll?.()
  releaseScroll = null
  restoreDialogFocus(previousFocus)
  previousFocus = null
  emit('close')
}

function markLoaded() {
  loading.value = false
  failed.value = false
}

function markFailed() {
  loading.value = false
  failed.value = true
}

onBeforeUnmount(() => {
  disposed = true
  close()
  window.removeEventListener('hashchange', closeOnRouteChange)
})

function closeOnRouteChange() {
  close()
}

onMounted(() => {
  window.addEventListener('hashchange', closeOnRouteChange)
})
</script>

<template>
  <button type="button" class="image-viewer-trigger" :aria-label="`Xem ảnh lớn: ${alt}`" @click="open">
    <slot />
  </button>
  <Teleport to="body">
    <dialog
      v-if="opened"
      ref="dialog"
      class="image-viewer"
      aria-modal="true"
      :aria-label="title"
      @cancel.prevent="close"
      @keydown="trapFocus"
      @keydown.esc.prevent.stop="close"
      @click="event => { if (event.target === dialog) close() }"
    >
      <button type="button" class="image-viewer-close" :aria-label="`Đóng ${title}`" @click="close">
        <span>Đóng</span><span aria-hidden="true">×</span>
      </button>
      <p v-if="loading" class="image-viewer-status" role="status">{{ loadingLabel }}</p>
      <p v-else-if="failed" class="image-viewer-status image-viewer-error" role="alert">{{ errorLabel }}</p>
      <img
        v-show="!failed"
        class="image-viewer-image"
        :src="src"
        :alt="alt"
        @load="markLoaded"
        @error="markFailed"
      />
    </dialog>
  </Teleport>
</template>

<style scoped>
.image-viewer-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 8px;
  background: transparent;
  cursor: zoom-in;
}
.image-viewer-trigger:focus-visible,
.image-viewer-close:focus-visible {
  outline: 3px solid #2674bf;
  outline-offset: 3px;
}
.image-viewer {
  width: min(92vw, 1100px);
  max-height: calc(100dvh - 32px);
  margin: auto;
  padding: 20px;
  border: 1px solid #d8e3ef;
  border-radius: 16px;
  background: #101820;
  color: #ffffff;
  box-shadow: 0 24px 80px #0009;
  overflow: auto;
}
.image-viewer::backdrop { background: #10253ebb; backdrop-filter: blur(3px); }
.image-viewer-close {
  position: sticky;
  z-index: 2;
  float: right;
  min-width: 82px;
  height: 42px;
  margin: 0 0 8px 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border: 1px solid #ffffff55;
  border-radius: 21px;
  background: #10253edd;
  color: #ffffff;
  font-size: 28px;
  line-height: 1;
  cursor: pointer;
}
.image-viewer-image {
  display: block;
  width: auto;
  max-width: 100%;
  max-height: calc(100dvh - 96px);
  margin: 0 auto;
  border-radius: 8px;
  object-fit: contain;
}
.image-viewer-status {
  display: grid;
  min-height: 180px;
  place-items: center;
  margin: 0;
  color: #dbe8f4;
  text-align: center;
}
.image-viewer-error { color: #fecaca; }
@media (max-width: 760px) {
  .image-viewer { width: calc(100vw - 16px); max-height: calc(100dvh - 16px); padding: 12px; }
  .image-viewer-close { min-width: 78px; height: 40px; }
  .image-viewer-image { max-height: calc(100dvh - 76px); }
}
</style>
