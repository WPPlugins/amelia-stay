import { fromNumberField } from '@admin/utils/pages/welcome/utilWelcomeForm'
import {
  MIN_NIGHTS_MAX,
  MIN_NIGHTS_MIN,
  NON_REFUNDABLE_DISCOUNT_MAX,
  NON_REFUNDABLE_DISCOUNT_MIN,
  WEEKEND_UPLIFT_MAX,
  WEEKEND_UPLIFT_MIN,
} from './welcomeAiCardPrices'
import { FREE_UNTIL_DAYS_MAX, FREE_UNTIL_DAYS_MIN } from './welcomeAiCardPolicies'
import {
  BED_COUNT_MAX,
  GUESTS_MAX,
  SIZE_MAX,
  UNIT_START_MAX,
  UNITS_MAX,
} from './welcomeAiCardRoomTypes'

export interface WelcomeAiStepperLimits {
  min: number
  max: number
}

/**
 * Every number stepper of the AI setup with the range its validation takes, so − and ArrowDown
 * stop where the value is still valid. Guests in the price, adults and the guest maximum start at
 * one (`isOccupancyValid`); the other guest counts at zero.
 */
export const WELCOME_AI_STEPPERS = {
  maxGuests: { min: 1, max: GUESTS_MAX },
  baseGuests: { min: 1, max: GUESTS_MAX },
  maxAdults: { min: 1, max: GUESTS_MAX },
  maxChildren: { min: 0, max: GUESTS_MAX },
  bedCount: { min: 1, max: BED_COUNT_MAX },
  sizeSqm: { min: 1, max: SIZE_MAX },
  units: { min: 1, max: UNITS_MAX },
  unitStart: { min: 0, max: UNIT_START_MAX },
  weekendUplift: { min: WEEKEND_UPLIFT_MIN, max: WEEKEND_UPLIFT_MAX },
  minNights: { min: MIN_NIGHTS_MIN, max: MIN_NIGHTS_MAX },
  discount: { min: NON_REFUNDABLE_DISCOUNT_MIN, max: NON_REFUNDABLE_DISCOUNT_MAX },
  freeUntilDays: { min: FREE_UNTIL_DAYS_MIN, max: FREE_UNTIL_DAYS_MAX },
} as const satisfies Record<string, WelcomeAiStepperLimits>

/**
 * The value of a stepper that may be left empty (size, first unit number). The library's stepper
 * turns a cleared field into its `min`, so these get no `min` (empty stays "not given" / "auto"),
 * and a value under the limit is brought up to it here instead. Empty stays NaN.
 */
export const optionalStepperValue = (
  value: number | null | undefined,
  limits: WelcomeAiStepperLimits,
): number => {
  const number = fromNumberField(value)

  return Number.isNaN(number) ? number : Math.min(limits.max, Math.max(limits.min, number))
}
