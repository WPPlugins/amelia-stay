import type { CalendarRange } from '@ameliastay/shared'
import type { CalendarScale } from '@admin/views/calendar/calendarDate'
import {
  addCalendarDays,
  enumerateCalendarDays,
  formatCalendarRange,
  getCalendarToday,
} from '@admin/views/calendar/calendarDate'
import { computed, readonly, shallowRef, toValue } from 'vue'
import type { MaybeRefOrGetter } from 'vue'

interface UseCalendarDateRangeOptions {
  defaultRange: MaybeRefOrGetter<CalendarRange>
  timezone: MaybeRefOrGetter<string>
  locale: MaybeRefOrGetter<string>
}

const CALENDAR_RANGE_SCALES: Record<CalendarRange, CalendarScale> = {
  four_days: 4,
  one_week: 7,
  two_weeks: 14,
  three_weeks: 21,
}

export const useCalendarDateRange = (options: UseCalendarDateRangeOptions) => {
  const anchorDate = shallowRef(getCalendarToday(toValue(options.timezone)))
  const scale = shallowRef<CalendarScale>(CALENDAR_RANGE_SCALES[toValue(options.defaultRange)])

  const toDate = computed(() =>
    addCalendarDays(anchorDate.value, scale.value, toValue(options.timezone)),
  )
  const days = computed(() =>
    enumerateCalendarDays(
      anchorDate.value,
      scale.value,
      toValue(options.timezone),
      toValue(options.locale),
    ),
  )
  const rangeLabel = computed(() =>
    formatCalendarRange(
      anchorDate.value,
      scale.value,
      toValue(options.timezone),
      toValue(options.locale),
    ),
  )

  const setAnchorDate = (date: string) => {
    anchorDate.value = date
  }

  const setScale = (value: CalendarScale) => {
    scale.value = value
  }

  const goPrevious = () => {
    anchorDate.value = addCalendarDays(anchorDate.value, -scale.value, toValue(options.timezone))
  }

  const goNext = () => {
    anchorDate.value = addCalendarDays(anchorDate.value, scale.value, toValue(options.timezone))
  }

  const goToday = () => {
    anchorDate.value = getCalendarToday(toValue(options.timezone))
  }

  return {
    anchorDate: readonly(anchorDate),
    days,
    rangeLabel,
    scale: readonly(scale),
    toDate,
    goNext,
    goPrevious,
    goToday,
    setAnchorDate,
    setScale,
  }
}
