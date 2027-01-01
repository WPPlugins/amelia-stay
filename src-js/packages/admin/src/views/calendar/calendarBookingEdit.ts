import type {
  CalendarBookingCoupon,
  CalendarBookingDrawerDetail,
  CalendarBookingEditPreview,
  CalendarBookingEditTarget,
  CalendarBookingPricePreview,
} from '@ameliastay/shared'

export const uniformBookingNightlyOverride = (
  details: CalendarBookingDrawerDetail,
): number | null => {
  if (details.rate_plan_id !== null || details.items.length === 0) {
    return null
  }

  const amounts = new Set(details.items.map((item) => item.rate_amount_cents))

  return amounts.size === 1 ? (details.items[0]?.rate_amount_cents ?? null) : null
}

export const bookingEditTargetFromDetail = (
  details: CalendarBookingDrawerDetail,
): CalendarBookingEditTarget => ({
  accommodation_type_id: details.accommodation_type_id,
  accommodation_id: details.accommodation_id,
  check_in: details.check_in,
  check_out: details.check_out,
  adults: details.adults,
  children: details.children,
  rate_plan_id: details.rate_plan_id,
  nightly_rate_override_cents: uniformBookingNightlyOverride(details),
  hold_expires_at: details.hold_expires_at,
  special_requests: details.special_requests?.trim() || null,
  admin_notes: details.admin_notes?.trim() || null,
})

export const isBookingEditTargetDirty = (
  current: CalendarBookingEditTarget,
  initial: CalendarBookingEditTarget,
): boolean => JSON.stringify(current) !== JSON.stringify(initial)

export const hasLegacyVariableManualRates = (details: CalendarBookingDrawerDetail): boolean =>
  details.rate_plan_id === null &&
  details.items.length > 0 &&
  uniformBookingNightlyOverride(details) === null

/**
 * Coupon of the Edit dialog's price summary (AMST-432): the one the priced change keeps, or the
 * booking's own coupon while no change is priced. A priced change without a coupon (also from a
 * server that does not send one) shows none, because its amounts were computed without it.
 */
export const bookingEditPriceCoupon = (
  preview: CalendarBookingEditPreview | null,
  details: CalendarBookingDrawerDetail,
): CalendarBookingCoupon | null => {
  const change = preview?.price_change

  return change ? (change.coupon ?? null) : (details.coupon ?? null)
}

export const bookingEditPriceSummary = (
  preview: CalendarBookingEditPreview | null,
): CalendarBookingPricePreview | null => {
  const price = preview?.price_change
  if (!price) {
    return null
  }

  return {
    currency: price.currency,
    accommodation_subtotal_before_discount_cents:
      price.accommodation_subtotal_before_discount_cents,
    los_discount: price.los_discount,
    deposit_amount_cents: price.deposit_amount_cents,
    accommodation_subtotal_cents: price.accommodation_subtotal_cents,
    tax_amount_cents: price.tax_amount_cents,
    exclusive_tax_amount_cents: price.exclusive_tax_amount_cents,
    inclusive_tax_amount_cents: price.inclusive_tax_amount_cents,
    fee_amount_cents: price.fee_amount_cents,
    total_amount_cents: price.new_total_cents,
    extras: price.extras,
    nightly_breakdown: price.nightly_breakdown.map((item) => ({
      date: item.stay_date,
      rate_amount_cents: item.amount_cents,
    })),
    charge_lines: price.charge_lines,
    warnings: preview.issues
      .filter((issue) => issue.severity === 'warning')
      .map((issue) => ({ code: issue.code, message: issue.message })),
  }
}
