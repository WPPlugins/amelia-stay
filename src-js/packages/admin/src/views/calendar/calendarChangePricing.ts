import type {
  CalendarChangePreview,
  CalendarBookingEvent,
  CalendarBookingEditPreview,
  CalendarRemovedDiscount,
} from '@ameliastay/shared'

export type CalendarChangePricingPreview =
  | Pick<CalendarChangePreview, 'price_change'>
  | Pick<CalendarBookingEditPreview, 'price_change' | 'payment_impact'>

type PriceFormatter = (amount: number, currency?: string) => string

/**
 * Amount of a calendar change in the booking currency; `signed` marks an increase with `+`,
 * unless the amount prints as zero.
 *
 * @param amount Signed amount in cents.
 */
export const formatCalendarChangeAmount = (
  amount: number,
  currency: string,
  formatPrice: PriceFormatter,
  signed = false,
) => {
  const formatted = formatPrice(amount / 100, currency)

  return signed && amount > 0 && formatted !== formatPrice(0, currency)
    ? `+${formatted}`
    : formatted
}

export const getCalendarChangePricing = (
  event: CalendarBookingEvent,
  preview: CalendarChangePricingPreview,
) => {
  const total = preview.price_change?.new_total_cents ?? event.total_amount_cents
  const oldTotal = preview.price_change?.old_total_cents ?? event.total_amount_cents
  const impact = 'payment_impact' in preview ? preview.payment_impact : null
  const netCollected = impact?.net_collected_cents ?? event.net_collected_cents
  return {
    total,
    oldTotal,
    difference: total - oldTotal,
    balanceDue: impact?.new_balance_due_cents ?? Math.max(0, total - netCollected),
    overpayment: impact?.overpayment_cents ?? Math.max(0, netCollected - total),
    currency: preview.price_change?.currency ?? event.currency,
  }
}

/** Label of a discount the change takes off the booking. */
export const calendarRemovedDiscountKey = (discount: CalendarRemovedDiscount): string => {
  if (discount.type === 'los_discount') return 'calendar.changeDialog.removesLosDiscount'
  return discount.code
    ? 'calendar.changeDialog.removesCoupon'
    : 'calendar.changeDialog.removesUnknownCoupon'
}
