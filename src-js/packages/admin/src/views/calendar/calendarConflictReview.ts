import type {
  CalendarBookingEvent,
  CalendarTimelineEvent,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import type { CalendarConflictNavigationTarget } from './calendarTimeline'

const activeStatuses = new Set(['tentative', 'confirmed', 'checked_in'])

export const getCalendarConflictBookings = (
  target: CalendarConflictNavigationTarget,
  events: CalendarTimelineEvent[],
): CalendarBookingEvent[] =>
  events.filter(
    (event): event is CalendarBookingEvent =>
      event.kind === 'booking' &&
      activeStatuses.has(event.booking_status) &&
      (target.kind === 'room'
        ? target.eventKeys.includes(`booking-${event.id}`)
        : event.accommodation_type_id === target.accommodationTypeId &&
          target.nights.some(
            (night) => event.start_date <= night.date && event.end_date > night.date,
          )),
  )

// A shortage target carries no event keys; its stays without a room sit in the type lane.
export const getCalendarLaneConflictEventKeys = (
  target: CalendarConflictNavigationTarget | null,
  accommodationTypeId: number,
  laneBookings: CalendarBookingEvent[],
): string[] => {
  if (!target) return []
  if (target.kind !== 'availability') return target.eventKeys
  if (target.accommodationTypeId !== accommodationTypeId) return []

  return getCalendarConflictBookings(target, laneBookings).map((booking) => `booking-${booking.id}`)
}

export const hasCalendarConflictUnassigned = (
  target: CalendarConflictNavigationTarget,
  bookings: CalendarBookingEvent[],
): boolean =>
  target.kind === 'availability' && bookings.some((booking) => booking.accommodation_id === null)

export const formatCalendarConflictDates = (
  target: CalendarConflictNavigationTarget,
  locale: string,
  timezone: string,
): string => {
  const first = DateTime.fromISO(target.date, { zone: timezone })
  const lastDate = target.kind === 'availability' ? target.nights.at(-1)?.date : target.date
  const last = DateTime.fromISO(lastDate ?? target.date, { zone: timezone })
  const formatter = new Intl.DateTimeFormat(locale, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    timeZone: timezone,
  })
  return formatter.formatRange(first.toJSDate(), last.toJSDate())
}

export const getCalendarConflictBlocks = (
  target: CalendarConflictNavigationTarget,
  events: CalendarTimelineEvent[],
): CalendarIcalBlockEvent[] =>
  events.filter(
    (event): event is CalendarIcalBlockEvent =>
      event.kind === 'ical_block' &&
      target.kind === 'room' &&
      target.eventKeys.includes(`ical_block-${event.id}`),
  )
