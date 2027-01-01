import type { CalendarBookingCoupon, CalendarBookingPricePreview } from '@ameliastay/shared'
import { calendarBookingLosDiscountLabel } from './calendarBookingLosDiscount'

type LosDiscount = CalendarBookingPricePreview['los_discount']
type Translate = (key: string, params?: Record<string, string | number>) => string

/**
 * Accommodation charges before the length-of-stay discount and the coupon (AMST-434).
 * Without either discount the subtotal is the gross amount, so nothing changes for those bookings.
 */
export const calendarBookingGrossRoomChargesCents = (
  subtotalCents: number,
  losDiscount: LosDiscount | undefined,
  coupon: CalendarBookingCoupon | null | undefined,
  beforeDiscountCents?: number,
): number => {
  if (!losDiscount && !coupon) return subtotalCents

  return (
    beforeDiscountCents ??
    subtotalCents + (losDiscount?.amount_cents ?? 0) + (coupon?.amount_cents ?? 0)
  )
}

/** Caption of the drawer's accommodation subtotal row: names the long-stay discount and the coupon. */
export const calendarBookingRoomSubtotalCaption = (
  losDiscount: LosDiscount | undefined,
  coupon: CalendarBookingCoupon | null | undefined,
  translate: Translate,
  formatAmount: (amountCents: number) => string,
): string => {
  const subtotal = translate('calendar.bookingDrawer.payment.roomSubtotal')
  const discount = losDiscount
    ? calendarBookingLosDiscountLabel(losDiscount, 'caption', translate, formatAmount)
    : ''

  if (discount && coupon) {
    return translate('calendar.bookingDrawer.payment.roomSubtotalCoupon.withLos', {
      code: coupon.code,
      discount,
      subtotal,
    })
  }
  if (coupon) {
    return translate('calendar.bookingDrawer.payment.roomSubtotalCoupon.only', {
      code: coupon.code,
      subtotal,
    })
  }

  return discount
    ? translate('calendar.bookingDrawer.payment.roomSubtotalWithLos', { discount, subtotal })
    : subtotal
}

/**
 * What lowers the accommodation amount, for the "(…)" of a price composition line: the long-stay
 * discount, the coupon, or both; empty without either (AMST-432).
 */
export const calendarBookingDiscountCaption = (
  losDiscount: LosDiscount | undefined,
  coupon: CalendarBookingCoupon | null | undefined,
  translate: Translate,
  formatAmount: (amountCents: number) => string,
): string => {
  const discount = losDiscount
    ? calendarBookingLosDiscountLabel(losDiscount, 'caption', translate, formatAmount)
    : ''
  if (!coupon) return discount

  return discount
    ? translate('calendar.bookingPricing.coupon.captionWithLos', { code: coupon.code, discount })
    : translate('calendar.bookingPricing.coupon.caption', { code: coupon.code })
}
