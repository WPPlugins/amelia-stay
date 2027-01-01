import { amountToCents, RATE_WEEKDAYS } from '../rateCalendar'
import type { PlanDraft } from './ratePlans'

export const MIN_WEEKDAY_ADJUSTMENT = -99.99
export const MAX_WEEKDAY_ADJUSTMENT = 1000

export const isValidWeekdayAdjustment = (value: unknown): value is number =>
  typeof value === 'number' &&
  Number.isFinite(value) &&
  value >= MIN_WEEKDAY_ADJUSTMENT &&
  value <= MAX_WEEKDAY_ADJUSTMENT &&
  Number.isSafeInteger(Math.round(value * 100)) &&
  Math.abs(value * 100 - Math.round(value * 100)) < 0.000001

/**
 * Whether saving changes the weekday percentages without changing any night: a night keeps the
 * price it was given, and only a type with a nightly price in the form gets its dates priced again.
 */
export const weekdayChangeKeepsPrices = (
  draft: Pick<PlanDraft, 'prices' | 'typeIds' | 'weekdays'>,
  saved: PlanDraft['weekdays'],
): boolean =>
  RATE_WEEKDAYS.some((day) => Number(draft.weekdays[day]) !== saved[day]) &&
  !draft.typeIds.some((id) => (amountToCents(draft.prices[id] ?? null) ?? 0) > 0)
