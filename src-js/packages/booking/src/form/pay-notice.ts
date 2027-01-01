import type { PaymentTerms } from '../api/types'

type Terms = Pick<
  PaymentTerms,
  'deposit_amount_cents' | 'remaining_balance_cents' | 'balance_due_date'
>
export type DueNowKey =
  | 'nothingNow'
  | 'fullToProperty'
  | 'depositToProperty'
  | 'depositToPropertyByDate'
  | 'dueNowFull'
  | 'dueNowRestByDate'
  | 'dueNowRestAtProperty'
export type PriceChangedKey =
  | 'priceChangedNoDeposit'
  | 'priceChanged'
  | 'priceChangedToProperty'
  | 'priceChangedToPropertyFull'

/** Whether the guest owes the whole stay at booking (full prepayment). */
export const paysInFull = (terms: Terms): boolean =>
  terms.deposit_amount_cents > 0 && terms.remaining_balance_cents === 0

/**
 * Notice above the payment methods (§8.1). With no online method the property collects what
 * is due at booking (AMST-228 D6); a full prepayment is not called a deposit.
 */
export const dueNowKey = (terms: Terms, methodCount: number): DueNowKey => {
  if (terms.deposit_amount_cents === 0) return 'nothingNow'
  if (methodCount === 0)
    return paysInFull(terms)
      ? 'fullToProperty'
      : terms.balance_due_date
        ? 'depositToPropertyByDate'
        : 'depositToProperty'
  if (paysInFull(terms)) return 'dueNowFull'
  return terms.balance_due_date ? 'dueNowRestByDate' : 'dueNowRestAtProperty'
}

/** Announcement when confirm answers with a new price (§7.3). */
export const priceChangedKey = (
  dueNowCents: number,
  totalCents: number,
  methodCount: number,
): PriceChangedKey => {
  if (dueNowCents === 0) return 'priceChangedNoDeposit'
  if (methodCount > 0) return 'priceChanged'
  return dueNowCents >= totalCents ? 'priceChangedToPropertyFull' : 'priceChangedToProperty'
}
