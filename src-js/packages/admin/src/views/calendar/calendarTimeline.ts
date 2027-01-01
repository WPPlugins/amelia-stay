import type {
  CalendarRenderedEvent,
  CalendarTimelineBarEvent,
} from '@admin/views/calendar/calendarRenderedEvent'
import { isCalendarRenderedEvent } from './calendarRenderedEvent'
import type {
  CalendarAccommodation,
  CalendarAccommodationType,
  CalendarConflictsResponse,
  CalendarOverbookingConflict,
  CalendarBookingEvent,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import {
  CALENDAR_DAY_WIDTH,
  CALENDAR_ROOM_ROW_HEIGHT,
  CALENDAR_LANE_ROW_HEIGHT,
  CALENDAR_EVENT_DAY_OFFSET,
  CALENDAR_EVENT_EDGE_INSET,
  calendarDayOffset,
  clampCalendarEvent,
  addCalendarDays,
} from './calendarDate'

export type CalendarTimelineRow =
  | { key: string; kind: 'lane'; accommodationType: CalendarAccommodationType }
  | {
      key: string
      kind: 'group'
      accommodationType: CalendarAccommodationType
    }
  | {
      key: string
      kind: 'room'
      accommodationType: CalendarAccommodationType
      accommodation: CalendarAccommodation
    }

const CALENDAR_HEADER_HEIGHT = 56
const CALENDAR_GROUP_ROW_HEIGHT = 40
const CALENDAR_EVENT_HEIGHT = 32
const CALENDAR_EVENT_TRACK_GAP = 4
const CALENDAR_EVENT_ROW_INSET = 4
const CALENDAR_MAX_VISIBLE_EVENT_TRACKS = 2
const CALENDAR_HIDDEN_EVENT_INDICATOR_HEIGHT = 20
const CALENDAR_BOOKING_BAR_COMPACT_LABEL_MIN_WIDTH = 28
const CALENDAR_BOOKING_BAR_FULL_LABEL_MIN_WIDTH = 72

export type CalendarBookingBarLabelMode = 'full' | 'compact' | 'hidden'

const calendarBookingSourceSearchTerms: Record<
  Extract<CalendarRenderedEvent, { kind: 'booking' }>['source'],
  string
> = {
  online: 'online direct website booking engine',
  manual: 'manual',
  phone: 'phone telephone',
  ical: 'ical calendar import',
}

export interface CalendarPositionedEvent<
  T extends CalendarTimelineBarEvent = CalendarRenderedEvent,
> {
  continuesAfter: boolean
  continuesBefore: boolean
  event: T
  left: number
  top: number
  track: number
  width: number
}

export interface CalendarEventLayout<T extends CalendarTimelineBarEvent = CalendarRenderedEvent> {
  events: CalendarPositionedEvent<T>[]
  hiddenCount: number
  hiddenLeft: number | null
  rowHeight: number
}

export interface CalendarRoomConflictNavigationTarget {
  kind: 'room'
  accommodationId: number
  date: string
  eventKeys: string[]
  key: string
}

export interface CalendarAvailabilityConflictNavigationTarget {
  kind: 'availability'
  accommodationId: null
  accommodationTypeId: number
  date: string
  endDate: string
  nights: CalendarOverbookingConflict[]
  eventKeys: string[]
  key: string
}

export type CalendarConflictNavigationTarget =
  | CalendarRoomConflictNavigationTarget
  | CalendarAvailabilityConflictNavigationTarget

export const getCalendarPropertyConflictTargets = (
  conflicts: CalendarConflictsResponse | null,
): CalendarConflictNavigationTarget[] => {
  const events = conflicts?.events ?? []
  const roomTargets = getCalendarConflictNavigationTargets(events.filter(isCalendarRenderedEvent))
  for (const night of conflicts?.room_conflicts ?? []) {
    const overlapping = events.filter(
      (event) =>
        event.accommodation_id === night.accommodation_id &&
        event.start_date <= night.date &&
        (event.end_date === null || event.end_date > night.date) &&
        (event.kind === 'ical_block' ||
          (event.kind === 'booking' && calendarConflictBookingStatuses.has(event.booking_status)) ||
          (event.kind === 'service_period' && event.service_status === 'out_of_order')),
    )
    const keys = overlapping.map((event) => `${event.kind}-${event.id}`)
    const covered = roomTargets.find(
      (target) =>
        target.accommodationId === night.accommodation_id &&
        target.eventKeys.filter((key) => keys.includes(key)).length >= 2,
    )
    if (covered) {
      covered.eventKeys = [...new Set([...covered.eventKeys, ...keys])]
      continue
    }
    const existing = roomTargets.find(
      (target) => target.key === `ical-room-${night.accommodation_id}-${keys.join('-')}`,
    )
    if (existing) {
      existing.date = existing.date < night.date ? existing.date : night.date
      continue
    }
    roomTargets.push({
      kind: 'room',
      accommodationId: night.accommodation_id,
      date: night.date,
      eventKeys: keys,
      key: `ical-room-${night.accommodation_id}-${keys.join('-')}`,
    })
  }
  return [
    ...roomTargets,
    ...getCalendarAvailabilityConflictTargets(conflicts?.overbooking_conflicts ?? []),
  ].sort(
    (first, second) => first.date.localeCompare(second.date) || first.key.localeCompare(second.key),
  )
}

export const isCalendarConflictTargetOutsideRange = (
  target: CalendarConflictNavigationTarget,
  from: string,
  to: string,
): boolean =>
  target.date < from || target.date >= to || (target.kind === 'availability' && target.endDate > to)

export const getCalendarAvailabilityConflictTargets = (
  conflicts: CalendarOverbookingConflict[],
): CalendarAvailabilityConflictNavigationTarget[] => {
  const targets: CalendarAvailabilityConflictNavigationTarget[] = []
  const nights = [...conflicts].sort(
    (first, second) =>
      first.accommodation_type_id - second.accommodation_type_id ||
      first.date.localeCompare(second.date),
  )

  nights.forEach((night) => {
    const previous = targets.at(-1)
    const endDate = addCalendarDays(night.date, 1, 'UTC')
    if (
      previous?.accommodationTypeId === night.accommodation_type_id &&
      previous.endDate === night.date
    ) {
      previous.endDate = endDate
      previous.nights.push(night)
      return
    }

    targets.push({
      kind: 'availability',
      accommodationId: null,
      accommodationTypeId: night.accommodation_type_id,
      date: night.date,
      endDate,
      nights: [night],
      eventKeys: [],
      key: `availability-${night.accommodation_type_id}-${night.date}`,
    })
  })

  return targets
}

export const getCalendarBookingBarLabelMode = (
  availableWidth?: number,
): CalendarBookingBarLabelMode => {
  if (availableWidth === undefined || availableWidth >= CALENDAR_BOOKING_BAR_FULL_LABEL_MIN_WIDTH) {
    return 'full'
  }

  return availableWidth >= CALENDAR_BOOKING_BAR_COMPACT_LABEL_MIN_WIDTH ? 'compact' : 'hidden'
}

const calendarConflictBookingStatuses = new Set<string>([
  'tentative',
  'confirmed',
  'checked_in',
] as const)

interface CalendarEventInterval {
  left: number
  width: number
}

// A stay that still needs a room must not hide behind pooled blocks in its lane.
const getCalendarEventTrackPriority = (event: CalendarTimelineBarEvent): number =>
  event.kind === 'service_period' || (event.kind === 'booking' && event.accommodation_id === null)
    ? 0
    : 1

const calendarEventIntervalsOverlap = (
  first: CalendarEventInterval,
  second: CalendarEventInterval,
): boolean => first.left < second.left + second.width && second.left < first.left + first.width

const getCalendarEventKey = (event: CalendarRenderedEvent): string => `${event.kind}-${event.id}`

const calendarHotelDateRangesOverlap = (
  first: Pick<CalendarRenderedEvent, 'start_date' | 'end_date'>,
  second: Pick<CalendarRenderedEvent, 'start_date' | 'end_date'>,
): boolean =>
  first.start_date < (second.end_date ?? '9999-12-31') &&
  second.start_date < (first.end_date ?? '9999-12-31')

const calendarHotelDateRangeOverlapStart = (
  first: Pick<CalendarRenderedEvent, 'start_date'>,
  second: Pick<CalendarRenderedEvent, 'start_date'>,
): string => (first.start_date > second.start_date ? first.start_date : second.start_date)

export const getCalendarConflictEventKeys = (
  events: CalendarRenderedEvent[],
): ReadonlySet<string> => {
  const conflictKeys = new Set<string>()
  const activeBookings = events.filter(
    (event) =>
      event.kind === 'booking' && calendarConflictBookingStatuses.has(event.booking_status),
  )

  events.forEach((event) => {
    if (
      event.kind !== 'service_period' ||
      event.service_status !== 'out_of_order' ||
      event.booking_conflicts.length === 0
    ) {
      return
    }

    conflictKeys.add(getCalendarEventKey(event))
    event.booking_conflicts.forEach((bookingId) => {
      conflictKeys.add(`booking-${bookingId}`)
    })
  })

  activeBookings.forEach((booking, index) => {
    activeBookings.slice(index + 1).forEach((candidate) => {
      if (!calendarHotelDateRangesOverlap(booking, candidate)) {
        return
      }

      conflictKeys.add(getCalendarEventKey(booking))
      conflictKeys.add(getCalendarEventKey(candidate))
    })
  })

  return conflictKeys
}

export const getCalendarConflictNavigationTargets = (
  events: CalendarRenderedEvent[],
): CalendarRoomConflictNavigationTarget[] => {
  const eventsByAccommodation = new Map<number, CalendarRenderedEvent[]>()

  events.forEach((event) => {
    if (event.accommodation_id === null) {
      return
    }

    eventsByAccommodation.set(event.accommodation_id, [
      ...(eventsByAccommodation.get(event.accommodation_id) ?? []),
      event,
    ])
  })

  return Array.from(eventsByAccommodation.entries())
    .flatMap(([accommodationId, roomEvents]) => {
      const eventsByKey = new Map(roomEvents.map((event) => [getCalendarEventKey(event), event]))
      const adjacency = new Map<string, Set<string>>()
      const conflictDates = new Map<string, string[]>()

      const registerParticipant = (key: string, date: string) => {
        if (!adjacency.has(key)) {
          adjacency.set(key, new Set())
        }
        conflictDates.set(key, [...(conflictDates.get(key) ?? []), date])
      }

      const registerConflict = (
        first: CalendarRenderedEvent,
        second: CalendarRenderedEvent | undefined,
      ) => {
        const firstKey = getCalendarEventKey(first)
        const date = second ? calendarHotelDateRangeOverlapStart(first, second) : first.start_date
        registerParticipant(firstKey, date)

        if (!second) {
          return
        }

        const secondKey = getCalendarEventKey(second)
        registerParticipant(secondKey, date)
        adjacency.get(firstKey)?.add(secondKey)
        adjacency.get(secondKey)?.add(firstKey)
      }

      roomEvents.forEach((event) => {
        if (
          event.kind !== 'service_period' ||
          event.service_status !== 'out_of_order' ||
          event.booking_conflicts.length === 0
        ) {
          return
        }

        event.booking_conflicts.forEach((bookingId) => {
          registerConflict(event, eventsByKey.get(`booking-${bookingId}`))
        })
      })

      const activeBookings = roomEvents.filter(
        (event) =>
          event.kind === 'booking' && calendarConflictBookingStatuses.has(event.booking_status),
      )
      activeBookings.forEach((booking, index) => {
        activeBookings.slice(index + 1).forEach((candidate) => {
          if (calendarHotelDateRangesOverlap(booking, candidate)) {
            registerConflict(booking, candidate)
          }
        })
      })

      const visited = new Set<string>()

      return Array.from(adjacency.keys()).flatMap((startKey) => {
        if (visited.has(startKey)) {
          return []
        }

        const eventKeys: string[] = []
        const pending = [startKey]

        while (pending.length > 0) {
          const key = pending.pop()
          if (!key || visited.has(key)) {
            continue
          }

          visited.add(key)
          eventKeys.push(key)
          adjacency.get(key)?.forEach((neighbor) => pending.push(neighbor))
        }

        const date = eventKeys
          .flatMap((key) => conflictDates.get(key) ?? [])
          .sort((first, second) => first.localeCompare(second))[0]

        if (!date) {
          return []
        }

        eventKeys.sort((first, second) => first.localeCompare(second))

        return [
          {
            kind: 'room' as const,
            accommodationId,
            date,
            eventKeys,
            key: `room-${accommodationId}-${eventKeys.join('-')}`,
          },
        ]
      })
    })
    .sort(
      (first, second) =>
        first.date.localeCompare(second.date) ||
        first.accommodationId - second.accommodationId ||
        first.key.localeCompare(second.key),
    )
}

export const getCalendarOccupancyByDate = (
  accommodationTypes: CalendarAccommodationType[],
  dates: string[],
): Record<string, number | null> => {
  const totals = new Map<string, { occupied: number; sellable: number }>()

  accommodationTypes.forEach((type) => {
    type.daily_statistics.forEach((statistic) => {
      const current = totals.get(statistic.date) ?? { occupied: 0, sellable: 0 }

      totals.set(statistic.date, {
        occupied: current.occupied + statistic.occupied_rooms,
        sellable: current.sellable + statistic.sellable_rooms,
      })
    })
  })

  return Object.fromEntries(
    dates.map((date) => {
      const total = totals.get(date)

      return [date, total && total.sellable > 0 ? (total.occupied / total.sellable) * 100 : null]
    }),
  )
}

export const getCalendarTimelineHeight = (
  rows: CalendarTimelineRow[],
  rowHeights: ReadonlyMap<string, number> = new Map(),
): number =>
  CALENDAR_HEADER_HEIGHT +
  rows.reduce(
    (height, row) =>
      height +
      (row.kind === 'group'
        ? CALENDAR_GROUP_ROW_HEIGHT
        : (rowHeights.get(row.key) ??
          (row.kind === 'lane' ? CALENDAR_LANE_ROW_HEIGHT : CALENDAR_ROOM_ROW_HEIGHT))),
    0,
  )

export const getCalendarEventGeometry = (
  event: Pick<CalendarTimelineBarEvent, 'kind' | 'start_date' | 'end_date'>,
  from: string,
  to: string,
  timezone: string,
  dayWidth = CALENDAR_DAY_WIDTH,
): {
  continuesAfter: boolean
  continuesBefore: boolean
  left: number
  width: number
} | null => {
  const endsAtVisibleStart =
    event.kind === 'booking' && event.end_date === from && event.start_date < from
  if (endsAtVisibleStart) {
    return {
      continuesAfter: false,
      continuesBefore: true,
      left: 0,
      width: CALENDAR_EVENT_DAY_OFFSET * dayWidth - CALENDAR_EVENT_EDGE_INSET,
    }
  }

  const range = clampCalendarEvent(event.start_date, event.end_date, from, to, timezone)
  if (!range) {
    return null
  }

  const start = calendarDayOffset(from, range.start, timezone)
  const end = calendarDayOffset(from, range.end, timezone)
  const eventStartOffset = range.start === event.start_date ? CALENDAR_EVENT_DAY_OFFSET : 0
  const eventEndOffset =
    event.end_date !== null && range.end === event.end_date && range.end < to
      ? CALENDAR_EVENT_DAY_OFFSET
      : 0
  const continuesBefore = event.start_date < from
  const continuesAfter = event.end_date === null || event.end_date >= to
  const left =
    (start + eventStartOffset) * dayWidth + (continuesBefore ? 0 : CALENDAR_EVENT_EDGE_INSET)
  const right = (end + eventEndOffset) * dayWidth - (continuesAfter ? 0 : CALENDAR_EVENT_EDGE_INSET)

  return {
    continuesAfter,
    continuesBefore,
    left,
    width: Math.max(dayWidth - CALENDAR_EVENT_EDGE_INSET * 2, right - left),
  }
}

export const getCalendarEventLayout = <T extends CalendarTimelineBarEvent>(
  events: T[],
  from: string,
  to: string,
  timezone: string,
  dayWidth = CALENDAR_DAY_WIDTH,
  baseRowHeight = CALENDAR_ROOM_ROW_HEIGHT,
): CalendarEventLayout<T> => {
  const tracks: CalendarEventInterval[][] = []
  const positioned = events
    .flatMap((event, sourceIndex) => {
      const geometry = getCalendarEventGeometry(event, from, to, timezone, dayWidth)

      return geometry ? [{ event, sourceIndex, ...geometry }] : []
    })
    .sort(
      (first, second) =>
        getCalendarEventTrackPriority(first.event) - getCalendarEventTrackPriority(second.event) ||
        first.left - second.left ||
        second.width - first.width ||
        first.sourceIndex - second.sourceIndex,
    )
    .map((item) => {
      let track = tracks.findIndex((trackEvents) =>
        trackEvents.every((trackEvent) => !calendarEventIntervalsOverlap(item, trackEvent)),
      )

      if (track === -1) {
        track = tracks.length
        tracks.push([])
      }

      tracks[track]?.push(item)

      return {
        continuesAfter: item.continuesAfter,
        continuesBefore: item.continuesBefore,
        event: item.event,
        left: item.left,
        track,
        width: item.width,
      }
    })

  const visibleTrackCount = Math.min(tracks.length, CALENDAR_MAX_VISIBLE_EVENT_TRACKS)
  const hiddenEvents = positioned.filter((item) => item.track >= CALENDAR_MAX_VISIBLE_EVENT_TRACKS)
  const hiddenCount = hiddenEvents.length
  const rowHeight =
    visibleTrackCount <= 1
      ? baseRowHeight
      : CALENDAR_EVENT_ROW_INSET * 2 +
        visibleTrackCount * CALENDAR_EVENT_HEIGHT +
        (visibleTrackCount - 1) * CALENDAR_EVENT_TRACK_GAP +
        (hiddenCount > 0 ? CALENDAR_EVENT_TRACK_GAP + CALENDAR_HIDDEN_EVENT_INDICATOR_HEIGHT : 0)

  return {
    events: positioned
      .filter((item) => item.track < CALENDAR_MAX_VISIBLE_EVENT_TRACKS)
      .map((item) => ({
        ...item,
        top:
          visibleTrackCount <= 1
            ? (baseRowHeight - CALENDAR_EVENT_HEIGHT) / 2
            : CALENDAR_EVENT_ROW_INSET +
              item.track * (CALENDAR_EVENT_HEIGHT + CALENDAR_EVENT_TRACK_GAP),
      })),
    hiddenCount,
    hiddenLeft: hiddenCount > 0 ? Math.min(...hiddenEvents.map((item) => item.left)) : null,
    rowHeight,
  }
}

export const getCalendarEventLabel = (event: CalendarRenderedEvent): string => {
  if (event.kind === 'booking') {
    return event.guest_name || event.booking_number
  }

  return event.notes?.trim() || event.reason.replaceAll('_', ' ')
}

export const calendarEventMatchesSearch = (
  event: CalendarTimelineBarEvent,
  search: string,
  roomNumber = '',
): boolean => {
  const needle = search.trim().toLocaleLowerCase()
  if (!needle) {
    return true
  }

  const eventTerms =
    event.kind === 'booking'
      ? `${event.guest_name} ${event.booking_number} ${calendarBookingSourceSearchTerms[event.source]}`
      : event.kind === 'ical_block'
        ? `blocked ${event.notes ?? ''}`
        : `${event.reason} ${event.notes ?? ''}`
  const haystack = `${eventTerms} ${roomNumber} room ${roomNumber}`

  return haystack.toLocaleLowerCase().includes(needle)
}

export const calendarRoomMatchesSearch = (roomNumber: string, search: string): boolean => {
  const needle = search.trim().toLocaleLowerCase()

  return needle !== '' && `${roomNumber} room ${roomNumber}`.toLocaleLowerCase().includes(needle)
}

export const getCalendarEventSearchKey = (event: CalendarTimelineBarEvent): string =>
  `event-${event.kind}-${event.id}`

export const getCalendarRoomSearchKey = (accommodationId: number): string =>
  `room-${accommodationId}`

const compareCalendarSearchEvents = (
  first: CalendarTimelineBarEvent,
  second: CalendarTimelineBarEvent,
): number =>
  first.start_date.localeCompare(second.start_date) ||
  first.end_date?.localeCompare(second.end_date ?? '') ||
  first.id - second.id

export const getCalendarSearchMatchKeys = (
  rows: CalendarTimelineRow[],
  eventsByAccommodation: ReadonlyMap<number, CalendarRenderedEvent[]>,
  search: string,
  fixedBlocks: ReadonlyMap<number, CalendarIcalBlockEvent[]> = new Map(),
  pooledBlocks: ReadonlyMap<number, CalendarIcalBlockEvent[]> = new Map(),
  unassignedBookings: ReadonlyMap<number, CalendarBookingEvent[]> = new Map(),
): string[] => {
  if (!search.trim()) {
    return []
  }

  return rows.flatMap((row) => {
    if (row.kind === 'group') return []
    if (row.kind === 'lane')
      return [
        ...(unassignedBookings.get(row.accommodationType.id) ?? []),
        ...(pooledBlocks.get(row.accommodationType.id) ?? []),
      ]
        .filter((event) => calendarEventMatchesSearch(event, search))
        .sort(compareCalendarSearchEvents)
        .map(getCalendarEventSearchKey)

    const roomNumber = row.accommodation.accommodation_number
    if (calendarRoomMatchesSearch(roomNumber, search)) {
      return [getCalendarRoomSearchKey(row.accommodation.id)]
    }

    return [
      ...(eventsByAccommodation.get(row.accommodation.id) ?? []),
      ...(fixedBlocks.get(row.accommodation.id) ?? []),
    ]
      .filter((event) => calendarEventMatchesSearch(event, search, roomNumber))
      .sort(compareCalendarSearchEvents)
      .map(getCalendarEventSearchKey)
  })
}
