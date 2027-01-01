import type { LosHint } from '../api/types'
import type { LabelSource } from './labels'
import { t } from './labels'

type Money = (cents: number) => string

export const losValues = (tier: LosHint, money: Money) => ({
  percent: String(tier.value),
  amount: money(tier.value),
  count: String(tier.min_nights),
})

/** Terms of the length-of-stay discount a booking stores, e.g. "10% for 7+ nights". */
export const losTerms = (source: LabelSource, tier: LosHint, money: Money): string =>
  t(
    source,
    tier.type === 'percentage' ? 'losTermsPercent' : 'losTermsFixed',
    losValues(tier, money),
  )
