import { DateTime } from 'luxon'
import type { PricingPreview, RateCalendarCell } from '@ameliastay/shared'

export type NightlyPrice = Pick<RateCalendarCell, 'amount_cents' | 'amount_adjusted_cents'>

// The server lists only prices that change; a price that stays the same comes from its cell.
export const previewPrice = (
  preview: PricingPreview,
  cell: RateCalendarCell,
): NightlyPrice | null => {
  const change = preview.changes.find(
    (value) =>
      value.kind === 'rates' &&
      value.rate_plan_id === cell.rate_plan_id &&
      value.accommodation_type_id === cell.accommodation_type_id &&
      value.stay_date === cell.date,
  )
  return change ? (change.after as NightlyPrice | null) : cell
}

// Explain multiplication only when it agrees with the server, including unchanged stored prices.
export const previewMultiplier = (
  preview: PricingPreview,
  date: string,
  price: NightlyPrice | null,
) => {
  const rules = preview.calculation.dow_adjustment
  const day = DateTime.fromISO(date).setLocale('en').toFormat('cccc').toLowerCase()
  const multiplier = rules && !Array.isArray(rules) ? (rules[day] ?? 1) : 1
  const base = price?.amount_cents
  const effective = price?.amount_adjusted_cents
  return typeof base === 'number' &&
    typeof effective === 'number' &&
    Math.round(base * multiplier) === effective
    ? multiplier
    : null
}
