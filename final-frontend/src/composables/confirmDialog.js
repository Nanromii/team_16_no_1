import { onBeforeUnmount, ref } from 'vue'

export function useConfirmDialog() {
  const message = ref('')
  let resolvePending = null
  function finish(accepted = false) {
    message.value = ''
    const resolve = resolvePending
    resolvePending = null
    resolve?.(accepted)
  }
  function confirm(text) {
    if (resolvePending) return Promise.resolve(false)
    message.value = text
    return new Promise(resolve => { resolvePending = resolve })
  }
  onBeforeUnmount(() => finish(false))
  return { message, confirm, finish }
}
