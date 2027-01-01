import type { AiSetupCharge, AiSetupChargeKind, AiSetupChargeType } from '@ameliastay/shared'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import {
  amountOf,
  isAmountText,
  isMoneyText,
  majorToMinor,
  minorToMajor,
} from '@admin/utils/pages/welcome/utilWelcomeForm'

/** The platform's limits (`Charge` in the Amelia Stay draft schema). */
export const CHARGES_MAX = 10
export const CHARGE_NAME_MAX = 120
export const RATE_PERCENT_MAX = 100

export const CHARGE_KINDS: readonly AiSetupChargeKind[] = ['tax', 'fee']

export const CHARGE_TYPES: readonly AiSetupChargeType[] = [
  'percentage_of_accommodation',
  'flat_per_person',
  'flat_per_person_per_night',
  'flat_per_booking',
  'flat_per_accommodation_night',
  'flat_per_accommodation',
]

export interface WelcomeAiChargeRow {
  id: string
  name: string
  kind: AiSetupChargeKind
  charge_type: AiSetupChargeType
  /** The rate in percent, or the flat amount in major units, as typed; '' while unknown. */
  value: string
  /** Already in the price (VAT in Europe); only a percentage can be. */
  inclusive: boolean
}

export const isPercentageCharge = (row: Pick<WelcomeAiChargeRow, 'charge_type'>): boolean =>
  row.charge_type === 'percentage_of_accommodation'

export const toChargeRows = (charges: readonly AiSetupCharge[]): WelcomeAiChargeRow[] =>
  charges.map((charge) => ({
    id: charge.id,
    name: charge.name,
    kind: charge.kind,
    charge_type: charge.charge_type,
    value: isPercentageCharge(charge)
      ? charge.rate_percent === null
        ? ''
        : String(charge.rate_percent)
      : minorToMajor(charge.amount_minor),
    inclusive: charge.inclusive,
  }))

/** A new rule as the card adds it: an exclusive percentage tax. */
export const newChargeRow = (id: string): WelcomeAiChargeRow => ({
  id,
  name: '',
  kind: 'tax',
  charge_type: 'percentage_of_accommodation',
  value: '',
  inclusive: false,
})

export const isChargeValueValid = (row: WelcomeAiChargeRow): boolean =>
  isPercentageCharge(row)
    ? isAmountText(row.value) && (amountOf(row.value) ?? 0) <= RATE_PERCENT_MAX
    : isMoneyText(row.value)

export const isChargeRowSendable = (row: WelcomeAiChargeRow): boolean =>
  row.name.trim() !== '' &&
  row.name.trim().length <= CHARGE_NAME_MAX &&
  CHARGE_KINDS.includes(row.kind) &&
  CHARGE_TYPES.includes(row.charge_type) &&
  isChargeValueValid(row)

/**
 * The taxes step's patch: the whole list. A percentage goes as `rate_percent` (0–100), a flat
 * amount as minor units; the other one is null.
 */
export const toTaxesPatch = (rows: readonly WelcomeAiChargeRow[]): WelcomeAiPatch | null => {
  if (rows.length > CHARGES_MAX || !rows.every(isChargeRowSendable)) {
    return null
  }

  return {
    charges: rows.map((row) => {
      const percentage = isPercentageCharge(row)

      return {
        id: row.id,
        name: row.name.trim(),
        kind: row.kind,
        charge_type: row.charge_type,
        rate_percent: percentage ? amountOf(row.value) : null,
        amount_minor: percentage ? null : majorToMinor(row.value),
        inclusive: percentage ? row.inclusive : false,
      }
    }),
  }
}

/** Every rule has a rate or an amount above zero. */
export const areTaxesComplete = (rows: readonly WelcomeAiChargeRow[]): boolean =>
  rows.every((row) => (amountOf(row.value) ?? 0) > 0)
