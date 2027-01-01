import { z } from 'zod'

export const losDiscountSchema = z.object({
  type: z.enum(['percentage', 'fixed']),
  value: z.number().int().positive(),
  min_nights: z.number().int().min(2),
  amount_cents: z.number().int().nonnegative(),
})

export const losPricingFields = {
  accommodation_subtotal_before_discount_cents: z.number().int().nonnegative().optional(),
  los_discount: losDiscountSchema.nullable().optional(),
}
