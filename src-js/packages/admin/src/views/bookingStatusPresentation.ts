export type BookingLifecycleStatus =
  | 'pending'
  | 'tentative'
  | 'confirmed'
  | 'checked_in'
  | 'checked_out'
  | 'cancelled'
  | 'no_show'

export type BookingStatusBadgeColor = 'dusk' | 'leaf' | 'purple' | 'red' | 'yellow'
export type BookingPaymentCondition = 'paid' | 'balance_due'
export type BookingStatusLabelKey =
  | 'pending'
  | 'tentative'
  | 'confirmed'
  | 'confirmedPaid'
  | 'confirmedBalanceDue'
  | 'checkedIn'
  | 'checkedOut'
  | 'cancelled'
  | 'noShow'

export const bookingStatusBadgeColors: Record<BookingLifecycleStatus, BookingStatusBadgeColor> = {
  pending: 'dusk',
  tentative: 'yellow',
  confirmed: 'purple',
  checked_in: 'leaf',
  checked_out: 'dusk',
  cancelled: 'red',
  no_show: 'red',
}

export const bookingStatusLabelKeys: Record<BookingLifecycleStatus, string> = {
  pending: 'pending',
  tentative: 'tentative',
  confirmed: 'confirmed',
  checked_in: 'checkedIn',
  checked_out: 'checkedOut',
  cancelled: 'cancelled',
  no_show: 'noShow',
}

export const normalizeBookingStatus = (status: string): BookingLifecycleStatus | null => {
  const normalizedStatus = status.trim().toLowerCase()

  return normalizedStatus in bookingStatusBadgeColors
    ? (normalizedStatus as BookingLifecycleStatus)
    : null
}

export const bookingStatusBadgeColor = (status: string): BookingStatusBadgeColor => {
  const normalizedStatus = normalizeBookingStatus(status)

  return normalizedStatus ? bookingStatusBadgeColors[normalizedStatus] : 'dusk'
}

export const bookingStatusLabelKey = (
  status: string,
  paymentCondition: BookingPaymentCondition | null = null,
): BookingStatusLabelKey | null => {
  const normalizedStatus = normalizeBookingStatus(status)
  if (!normalizedStatus) {
    return null
  }

  if (normalizedStatus === 'confirmed') {
    if (paymentCondition === 'paid') {
      return 'confirmedPaid'
    }
    if (paymentCondition === 'balance_due') {
      return 'confirmedBalanceDue'
    }
  }

  return bookingStatusLabelKeys[normalizedStatus] as BookingStatusLabelKey
}
