/**
 * Plugin amounts → the integer unit a payment provider expects.
 *
 * Every plugin amount (`amountDueNowCents`, `deposit_amount_cents`, `min_amount_cents`, …) is in
 * hundredths of the currency's major unit, for every currency. Providers use their own unit:
 * `amount_decimals` on a card method entry says how many decimal places the
 * provider's integer has for the property currency (JPY 0, EUR 2, KWD 3). Missing = 2.
 * `amount_multiple` says which multiple that integer must be (KWD 10, ISK 100). Missing = 1.
 *
 * The display setting `priceFormat.decimalPlaces` is never used here: it only formats text.
 */

export const DEFAULT_AMOUNT_DECIMALS = 2

/** `amount_decimals` of a method entry; 2 when missing or invalid. */
export const amountDecimalsOf = (config: { amount_decimals?: unknown }): number => {
  const value = config.amount_decimals

  return typeof value === 'number' && Number.isInteger(value) && value >= 0 && value <= 6
    ? value
    : DEFAULT_AMOUNT_DECIMALS
}

/**
 * Plugin hundredths → provider integer with `decimals` places, rounded half up in integer
 * arithmetic (JPY: 14950 → 150, 14949 → 149; KWD: 1234 → 12340).
 */
export const toGatewayAmount = (cents: number, decimals: number): number => {
  const whole = Math.round(cents)
  if (decimals >= 2) return whole * 10 ** (decimals - 2)
  const divisor = 10 ** (2 - decimals)
  const sign = whole < 0 ? -1 : 1

  return sign * Math.floor((Math.abs(whole) + divisor / 2) / divisor)
}

/** Plugin hundredths → the decimal string in major units Square wants (`'120.00'`, `'150'`). */
export const toSquareAmount = (cents: number, decimals: number): string =>
  (toGatewayAmount(cents, decimals) / 10 ** decimals).toFixed(decimals)
