import { z } from 'zod'
export const extraChargeTypeSchema = z.enum([
  'per_stay',
  'per_night',
  'per_person',
  'per_person_per_night',
  'per_item',
])
export const bookingExtraLineSchema = z.object({
  id: z.int().positive(),
  extra_id: z.int().positive().nullable(),
  name: z.string(),
  charge_type: extraChargeTypeSchema,
  tax_rate: z.string().nullable(),
  tax_inclusive: z.boolean(),
  charge_children: z.boolean(),
  max_quantity: z.int().min(1).max(99).optional(),
  quantity: z.int().positive(),
  persons: z.int().nonnegative(),
  nights: z.int().nonnegative(),
  unit_price_cents: z.int().nonnegative(),
  unit_tax_cents: z.int().nonnegative(),
  amount_cents: z.int().nonnegative(),
  tax_amount_cents: z.int().nonnegative(),
  sort_order: z.int(),
})
export type BookingExtraLine = z.infer<typeof bookingExtraLineSchema>
