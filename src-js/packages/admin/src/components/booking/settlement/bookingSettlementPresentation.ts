import type { BookingSettlement, BookingSettlementAction } from '@ameliastay/shared'

type Translate = (key: string, named?: Record<string, unknown>, plural?: number) => string

export type SettlementRowTone = 'default' | 'warning'

export type SettlementRow = {
  key: 'paid' | 'fee' | 'refund' | 'automatic' | 'manual' | 'amountDue'
  label: string
  value: string
  /** Refund and amount due use the larger value style. */
  emphasis: boolean
  /** Card/cash sub-rows under Refund. */
  sub: boolean
  tone: SettlementRowTone
}

export type SettlementNote = {
  key: 'balanceDue' | 'manualRefund' | 'automaticRefund' | 'refundMethods'
  type: 'warning' | 'neutral'
  text: string
}

export type SettlementPresentation = {
  rule: string
  rows: SettlementRow[]
  notes: SettlementNote[]
}

export type SettlementFormatters = {
  t: Translate
  money: (cents: number, currency: string) => string
  locale: string
}

const PREFIX = 'calendar.settlementPreview'

/**
 * Matched rule in plain language, built only from structured fields (never `explanation`):
 * "Cancelled 2 days before check‑in · 1 night fee", "No-show · 100% of accommodation price", "Fee waived · …".
 */
export const settlementRuleText = (
  settlement: BookingSettlement,
  action: BookingSettlementAction,
  { t, locale }: SettlementFormatters,
): string => {
  if (settlement.waived) return t(`${PREFIX}.rule.waived`)
  if (settlement.reason === 'pending_without_snapshot' || !settlement.matched_rule) {
    return t(`${PREFIX}.rule.pendingWithoutPolicy`)
  }

  const days = settlement.days_before_checkin ?? 0
  const context =
    action === 'no_show'
      ? t(`${PREFIX}.rule.noShow`)
      : t(`${PREFIX}.rule.cancelledDays`, { count: days }, days)

  return t(`${PREFIX}.rule.withPenalty`, {
    context,
    penalty: penaltyText(settlement.matched_rule, t, locale),
  })
}

const penaltyText = (
  rule: NonNullable<BookingSettlement['matched_rule']>,
  t: Translate,
  locale: string,
): string => {
  const value = Number(rule.penalty_value)
  switch (rule.penalty_type) {
    case 'none':
      return t(`${PREFIX}.rule.penaltyNone`)
    case 'full':
      return t(`${PREFIX}.rule.penaltyFull`)
    case 'nights':
      return t(`${PREFIX}.rule.penaltyNights`, { count: value }, value)
    case 'percentage':
      return t(`${PREFIX}.rule.penaltyPercentage`, {
        value: new Intl.NumberFormat(locale, { maximumFractionDigits: 4 }).format(value),
      })
  }
}

const listFormat = (items: string[], locale: string) => {
  try {
    return new Intl.ListFormat(locale, { type: 'conjunction' }).format(items)
  } catch {
    return items.join(', ')
  }
}

/** "Card", "Card and cash", or a fallback when the ledger names no method. */
export const settlementMethodNames = (
  methods: string[],
  fallback: 'automatic' | 'manual',
  inline: boolean,
  { t, locale }: SettlementFormatters,
): string => {
  const group = inline ? 'methodsInline' : 'methods'
  if (methods.length === 0) return t(`${PREFIX}.${group}.${fallback}`)

  return listFormat(
    methods.map((method) => t(`${PREFIX}.${group}.${method}`)),
    locale,
  )
}

/** Rows and notes of the financial summary. Refunds are always worded as still to happen. */
export const presentSettlement = (
  settlement: BookingSettlement,
  action: BookingSettlementAction,
  formatters: SettlementFormatters,
): SettlementPresentation => {
  const { t, money } = formatters
  const currency = settlement.currency
  const format = (cents: number) => money(cents, currency)
  const split = settlement.refund_split
  const manual = split?.manual_cents ?? 0
  const automatic = split?.automatic_cents ?? 0
  const row = (
    key: SettlementRow['key'],
    label: string,
    cents: number,
    extra: Partial<SettlementRow> = {},
  ): SettlementRow => ({
    key,
    label,
    value: format(cents),
    emphasis: false,
    sub: false,
    tone: 'default',
    ...extra,
  })

  const rows: SettlementRow[] = [
    row('paid', t(`${PREFIX}.paidSoFar`), settlement.paid_amount_cents),
    row(
      'fee',
      t(action === 'no_show' ? `${PREFIX}.noShowFee` : `${PREFIX}.cancellationFee`),
      settlement.penalty_cents,
    ),
    row('refund', t(`${PREFIX}.refund`), settlement.refund_cents, { emphasis: true }),
  ]
  if (manual > 0) {
    if (automatic > 0) {
      rows.push(
        row(
          'automatic',
          t(`${PREFIX}.split.automatic`, {
            method: settlementMethodNames(split!.automatic_methods, 'automatic', false, formatters),
          }),
          automatic,
          { sub: true },
        ),
      )
    }
    rows.push(
      row(
        'manual',
        t(`${PREFIX}.split.manual`, {
          method: settlementMethodNames(split!.manual_methods, 'manual', false, formatters),
        }),
        manual,
        { sub: true },
      ),
    )
  }
  rows.push(
    row('amountDue', t(`${PREFIX}.amountDue`), settlement.amount_due_cents, {
      emphasis: true,
      tone: settlement.amount_due_cents > 0 ? 'warning' : 'default',
    }),
  )

  return {
    rule: settlementRuleText(settlement, action, formatters),
    rows,
    notes: settlementNotes(settlement, action, formatters),
  }
}

/** Methods the general refund sentence (`notes.refundMethods`) already names. */
const GENERAL_SENTENCE_METHODS: readonly string[] = ['card']

const settlementNotes = (
  settlement: BookingSettlement,
  action: BookingSettlementAction,
  formatters: SettlementFormatters,
): SettlementNote[] => {
  const { t, money } = formatters
  const format = (cents: number) => money(cents, settlement.currency)
  const suffix = action === 'no_show' ? 'NoShow' : 'Cancel'
  const split = settlement.refund_split

  if (settlement.amount_due_cents > 0) {
    return [
      {
        key: 'balanceDue',
        type: 'warning',
        text: t(`${PREFIX}.notes.balanceDue${suffix}`, {
          amount: format(settlement.amount_due_cents),
        }),
      },
    ]
  }
  if (settlement.refund_cents <= 0) return []

  if (split && split.manual_cents > 0) {
    const sentences = [
      t(`${PREFIX}.notes.manualRefund${suffix}`, {
        amount: format(split.manual_cents),
        method: settlementMethodNames(split.manual_methods, 'manual', true, formatters),
      }),
    ]
    if (split.automatic_cents > 0) {
      sentences.push(
        t(`${PREFIX}.notes.automaticRefund`, {
          amount: format(split.automatic_cents),
          method: settlementMethodNames(split.automatic_methods, 'automatic', true, formatters),
        }),
      )
    }

    return [{ key: 'manualRefund', type: 'warning', text: sentences.join(' ') }]
  }

  // A refund by a method the general sentence below does not name is named itself, or the admin
  // could not tell it is automatic.
  if (
    split &&
    split.automatic_cents > 0 &&
    split.automatic_methods.some((method) => !GENERAL_SENTENCE_METHODS.includes(method))
  ) {
    return [
      {
        key: 'automaticRefund',
        type: 'neutral',
        text: t(`${PREFIX}.notes.automaticRefund`, {
          amount: format(split.automatic_cents),
          method: settlementMethodNames(split.automatic_methods, 'automatic', true, formatters),
        }),
      },
    ]
  }

  return [{ key: 'refundMethods', type: 'neutral', text: t(`${PREFIX}.notes.refundMethods`) }]
}
