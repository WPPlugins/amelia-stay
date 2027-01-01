import { bookingStatusLabelKey, type BookingLifecycleStatus } from '../bookingStatusPresentation'
import type { DashboardBooking } from './dashboardTypes'

const lifecycleStatuses: Record<DashboardBooking['status'], BookingLifecycleStatus> = {
  confirmed: 'confirmed',
  tentative: 'tentative',
  checkedIn: 'checked_in',
  checkedOut: 'checked_out',
}

export const dashboardBookingLifecycleStatus = (
  booking: DashboardBooking,
): BookingLifecycleStatus => lifecycleStatuses[booking.status]

export const dashboardBookingStatusLabelKey = (booking: DashboardBooking) => {
  if (booking.overdue) return 'dashboard.bookings.overdue'
  if (!booking.accommodation) return 'dashboard.bookings.unassigned'
  if (booking.dueOut) return 'dashboard.bookings.dueOut'

  const key = bookingStatusLabelKey(dashboardBookingLifecycleStatus(booking))
  return key ? `calendar.statuses.${key}` : ''
}
