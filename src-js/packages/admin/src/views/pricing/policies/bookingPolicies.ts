import { apiErrorCode, apiErrorStatus } from '@ameliastay/shared'
import type { BookingPolicy, BookingPolicyPayload, CancellationRule } from '@ameliastay/shared'
export type RuleDraft = {
  key: string
  days: string
  type: CancellationRule['penalty_type'] | ''
  value: string
}
export type PolicyDraft = {
  name: string
  depositType: BookingPolicyPayload['deposit_type']
  depositValue: string
  balance: string | null
  rules: RuleDraft[]
}
let nextKey = 0
export const ruleDraft = (rule?: CancellationRule): RuleDraft => ({
  key: String(++nextKey),
  days: String(rule?.days_before_checkin ?? 0),
  type: rule?.penalty_type ?? '',
  value: rule?.penalty_value ?? '',
})
export const policyDraft = (policy?: BookingPolicy): PolicyDraft => ({
  name: policy?.name ?? '',
  depositType: policy?.deposit_type ?? 'none',
  depositValue: policy?.deposit_value ?? '',
  balance: policy
    ? policy.balance_due_days_before === null
      ? null
      : String(policy.balance_due_days_before)
    : '14',
  rules: policy ? policy.rules.map(ruleDraft) : [ruleDraft()],
})
export const policyPayload = (draft: PolicyDraft): BookingPolicyPayload => ({
  name: draft.name.trim(),
  deposit_type: draft.depositType,
  deposit_value: draft.depositType === 'percentage' ? draft.depositValue : '0',
  balance_due_days_before: draft.balance === null ? null : Number(draft.balance),
  rules: draft.rules.map((rule) => ({
    days_before_checkin: Number(rule.days),
    penalty_type: rule.type || 'none',
    penalty_value: rule.type === 'percentage' || rule.type === 'nights' ? rule.value : '0',
  })),
})
const whole = (value: string, min = 0) =>
  /^\d+$/.test(value) &&
  Number.isSafeInteger(Number(value)) &&
  Number(value) >= min &&
  Number(value) <= 4294967295
const percentage = (value: string) =>
  /^\d{1,6}(\.\d{1,4})?$/.test(value) && Number(value) > 0 && Number(value) <= 100
const depositPercentage = (value: string) => percentage(value) && Number(value) < 100
/** `fixedKey` is the row that owns day 0; every other row needs at least 1 day. */
export const validatePolicy = (draft: PolicyDraft, fixedKey?: string): Record<string, string> => {
  const errors: Record<string, string> = {}
  if (!draft.name.trim()) errors.name = 'nameRequired'
  else if (draft.name.trim().length > 150) errors.name = 'nameLength'
  if (draft.depositType === 'percentage' && !depositPercentage(draft.depositValue))
    errors.deposit_value = 'depositPercentageRange'
  if (draft.balance !== null && !whole(draft.balance)) errors.balance_due_days_before = 'daysRange'
  if (!draft.rules.length) errors.rules = 'rulesRequired'
  for (const rule of draft.rules) {
    const prefix = `rules.${rule.key}.`
    if (!whole(rule.days)) errors[prefix + 'days_before_checkin'] = 'daysRange'
    else if (fixedKey !== undefined && rule.key !== fixedKey && Number(rule.days) === 0)
      errors[prefix + 'days_before_checkin'] = 'daysMin'
    else if (
      rule.key !== fixedKey &&
      draft.rules.filter((other) => whole(other.days) && Number(other.days) === Number(rule.days))
        .length > 1
    )
      errors[prefix + 'days_before_checkin'] = 'duplicateDays'
    if (!rule.type) errors[prefix + 'penalty_type'] = 'feeRequired'
    if ((rule.type === 'percentage' || rule.type === 'nights') && !rule.value.trim())
      errors[prefix + 'penalty_value'] = 'feeValueRequired'
    else if (rule.type === 'percentage' && !percentage(rule.value))
      errors[prefix + 'penalty_value'] = 'percentageRange'
    else if (
      rule.type === 'nights' &&
      (!/^\d{1,6}$/.test(rule.value) || !whole(rule.value, 1) || Number(rule.value) > 999999)
    )
      errors[prefix + 'penalty_value'] = 'nightsRange'
  }
  return errors
}
export const policyErrorKey = (error: unknown, fallback: string) => {
  if (apiErrorStatus(error) === 403) return 'forbidden'
  if (apiErrorStatus(error) === 404) return 'missing'
  if (apiErrorCode(error) === 'ameliastay_finance_default_policy_protected')
    return 'defaultProtected'
  return fallback
}
export const orderedPolicyRules = <T extends { days_before_checkin: number }>(
  rules: readonly T[],
): T[] => [...rules].sort((a, b) => b.days_before_checkin - a.days_before_checkin)
export type PolicyTranslate = (
  key: string,
  values?: Record<string, string | number>,
  plural?: number,
) => string
export type PolicyTerm = {
  text: string
  tone: 'muted' | 'success' | 'warning' | 'error' | 'default'
}
export const ruleFee = (rule: CancellationRule, t: PolicyTranslate): PolicyTerm => {
  if (rule.penalty_type === 'none') return { text: t('bookingPolicies.fee_none'), tone: 'success' }
  if (
    rule.penalty_type === 'full' ||
    (rule.penalty_type === 'percentage' && Number(rule.penalty_value) === 100)
  )
    return { text: t('bookingPolicies.fullCharge'), tone: 'error' }
  return {
    text:
      rule.penalty_type === 'percentage'
        ? t('bookingPolicies.percentLabel', { value: Number(rule.penalty_value) })
        : t(
            'bookingPolicies.nightsLabel',
            { value: Number(rule.penalty_value) },
            Number(rule.penalty_value),
          ),
    tone: 'warning',
  }
}
export const ruleWindow = (rules: CancellationRule[], index: number, t: PolicyTranslate) => {
  const rule = rules[index]!
  if (rules.length === 1) return t('bookingPolicies.anytime')
  if (index === 0) return t('bookingPolicies.daysBefore', { days: rule.days_before_checkin })
  const from = index === rules.length - 1 ? 0 : rule.days_before_checkin
  const to = rules[index - 1]!.days_before_checkin - 1
  if (from >= to)
    return from === 0
      ? t('bookingPolicies.checkinDay')
      : t('bookingPolicies.dayExact', { days: from }, from)
  return t('bookingPolicies.dayRange', { from, to })
}
export const policyTerms = (
  policy: BookingPolicy,
  t: PolicyTranslate,
): Record<'deposit' | 'balance' | 'free' | 'late', PolicyTerm> => {
  const rules = orderedPolicyRules(policy.rules)
  const free = rules
    .map((rule, index) => ({ rule, index }))
    .filter(
      ({ rule }) =>
        rule.penalty_type === 'none' ||
        (rule.penalty_type === 'percentage' && Number(rule.penalty_value) === 0),
    )
  const fees = rules.filter(
    (rule) =>
      rule.penalty_type !== 'none' &&
      !(rule.penalty_type === 'percentage' && Number(rule.penalty_value) === 0),
  )
  return {
    deposit: {
      text:
        policy.deposit_type === 'percentage'
          ? t('bookingPolicies.depositLabel', { value: Number(policy.deposit_value) })
          : t(`bookingPolicies.${policy.deposit_type}`),
      tone: 'default',
    },
    balance: {
      text:
        policy.deposit_type === 'full_prepayment'
          ? t('bookingPolicies.dash')
          : policy.balance_due_days_before === null
            ? t('bookingPolicies.atProperty')
            : policy.balance_due_days_before === 0
              ? t('bookingPolicies.arrival')
              : t(
                  'bookingPolicies.daysBeforeExact',
                  { days: policy.balance_due_days_before },
                  policy.balance_due_days_before,
                ),
      tone: policy.deposit_type === 'full_prepayment' ? 'muted' : 'default',
    },
    free: {
      text:
        free.length === rules.length
          ? t('bookingPolicies.anytime')
          : free.length
            ? free.map(({ index }) => ruleWindow(rules, index, t)).join(', ')
            : t('bookingPolicies.notAvailable'),
      tone: free.length ? 'success' : 'muted',
    },
    late: {
      text: fees.length
        ? fees.map((rule) => ruleFee(rule, t).text).join(' → ')
        : t('bookingPolicies.dash'),
      tone: fees.length ? ruleFee(fees[0]!, t).tone : 'muted',
    },
  }
}
export const suggestedDeposit = (draft: PolicyDraft, total: number, firstNight: number) => {
  if (draft.depositType === 'none') return 0
  if (draft.depositType === 'full_prepayment') return total
  if (draft.depositType === 'first_night') return Math.min(total, firstNight)
  if (!depositPercentage(draft.depositValue)) return 0
  const [integer, fraction = ''] = draft.depositValue.split('.')
  const units = BigInt(integer!) * 10000n + BigInt(fraction.padEnd(4, '0'))
  return Number((BigInt(total) * units + 500000n) / 1000000n)
}

export const filterPolicies = (
  policies: BookingPolicy[],
  query: string,
  locale: string,
  descending = false,
) => {
  const language = locale.replace(/_/g, '-')
  const search = query.trim().toLocaleLowerCase(language)
  return policies
    .filter((policy) => policy.name.toLocaleLowerCase(language).includes(search))
    .sort(
      (a, b) =>
        Number(b.is_default) - Number(a.is_default) ||
        (descending ? -1 : 1) * a.name.localeCompare(b.name, language),
    )
}
