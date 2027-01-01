import { computed, onScopeDispose, shallowRef, watch } from 'vue'
import type { Ref } from 'vue'
import { useDocumentVisibility, useEventListener } from '@vueuse/core'
import { DateTime } from 'luxon'

export const usePropertyClock = (
  timezone: Readonly<Ref<string>>,
  onDayChange: (day: string, previousDay: string) => void,
  visibility: Readonly<Ref<DocumentVisibilityState>> = useDocumentVisibility(),
) => {
  const now = shallowRef(DateTime.now().setZone(timezone.value).toISO()!)
  const today = computed(() => DateTime.fromISO(now.value, { setZone: true }).toISODate()!)
  let timer: ReturnType<typeof setTimeout>

  const refresh = () => {
    const previousDay = today.value
    now.value = DateTime.now().setZone(timezone.value).toISO()!
    if (today.value !== previousDay) onDayChange(today.value, previousDay)
    clearTimeout(timer)
    // Align with the next minute, including property-local midnight.
    timer = setTimeout(refresh, 60_000 - (Date.now() % 60_000))
  }

  watch(timezone, refresh)
  watch(visibility, (state) => {
    if (state === 'visible') refresh()
  })
  useEventListener('focus', refresh)
  timer = setTimeout(refresh, 60_000 - (Date.now() % 60_000))
  onScopeDispose(() => clearTimeout(timer))

  return { now, today }
}
