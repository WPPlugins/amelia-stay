import type { CalendarBookingNightlyRate } from '@ameliastay/shared'
import { DateTime } from 'luxon'

export interface CalendarBookingNightlyRateGroup {
  endDate: string
  nights: number
  rateAmountCents: number
  ratePlanId: number | null
  startDate: string
}

export const groupCalendarBookingNightlyRates = (
  nightlyRates: CalendarBookingNightlyRate[],
): CalendarBookingNightlyRateGroup[] => {
  const groups: CalendarBookingNightlyRateGroup[] = []
  const sortedNightlyRates = [...nightlyRates].sort((left, right) =>
    left.date.localeCompare(right.date),
  )

  for (const nightlyRate of sortedNightlyRates) {
    const previous = groups.at(-1)
    const expectedDate = previous
      ? DateTime.fromISO(previous.endDate).plus({ days: 1 }).toISODate()
      : null

    if (
      previous &&
      previous.rateAmountCents === nightlyRate.rate_amount_cents &&
      previous.ratePlanId === (nightlyRate.rate_plan_id ?? null) &&
      expectedDate === nightlyRate.date
    ) {
      previous.endDate = nightlyRate.date
      previous.nights += 1
      continue
    }

    groups.push({
      endDate: nightlyRate.date,
      nights: 1,
      rateAmountCents: nightlyRate.rate_amount_cents,
      ratePlanId: nightlyRate.rate_plan_id ?? null,
      startDate: nightlyRate.date,
    })
  }

  return groups
}
