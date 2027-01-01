import {
  DEFAULT_PRICE_FORMAT,
  PRICE_DECIMAL_SEPARATORS,
  PRICE_SYMBOL_POSITIONS,
  PRICE_THOUSAND_SEPARATORS,
  formatPrice as formatPriceWith,
  priceAffixes,
  priceSeparatorsDiffer,
} from '@ameliastay/shared'
import type { PriceAmount, PriceSymbolPosition } from '@ameliastay/shared'
import type { PriceSettings } from '@admin/types'

type CurrencyInputOptions = {
  decimal: string
  precision: number
  prefix: string
  suffix: string
  thousands: string
}

const oneOf = <Value extends string>(allowed: readonly Value[], value: unknown): Value =>
  allowed.includes(value as Value) ? (value as Value) : allowed[0]

/**
 * The only way an admin screen prints money (AMST-234).
 *
 * Separators, decimal places and the symbol position come from Settings › General ›
 * Price format; the symbol comes from the currency of the amount. Settings are read on
 * every call, so changing them re-renders every price without a reload.
 */
const utilPrice = () => {
  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const getPriceSettings = (): PriceSettings => {
    const configured = windowSettings.value.priceSettings
    const decimalSeparator = oneOf(PRICE_DECIMAL_SEPARATORS, configured?.decimalSeparator)
    const thousandSeparator = oneOf(PRICE_THOUSAND_SEPARATORS, configured?.thousandSeparator)
    const decimalPlaces = configured?.decimalPlaces

    return {
      decimalSeparator,
      decimalPlaces:
        Number.isInteger(decimalPlaces) && decimalPlaces >= 0 && decimalPlaces <= 4
          ? decimalPlaces
          : DEFAULT_PRICE_FORMAT.decimalPlaces,
      thousandSeparator: priceSeparatorsDiffer(decimalSeparator, thousandSeparator)
        ? thousandSeparator
        : PRICE_THOUSAND_SEPARATORS.find((separator) => separator !== decimalSeparator)!,
      symbolPosition: oneOf<PriceSymbolPosition>(
        PRICE_SYMBOL_POSITIONS,
        configured?.symbolPosition,
      ),
    }
  }

  /** Bookings keep their own currency; anything else is in the current property currency. */
  const resolveCurrency = (currencyCode?: string | null): string =>
    currencyCode || windowSettings.value.currentProperty?.baseCurrency || ''

  const formatPrice = (
    amount: PriceAmount,
    currencyCode?: string | null,
    showCurrency = true,
    showDecimals = true,
    minimumDecimalPlaces = 0,
  ): string => {
    const priceSettings = getPriceSettings()

    return formatPriceWith(amount, resolveCurrency(currencyCode), priceSettings, {
      hideSymbol: !showCurrency,
      decimalPlaces: showDecimals ? Math.max(priceSettings.decimalPlaces, minimumDecimalPlaces) : 0,
    })
  }

  /**
   * Price for dense grids: a whole amount drops its decimals (`€120`), any other
   * amount keeps the configured ones (`€120.50`).
   */
  const formatCompactPrice = (amount: PriceAmount, currencyCode?: string | null): string =>
    formatPrice(amount, currencyCode, true, !Number.isInteger(Number(amount)))

  const getCurrencyInputOptions = (currencyCode?: string | null): CurrencyInputOptions => {
    const priceSettings = getPriceSettings()
    const { prefix, suffix } = priceAffixes(
      resolveCurrency(currencyCode),
      priceSettings.symbolPosition,
    )

    return {
      decimal: priceSettings.decimalSeparator,
      precision: priceSettings.decimalPlaces,
      prefix,
      suffix,
      thousands: priceSettings.thousandSeparator,
    }
  }

  return {
    formatCompactPrice,
    formatPrice,
    getCurrencyInputOptions,
    getPriceSettings,
  }
}

export default utilPrice
