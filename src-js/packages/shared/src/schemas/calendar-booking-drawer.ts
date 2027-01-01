import { bookingExtraLineSchema } from './booking-extras'
import { guestIdDocumentSchema } from './guests'
import { losPricingFields } from './los-discount'
import { bookingCouponSchema, bookingRemovedDiscountSchema } from './booking-coupon'
import * as z from 'zod'
import { bookingSettlementSchema } from './booking-settlement'
import { calendarBookingChargeLineSchema } from './calendar-actions'

export const calendarBookingDrawerStatusSchema = z.enum([
  'pending',
  'tentative',
  'confirmed',
  'checked_in',
  'checked_out',
  'cancelled',
  'no_show',
])

export const calendarBookingActionUnavailableReasonSchema = z.enum([
  'invalid_status',
  'hold_expired',
  'before_arrival',
  'no_show_before_arrival',
  'stay_ended',
  'unassigned_room',
  'invalid_room',
  'room_out_of_order',
])

export const calendarBookingActionWarningSchema = z.enum([
  'room_dirty',
  'room_out_of_service',
  'outstanding_balance',
  'early_checkout',
])

export const calendarBookingActionCapabilitySchema = z.object({
  available: z.boolean(),
  requires_confirmation: z.boolean(),
  unavailable_reason: calendarBookingActionUnavailableReasonSchema.nullable(),
  warnings: z.array(calendarBookingActionWarningSchema),
  available_from: z.iso.date().nullable(),
  balance_due_cents: z.number().int().nonnegative(),
})

export const calendarBookingAvailableActionsSchema = z.object({
  confirm: calendarBookingActionCapabilitySchema,
  check_in: calendarBookingActionCapabilitySchema,
  check_out: calendarBookingActionCapabilitySchema,
  cancel: calendarBookingActionCapabilitySchema,
  no_show: calendarBookingActionCapabilitySchema,
})

export const calendarBookingDrawerItemSchema = z.object({
  stay_date: z.iso.date(),
  rate_amount_cents: z.number().int().nonnegative(),
  rate_plan_id: z.number().int().positive().nullable(),
})

export const calendarBookingPaymentStateSchema = z.enum([
  'unpaid',
  'no_payment',
  'payment_pending',
  'deposit_due',
  'deposit_held',
  'partially_paid',
  'paid_in_full',
  'refund_due',
  'refunded',
])

export const calendarBookingPaymentSummarySchema = z.object({
  state: calendarBookingPaymentStateSchema,
  paid_amount_cents: z.number().int().nonnegative(),
  refunded_amount_cents: z.number().int().nonnegative(),
  net_collected_cents: z.number().int().nonnegative(),
  deposit_required_cents: z.number().int().nonnegative(),
  deposit_due_cents: z.number().int().nonnegative(),
  balance_due_cents: z.number().int().nonnegative(),
  refund_due_cents: z.number().int().nonnegative(),
  /** Balance adjustments that reduced what the booking owes; not money (AMST-159). */
  adjustments_cents: z.number().int().nonnegative().default(0),
  balance_due_date: z.iso.date().nullable(),
  collection_percentage: z.number().min(0).max(100),
})

export const calendarBookingEditableFieldSchema = z.enum([
  'check_in',
  'check_out',
  'accommodation_type_id',
  'accommodation_id',
  'adults',
  'children',
  'rate_plan_id',
  'nightly_rate_override_cents',
  'hold_expires_at',
  'special_requests',
  'admin_notes',
])

export const calendarBookingEditPolicySchema = z.object({
  available: z.boolean(),
  editable_fields: z.array(calendarBookingEditableFieldSchema),
  unavailable_reason: z.enum(['invalid_status']).nullable(),
})

export const calendarBookingDrawerGuestSchema = z.object({
  id: z.number().int().positive(),
  name: z.string(),
  email: z.string(),
  phone: z.string().nullable(),
  total_stays: z.number().int().nonnegative(),
  is_repeat: z.boolean(),
})

export const calendarBookingConflictResolutionSchema = z.enum([
  'change_to_out_of_service',
  'edit_booking',
  'none',
])

const calendarBookingConflictBaseSchema = z.object({
  accommodation_id: z.number().int().positive(),
  overlap_start: z.iso.date(),
  overlap_end: z.iso.date(),
  resolution: calendarBookingConflictResolutionSchema,
  resolution_reason: z
    .enum(['current_booking_checked_in', 'overlapping_booking_checked_in'])
    .nullable(),
})

export const calendarBookingServicePeriodConflictSchema = calendarBookingConflictBaseSchema.extend({
  kind: z.literal('service_period'),
  service_period: z.object({
    id: z.number().int().positive(),
    service_status: z.literal('out_of_order'),
    reason: z.enum(['owner_block', 'maintenance', 'damage', 'renovation', 'other']),
    notes: z.string().nullable(),
    start_date: z.iso.date(),
    end_date: z.iso.date().nullable(),
  }),
})

export const calendarBookingBookingConflictSchema = calendarBookingConflictBaseSchema.extend({
  kind: z.literal('booking'),
  booking: z.object({
    id: z.number().int().positive(),
    booking_number: z.string(),
    guest_name: z.string(),
    status: z.enum(['tentative', 'confirmed', 'checked_in']),
    check_in: z.iso.date(),
    check_out: z.iso.date(),
  }),
})

export const calendarBookingConflictSchema = z.discriminatedUnion('kind', [
  calendarBookingServicePeriodConflictSchema,
  calendarBookingBookingConflictSchema,
])

export const calendarBookingFeeSchema = z.object({
  id: z.number().int().positive().nullable(),
  kind: z.enum(['cancellation_fee', 'no_show_fee']),
  amount_cents: z.number().int().positive(),
  currency: z.string().length(3),
  matched_rule: z.record(z.string(), z.unknown()).nullable(),
  reason: z.string().nullable().default(null),
  recorded_by: z.number().int().positive().nullable(),
  created_at: z.string().nullable(),
})

/** A write-off of what the guest owes, with the reason staff gave (AMST-159). */
export const calendarBookingAdjustmentSchema = z.object({
  id: z.number().int().positive().nullable(),
  kind: z.literal('balance_adjustment'),
  amount_cents: z.number().int().positive(),
  currency: z.string().length(3),
  matched_rule: z.record(z.string(), z.unknown()).nullable(),
  reason: z.string().nullable(),
  recorded_by: z.number().int().positive().nullable(),
  created_at: z.string().nullable(),
})

export const calendarBookingDrawerDetailSchema = z.object({
  guest_id_document: z
    .object({
      collect: z.boolean(),
      document: guestIdDocumentSchema
        .pick({ type: true, number_masked: true, issuing_country_code: true })
        .nullable(),
    })
    .optional(),
  id: z.number().int().positive(),
  booking_number: z.string(),
  property_id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  guest_id: z.number().int().positive(),
  rate_plan_id: z.number().int().positive().nullable(),
  rate_plan_name: z.string().nullable(),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
  adults: z.number().int().nonnegative(),
  children: z.number().int().nonnegative(),
  status: calendarBookingDrawerStatusSchema,
  hold_expires_at: z.string().nullable(),
  cancellation_reason: z.string().nullable(),
  source: z.enum(['online', 'manual', 'phone', 'ical']),
  ...losPricingFields,
  /** Coupon the booking was priced with; `null` or absent without one (AMST-434). */
  coupon: bookingCouponSchema.nullable().optional(),
  total_amount_cents: z.number().int().nonnegative(),
  tax_amount_cents: z.number().int().nonnegative(),
  fee_amount_cents: z.number().int().nonnegative(),
  deposit_amount_cents: z.number().int().nonnegative(),
  currency: z.string().length(3),
  special_requests: z.string().nullable(),
  admin_notes: z.string().nullable(),
  confirmed_at: z.string().nullable(),
  cancelled_at: z.string().nullable(),
  created_at: z.string(),
  extras_amount_cents: z.int().nonnegative().default(0),
  extras: z.array(bookingExtraLineSchema).default([]),
  updated_at: z.string(),
  items: z.array(calendarBookingDrawerItemSchema).default([]),
  charge_lines: z.array(calendarBookingChargeLineSchema).default([]),
  payment_summary: calendarBookingPaymentSummarySchema,
  /** Name of the booking policy frozen on the booking; empty or absent without a snapshot (AMST-396). */
  policy_name: z.string().optional(),
  /** Meal plan key of the booking's rate plan, frozen at booking time; null or absent without one (AMST-299). */
  meal_plan: z.string().nullable().optional(),
  fee: calendarBookingFeeSchema.nullable().default(null),
  /** Balance adjustments on this booking, newest first (AMST-159). */
  adjustments: z.array(calendarBookingAdjustmentSchema).default([]),
  can_record_payment: z.boolean().default(false),
  /** Money is owed back to the guest and a cash, terminal or bank transfer payment still holds it (AMST-184). */
  can_record_refund: z.boolean().default(false),
  /** Manual payment methods that still hold money the guest can get back. */
  manual_refund_methods: z
    .array(z.enum(['cash', 'external_terminal', 'bank_transfer']))
    .default([]),
  /** The price is final and a balance is due, so staff with the finance capability may write it off (AMST-159). */
  can_adjust_balance: z.boolean().default(false),
  /** The stay is over, so a refund may settle the balance it reopens in one step. */
  stay_finished: z.boolean().default(false),
  conflicts: z.array(calendarBookingConflictSchema),
  available_actions: calendarBookingAvailableActionsSchema,
  edit_policy: calendarBookingEditPolicySchema,
  guest: calendarBookingDrawerGuestSchema.nullable(),
  property_name: z.string().nullable(),
  show_property_name: z.boolean(),
})

export const calendarBookingEditTargetSchema = z.object({
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
  adults: z.number().int().positive(),
  children: z.number().int().nonnegative(),
  rate_plan_id: z.number().int().positive().nullable(),
  nightly_rate_override_cents: z.number().int().positive().nullable(),
  hold_expires_at: z.string().nullable(),
  special_requests: z.string().nullable(),
  admin_notes: z.string().nullable(),
})

export const calendarBookingEditRequestSchema = z.object({
  property_id: z.number().int().positive(),
  target: calendarBookingEditTargetSchema,
})

export const calendarBookingEditCommitRequestSchema = calendarBookingEditRequestSchema.extend({
  version_token: z.string().min(1),
})

export const calendarBookingEditIssueSchema = z.object({
  code: z.string(),
  severity: z.enum(['warning', 'critical']),
  message: z.string(),
})

export const calendarBookingEditPriceChangeSchema = z.object({
  currency: z.string().length(3),
  deposit_amount_cents: z.number().int().nonnegative().optional(),
  old_extras_amount_cents: z.int().nonnegative().default(0),
  extras_amount_cents: z.int().nonnegative().default(0),
  extras: z.array(bookingExtraLineSchema).default([]),
  old_total_cents: z.number().int().nonnegative(),
  new_total_cents: z.number().int().nonnegative(),
  difference_cents: z.number().int(),
  ...losPricingFields,
  /** Coupon the booking keeps, recomputed on the new subtotal (AMST-432). */
  coupon: bookingCouponSchema.nullable().optional(),
  removed_discounts: z.array(bookingRemovedDiscountSchema).optional(),
  accommodation_subtotal_cents: z.number().int().nonnegative(),
  tax_amount_cents: z.number().int().nonnegative(),
  exclusive_tax_amount_cents: z.number().int().nonnegative(),
  inclusive_tax_amount_cents: z.number().int().nonnegative(),
  fee_amount_cents: z.number().int().nonnegative(),
  nightly_breakdown: z.array(
    z.object({
      stay_date: z.iso.date(),
      amount_cents: z.number().int().nonnegative(),
    }),
  ),
  charge_lines: z.array(calendarBookingChargeLineSchema),
})

export const calendarBookingEditPaymentImpactSchema = z.object({
  paid_amount_cents: z.number().int().nonnegative(),
  refunded_amount_cents: z.number().int().nonnegative(),
  net_collected_cents: z.number().int().nonnegative(),
  new_balance_due_cents: z.number().int().nonnegative(),
  overpayment_cents: z.number().int().nonnegative(),
})

export const calendarBookingEditPreviewSchema = z.object({
  outcome: z.enum(['valid', 'confirmation_required', 'invalid']),
  version_token: z.string().nullable(),
  target: calendarBookingEditTargetSchema.nullable(),
  changed_fields: z.array(calendarBookingEditableFieldSchema),
  issues: z.array(calendarBookingEditIssueSchema),
  price_change: calendarBookingEditPriceChangeSchema.nullable(),
  payment_impact: calendarBookingEditPaymentImpactSchema.nullable(),
})

export const calendarBookingEditCommitResponseSchema = z.object({
  booking: calendarBookingDrawerDetailSchema,
  warnings: z.array(
    z.object({
      code: z.string(),
      message: z.string(),
    }),
  ),
})

export const calendarBookingAuditItemSchema = z.object({
  id: z.number().int().positive(),
  booking_id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  event: z.string(),
  actor_type: z.enum(['guest', 'admin', 'system']),
  actor_id: z.number().int().positive().nullable(),
  actor_name: z.string().min(1).nullable(),
  payload: z.record(z.string(), z.unknown()).nullable(),
  created_at: z.string(),
})

export const calendarBookingAuditLogSchema = z.object({
  items: z.array(calendarBookingAuditItemSchema),
})

export const calendarBookingLifecycleSummarySchema = z.object({
  id: z.number().int().positive(),
  booking_number: z.string(),
  property_id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  status: calendarBookingDrawerStatusSchema,
  hold_expires_at: z.string().nullable(),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
  total_amount_cents: z.number().int().nonnegative(),
  tax_amount_cents: z.number().int().nonnegative(),
  fee_amount_cents: z.number().int().nonnegative(),
  currency: z.string().length(3),
  cancelled_at: z.string().nullable(),
})

export const calendarBookingLifecycleResponseSchema = z.object({
  booking: calendarBookingLifecycleSummarySchema,
  /** Cancel and no-show only: the committed settlement, so the UI can say what still has to be refunded by hand. */
  settlement: bookingSettlementSchema.nullable().catch(null),
})
