import type { CalendarBookingPricePreview } from '@ameliastay/shared'

export const calendarBookingLosDiscountLabel = (
  discount: NonNullable<CalendarBookingPricePreview['los_discount']>,
  context: 'caption' | 'breakdown',
  translate: (key: string, params: Record<string, string | number>) => string,
  formatAmount: (amountCents: number) => string,
): string =>
  translate(`calendar.bookingPricing.los.${context}.${discount.type}`, {
    amount: formatAmount(discount.value),
    count: discount.min_nights,
    percent: discount.value,
  })
