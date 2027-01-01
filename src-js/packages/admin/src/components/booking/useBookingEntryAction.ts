import { onScopeDispose, shallowRef, watch } from 'vue'
import type { Ref } from 'vue'

type BookingEntryContext = {
  visible: boolean
  bookingId: number | null
  propertyId: number
  action?: string | null
}

/** Keeps standalone actions alive until their shared dialog or immediate mutation finishes. */
export const useBookingEntryAction = (options: {
  context: () => BookingEntryContext
  busy: Readonly<Ref<boolean>>
  load: (propertyId: number, bookingId: number) => Promise<boolean>
  run: () => Promise<void>
  clear: () => void
  close: () => void
  reportLoadError: () => void
}) => {
  const loading = shallowRef(false)
  watch([loading, options.busy], ([pending, busy]) => {
    const { visible, action } = options.context()
    if (!pending && !busy && visible && action) options.close()
  })
  watch(
    () => {
      const { visible, bookingId, propertyId, action } = options.context()
      return [visible, bookingId, propertyId, action] as const
    },
    async ([visible, bookingId, propertyId, action], previous, onCleanup) => {
      let cancelled = false
      onCleanup(() => {
        cancelled = true
      })
      if (!visible || !bookingId) {
        if (action || previous?.[3]) options.clear()
        loading.value = false
        return
      }
      options.clear()
      loading.value = Boolean(action)
      const loaded = await options.load(propertyId, bookingId)
      if (cancelled) return
      if (action) {
        if (loaded) await options.run()
        else options.reportLoadError()
      }
      if (!cancelled) loading.value = false
    },
    { immediate: true },
  )
  onScopeDispose(options.clear)
  return { loading }
}
