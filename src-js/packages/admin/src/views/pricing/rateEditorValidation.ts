import type { PricingRestrictionEdits } from '@ameliastay/shared'
import { amountToCents } from './rateCalendar'

// No stay above 90 nights can be booked, so no longer minimum can be set.
export const STAY_LIMITS = { min_los: 90, max_los: 255 } as const

export type RateEditorField = 'amount' | 'min_los' | 'max_los'
export type RateEditorErrors = Partial<Record<RateEditorField, string>>

export const hasRestrictionEdits = (restrictions: PricingRestrictionEdits | undefined): boolean =>
  Object.values(restrictions ?? {}).some(
    (rule) => rule?.action === 'set' || rule?.action === 'clear',
  )

export const rateEditorErrors = (input: {
  amount: string | number | null
  editAmount: boolean
  restrictions?: PricingRestrictionEdits
}): RateEditorErrors => {
  const errors: RateEditorErrors = {}
  if (input.editAmount && amountToCents(input.amount) === null)
    errors.amount = 'pricing.amountInvalid'
  for (const key of ['min_los', 'max_los'] as const) {
    const rule = input.restrictions?.[key]
    if (
      rule?.action === 'set' &&
      (!Number.isInteger(rule.value) || rule.value < 1 || rule.value > STAY_LIMITS[key])
    )
      errors[key] = 'pricing.stayInvalid'
  }
  const min = input.restrictions?.min_los
  const max = input.restrictions?.max_los
  if (
    !errors.min_los &&
    !errors.max_los &&
    min?.action === 'set' &&
    max?.action === 'set' &&
    min.value > max.value
  )
    errors.max_los = 'pricing.stayOrder'
  return errors
}
