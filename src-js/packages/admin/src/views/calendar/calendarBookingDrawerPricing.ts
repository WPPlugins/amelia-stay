import type { CalendarBookingDrawerDetail, CalendarBookingPaymentState } from '@ameliastay/shared'
import { groupCalendarBookingNightlyRates } from './calendarBookingPricing'

export type CalendarBookingPaymentBadgeColor = 'dusk' | 'leaf' | 'purple' | 'white' | 'yellow'
export type CalendarBookingPricingDetail = Pick<
  CalendarBookingDrawerDetail,
  | 'fee_amount_cents'
  | 'items'
  | 'payment_summary'
  | 'tax_amount_cents'
  | 'total_amount_cents'
  | 'extras_amount_cents'
>
export type CalendarBookingPaymentRowKey =
  | 'extras'
  | 'roomSubtotal'
  | 'addedTaxesAndFees'
  | 'total'
  | 'originalTotal'
  | 'cancellationFee'
  | 'noShowFee'
  | 'deposit'
  | 'remainingBalance'
  | 'paid'
  | 'refunded'
  | 'adjustments'
  | 'depositDue'
  | 'balanceDue'
  | 'refundDue'

export interface CalendarBookingPaymentRowModel {
  amountCents: number
  isDerived?: boolean
  isFinal?: boolean
  key: CalendarBookingPaymentRowKey
}

export const calendarBookingPaymentStateTranslationKeys: Record<
  CalendarBookingPaymentState,
  string
> = {
  unpaid: 'calendar.bookingDrawer.payment.states.unpaid',
  no_payment: 'calendar.bookingDrawer.payment.states.noPayment',
  payment_pending: 'calendar.bookingDrawer.payment.states.paymentPending',
  deposit_due: 'calendar.bookingDrawer.payment.states.depositDue',
  deposit_held: 'calendar.bookingDrawer.payment.states.depositHeld',
  partially_paid: 'calendar.bookingDrawer.payment.states.partiallyPaid',
  paid_in_full: 'calendar.bookingDrawer.payment.states.paidInFull',
  refund_due: 'calendar.bookingDrawer.payment.states.refundDue',
  refunded: 'calendar.bookingDrawer.payment.states.refunded',
}

export const calendarBookingPaymentStateColors: Record<
  CalendarBookingPaymentState,
  CalendarBookingPaymentBadgeColor
> = {
  unpaid: 'dusk',
  no_payment: 'white',
  payment_pending: 'yellow',
  deposit_due: 'yellow',
  deposit_held: 'purple',
  partially_paid: 'purple',
  paid_in_full: 'leaf',
  refund_due: 'yellow',
  refunded: 'dusk',
}

export const calendarBookingRoomSubtotalCents = (details: CalendarBookingPricingDetail): number =>
  details.total_amount_cents -
  details.tax_amount_cents -
  details.fee_amount_cents -
  (details.extras_amount_cents ?? 0)

export const calendarBookingAddedChargesCents = (details: CalendarBookingPricingDetail): number =>
  details.tax_amount_cents + details.fee_amount_cents

export const hasVariableCalendarBookingRates = (details: CalendarBookingPricingDetail): boolean =>
  groupCalendarBookingNightlyRates(
    details.items.map((item) => ({
      date: item.stay_date,
      rate_amount_cents: item.rate_amount_cents,
      rate_plan_id: item.rate_plan_id,
    })),
  ).length > 1

export const averageCalendarBookingRateCents = (
  details: CalendarBookingPricingDetail,
): number | null =>
  details.items.length
    ? Math.round(
        details.items.reduce((total, item) => total + item.rate_amount_cents, 0) /
          details.items.length,
      )
    : null

export const shouldShowCalendarBookingCollectionProgress = (percentage: number): boolean =>
  percentage > 0 && percentage < 100

export const buildCalendarBookingPaymentRows = (
  details: CalendarBookingPricingDetail &
    Partial<Pick<CalendarBookingDrawerDetail, 'fee' | 'status'>>,
): CalendarBookingPaymentRowModel[] => {
  const summary = details.payment_summary
  const terminal = details.status === 'cancelled' || details.status === 'no_show'
  const rows: CalendarBookingPaymentRowModel[] = [
    {
      amountCents: calendarBookingRoomSubtotalCents(details),
      key: 'roomSubtotal',
    },
    ...(details.extras_amount_cents > 0
      ? [{ key: 'extras' as const, amountCents: details.extras_amount_cents }]
      : []),
    {
      amountCents: calendarBookingAddedChargesCents(details),
      key: 'addedTaxesAndFees',
    },
    {
      amountCents: details.total_amount_cents,
      isDerived: true,
      key: terminal ? 'originalTotal' : 'total',
    },
  ]

  if (terminal) {
    // The fee the server recorded; adjustments that lowered it get their own row (AMST-159).
    rows.push({
      amountCents: details.fee?.amount_cents ?? 0,
      key: details.status === 'no_show' ? 'noShowFee' : 'cancellationFee',
    })
  }
  // The policy deposit the guest was asked for and what is left after it, as Finance holds them (AMST-396).
  const remainingCents = Math.max(
    0,
    details.total_amount_cents - summary.adjustments_cents - summary.deposit_required_cents,
  )
  if (!terminal && summary.deposit_required_cents > 0 && remainingCents > 0) {
    rows.push(
      { amountCents: summary.deposit_required_cents, key: 'deposit' },
      { amountCents: remainingCents, key: 'remainingBalance' },
    )
  }
  rows.push({ amountCents: summary.paid_amount_cents, key: 'paid' })

  if (summary.refunded_amount_cents > 0) {
    rows.push({ amountCents: summary.refunded_amount_cents, key: 'refunded' })
  }
  if (summary.adjustments_cents > 0) {
    rows.push({ amountCents: summary.adjustments_cents, key: 'adjustments' })
  }

  if (summary.refund_due_cents > 0) {
    rows.push({ amountCents: summary.refund_due_cents, isFinal: true, key: 'refundDue' })
  } else if (!terminal && summary.deposit_due_cents > 0) {
    // Until the deposit is in, it is what the guest owes now; the rest stays on its own row.
    rows.push({ amountCents: summary.deposit_due_cents, isFinal: true, key: 'depositDue' })
  } else {
    rows.push({ amountCents: summary.balance_due_cents, isFinal: true, key: 'balanceDue' })
  }

  return rows
}
