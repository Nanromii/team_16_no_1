<script setup>
import { onMounted, onBeforeUnmount, ref } from 'vue'
const props = defineProps({ title: String, busy: Boolean, kind: { type: String, default: 'info' } })
const emit = defineEmits(['close'])
const dialog = ref(null)
let previousFocus
let previousOverflow
function close() { if (!props.busy) emit('close') }
function trapFocus(event) {
  if (event.key !== 'Tab') return
  const controls = [...dialog.value.querySelectorAll('button:not(:disabled), a[href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex="0"]')]
    .filter(el => el.getClientRects().length > 0)
  const first = controls[0], last = controls.at(-1)
  if (!first) { event.preventDefault(); dialog.value.focus(); return }
  if (event.shiftKey && (document.activeElement === first || !dialog.value.contains(document.activeElement))) {
    event.preventDefault(); last.focus()
  } else if (!event.shiftKey && (document.activeElement === last || !dialog.value.contains(document.activeElement))) {
    event.preventDefault(); first.focus()
  }
}
onMounted(() => {
  previousFocus = document.activeElement
  previousOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden'
  dialog.value.showModal()
})
onBeforeUnmount(() => {
  dialog.value?.close()
  document.body.style.overflow = previousOverflow
  if (previousFocus?.isConnected) previousFocus.focus()
})
</script>

<template>
  <dialog ref="dialog" class="app-dialog" :class="`dialog-${kind}`" aria-modal="true" :aria-label="title"
    @keydown="trapFocus" @cancel.prevent="close" @click="event => { if (event.target === dialog) close() }">
    <div class="dialog-heading">
      <h2>{{ title }}</h2>
      <button type="button" class="dialog-close" aria-label="Đóng hộp thoại" :disabled="busy" @click="close">×</button>
    </div>
    <div class="dialog-body"><slot /></div>
    <footer class="dialog-actions"><slot name="actions" /></footer>
  </dialog>
</template>

<style scoped>
.app-dialog { width: min(580px, calc(100% - 32px)); max-height: calc(100dvh - 48px); box-sizing: border-box; padding: 0; border: 1px solid #d8e3ef; border-radius: 16px; box-shadow: 0 24px 80px #132c4660; color: #17324d; background: white; font: 15px/1.6 system-ui, sans-serif; overflow-wrap: anywhere; }
.app-dialog::backdrop { background: #10253e99; backdrop-filter: blur(3px); }
.dialog-heading { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 20px 24px; border-bottom: 1px solid #e1e9f3; background: #f6f9fd; }
h2 { margin: 0; font-size: 1.2rem; color: #164e83; }
.dialog-close { border: 0; background: transparent; font-size: 26px; color: #52667b; cursor: pointer; border-radius: 6px; }
.dialog-body { padding: 20px 24px; }
.dialog-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 12px; padding: 16px 24px 22px; border-top: 1px solid #e1e9f3; }
.dialog-danger h2 { color: #a52c37; }
.dialog-success h2 { color: #10745a; }
:deep(.dialog-actions button), :deep(.dialog-actions a) { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; box-sizing: border-box; padding: 9px 20px; border: 1px solid #b9cde1; border-radius: 8px; background: white; color: #214d78; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
:deep(.dialog-actions .primary) { color: white; background: #1a609f; border-color: #1a609f; }
:deep(.dialog-actions .danger) { color: white; background: #b33442; border-color: #b33442; }
:deep(.dialog-actions :disabled) { opacity: .6; cursor: wait; }
:deep(:focus-visible), .dialog-close:focus-visible { outline: 3px solid #2674bf; outline-offset: 3px; }
</style>
