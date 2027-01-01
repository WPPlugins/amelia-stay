import * as z from 'zod'

/** Coupon stored on an existing booking, taken off after the length-of-stay discount (AMST-434). */
export const bookingCouponSchema = z.object({
  code: z.string().min(1),
  discount_type: z.enum(['percentage', 'fixed_amount']),
  discount_value: z.number().nonnegative(),
  amount_cents: z.number().int().positive(),
})

/** Discounts a new price no longer has; `code` is null for a coupon that cannot be read. */
export const bookingRemovedDiscountSchema = z.object({
  type: z.enum(['los_discount', 'coupon']),
  code: z.string().min(1).nullable(),
  amount_cents: z.number().int().positive(),
})
