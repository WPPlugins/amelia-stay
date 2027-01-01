import { shallowRef } from 'vue'

export const useRateEditNavigation = (options: {
  state: () => { dirty: boolean; locked: boolean } | null
  close: () => void
  blocked: () => void
}) => {
  const pending = shallowRef<(() => void) | null>(null)
  let cancelPending: (() => void) | undefined

  const run = (action: () => void, cancel?: () => void) => {
    if (pending.value) {
      cancel?.()
      return
    }
    const state = options.state()
    if (state?.locked) {
      options.blocked()
      cancel?.()
      return
    }
    if (state?.dirty) {
      pending.value = action
      cancelPending = cancel
      return
    }
    if (state) options.close()
    action()
  }
  const keepEditing = () => {
    pending.value = null
    const cancel = cancelPending
    cancelPending = undefined
    cancel?.()
  }
  const discard = () => {
    const action = pending.value
    pending.value = null
    cancelPending = undefined
    if (!action) return
    options.close()
    action()
  }

  const confirm = () =>
    new Promise<boolean>((resolve) => {
      run(
        () => resolve(true),
        () => resolve(false),
      )
    })

  return { pending, run, keepEditing, discard, confirm }
}
