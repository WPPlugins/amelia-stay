import { readonly, shallowRef, toValue, watch, type MaybeRefOrGetter } from 'vue'
import type { CalendarDateSelection } from '@admin/views/calendar/calendarSelection'

export const useCalendarDateSelection = (
  enabled: MaybeRefOrGetter<boolean> = true,
  options: { preserveSelection?: MaybeRefOrGetter<boolean> } = {},
) => {
  const selection = shallowRef<CalendarDateSelection | null>(null)

  const selectDates = (value: CalendarDateSelection) => {
    if (toValue(enabled)) selection.value = value
  }

  const clearSelection = () => {
    selection.value = null
  }

  watch(
    [() => toValue(enabled), () => toValue(options.preserveSelection) ?? false],
    ([isEnabled, preserveSelection]) => {
      if (!isEnabled && !preserveSelection) clearSelection()
    },
    { flush: 'sync' },
  )

  return {
    selection: readonly(selection),
    selectDates,
    clearSelection,
  }
}
