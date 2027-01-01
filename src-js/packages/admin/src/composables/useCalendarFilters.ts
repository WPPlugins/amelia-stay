import { isCalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarStatus, CalendarTimelineEvent } from '@ameliastay/shared'
import { utilCookie } from '@admin/utils/global/utilCookie'
import { computed, ref, shallowRef, toValue, watch } from 'vue'
import type { MaybeRefOrGetter } from 'vue'

export type CalendarFilterStatus =
  | 'confirmed'
  | 'tentative'
  | 'checked_in'
  | 'checked_out'
  | 'cancelled'
  | 'no_show'
  | 'out_of_order'
  | 'out_of_service'

export const CALENDAR_FILTER_STATUSES: CalendarFilterStatus[] = [
  'confirmed',
  'tentative',
  'checked_in',
  'checked_out',
  'cancelled',
  'no_show',
  'out_of_order',
  'out_of_service',
]

export const isCalendarStatusFilterActive = (
  statuses: readonly CalendarFilterStatus[],
): boolean => {
  return (
    statuses.length > 0 && CALENDAR_FILTER_STATUSES.some((status) => !statuses.includes(status))
  )
}

const CALENDAR_STATUSES_COOKIE = 'ameliastay_calendar.statuses'

const filterStatusMap: Record<CalendarFilterStatus, CalendarStatus[]> = {
  confirmed: ['confirmed_paid', 'confirmed_balance_due'],
  tentative: ['tentative'],
  checked_in: ['checked_in'],
  checked_out: ['checked_out'],
  cancelled: ['cancelled'],
  no_show: ['no_show'],
  out_of_order: ['out_of_order'],
  out_of_service: ['out_of_service'],
}

const getInitialStatuses = (savedStatuses: string | null): CalendarFilterStatus[] => {
  if (savedStatuses === null) {
    return []
  }

  const statuses = savedStatuses === '' ? [] : savedStatuses.split(',')
  const uniqueStatuses = [...new Set(statuses)]
  const isValid = uniqueStatuses.every((status) =>
    CALENDAR_FILTER_STATUSES.includes(status as CalendarFilterStatus),
  )

  const validStatuses = isValid ? (uniqueStatuses as CalendarFilterStatus[]) : []

  // Migrate the previous all-selected default to an empty, unrestricted filter.
  return isCalendarStatusFilterActive(validStatuses) ? validStatuses : []
}

interface UseCalendarFiltersOptions {
  events: MaybeRefOrGetter<CalendarTimelineEvent[]>
  preferencesLoaded: MaybeRefOrGetter<boolean>
  rememberStatuses: MaybeRefOrGetter<boolean>
  persistStatuses?: MaybeRefOrGetter<boolean>
}

export const useCalendarFilters = (options: UseCalendarFiltersOptions) => {
  const { getCookie, removeCookie, setCookie } = utilCookie()
  const initiallyLoaded = toValue(options.preferencesLoaded)
  const initiallyRememberStatuses = toValue(options.rememberStatuses)
  const savedStatuses =
    !initiallyLoaded || initiallyRememberStatuses ? getCookie(CALENDAR_STATUSES_COOKIE) : null
  const search = shallowRef('')
  const selectedStatuses = ref<CalendarFilterStatus[]>(getInitialStatuses(savedStatuses))
  let preferencesResolved = initiallyLoaded

  const visibleEvents = computed(() => {
    const events = toValue(options.events).filter(isCalendarRenderedEvent)
    if (selectedStatuses.value.length === 0) {
      return events
    }

    const enabledStatuses = new Set(
      selectedStatuses.value.flatMap((status) => filterStatusMap[status]),
    )

    return events.filter((event) => enabledStatuses.has(event.calendar_status))
  })

  watch(
    [() => toValue(options.preferencesLoaded), () => toValue(options.rememberStatuses)],
    ([loaded, rememberStatuses]) => {
      if (!loaded) {
        return
      }

      const isFirstResolution = !preferencesResolved
      preferencesResolved = true

      if (!rememberStatuses) {
        if (isFirstResolution) {
          selectedStatuses.value = []
        }

        removeCookie(CALENDAR_STATUSES_COOKIE)
        return
      }

      if (toValue(options.persistStatuses) !== false) {
        setCookie(CALENDAR_STATUSES_COOKIE, selectedStatuses.value.join(','))
      }
    },
    { immediate: true },
  )

  watch(
    selectedStatuses,
    (statuses) => {
      if (
        toValue(options.preferencesLoaded) &&
        toValue(options.rememberStatuses) &&
        toValue(options.persistStatuses) !== false
      ) {
        setCookie(CALENDAR_STATUSES_COOKIE, statuses.join(','))
      }
    },
    { deep: true },
  )

  return {
    search,
    selectedStatuses,
    visibleEvents,
  }
}
