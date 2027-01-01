import type { AiSetupDraft } from '@ameliastay/shared'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import {
  moneyOf,
  isMoneyText,
  isIntegerIn,
  majorToMinor,
  minorToMajor,
} from '@admin/utils/pages/welcome/utilWelcomeForm'

/** The platform's limits (`RatePlan` in the Amelia Stay draft schema). */
export const RATE_PLAN_NAME_MAX = 120
export const WEEKEND_UPLIFT_MIN = 1
export const WEEKEND_UPLIFT_MAX = 100
export const MIN_NIGHTS_MIN = 1
export const MIN_NIGHTS_MAX = 30
export const NON_REFUNDABLE_DISCOUNT_MIN = 1
export const NON_REFUNDABLE_DISCOUNT_MAX = 50

/** What the weekend field shows when the user turns the uplift on. */
export const DEFAULT_WEEKEND_UPLIFT = 20

export interface WelcomeAiPriceRow {
  room_type_id: string
  /** Shown beside the price; not sent. */
  name: string
  /** Major units as typed; '' while unknown. */
  price: string
}

export interface WelcomeAiPricesForm {
  prices: WelcomeAiPriceRow[]
  name: string
  weekend_uplift_enabled: boolean
  weekend_uplift_percent: number
  min_nights: number
  non_refundable: { enabled: boolean; discount_percent: number }
}

/** Prices are minor units in the draft (9000 = 90.00); the form shows major units. */
export const toPricesForm = (draft: AiSetupDraft): WelcomeAiPricesForm => ({
  prices: draft.room_types.map((type) => ({
    room_type_id: type.id,
    name: type.name,
    price: minorToMajor(type.price_minor),
  })),
  name: draft.rate_plan.name,
  weekend_uplift_enabled: draft.rate_plan.weekend_uplift_percent !== null,
  weekend_uplift_percent: draft.rate_plan.weekend_uplift_percent ?? DEFAULT_WEEKEND_UPLIFT,
  min_nights: draft.rate_plan.min_nights,
  non_refundable: {
    enabled: draft.rate_plan.non_refundable.enabled,
    discount_percent: draft.rate_plan.non_refundable.discount_percent,
  },
})

export const isWeekendUpliftValid = (form: WelcomeAiPricesForm): boolean =>
  !form.weekend_uplift_enabled ||
  isIntegerIn(form.weekend_uplift_percent, WEEKEND_UPLIFT_MIN, WEEKEND_UPLIFT_MAX)

export const isMinNightsValid = (form: WelcomeAiPricesForm): boolean =>
  isIntegerIn(form.min_nights, MIN_NIGHTS_MIN, MIN_NIGHTS_MAX)

export const isDiscountValid = (form: WelcomeAiPricesForm): boolean =>
  isIntegerIn(
    form.non_refundable.discount_percent,
    NON_REFUNDABLE_DISCOUNT_MIN,
    NON_REFUNDABLE_DISCOUNT_MAX,
  )

/**
 * The prices step's patch, or null while a value is out of the platform's range. An unknown
 * price goes as null (the step stays blocked), never as 0. A discount the user cannot see (the
 * non-refundable rate is off) keeps the platform's value when it is out of range.
 */
export const toPricesPatch = (form: WelcomeAiPricesForm): WelcomeAiPatch | null => {
  const name = form.name.trim()

  if (
    !name ||
    name.length > RATE_PLAN_NAME_MAX ||
    !form.prices.every((row) => isMoneyText(row.price)) ||
    !isWeekendUpliftValid(form) ||
    !isMinNightsValid(form) ||
    (form.non_refundable.enabled && !isDiscountValid(form))
  ) {
    return null
  }

  return {
    prices: form.prices.map((row) => ({
      room_type_id: row.room_type_id,
      price_minor: majorToMinor(row.price),
    })),
    name,
    weekend_uplift_percent: form.weekend_uplift_enabled ? form.weekend_uplift_percent : null,
    min_nights: form.min_nights,
    non_refundable: {
      enabled: form.non_refundable.enabled,
      ...(isDiscountValid(form) ? { discount_percent: form.non_refundable.discount_percent } : {}),
    },
  }
}

/** A price above zero for every room type: the plugin refuses 0 and an unknown price. */
export const isPriceSet = (row: WelcomeAiPriceRow): boolean => (moneyOf(row.price) ?? 0) > 0

export const arePricesComplete = (form: WelcomeAiPricesForm): boolean =>
  form.prices.every(isPriceSet)
