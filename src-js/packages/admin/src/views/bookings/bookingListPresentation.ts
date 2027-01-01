import { DateTime } from 'luxon'
import type { BookingListItem, BookingView, BookingDateType } from '@ameliastay/shared'

export const bookingViews: BookingView[] = ['upcoming', 'in_house', 'needs_action', 'past', 'all']
export const bookingFiltersByView = {
  upcoming: ['date', 'status', 'payment', 'accommodation', 'source'],
  in_house: ['date', 'payment', 'accommodation', 'source'],
  needs_action: ['issue', 'accommodation'],
  past: ['date', 'status', 'payment', 'accommodation', 'source'],
  all: ['date', 'status', 'payment', 'accommodation', 'source'],
} as const
export const bookingStatusesByView: Record<BookingView, string[]> = {
  upcoming: ['confirmed', 'tentative', 'pending'],
  in_house: [],
  needs_action: [],
  past: ['checked_out', 'no_show'],
  all: ['pending', 'tentative', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'],
}
export const bookingDatePresets: Record<BookingView, string[]> = {
  upcoming: ['today', 'tomorrow', 'next7', 'next30', 'custom'],
  in_house: ['today', 'tomorrow', 'custom'],
  needs_action: [],
  past: ['yesterday', 'last7', 'last30', 'thisMonth', 'custom'],
  all: ['today', 'thisWeek', 'thisMonth', 'last30', 'custom'],
}

export const bookingStayRange = (
  from: string,
  to: string,
  locale: string,
  currentYear: number,
  emptyValue: string,
): string => {
  const start = DateTime.fromISO(from).setLocale(locale.replaceAll('_', '-'))
  const end = DateTime.fromISO(to).setLocale(locale.replaceAll('_', '-'))
  if (!start.isValid || !end.isValid) return emptyValue
  const sameYear = start.year === end.year
  const first = start.toFormat(!sameYear && start.year !== currentYear ? 'LLL d, yyyy' : 'LLL d')
  const last = end.toFormat(sameYear && start.month === end.month ? 'd' : 'LLL d')
  return `${first} → ${last}${end.year !== currentYear || !sameYear ? `, ${end.year}` : ''}`
}

export const groupBookingArrivals = (rows: BookingListItem[]) => {
  const groups: { date: string; rows: BookingListItem[] }[] = []
  for (const row of rows) {
    const last = groups.at(-1)
    if (last?.date === row.check_in) last.rows.push(row)
    else groups.push({ date: row.check_in, rows: [row] })
  }
  return groups
}

export const bookingPaymentCaption = (
  row: BookingListItem,
): { key: string; cents: number; badge: boolean } => {
  const payment = row.payment_summary
  const terminal = ['cancelled', 'no_show'].includes(row.status)
  if (payment.refund_due_cents > 0)
    return { key: 'refundDue', cents: payment.refund_due_cents, badge: !terminal }
  // While the policy deposit is outstanding, the deposit is what is due now (AMST-396).
  if (!terminal && payment.deposit_due_cents > 0)
    return { key: 'due', cents: payment.deposit_due_cents, badge: true }
  if (payment.balance_due_cents > 0)
    return { key: 'due', cents: payment.balance_due_cents, badge: !terminal }
  if (terminal && row.retained_cents > 0)
    return {
      key: row.status === 'no_show' ? 'noShowFee' : 'cancellationFee',
      cents: row.retained_cents,
      badge: false,
    }
  if (terminal && payment.refunded_amount_cents > 0)
    return { key: 'refunded', cents: payment.refunded_amount_cents, badge: false }
  return { key: 'collected', cents: payment.net_collected_cents, badge: !terminal }
}

export const bookingStatusHint = (
  row: BookingListItem,
  today: string,
  now: DateTime,
  locale: string,
) => {
  if (row.status === 'cancelled' && row.cancellation_reason === 'hold_expired')
    return { key: 'holdExpired', date: '' }
  if (row.status === 'tentative' && row.hold_expires_at) {
    const expiry = DateTime.fromSQL(row.hold_expires_at, { zone: 'UTC' })
      .setZone(now.zoneName ?? 'UTC')
      .setLocale(locale.replaceAll('_', '-'))
    return {
      key: expiry <= now ? 'holdExpired' : 'holdExpires',
      date: expiry.toFormat('LLL d, HH:mm'),
    }
  }
  if (row.status === 'checked_in' && row.check_out === today)
    return { key: 'leavesToday', date: '' }
  if (row.status === 'checked_in' && row.check_out > today) {
    const departure = DateTime.fromISO(row.check_out, { zone: now.zoneName ?? 'UTC' }).setLocale(
      locale.replaceAll('_', '-'),
    )
    if (departure.isValid)
      return {
        key: 'leavesDate',
        date: departure.toFormat(departure.year === now.year ? 'LLL d' : 'LLL d, yyyy'),
      }
  }
  if (row.status === 'pending' && row.payment_summary.state === 'payment_pending')
    return { key: 'awaitingPayment', date: '' }
  return null
}

export const bookingDateField = (view: BookingView, selected: BookingDateType): BookingDateType =>
  view === 'all' ? selected : ['in_house', 'past'].includes(view) ? 'check_out' : 'check_in'
