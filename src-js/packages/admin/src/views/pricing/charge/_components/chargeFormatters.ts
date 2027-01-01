import type { ChargeRule, ChargeType } from '@ameliastay/shared'

type Translate = (key: string, params?: Record<string, unknown>) => string
type FormatPrice = (amount: number, currencyCode?: string) => string
type FormatDate = (date: string) => string

export const chargeTypeLabel = (chargeType: ChargeType, t: Translate): string => {
  const labels: Record<ChargeType, string> = {
    percentage_of_accommodation: t('pricing.tax.types.percentageOfAccommodation'),
    flat_per_person: t('pricing.tax.types.flatPerPerson'),
    flat_per_booking: t('pricing.tax.types.flatPerBooking'),
    flat_per_person_per_night: t('pricing.tax.types.flatPerPersonPerNight'),
    flat_per_accommodation_night: t('pricing.tax.types.flatPerAccommodationNight'),
    flat_per_accommodation: t('pricing.tax.types.flatPerAccommodation'),
  }

  return labels[chargeType]
}

export const formatChargeAmount = (
  chargeRule: ChargeRule,
  t: Translate,
  formatPrice: FormatPrice,
  currencyCode?: string,
): string => {
  if (chargeRule.charge_type === 'percentage_of_accommodation') {
    return t('pricing.tax.values.percentage', {
      value: Number(chargeRule.rate_percent ?? '0'),
    })
  }

  if (['flat_per_person', 'flat_per_person_per_night'].includes(chargeRule.charge_type)) {
    const adult = formatPrice((chargeRule.adult_amount_cents ?? 0) / 100, currencyCode)
    const child = formatPrice((chargeRule.child_amount_cents ?? 0) / 100, currencyCode)
    return t('pricing.tax.values.adultChildAmount', { adult, child })
  }

  return formatPrice((chargeRule.amount_cents ?? 0) / 100, currencyCode)
}

export const formatChargeTableAmount = (
  chargeRule: ChargeRule,
  t: Translate,
  formatPrice: FormatPrice,
  currencyCode?: string,
): string => {
  if (!['flat_per_person', 'flat_per_person_per_night'].includes(chargeRule.charge_type)) {
    return formatChargeAmount(chargeRule, t, formatPrice, currencyCode)
  }

  const adult = formatPrice((chargeRule.adult_amount_cents ?? 0) / 100, currencyCode)
  const child = formatPrice((chargeRule.child_amount_cents ?? 0) / 100, currencyCode)

  if (chargeRule.applies_to_adults && !chargeRule.applies_to_children) {
    return t('pricing.tax.values.adultAmountCompact', { amount: adult })
  }

  if (!chargeRule.applies_to_adults && chargeRule.applies_to_children) {
    return t('pricing.tax.values.childAmountCompact', { amount: child })
  }

  return t('pricing.tax.values.adultChildAmountCompact', { adult, child })
}

export const formatChargeBehavior = (chargeRule: ChargeRule, t: Translate): string => {
  const behavior = chargeRule.is_inclusive
    ? t('pricing.tax.values.inclusive')
    : t('pricing.tax.values.exclusive')

  if (chargeRule.charge_type === 'percentage_of_accommodation' && chargeRule.is_compound) {
    return `${behavior}, ${t('pricing.tax.values.compound')}`
  }

  return behavior
}

export const formatChargeAppliesTo = (chargeRule: ChargeRule, t: Translate): string => {
  if (['flat_per_person', 'flat_per_person_per_night'].includes(chargeRule.charge_type)) {
    if (chargeRule.applies_to_adults && !chargeRule.applies_to_children) {
      return t('pricing.tax.values.adultsOnly')
    }

    if (!chargeRule.applies_to_adults && chargeRule.applies_to_children) {
      return t('pricing.tax.values.childrenOnly')
    }

    return chargeRule.applies_to_adults && chargeRule.applies_to_children
      ? t('pricing.tax.values.allGuests')
      : t('pricing.tax.values.none')
  }

  if (chargeRule.charge_type === 'flat_per_booking') {
    return t('pricing.tax.values.booking')
  }

  if (chargeRule.charge_type === 'flat_per_accommodation_night') {
    return t('pricing.tax.values.accommodationNight')
  }

  if (chargeRule.charge_type === 'flat_per_accommodation') {
    return t('pricing.tax.values.accommodation')
  }

  return t('pricing.tax.values.accommodation')
}

export const formatChargeDateScope = (
  chargeRule: ChargeRule,
  t: Translate,
  formatDate: FormatDate,
): string => {
  if (!chargeRule.starts_at && !chargeRule.ends_at) {
    return t('pricing.tax.values.allDates')
  }

  const start = chargeRule.starts_at
    ? formatDate(chargeRule.starts_at)
    : t('pricing.tax.values.anyStart')
  const end = chargeRule.ends_at ? formatDate(chargeRule.ends_at) : t('pricing.tax.values.noEnd')

  return t('pricing.tax.values.dateWindow', {
    start,
    end,
  })
}

export const formatChargeLimits = (chargeRule: ChargeRule, t: Translate): string => {
  const limits = []

  if (typeof chargeRule.max_nights_charged === 'number') {
    limits.push(t('pricing.tax.values.maxNights', { count: chargeRule.max_nights_charged }))
  }

  if (typeof chargeRule.exemption_min_nights === 'number') {
    limits.push(t('pricing.tax.values.exemptAfter', { count: chargeRule.exemption_min_nights }))
  }

  return limits.length ? limits.join(', ') : t('pricing.tax.values.none')
}

export const formatChargeAccommodationTypes = (chargeRule: ChargeRule, t: Translate): string => {
  if (chargeRule.applies_to_all_accommodation_types) {
    return t('pricing.tax.values.allAccommodationTypes')
  }

  if (chargeRule.accommodation_types.length) {
    return chargeRule.accommodation_types
      .map((accommodationType) => accommodationType.name)
      .join(', ')
  }

  return chargeRule.accommodation_type_ids.length
    ? t('pricing.tax.values.accommodationTypeIds', {
        ids: chargeRule.accommodation_type_ids.join(', '),
      })
    : t('pricing.tax.values.none')
}

export const formatTaxAmount = formatChargeAmount
/**
 * List cell: only a percentage tax can be inclusive, so only it has a behavior the form can set.
 * Fees and flat taxes are always added on top and show the empty marker.
 */
export const formatTaxBehavior = (chargeRule: ChargeRule, t: Translate): string =>
  chargeRule.kind === 'tax' && chargeRule.charge_type === 'percentage_of_accommodation'
    ? formatChargeBehavior(chargeRule, t)
    : t('common.emptyValue')
export const formatTaxAppliesTo = formatChargeAppliesTo
