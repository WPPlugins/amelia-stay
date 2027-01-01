import { bookingExtraLineSchema } from './booking-extras'
import { bookingCouponSchema, bookingRemovedDiscountSchema } from './booking-coupon'
import { losPricingFields } from './los-discount'
import * as z from 'zod'
import { chargeTypeSchema, percentageBaseSchema } from './charges'

export const calendarActionWarningSchema = z.object({
  code: z.string(),
  message: z.string(),
})

export const calendarBookingChargeLineSchema = z.object({
  rule_id: z.number().int().positive(),
  rule_name: z.string(),
  kind: z.enum(['tax', 'fee']),
  charge_type: chargeTypeSchema,
  is_inclusive: z.boolean(),
  base_amount_cents: z.number().int().nonnegative(),
  charge_amount_cents: z.number().int().nonnegative(),
  tax_amount_cents: z.number().int().nonnegative(),
  rate_percent: z.string().nullable().default(null),
  unit_amount_cents: z.number().int().nonnegative().nullable().default(null),
  adult_unit_amount_cents: z.number().int().nonnegative().nullable().default(null),
  child_unit_amount_cents: z.number().int().nonnegative().nullable().default(null),
  applies_to_adults: z.boolean().default(false),
  applies_to_children: z.boolean().default(false),
  charged_nights: z.number().int().nonnegative().default(0),
  percentage_base: percentageBaseSchema.default('gross_accommodation'),
  is_compound: z.boolean().default(false),
})

export const calendarBookingNightlyRateSchema = z.object({
  date: z.iso.date(),
  rate_amount_cents: z.number().int().nonnegative(),
  rate_plan_id: z.number().int().positive().nullable().optional(),
})

export const calendarBookingPricePreviewRequestSchema = z.object({
  property_id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable().optional(),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
  adults: z.number().int().positive(),
  children: z.number().int().nonnegative(),
  rate_plan_id: z.number().int().positive().nullable().optional(),
  nightly_rate_override_cents: z.number().int().positive().nullable().optional(),
})

export const calendarBookingPricePreviewSchema = z.object({
  extras: z.array(bookingExtraLineSchema).optional(),
  ...losPricingFields,
  deposit_amount_cents: z.number().int().nonnegative().optional(),
  currency: z.string().length(3),
  accommodation_subtotal_cents: z.number().int().nonnegative(),
  tax_amount_cents: z.number().int().nonnegative(),
  exclusive_tax_amount_cents: z.number().int().nonnegative(),
  inclusive_tax_amount_cents: z.number().int().nonnegative(),
  fee_amount_cents: z.number().int().nonnegative(),
  total_amount_cents: z.number().int().nonnegative(),
  nightly_breakdown: z.array(calendarBookingNightlyRateSchema),
  charge_lines: z.array(calendarBookingChargeLineSchema),
  warnings: z.array(calendarActionWarningSchema),
})

export const bookingPreviewViolationSchema = z.object({
  code: z.string(),
  stay_date: z.iso.date().nullable(),
  detail: z.record(z.string(), z.unknown()),
})

export const calendarServicePeriodConflictSchema = z.object({
  severity: z.literal('critical'),
  code: z.literal('ameliastay_out_of_order_booking_conflict'),
  id: z.coerce.number().int().positive(),
  booking_number: z.string(),
  accommodation_id: z.coerce.number().int().positive(),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
  status: z.enum(['tentative', 'confirmed', 'checked_in']),
  guest_name: z.string().default(''),
})

export const calendarServiceStatusSchema = z.enum(['out_of_order', 'out_of_service'])

export const calendarServicePeriodReasonSchema = z.enum([
  'owner_block',
  'maintenance',
  'damage',
  'renovation',
  'other',
])

type CalendarServiceStatus = z.infer<typeof calendarServiceStatusSchema>
type CalendarServicePeriodReason = z.infer<typeof calendarServicePeriodReasonSchema>

export const isCalendarServicePeriodReasonAllowed = (
  status: CalendarServiceStatus,
  reason: CalendarServicePeriodReason,
) => status !== 'out_of_service' || reason !== 'owner_block'

export const calendarRatePlanOptionSchema = z.object({
  id: z.number().int().positive(),
  name: z.string(),
  is_public: z.boolean(),
  status: z.enum(['active', 'inactive']),
})

export const calendarBookingEmailSchema = z.string().trim().email()

export const calendarBookingCreatePayloadSchema = z
  .object({
    property_id: z.number().int().positive(),
    accommodation_type_id: z.number().int().positive(),
    accommodation_id: z.number().int().positive().nullable(),
    check_in: z.iso.date(),
    check_out: z.iso.date(),
    adults: z.number().int().positive(),
    children: z.number().int().nonnegative(),
    rate_plan_id: z.number().int().positive().nullable(),
    nightly_rate_override_cents: z.number().int().positive().nullable().optional(),
    source: z.enum(['manual', 'phone']),
    payment_method: z.enum(['unpaid', 'bank_transfer']).optional(),
    special_requests: z.string().trim().nullable().optional(),
    admin_notes: z.string().trim().nullable().optional(),
    status: z.enum(['confirmed', 'tentative']),
    hold_expires_at: z.string().nullable().optional(),
    guest_id: z.number().int().positive().nullable().optional(),
    guest_match_id: z.number().int().nonnegative().optional(),
    guest: z
      .object({
        first_name: z.string().trim().min(1),
        last_name: z.string().trim().min(1),
        email: calendarBookingEmailSchema.optional(),
        phone: z.string().trim().optional(),
      })
      .refine((guest) => Boolean(guest.email || guest.phone), {
        message: 'Either email or phone is required.',
      }),
  })
  .refine(
    (payload) => payload.rate_plan_id !== null || payload.nightly_rate_override_cents != null,
    {
      message: 'A rate plan or nightly override is required.',
      path: ['rate_plan_id'],
    },
  )

export const calendarBookingCreateResponseSchema = z.object({
  booking_id: z.number().int().positive(),
  booking_number: z.string(),
  status: z.enum(['confirmed', 'tentative']),
  accommodation_id: z.number().int().positive().nullable(),
  hold_expires_at: z.string().nullable(),
  warnings: z.array(calendarActionWarningSchema),
})

export const calendarServicePeriodCreatePayloadSchema = z
  .object({
    property_id: z.number().int().positive(),
    accommodation_id: z.number().int().positive(),
    service_status: calendarServiceStatusSchema,
    reason: calendarServicePeriodReasonSchema,
    notes: z.string().trim().nullable(),
    start_date: z.iso.date(),
    end_date: z.iso.date(),
  })
  .superRefine((payload, context) => {
    if (!isCalendarServicePeriodReasonAllowed(payload.service_status, payload.reason)) {
      context.addIssue({
        code: 'custom',
        message: 'Owner block requires out-of-order status.',
        path: ['reason'],
      })
    }
  })

export const calendarServicePeriodUpdatePayloadSchema = z
  .object({
    property_id: z.number().int().positive(),
    service_status: calendarServiceStatusSchema,
    reason: calendarServicePeriodReasonSchema,
    notes: z.string().trim().nullable(),
    start_date: z.iso.date(),
    end_date: z.iso.date().nullable(),
  })
  .superRefine((payload, context) => {
    if (!isCalendarServicePeriodReasonAllowed(payload.service_status, payload.reason)) {
      context.addIssue({
        code: 'custom',
        message: 'Owner block requires out-of-order status.',
        path: ['reason'],
      })
    }
  })

export const calendarServicePeriodSchema = z.object({
  id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive(),
  service_status: calendarServiceStatusSchema,
  inventory_impact: z.enum(['blocked', 'advisory']),
  reason: calendarServicePeriodReasonSchema,
  notes: z.string().nullable(),
  start_date: z.iso.date(),
  end_date: z.iso.date().nullable(),
  created_by: z.number().int().nonnegative(),
  created_at: z.string(),
  updated_at: z.string(),
})

export const calendarServicePeriodCreateResponseSchema = z.object({
  period: calendarServicePeriodSchema,
  conflicts: z.array(calendarServicePeriodConflictSchema),
  warnings: z.array(calendarActionWarningSchema),
})

export const calendarServicePeriodUpdateResponseSchema = calendarServicePeriodCreateResponseSchema

export const calendarServicePeriodDeleteResponseSchema = z.object({
  deleted: z.literal(true),
})

export const calendarServicePeriodDrawerDetailSchema = z.object({
  period: calendarServicePeriodSchema.extend({
    created_by_name: z.string(),
  }),
  conflicts: z.array(calendarServicePeriodConflictSchema),
})

export const calendarChangeTargetSchema = z.object({
  accommodation_id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive().optional(),
  start_date: z.iso.date(),
  end_date: z.iso.date().nullable(),
})

export const calendarChangeIssueSchema = z.object({
  code: z.string(),
  severity: z.enum(['warning', 'critical']),
  message: z.string(),
  affected_booking_ids: z.array(z.number().int().positive()).optional(),
})

export const calendarChangePriceSchema = z.object({
  currency: z.string().length(3),
  old_total_cents: z.number().int().nonnegative(),
  new_total_cents: z.number().int().nonnegative(),
  difference_cents: z.number().int(),
  nightly_rates_changed: z.boolean().optional(),
  /** Coupon the booking keeps on the moved stay (AMST-432). */
  coupon: bookingCouponSchema.nullable().optional(),
  removed_discounts: z.array(bookingRemovedDiscountSchema).optional(),
})

export const calendarChangePreviewRequestSchema = z.object({
  property_id: z.number().int().positive(),
  target: calendarChangeTargetSchema,
})

export const calendarBookingChangePreviewRequestSchema = calendarChangePreviewRequestSchema.extend({
  target: calendarChangeTargetSchema.extend({
    accommodation_type_id: z.number().int().positive(),
  }),
})

export const calendarChangePreviewSchema = z.object({
  outcome: z.enum(['valid', 'confirmation_required', 'invalid']),
  version_token: z.string().min(1).nullable(),
  target: calendarChangeTargetSchema,
  issues: z.array(calendarChangeIssueSchema),
  price_change: calendarChangePriceSchema.nullable(),
})

export const calendarChangeCommitRequestSchema = calendarChangePreviewRequestSchema.extend({
  version_token: z.string().min(1),
})

export const calendarBookingChangeCommitRequestSchema =
  calendarBookingChangePreviewRequestSchema.extend({
    version_token: z.string().min(1),
  })

const calendarBookingChangeCommitEventSchema = z.object({
  id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
})

const calendarServicePeriodChangeCommitEventSchema = z.object({
  id: z.number().int().positive(),
  accommodation_id: z.number().int().positive(),
  start_date: z.iso.date(),
  end_date: z.iso.date().nullable(),
})

export const calendarChangeCommitResponseSchema = z.object({
  event: z.union([
    calendarBookingChangeCommitEventSchema,
    calendarServicePeriodChangeCommitEventSchema,
  ]),
  warnings: z.array(calendarChangeIssueSchema),
  conflicts: z.array(calendarChangeIssueSchema),
})
