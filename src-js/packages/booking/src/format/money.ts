// Import the module itself, not the package index: keeps zod and libphonenumber out of the bundle.
import { DEFAULT_PRICE_FORMAT, formatPrice } from '@shared/price-format'
import type { PriceFormat } from '@shared/price-format'

/** Format integer cents with the plugin's price settings (same rule as `PriceFormatter` in PHP). */
export const formatCents = (
  cents: number,
  currency: string,
  format: PriceFormat | null | undefined,
): string => formatPrice(cents / 100, currency, format ?? DEFAULT_PRICE_FORMAT)
