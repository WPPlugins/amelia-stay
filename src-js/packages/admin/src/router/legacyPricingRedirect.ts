import { WP_AMELIA_STAY_FINANCE_PAGE, WP_AMELIA_STAY_PRICING_PAGE } from '../constants/pages'

const moved = ['taxes']

/** Links to pages that moved from Finance to Pricing keep their destination. */
export const getLegacyPricingUrl = (currentUrl: string, fullPath: string): string | null => {
  const url = new URL(currentUrl)

  if (
    url.searchParams.get('page') !== WP_AMELIA_STAY_FINANCE_PAGE ||
    !moved.includes(fullPath.split(/[/?#]/)[1] ?? '')
  ) {
    return null
  }

  url.searchParams.set('page', WP_AMELIA_STAY_PRICING_PAGE)
  url.hash = fullPath

  return url.toString()
}
