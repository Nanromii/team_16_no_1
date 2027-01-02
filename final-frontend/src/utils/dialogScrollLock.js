// Each dialog owns a lease. Parent/child teardown order must not re-lock the page.
const locks = new Map()

export function lockDialogScroll(body = document.body) {
  let state = locks.get(body)
  if (!state) {
    state = { count: 0, overflow: body.style.overflow }
    locks.set(body, state)
  }
  state.count++
  body.style.overflow = 'hidden'
  let released = false
  return () => {
    if (released) return
    released = true
    if (--state.count === 0) {
      body.style.overflow = state.overflow
      locks.delete(body)
    }
  }
}

export function restoreDialogFocus(element) {
  // Wait until the entire parent/child tree has been removed. Never focus a
  // detached trigger or a trigger inside a closed/disposed parent dialog.
  queueMicrotask(() => {
    if (element?.isConnected && !element.closest('dialog:not([open])')) element.focus()
  })
}
