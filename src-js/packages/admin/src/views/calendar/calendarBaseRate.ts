import type { CalendarBaseRatePlan, CalendarDailyStatistic } from '@ameliastay/shared'

type PriceFormatter = (
  amount: number,
  currency?: string,
  showCurrency?: boolean,
  showDecimals?: boolean,
) => string

export type CalendarBaseRateMessage = {
  key: string
  params?: { plan: string }
}

export const formatCalendarBaseRate = (
  statistic: CalendarDailyStatistic | undefined,
  formatPrice: PriceFormatter,
  emptyValue: string,
): string => {
  const rate = statistic?.base_nightly_rate

  return rate ? formatPrice(rate.amount_cents / 100, rate.currency, true, true) : emptyValue
}

export const getCalendarBaseRateMessage = (
  baseRatePlan: CalendarBaseRatePlan,
  statistic: CalendarDailyStatistic | undefined,
): CalendarBaseRateMessage => {
  if (baseRatePlan.status === 'no_root') {
    return { key: 'calendar.timeline.noBaseRatePlan' }
  }

  if (baseRatePlan.status === 'multiple_roots') {
    return { key: 'calendar.timeline.multipleBaseRatePlans' }
  }

  const params = { plan: baseRatePlan.rate_plan_name }

  return statistic?.base_nightly_rate
    ? { key: 'calendar.timeline.baseRate', params }
    : { key: 'calendar.timeline.baseRateMissingForDate', params }
}
