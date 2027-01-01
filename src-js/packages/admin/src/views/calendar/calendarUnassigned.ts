import type { CalendarBookingEvent, CalendarTimelineEvent } from '@ameliastay/shared'
import { DateTime } from 'luxon'

const ROOM_PENDING_STATUSES: CalendarBookingEvent['booking_status'][] = [
  'tentative',
  'confirmed',
  'checked_in',
]

// A tentative hold that ran out no longer occupies inventory or needs staff.
// An unreadable deadline counts as expired: only a deadline known to be ahead keeps the hold.
export const isCalendarHoldExpired = (
  event: Pick<CalendarBookingEvent, 'booking_status' | 'hold_expires_at'>,
  now: string,
): boolean => {
  if (event.booking_status !== 'tentative' || !event.hold_expires_at) {
    return false
  }

  const expiry = DateTime.fromSQL(event.hold_expires_at, { zone: 'UTC' }).toMillis()

  return !(expiry > DateTime.fromISO(now).toMillis())
}

// A stay in a status that needs a room and has none; ignores the clock.
export const isCalendarBookingWithoutRoom = (
  event: CalendarTimelineEvent,
): event is CalendarBookingEvent =>
  event.kind === 'booking' &&
  event.accommodation_id === null &&
  ROOM_PENDING_STATUSES.includes(event.booking_status)
