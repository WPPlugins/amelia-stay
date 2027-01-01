import * as z from 'zod'

export const bookingSettlementActionSchema = z.enum(['cancel', 'no_show'])

export const bookingSettlementRuleSchema = z.object({
  /** Rule threshold, not the actual days before check-in. */
  days_before_checkin: z.number().int().nonnegative(),
  penalty_type: z.enum(['none', 'percentage', 'nights', 'full']),
  penalty_value: z.string(),
})

export const bookingSettlementRefundSplitSchema = z.object({
  automatic_cents: z.number().int().nonnegative(),
  manual_cents: z.number().int().nonnegative(),
  automatic_methods: z.array(z.string()),
  manual_methods: z.array(z.string()),
})

/** Settlement shared by the preview and the cancel / no-show commit (integer cents). */
export const bookingSettlementSchema = z.object({
  matched_rule: bookingSettlementRuleSchema.nullable(),
  penalty_cents: z.number().int().nonnegative(),
  refund_cents: z.number().int().nonnegative(),
  amount_due_cents: z.number().int().nonnegative(),
  retained_cents: z.number().int().nonnegative(),
  paid_amount_cents: z.number().int().nonnegative(),
  booking_total_cents: z.number().int().nonnegative().nullable(),
  currency: z.string().length(3),
  waived: z.boolean(),
  /** Backend English summary; never shown in the UI. */
  explanation: z.string(),
  reason: z.enum(['policy', 'waived', 'pending_without_snapshot']),
  /** Actual property-local days before check-in (0 for a no-show), null when no rule matched. */
  days_before_checkin: z.number().int().nonnegative().nullable(),
  refund_split: bookingSettlementRefundSplitSchema.nullable(),
})

export const bookingSettlementPreviewRequestSchema = z.object({
  action: bookingSettlementActionSchema,
  waive_fee: z.boolean(),
})

/** Amounts last previewed; the commit is rejected with 409 when they no longer match. */
export const bookingSettlementExpectationSchema = z.object({
  penalty_cents: z.number().int().nonnegative(),
  refund_cents: z.number().int().nonnegative(),
  amount_due_cents: z.number().int().nonnegative(),
})

export const bookingSettlementConflictDataSchema = z.object({
  settlement: bookingSettlementSchema,
})
