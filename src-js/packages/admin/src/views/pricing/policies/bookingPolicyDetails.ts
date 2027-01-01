import type { BookingPolicy, RatePlan } from '@ameliastay/shared'
import type { PolicyTranslate } from './bookingPolicies'
import { orderedPolicyRules, ruleFee } from './bookingPolicies'

/** A one-day window is never printed as a range: "30 days", not "30–30 days". */
const ruleWindows = (
  rules: readonly { days_before_checkin: number }[],
  index: number,
  t: PolicyTranslate,
): { window: string; inline?: string } => {
  const from = rules[index]!.days_before_checkin
  if (rules.length === 1)
    return { window: t('bookingPolicies.drawerAnytime'), inline: t('bookingPolicies.formAnytime') }
  if (index === 0) return { window: t('bookingPolicies.drawerFromDays', { days: from }) }
  const to = rules[index - 1]!.days_before_checkin - 1
  if (from < to)
    return {
      window: t(`bookingPolicies.${from === 0 ? 'drawerLastDays' : 'drawerRangeDays'}`, {
        from,
        to,
      }),
    }
  if (from > 0) return { window: t('bookingPolicies.daysBeforeExact', { days: from }, from) }
  return {
    window: t('bookingPolicies.drawerCheckinDay'),
    inline: t('bookingPolicies.formCheckinDay'),
  }
}

export const policyDetailRules = (policy: Pick<BookingPolicy, 'rules'>, t: PolicyTranslate) =>
  orderedPolicyRules(policy.rules).map((rule, index, rules) => {
    const value = Number(rule.penalty_value)
    const free = rule.penalty_type === 'none' || (rule.penalty_type === 'percentage' && value === 0)
    const full =
      rule.penalty_type === 'full' || (rule.penalty_type === 'percentage' && value === 100)
    // `window` stands alone (list, drawers); `inline` follows "Cancelled …" (form, preview).
    const { window, inline = window } = ruleWindows(rules, index, t)
    const fee = free
      ? t('bookingPolicies.drawerFree')
      : full
        ? t('bookingPolicies.fullCharge')
        : rule.penalty_type === 'percentage'
          ? t('bookingPolicies.drawerPercentFee', { value })
          : ruleFee(rule, t).text
    return {
      days: rule.days_before_checkin,
      window,
      inline,
      fee,
      tone: free ? 'success' : full ? 'error' : 'warning',
    }
  })

export type PolicyDetailRule = ReturnType<typeof policyDetailRules>[number]

export const policyRatePlans = (policy: BookingPolicy, plans: RatePlan[]) =>
  plans.filter(
    (plan) =>
      plan.property_id === policy.property_id &&
      (plan.cancellation_policy_id === policy.id ||
        (policy.is_default && plan.cancellation_policy_id === null)),
  )

const policyNumberLocale = (locale: string): string => {
  const parts = locale.replaceAll('_', '-').split('-')
  while (parts.length) {
    try {
      return Intl.getCanonicalLocales(parts.join('-'))[0] ?? 'en-US'
    } catch {
      // WordPress variants such as _ao90 are not valid Intl subtags.
      // Drop only invalid trailing parts, retaining the language, script and region.
      parts.pop()
    }
  }
  return 'en-US'
}

type PolicyPriceFormatter = (amount: number, currency?: string) => string

export const policyPlanMeta = (
  plan: RatePlan,
  plans: RatePlan[],
  currency: string,
  locale: string,
  t: PolicyTranslate,
  formatPrice: PolicyPriceFormatter,
) => {
  if (!plan.derivation)
    return t('bookingPolicies.drawerBasePlan', {
      source: t(
        plan.cancellation_policy_id === null ? 'ratePlans.propertyDefault' : 'ratePlans.ownPrices',
      ),
    })
  const parent = plans.find((item) => item.id === plan.parent_rate_plan_id)
  const rule = plan.derivation
  const delta =
    rule.type === 'percentage'
      ? Math.round(((rule.percentage_factor ?? 1) - 1) * 10000) / 100
      : (rule.fixed_delta_cents ?? 0) / 100
  const numberLocale = policyNumberLocale(locale)
  const amount =
    rule.type === 'percentage'
      ? `${new Intl.NumberFormat(numberLocale).format(Math.abs(delta))}%`
      : formatPrice(Math.abs(delta), currency)
  return t('bookingPolicies.drawerDerivedPlan', {
    name: parent?.name ?? t('ratePlans.derived'),
    adjustment: `${delta < 0 ? '−' : '+'}${amount}`,
  })
}
