import type { CalendarBookingDrawerDetail, CalendarBookingEvent } from '@ameliastay/shared'

/** The edit review still consumes a timeline-shaped booking; derive it from fresh detail. */
export const bookingDrawerEvent = (booking: CalendarBookingDrawerDetail): CalendarBookingEvent => {
  const status = booking.status === 'pending' ? 'tentative' : booking.status
  const balance = booking.payment_summary.balance_due_cents

  return {
    kind: 'booking',
    id: booking.id,
    booking_number: booking.booking_number,
    accommodation_type_id: booking.accommodation_type_id,
    accommodation_id: booking.accommodation_id,
    guest_id: booking.guest_id,
    guest_name: booking.guest?.name ?? '',
    start_date: booking.check_in,
    end_date: booking.check_out,
    booking_status: status,
    calendar_status:
      status === 'confirmed' ? (balance > 0 ? 'confirmed_balance_due' : 'confirmed_paid') : status,
    payment_condition: booking.payment_summary.state,
    paid_amount_cents: booking.payment_summary.paid_amount_cents,
    refunded_amount_cents: booking.payment_summary.refunded_amount_cents,
    net_collected_cents: booking.payment_summary.net_collected_cents,
    balance_due_cents: balance,
    total_amount_cents: booking.total_amount_cents,
    currency: booking.currency,
    source: booking.source,
    hold_expires_at: booking.hold_expires_at,
  }
}
