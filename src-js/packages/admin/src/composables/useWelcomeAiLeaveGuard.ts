import type { Ref } from 'vue'

/**
 * Asks before the page is left (reload, close, another address) while the wizard holds something
 * the platform does not have yet. The browser shows its own question; the handler is there only
 * while something is pending, so leaving otherwise is never held up.
 */
export const useWelcomeAiLeaveGuard = (isPending: Readonly<Ref<boolean>>) => {
  const onBeforeUnload = (event: BeforeUnloadEvent) => {
    event.preventDefault()
    // Older browsers show the question only when a return value is set.
    event.returnValue = ''
  }

  let isAttached = false

  const attach = (pending: boolean) => {
    if (pending === isAttached) {
      return
    }

    isAttached = pending

    if (pending) {
      window.addEventListener('beforeunload', onBeforeUnload)
    } else {
      window.removeEventListener('beforeunload', onBeforeUnload)
    }
  }

  watch(isPending, attach, { immediate: true })

  onBeforeUnmount(() => attach(false))
}
