import { DateTime } from 'luxon'
import type { FormTab } from '@admin/utils/global/utilFormTabErrors'
import type { PlanDraft, PlanTranslate } from './ratePlans'
import { isValidWeekdayAdjustment } from './ratePlanWeekdayAdjustment'
import { amountToCents, RATE_WEEKDAYS } from '../rateCalendar'

export type RatePlanStep = 'general' | 'prices' | 'booking'

export interface RatePlanValidationContext {
  /** Plans the draft may derive from. */
  parentIds: number[]
  /** Whether the base prices and their date range are sent. */
  needsCoverage: boolean
  /** Today in the property's time zone, as YYYY-MM-DD. */
  today: string
}

/** Form steps in menu order, each with the error keys it renders. */
export const ratePlanSteps: readonly FormTab<RatePlanStep>[] = [
  { key: 'general', fields: ['name'] },
  {
    key: 'prices',
    fields: ['parent', 'adjustment', 'floor', 'types', 'dates', 'weekdays'],
    matches: (field) => /^price\d+$/.test(field),
  },
  { key: 'booking', fields: ['notice'] },
]

const isInvalidAdjustment = (value: PlanDraft): boolean =>
  value.adjustment === null ||
  !Number.isFinite(value.adjustment) ||
  value.adjustment < 0 ||
  (value.adjustmentType === 'percentage' &&
    value.direction === 'decrease' &&
    value.adjustment >= 100) ||
  (value.adjustmentType === 'fixed' && amountToCents(value.adjustment) === null)

const derivedErrors = (
  value: PlanDraft,
  context: RatePlanValidationContext,
  t: (key: string) => string,
): Record<string, string> => ({
  ...(context.parentIds.includes(value.parent as number)
    ? {}
    : { parent: t('ratePlans.required') }),
  ...(isInvalidAdjustment(value) ? { adjustment: t('ratePlans.invalidAdjustment') } : {}),
  ...(value.floor !== null && amountToCents(value.floor) === null
    ? { floor: t('ratePlans.invalidAdjustment') }
    : {}),
})

/** The accommodation types one save can price (`RatePlanCoverage::MAX_PRICES`). */
const MAX_COVERAGE_TYPES = 50

const isInvalidRange = (value: PlanDraft, today: string): boolean => {
  const from = DateTime.fromISO(value.from)
  const through = DateTime.fromISO(value.through)
  const days = through.diff(from, 'days').days

  return !from.isValid || !through.isValid || value.from < today || days < 0 || days >= 365
}

const coverageErrors = (
  value: PlanDraft,
  today: string,
  t: (key: string) => string,
): Record<string, string> => {
  const errors: Record<string, string> = {}

  if (!value.typeIds.length) errors.types = t('ratePlans.required')
  else if (value.typeIds.length > MAX_COVERAGE_TYPES) errors.types = t('ratePlans.tooManyTypes')
  if (isInvalidRange(value, today)) errors.dates = t('ratePlans.invalidRange')

  for (const id of value.typeIds) {
    if (value.prices[id] != null && (amountToCents(value.prices[id]!) ?? 0) <= 0) {
      errors[`price${id}`] = t('ratePlans.positivePrice')
    }
  }

  return errors
}

/** Every rule of the rate plan form, keyed by the error key its step renders. */
export const ratePlanFormErrors = (
  value: PlanDraft,
  context: RatePlanValidationContext,
  t: PlanTranslate,
): Record<string, string> => {
  const errors: Record<string, string> = {}

  if (!value.name.trim()) errors.name = t('ratePlans.required')

  if (value.kind === 'derived') {
    Object.assign(errors, derivedErrors(value, context, t))
  } else {
    if (context.needsCoverage) Object.assign(errors, coverageErrors(value, context.today, t))
    if (RATE_WEEKDAYS.some((day) => !isValidWeekdayAdjustment(value.weekdays[day]))) {
      errors.weekdays = t('ratePlans.invalidDow')
    }
  }

  if (!Number.isInteger(value.notice) || value.notice < 0) {
    errors.notice = t('ratePlans.invalidAdjustment')
  }

  return errors
}
