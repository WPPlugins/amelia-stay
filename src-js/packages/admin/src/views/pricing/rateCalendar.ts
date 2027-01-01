import { DateTime } from 'luxon'
import type {
  RateCalendarCell,
  PricingWeekday,
  PricingPreview,
  DatePricingRequest,
  DerivedOverrideRequest,
} from '@ameliastay/shared'

export const RATE_WEEKDAYS: PricingWeekday[] = [
  'monday',
  'tuesday',
  'wednesday',
  'thursday',
  'friday',
  'saturday',
  'sunday',
]
// One date of one type (`date`) or one derived price (`override`).
export type RateEditCommand =
  | { kind: 'date'; input: DatePricingRequest }
  | { kind: 'override'; input: DerivedOverrideRequest }
export const rateCellKey = (typeId: number, date: string) => `${typeId}:${date}`
export const addRateDays = (date: string, days: number) =>
  DateTime.fromISO(date, { zone: 'UTC' }).plus({ days }).toISODate()!
export const rateDays = (from: string, through: string) => {
  const days: string[] = []
  for (let date = from; date <= through && days.length < 366; date = addRateDays(date, 1))
    days.push(date)
  return days
}
export const amountToCents = (value: string | number | null): number | null => {
  const normalized = String(value ?? '')
    .trim()
    .replace(',', '.')
  if (!/^\d+(\.\d{1,2})?$/.test(normalized)) return null
  const [whole, decimals = ''] = normalized.split('.')
  const amount = Number(whole) * 100 + Number(decimals.padEnd(2, '0'))
  return Number.isSafeInteger(amount) ? amount : null
}
export const pricingError = (error: unknown) => {
  const caught = error as {
    status?: number
    responseBody?: {
      errors?: { code?: string; message?: string }[]
      code?: string
      message?: string
    }
  }
  const first = caught?.responseBody?.errors?.[0] ?? caught?.responseBody
  return {
    code: first?.code,
    message: first?.message,
    unknown: !caught?.status || caught.status >= 500,
  }
}
export const rateRestrictionLabels = (cell: RateCalendarCell) => {
  const { cta, ctd, stop_sell } = cell.restrictions
  return [...(cta ? ['cta'] : []), ...(ctd ? ['ctd'] : []), ...(stop_sell ? ['stopSell'] : [])]
}

export type PricingChange = PricingPreview['changes'][number]
