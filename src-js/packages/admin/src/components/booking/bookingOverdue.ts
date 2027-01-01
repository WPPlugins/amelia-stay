import { DateTime } from 'luxon'
import type { CalendarBookingEvent, CalendarTimelineEvent } from '@ameliastay/shared'

export interface OverdueDeparture {
  booking: CalendarBookingEvent
  roomBookings: CalendarBookingEvent[]
}

export const isOverdueDeparture = (
  booking: CalendarBookingEvent,
  now: string,
  checkOutTime: string,
) => {
  const local = DateTime.fromISO(now, { setZone: true })
  const today = local.toISODate()!
  return (
    booking.booking_status === 'checked_in' &&
    booking.start_date <= today &&
    (booking.end_date < today ||
      (booking.end_date === today && local.toFormat('HH:mm') > checkOutTime.slice(0, 5)))
  )
}

// The property-wide read includes checked-in stays that ended before the visible calendar range.
export const mergeCurrentStays = (
  events: CalendarTimelineEvent[],
  propertyEvents: CalendarTimelineEvent[],
): CalendarTimelineEvent[] => {
  const currentStays = propertyEvents.filter(
    (event) => event.kind === 'booking' && event.booking_status === 'checked_in',
  )
  return [
    ...new Map(
      [...events, ...currentStays].map((event) => [`${event.kind}-${event.id}`, event]),
    ).values(),
  ]
}

export const getOverdueDepartures = (
  events: CalendarTimelineEvent[],
  now: string,
  checkOutTime: string,
): OverdueDeparture[] => {
  const local = DateTime.fromISO(now, { setZone: true })
  const today = local.toISODate()!
  const bookings = events.filter((event): event is CalendarBookingEvent => event.kind === 'booking')
  return bookings
    .filter((booking) => isOverdueDeparture(booking, now, checkOutTime))
    .map((booking) => ({
      booking,
      roomBookings: bookings.filter(
        (other) =>
          other.id !== booking.id &&
          booking.accommodation_id !== null &&
          other.accommodation_id === booking.accommodation_id &&
          other.start_date <= today &&
          (other.booking_status === 'checked_in' ||
            (other.end_date > today &&
              (other.booking_status === 'confirmed' ||
                (other.booking_status === 'tentative' &&
                  (!other.hold_expires_at ||
                    DateTime.fromSQL(other.hold_expires_at, { zone: 'UTC' }).toMillis() >
                      local.toMillis()))))),
      ),
    }))
    .toSorted(
      (a, b) =>
        Number(b.roomBookings.length > 0) - Number(a.roomBookings.length > 0) ||
        a.booking.end_date.localeCompare(b.booking.end_date) ||
        a.booking.id - b.booking.id,
    )
}
