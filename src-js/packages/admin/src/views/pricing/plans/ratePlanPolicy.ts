import type { BookingPolicy } from '@ameliastay/shared'
import type { PolicyTranslate } from '../policies/bookingPolicies'
import { resolveBookingPolicy } from '../policies/bookingPolicySummary'

/** Display label for a rate plan's booking policy reference (list, form, drawer). */
export const ratePlanPolicyLabel = (
  id: number | null,
  policies: readonly BookingPolicy[],
  t: PolicyTranslate,
) => {
  const { mode, policy } = resolveBookingPolicy(policies, id)
  if (mode === 'assigned') return policy?.name ?? t('ratePlans.policyUnavailable')
  return policy
    ? t('ratePlans.propertyDefaultNamed', { name: policy.name })
    : t('ratePlans.propertyDefaultUnset')
}
