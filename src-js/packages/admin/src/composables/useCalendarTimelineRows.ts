import type {
  CalendarAccommodationType,
  CalendarBookingEvent,
  CalendarTimelineEvent,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import { utilCookie } from '@admin/utils/global/utilCookie'
import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarTimelineRow } from '@admin/views/calendar/calendarTimeline'
import {
  isCalendarBookingWithoutRoom,
  isCalendarHoldExpired,
} from '@admin/views/calendar/calendarUnassigned'
import { DateTime } from 'luxon'
import { computed, readonly, ref, shallowRef, toValue, watch } from 'vue'

interface UseCalendarTimelineRowsOptions {
  accommodationTypes: MaybeRefOrGetter<CalendarAccommodationType[]>
  events: MaybeRefOrGetter<CalendarTimelineEvent[]>
  externalBlocks?: MaybeRefOrGetter<CalendarIcalBlockEvent[]>
  // Property clock; decides whether a tentative hold still needs a room.
  now?: MaybeRefOrGetter<string>
  preferencesLoaded: MaybeRefOrGetter<boolean>
  propertyId: MaybeRefOrGetter<number | null>
  rememberExpandedRoomTypes: MaybeRefOrGetter<boolean>
}

const CALENDAR_COLLAPSED_TYPES_COOKIE = 'ameliastay_calendar.collapsed_types'

const getCollapsedTypesCookieName = (propertyId: number): string =>
  `${CALENDAR_COLLAPSED_TYPES_COOKIE}.${propertyId}`

const getInitialCollapsedTypeIds = (
  savedTypeIds: string | null,
  validTypeIds: Set<number>,
): number[] => {
  if (!savedTypeIds) {
    return []
  }

  return [
    ...new Set(
      savedTypeIds
        .split(',')
        .map(Number)
        .filter((typeId) => Number.isInteger(typeId) && validTypeIds.has(typeId)),
    ),
  ]
}

export const useCalendarTimelineRows = (options: UseCalendarTimelineRowsOptions) => {
  const { getCookie, removeCookie, setCookie } = utilCookie()
  const collapsedTypeIds = ref<number[]>([])
  const hydratedCookieName = shallowRef<string | null>(null)
  const lastRememberExpandedRoomTypes = shallowRef<boolean | null>(null)

  const accommodationTypeIds = computed(() =>
    toValue(options.accommodationTypes).map((type) => type.id),
  )

  const externalBlocksByAccommodation = computed(() => {
    const map = new Map<number, CalendarIcalBlockEvent[]>()
    for (const block of toValue(options.externalBlocks) ?? []) {
      if (block.accommodation_id !== null)
        map.set(block.accommodation_id, [...(map.get(block.accommodation_id) ?? []), block])
    }
    return map
  })
  const pooledBlocksByType = computed(() => {
    const map = new Map<number, CalendarIcalBlockEvent[]>()
    for (const block of toValue(options.externalBlocks) ?? []) {
      if (block.accommodation_id === null)
        map.set(block.accommodation_type_id, [
          ...(map.get(block.accommodation_type_id) ?? []),
          block,
        ])
    }
    return map
  })
  // The only clock-dependent input, kept as a string so a minute tick that expires
  // nothing leaves the map, the rows and every row layout untouched.
  const expiredHoldIds = computed(() => {
    const now = toValue(options.now) ?? DateTime.now().toISO()!
    return toValue(options.events)
      .filter((event) => isCalendarBookingWithoutRoom(event) && isCalendarHoldExpired(event, now))
      .map((event) => event.id)
      .join(',')
  })
  const unassignedBookingsByType = computed(() => {
    const expired = new Set(expiredHoldIds.value.split(',').filter(Boolean).map(Number))
    const map = new Map<number, CalendarBookingEvent[]>()
    for (const event of toValue(options.events)) {
      if (isCalendarBookingWithoutRoom(event) && !expired.has(event.id))
        map.set(event.accommodation_type_id, [
          ...(map.get(event.accommodation_type_id) ?? []),
          event,
        ])
    }
    return map
  })
  const rows = computed<CalendarTimelineRow[]>(() => {
    const result: CalendarTimelineRow[] = []

    toValue(options.accommodationTypes).forEach((accommodationType) => {
      result.push({
        key: `group-${accommodationType.id}`,
        kind: 'group',
        accommodationType,
      })

      if (!collapsedTypeIds.value.includes(accommodationType.id)) {
        accommodationType.accommodations.forEach((accommodation) => {
          result.push({
            key: `room-${accommodation.id}`,
            kind: 'room',
            accommodationType,
            accommodation,
          })
        })
        if (
          pooledBlocksByType.value.has(accommodationType.id) ||
          unassignedBookingsByType.value.has(accommodationType.id)
        ) {
          result.push({ key: `lane-${accommodationType.id}`, kind: 'lane', accommodationType })
        }
      }
    })

    return result
  })

  const eventsByAccommodation = computed(() => {
    const map = new Map<number, CalendarRenderedEvent[]>()

    toValue(options.events).forEach((event) => {
      const key = event.accommodation_id

      if (key === null || event.kind === 'ical_block') {
        return
      }

      map.set(key, [...(map.get(key) ?? []), event])
    })

    return map
  })

  const toggleType = (typeId: number) => {
    collapsedTypeIds.value = collapsedTypeIds.value.includes(typeId)
      ? collapsedTypeIds.value.filter((id) => id !== typeId)
      : [...collapsedTypeIds.value, typeId]
  }

  watch(
    [
      () => toValue(options.preferencesLoaded),
      () => toValue(options.rememberExpandedRoomTypes),
      () => toValue(options.propertyId),
      accommodationTypeIds,
    ],
    ([loaded, rememberExpandedRoomTypes, propertyId, typeIds]) => {
      if (!loaded || propertyId === null) {
        return
      }

      const cookieName = getCollapsedTypesCookieName(propertyId)
      const propertyChanged = hydratedCookieName.value !== cookieName
      const preferenceChanged = lastRememberExpandedRoomTypes.value !== rememberExpandedRoomTypes
      if (!rememberExpandedRoomTypes) {
        if (propertyChanged || preferenceChanged) {
          collapsedTypeIds.value = []
        }
        hydratedCookieName.value = cookieName
        lastRememberExpandedRoomTypes.value = false
        removeCookie(cookieName)
        return
      }

      lastRememberExpandedRoomTypes.value = true
      if (typeIds.length === 0 || (!propertyChanged && !preferenceChanged)) {
        return
      }

      collapsedTypeIds.value = getInitialCollapsedTypeIds(getCookie(cookieName), new Set(typeIds))
      hydratedCookieName.value = cookieName
    },
    { immediate: true },
  )

  watch(
    collapsedTypeIds,
    (typeIds) => {
      const propertyId = toValue(options.propertyId)
      if (
        !toValue(options.preferencesLoaded) ||
        !toValue(options.rememberExpandedRoomTypes) ||
        propertyId === null
      ) {
        return
      }

      const cookieName = getCollapsedTypesCookieName(propertyId)
      if (hydratedCookieName.value === cookieName) {
        setCookie(cookieName, typeIds.join(','))
      }
    },
    { deep: true },
  )

  return {
    collapsedTypeIds: readonly(collapsedTypeIds),
    eventsByAccommodation,
    externalBlocksByAccommodation,
    pooledBlocksByType,
    rows,
    toggleType,
    unassignedBookingsByType,
  }
}
