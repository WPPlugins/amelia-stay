import type { DashboardBooking } from './dashboardTypes'

export const getNextArrival = (bookings: DashboardBooking[], localTime: string) => {
  const next = bookings
    .filter(
      (booking) =>
        booking.view === 'arrivals' && !['checkedIn', 'checkedOut'].includes(booking.status),
    )
    .toSorted((a, b) => a.time.localeCompare(b.time))[0]

  return next ? { time: next.time, overdue: next.time < localTime } : undefined
}
