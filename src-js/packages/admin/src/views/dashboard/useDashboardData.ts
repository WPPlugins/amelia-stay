import { computed, onBeforeUnmount, onMounted, shallowRef, watch } from 'vue'
import { DateTime } from 'luxon'
import { createApiClient, getCalendarConflicts, getCalendarTimeline } from '@ameliastay/shared'
import type {
  CalendarAccommodationType,
  CalendarConflictsResponse,
  CalendarTimelineResponse,
} from '@ameliastay/shared'
import type { WindowSettings } from '@admin/types'
import type { Ref } from 'vue'
import { buildDashboardSnapshot } from './dashboardData'
import { useDashboardClock } from './useDashboardClock'

/**
 * Loads the dashboard: the 15-night overview, the selected day and the property's conflicts and
 * current stays.
 */
export const useDashboardData = (
  property: Ref<WindowSettings['currentProperty']>,
  t: (key: string, params?: Record<string, string | number>) => string,
) => {
  const timezone = computed(() => property.value?.timezone ?? 'UTC')
  const { now, today } = useDashboardClock(timezone, (day, previousDay) => {
    if (selectedDate.value === previousDay) selectedDate.value = day
    void load()
  })
  const selectedDate = shallowRef(today.value)
  const overview = shallowRef<CalendarTimelineResponse | null>(null)
  const daily = shallowRef<CalendarTimelineResponse | null>(null)
  const conflicts = shallowRef<CalendarConflictsResponse | null>(null)
  const loading = shallowRef(true)
  const error = shallowRef('')
  const attentionError = shallowRef(false)
  let request = 0
  let dailyRequest = 0
  const client = createApiClient()
  const accommodationTypes = computed<CalendarAccommodationType[]>(
    () => overview.value?.accommodation_types ?? [],
  )
  const snapshot = computed(() => {
    if (!overview.value || !daily.value) return null
    return buildDashboardSnapshot(
      overview.value,
      daily.value,
      {
        today: today.value,
        selectedDate: selectedDate.value,
        now: now.value,
        checkInTime: property.value?.checkInTime ?? '15:00',
        checkOutTime: property.value?.checkOutTime ?? '11:00',
      },
      conflicts.value?.events ?? [],
    )
  })
  const loadDaily = async (partOfFullLoad = false) => {
    if (!property.value || !overview.value) return
    const token = ++dailyRequest
    const from = DateTime.fromISO(selectedDate.value).minus({ days: 1 }).toISODate()!
    const to = DateTime.fromISO(selectedDate.value).plus({ days: 1 }).toISODate()!
    if (from >= overview.value.range.from && to <= overview.value.range.to) {
      daily.value = overview.value
      if (!partOfFullLoad) loading.value = false
      error.value = ''
      return
    }
    if (!partOfFullLoad) loading.value = true
    error.value = ''
    try {
      const result = await getCalendarTimeline(client, { property_id: property.value.id, from, to })
      if (token === dailyRequest) daily.value = result
    } catch {
      if (token === dailyRequest) error.value = t('dashboard.messages.loadFailed')
    } finally {
      if (token === dailyRequest && !partOfFullLoad) loading.value = false
    }
  }
  const load = async () => {
    const token = ++request
    dailyRequest++
    if (!property.value) {
      loading.value = false
      error.value = t('calendar.messages.selectProperty')
      return
    }
    const propertyId = property.value.id
    loading.value = true
    error.value = ''
    overview.value = null
    daily.value = null
    conflicts.value = null
    try {
      const result = await getCalendarTimeline(client, {
        property_id: propertyId,
        from: DateTime.fromISO(today.value).minus({ days: 1 }).toISODate()!,
        to: DateTime.fromISO(today.value).plus({ days: 14 }).toISODate()!,
      })
      if (token !== request) return
      overview.value = result
      await loadDaily(true)
      const followUps = await Promise.allSettled([getCalendarConflicts(client, propertyId)])
      if (token !== request) return
      conflicts.value = followUps[0].status === 'fulfilled' ? followUps[0].value : null
      attentionError.value = followUps.some((result) => result.status === 'rejected')
    } catch {
      if (token === request) error.value = t('dashboard.messages.loadFailed')
    } finally {
      if (token === request) loading.value = false
    }
  }
  watch(selectedDate, () => {
    void loadDaily()
  })
  onMounted(load)
  onBeforeUnmount(() => {
    request++
    dailyRequest++
  })
  return {
    selectedDate,
    today,
    now,
    overview,
    conflicts,
    snapshot,
    accommodationTypes,
    loading,
    error,
    attentionError,
    load,
  }
}
