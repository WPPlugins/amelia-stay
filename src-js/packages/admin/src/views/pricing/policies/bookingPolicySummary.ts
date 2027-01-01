import type { BookingPolicy, CancellationRule } from '@ameliastay/shared'
import type { PolicyTranslate } from './bookingPolicies'
import { orderedPolicyRules } from './bookingPolicies'

export type ResolvedBookingPolicy = {
  mode: 'default' | 'assigned'
  policy?: BookingPolicy
}

export const defaultBookingPolicy = (policies: readonly BookingPolicy[]) =>
  policies.find((policy) => policy.is_default)

export const resolveBookingPolicy = (
  policies: readonly BookingPolicy[],
  id: number | null,
): ResolvedBookingPolicy =>
  id === null
    ? { mode: 'default', policy: defaultBookingPolicy(policies) }
    : { mode: 'assigned', policy: policies.find((policy) => policy.id === id) }

const depositPhrase = (policy: BookingPolicy, t: PolicyTranslate) =>
  policy.deposit_type === 'percentage'
    ? t('bookingPolicies.summaryPercentAtBooking', { value: Number(policy.deposit_value) })
    : t(
        {
          none: 'bookingPolicies.summaryNoDeposit',
          first_night: 'bookingPolicies.summaryFirstNight',
          full_prepayment: 'bookingPolicies.summaryFullPrepayment',
        }[policy.deposit_type],
      )

const balancePhrase = (policy: BookingPolicy, t: PolicyTranslate) => {
  if (policy.deposit_type === 'full_prepayment') return ''
  const prefix = policy.deposit_type === 'none' ? 'summaryPay' : 'summaryBalance'
  const days = policy.balance_due_days_before
  if (days === null) return t(`bookingPolicies.${prefix}AtProperty`)
  if (days === 0) return t(`bookingPolicies.${prefix}Arrival`)
  return t(`bookingPolicies.${prefix}Days`, { days })
}

const pair = (first: string, second: string, t: PolicyTranslate) =>
  second ? t('bookingPolicies.summaryPair', { first, second }) : first

/** One-line payment terms: "No deposit · pay at the property". */
export const policyPaymentSummary = (policy: BookingPolicy, t: PolicyTranslate) =>
  pair(depositPhrase(policy, t), balancePhrase(policy, t), t)

/** Drawer payment row: deposit value plus the balance supporting text. */
export const policyPaymentDetail = (policy: BookingPolicy, t: PolicyTranslate) => {
  const days = policy.balance_due_days_before
  const prefix = policy.deposit_type === 'none' ? 'detailPaid' : 'detailBalance'
  const support =
    policy.deposit_type === 'full_prepayment'
      ? t('bookingPolicies.detailNothingLeft')
      : days === null
        ? t(`bookingPolicies.${prefix}AtProperty`)
        : days === 0
          ? t(`bookingPolicies.${prefix}Arrival`)
          : t(`bookingPolicies.${prefix}Days`, { days })
  return { value: depositPhrase(policy, t), support }
}

const feePhrase = (rule: CancellationRule, t: PolicyTranslate, leading: boolean) => {
  const value = Number(rule.penalty_value)
  if (rule.penalty_type === 'none' || (rule.penalty_type === 'percentage' && value === 0))
    return t(leading ? 'bookingPolicies.drawerFree' : 'bookingPolicies.summaryFreeLower')
  if (rule.penalty_type === 'full' || (rule.penalty_type === 'percentage' && value === 100))
    return t(leading ? 'bookingPolicies.fullCharge' : 'bookingPolicies.summaryFullChargeLower')
  if (rule.penalty_type === 'percentage') return t('bookingPolicies.drawerPercentFee', { value })
  return t('bookingPolicies.nightsLabel', { value }, value)
}

/** One-line cancellation terms: "Free until 3 days before check‑in · then 1 night, including no‑show". */
export const policyCancellationSummary = (
  policy: Pick<BookingPolicy, 'rules'>,
  t: PolicyTranslate,
) => {
  const rules = orderedPolicyRules(policy.rules)
  if (!rules.length) return ''
  if (rules.length === 1)
    return t('bookingPolicies.summaryAnytime', { fee: feePhrase(rules[0]!, t, true) })
  const segments = rules.map((rule, index) =>
    index === 0
      ? t('bookingPolicies.summaryUntil', {
          fee: feePhrase(rule, t, true),
          days: rule.days_before_checkin,
        })
      : index === 1
        ? t('bookingPolicies.summaryThen', { fee: feePhrase(rule, t, false) })
        : t('bookingPolicies.summaryFrom', {
            fee: feePhrase(rule, t, false),
            days: rules[index - 1]!.days_before_checkin - 1,
          }),
  )
  segments[segments.length - 1] = t('bookingPolicies.summaryNoShow', {
    text: segments[segments.length - 1]!,
  })
  return segments.reduce((first, second) => pair(first, second, t))
}
