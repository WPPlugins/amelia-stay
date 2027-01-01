import type {
  DashboardBooking,
  DashboardBookingCompletion,
  DashboardBookingSort,
  DashboardBookingView,
} from './dashboardTypes'

export const DASHBOARD_BOOKING_PAGE_SIZE = 5

export const isDashboardBookingCompleted = (booking: DashboardBooking) =>
  booking.view === 'arrivals'
    ? ['checkedIn', 'checkedOut'].includes(booking.status)
    : booking.status === 'checkedOut'

export const filterDashboardBookings = (
  bookings: DashboardBooking[],
  view: DashboardBookingView,
  completion: DashboardBookingCompletion,
  search: string,
  sort: DashboardBookingSort | null,
) => {
  const query = search.trim().toLocaleLowerCase()
  const sorting = sort ?? { column: view === 'inHouse' ? 'accommodation' : 'time', order: 'asc' }
  const value = (booking: DashboardBooking) =>
    sorting.column === 'accommodation'
      ? (booking.accommodation ?? booking.accommodationType)
      : booking.time

  return bookings
    .filter((booking) => (view === 'all' ? booking.view !== 'inHouse' : booking.view === view))
    .filter(
      (booking) =>
        (view === 'inHouse' ||
          completion === 'all' ||
          (completion === 'completed'
            ? isDashboardBookingCompleted(booking)
            : !isDashboardBookingCompleted(booking))) &&
        `${booking.guest} ${booking.bookingNumber} ${booking.accommodationType} ${booking.accommodation ?? ''}`
          .toLocaleLowerCase()
          .includes(query),
    )
    .toSorted((a, b) => {
      const comparison = value(a).localeCompare(value(b), undefined, { numeric: true })
      return (
        (comparison || a.time.localeCompare(b.time) || a.id - b.id) *
        (sorting.order === 'desc' ? -1 : 1)
      )
    })
}

export const getDashboardBookingPage = (bookings: DashboardBooking[], page: number) =>
  bookings.slice((page - 1) * DASHBOARD_BOOKING_PAGE_SIZE, page * DASHBOARD_BOOKING_PAGE_SIZE)
