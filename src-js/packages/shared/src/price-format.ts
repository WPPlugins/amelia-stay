/**
 * The one price formatting rule (AMST-234).
 *
 * PHP prints prices with `PriceFormatter::format()`
 * (`src/Domain/Shared/Service/PriceFormatter.php`); this module applies the same rule
 * for every screen. Both run the cases in `tests/Fixtures/price-format-cases.json`.
 */

export const PRICE_DECIMAL_SEPARATORS = ['.', ','] as const
export const PRICE_THOUSAND_SEPARATORS = [',', '.', ' '] as const
export const PRICE_SYMBOL_POSITIONS = [
  'before',
  'before_with_space',
  'after',
  'after_with_space',
] as const

export type PriceSymbolPosition = (typeof PRICE_SYMBOL_POSITIONS)[number]

export interface PriceFormat {
  decimalSeparator: string
  decimalPlaces: number
  thousandSeparator: string
  symbolPosition: PriceSymbolPosition
}

export interface PriceFormatOptions {
  /** Print the bare number, without the currency symbol or code. */
  hideSymbol?: boolean
  /** Decimal places for this amount instead of the configured ones. */
  decimalPlaces?: number
}

export type PriceAmount = number | string | null | undefined

export const DEFAULT_PRICE_FORMAT: PriceFormat = {
  decimalSeparator: '.',
  decimalPlaces: 2,
  thousandSeparator: ',',
  symbolPosition: 'before',
}

/**
 * One symbol per currency, never shared between two currencies: the disambiguated
 * English set (`$` is only the US dollar). A currency that is not listed has no symbol
 * and is printed with its ISO 4217 code. Same list as `CurrencySymbols` in PHP.
 */
export const CURRENCY_SYMBOLS: Readonly<Record<string, string>> = {
  AUD: 'A$',
  BRL: 'R$',
  CAD: 'CA$',
  CNY: 'CN¥',
  EUR: '€',
  GBP: '£',
  HKD: 'HK$',
  ILS: '₪',
  INR: '₹',
  JPY: '¥',
  KRW: '₩',
  MXN: 'MX$',
  NZD: 'NZ$',
  PHP: '₱',
  TWD: 'NT$',
  USD: '$',
  VND: '₫',
  XAF: 'FCFA',
  XCD: 'EC$',
  XOF: 'CFA',
  XPF: 'CFPF',
}

const normalizeCurrencyCode = (currency: string | null | undefined): string => {
  const code = (currency ?? '').trim().toUpperCase()

  return /^[A-Z]{3}$/.test(code) ? code : ''
}

/** Whether the two separators can be stored together. */
export const priceSeparatorsDiffer = (decimalSeparator: string, thousandSeparator: string) =>
  decimalSeparator !== thousandSeparator

/**
 * Text printed next to an amount: the symbol, the ISO code when the currency has no
 * symbol, or an empty string when the input is not a three-letter code.
 */
export const currencyLabel = (currency: string | null | undefined): string => {
  const code = normalizeCurrencyCode(currency)

  return CURRENCY_SYMBOLS[code] ?? code
}

/**
 * Symbol or code split into what goes before and after the number. A code is always
 * separated by a space; a symbol only when the position says so.
 */
export const priceAffixes = (
  currency: string | null | undefined,
  symbolPosition: PriceSymbolPosition,
): { prefix: string; suffix: string } => {
  const code = normalizeCurrencyCode(currency)
  const label = CURRENCY_SYMBOLS[code] ?? code
  if (!label) return { prefix: '', suffix: '' }

  const spaced =
    symbolPosition === 'before_with_space' ||
    symbolPosition === 'after_with_space' ||
    !(code in CURRENCY_SYMBOLS)
  const space = spaced ? ' ' : ''

  return symbolPosition === 'before' || symbolPosition === 'before_with_space'
    ? { prefix: `${label}${space}`, suffix: '' }
    : { prefix: '', suffix: `${space}${label}` }
}

const clampDecimalPlaces = (places: number): number =>
  Number.isInteger(places) ? Math.min(Math.max(places, 0), 20) : DEFAULT_PRICE_FORMAT.decimalPlaces

/**
 * Round half away from zero on the decimal digits, not on the binary value:
 * 454.65 at one place is 454.7 here and in PHP, where the amount is integer cents.
 */
const scaleAmount = (absolute: number, places: number): number => {
  const shifted = Number(`${absolute}e${places}`)

  return Math.round(Number.isFinite(shifted) ? shifted : absolute * 10 ** places)
}

/**
 * Format an amount in major units (120.5, not cents).
 *
 * - the minus sign comes first and is dropped when the printed amount is zero;
 * - the symbol comes from the currency of the amount, in the configured position;
 * - a value that is not a number prints as zero.
 */
export const formatPrice = (
  amount: PriceAmount,
  currency: string | null | undefined,
  format: PriceFormat,
  options: PriceFormatOptions = {},
): string => {
  const places = clampDecimalPlaces(options.decimalPlaces ?? format.decimalPlaces)
  const numeric = Number(amount)
  const value = Number.isFinite(numeric) ? numeric : 0
  const scaled = scaleAmount(Math.abs(value), places)
  const unit = 10 ** places
  const integer = String(Math.floor(scaled / unit)).replace(
    /\B(?=(\d{3})+(?!\d))/g,
    format.thousandSeparator,
  )
  const decimals = places
    ? `${format.decimalSeparator}${String(scaled % unit).padStart(places, '0')}`
    : ''
  const sign = value < 0 && scaled > 0 ? '-' : ''
  const { prefix, suffix } = options.hideSymbol
    ? { prefix: '', suffix: '' }
    : priceAffixes(currency, format.symbolPosition)

  return `${sign}${prefix}${integer}${decimals}${suffix}`
}
