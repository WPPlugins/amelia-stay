import { DateTime } from 'luxon'
import { isOverdueDeparture, mergeCurrentStays } from '@admin/components/booking/bookingOverdue'
import type {
  CalendarBookingEvent,
  CalendarTimelineEvent,
  CalendarTimelineResponse,
} from '@ameliastay/shared'
import { isCalendarHoldExpired } from '../calendar/calendarUnassigned'
import { getNextArrival } from './dashboardMetrics'
import type { DashboardBooking, DashboardSnapshot } from './dashboardTypes'

export interface DashboardContext {
  today: string
  selectedDate: string
  now: string
  checkInTime: string
  checkOutTime: string
}

export const activeDashboardBookings = (timeline: CalendarTimelineResponse, now: string) =>
  timeline.events.filter((event): event is CalendarBookingEvent => {
    if (event.kind !== 'booking' || ['cancelled', 'no_show'].includes(event.booking_status))
      return false
    return !isCalendarHoldExpired(event, now)
  })

export const buildDashboardBookings = (
  timeline: CalendarTimelineResponse,
  context: DashboardContext,
): DashboardBooking[] => {
  const rows: DashboardBooking[] = []
  const statuses = {
    confirmed: 'confirmed',
    tentative: 'tentative',
    checked_in: 'checkedIn',
    checked_out: 'checkedOut',
  } as const
  const day = context.selectedDate
  for (const event of activeDashboardBookings(timeline, context.now)) {
    const type = timeline.accommodation_types.find(
      (item) => item.id === event.accommodation_type_id,
    )
    if (!type || !(event.booking_status in statuses)) continue
    const room = type.accommodations.find((item) => item.id === event.accommodation_id)
    const base = {
      id: event.id,
      bookingNumber: event.booking_number,
      guest: event.guest_name,
      accommodation: room?.accommodation_number ?? null,
      accommodationType: type.name,
      nights: DateTime.fromISO(event.end_date).diff(DateTime.fromISO(event.start_date), 'days')
        .days,
      dueOut: event.end_date === day && event.booking_status !== 'checked_out',
      overdue: isOverdueDeparture(event, context.now, context.checkOutTime),
      nightsRemaining: Math.max(
        0,
        DateTime.fromISO(event.end_date).diff(DateTime.fromISO(day), 'days').days,
      ),
      status: statuses[event.booking_status as keyof typeof statuses],
    }
    if (event.start_date === day)
      rows.push({ ...base, view: 'arrivals', time: context.checkInTime.slice(0, 5) })
    if (
      event.end_date === day ||
      (day === context.today && event.end_date < day && event.booking_status === 'checked_in')
    )
      rows.push({ ...base, view: 'departures', time: context.checkOutTime.slice(0, 5) })
    // Today is an actual status; other dates show stays spanning that hotel day.
    const inHouse =
      day === context.today
        ? event.booking_status === 'checked_in' && event.start_date <= day
        : event.start_date <= day && event.end_date > day
    if (inHouse) rows.push({ ...base, view: 'inHouse', time: context.checkOutTime.slice(0, 5) })
  }
  return rows
}

export const buildDashboardSnapshot = (
  overview: CalendarTimelineResponse,
  daily: CalendarTimelineResponse,
  context: DashboardContext,
  propertyEvents: CalendarTimelineEvent[] = [],
): DashboardSnapshot => {
  const currentOverview = {
    ...overview,
    events: mergeCurrentStays(overview.events, propertyEvents),
  }
  const currentDaily =
    context.selectedDate === context.today
      ? { ...daily, events: mergeCurrentStays(daily.events, propertyEvents) }
      : daily
  const currentBookings = buildDashboardBookings(currentOverview, {
    ...context,
    selectedDate: context.today,
  })
  const arrivals = currentBookings.filter((booking) => booking.view === 'arrivals')
  const departures = currentBookings.filter((booking) => booking.view === 'departures')
  const inHouse = currentBookings.filter((booking) => booking.view === 'inHouse')
  return {
    bookings: buildDashboardBookings(currentDaily, context),
    metrics: [
      {
        key: 'arrivals',
        total: arrivals.length,
        completed: arrivals.filter((row) => ['checkedIn', 'checkedOut'].includes(row.status))
          .length,
        nextArrival: getNextArrival(
          currentBookings,
          DateTime.fromISO(context.now, { setZone: true }).toFormat('HH:mm'),
        ),
      },
      {
        key: 'departures',
        total: departures.length,
        completed: departures.filter((row) => row.status === 'checkedOut').length,
      },
      {
        key: 'inHouse',
        total: inHouse.length,
        staying: inHouse.filter((row) => (row.nightsRemaining ?? 0) > 0).length,
      },
    ],
    selectedDate: context.selectedDate,
    updatedAt: context.now,
  }
}
