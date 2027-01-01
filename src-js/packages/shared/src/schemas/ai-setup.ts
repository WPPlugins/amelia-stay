import * as z from 'zod'

/**
 * Welcome AI setup — the plugin's `/admin/ai/*` proxy routes and `/admin/setup/manual`.
 *
 * Session, draft and review bodies are the Melograno AI platform's own (`ameliastay.setup.v1`,
 * `AmeliaStaySetupDraft`), forwarded by the plugin. The schemas below are deliberately
 * loose: unknown keys pass through, and only what the welcome page reads is required.
 */

// Status

export const aiSetupStatusSchema = z.looseObject({
  available: z.boolean().default(false),
  reason: z.string().nullable().default(null),
  eligible: z.boolean().default(false),
  registered: z.boolean().default(false),
  needsReauth: z.boolean().default(false),
  consentGiven: z.boolean().default(false),
  consentDeclined: z.boolean().default(false),
  termsVersion: z.string().default(''),
  hasProperty: z.boolean().default(false),
  applied: z.boolean().default(false),
})

export const aiSetupRegistrationSchema = z.looseObject({
  registered: z.boolean().default(true),
  installation_id: z.string().nullable().default(null),
})

export const aiSetupConsentDeclineSchema = z.looseObject({
  declined: z.boolean().default(true),
})

// Draft (AmeliaStaySetupDraft)

export const aiSetupPropertyTypeSchema = z.enum([
  'hotel',
  'bnb',
  'vacation_rental',
  'hostel',
  'resort',
])

export const aiSetupBedTypeSchema = z.enum([
  'single',
  'double',
  'queen',
  'king',
  'twin',
  'sofa_bed',
  'bunk',
  'futon',
  'crib',
])

export const aiSetupCancellationPresetSchema = z.enum(['free_until', 'moderate', 'non_refundable'])

/** What "free until" charges once the free period is over. */
export const aiSetupCancellationPenaltySchema = z.enum(['full_stay', 'first_night'])

export const aiSetupChargeKindSchema = z.enum(['tax', 'fee'])

export const aiSetupChargeTypeSchema = z.enum([
  'percentage_of_accommodation',
  'flat_per_person',
  'flat_per_person_per_night',
  'flat_per_booking',
  'flat_per_accommodation_night',
  'flat_per_accommodation',
])

export const aiSetupBedSchema = z.looseObject({
  type: aiSetupBedTypeSchema,
  count: z.number(),
})

export const aiSetupRoomTypeSchema = z.looseObject({
  id: z.string(),
  name: z.string(),
  base_occupancy: z.number(),
  max_occupancy: z.number(),
  max_adults: z.number(),
  max_children: z.number(),
  beds: z.array(aiSetupBedSchema).default([]),
  size_sqm: z.number().nullable().default(null),
  amenities: z.array(z.string()).default([]),
  custom_amenities: z.array(z.string()).default([]),
  units: z.looseObject({
    count: z.number(),
    prefix: z.string().default(''),
    start: z.number(),
  }),
  price_minor: z.number().nullable().default(null),
  seed: z.string().optional(),
})

export const aiSetupChargeSchema = z.looseObject({
  id: z.string(),
  name: z.string(),
  kind: aiSetupChargeKindSchema,
  charge_type: aiSetupChargeTypeSchema,
  rate_percent: z.number().nullable().default(null),
  amount_minor: z.number().nullable().default(null),
  inclusive: z.boolean().default(false),
  seed: z.string().optional(),
})

export const aiSetupDraftSchema = z.looseObject({
  property: z.looseObject({
    type: aiSetupPropertyTypeSchema.nullable().default(null),
    industry: z.string().nullable().default(null),
    name: z.string().nullable().default(null),
    country_code: z.string().nullable().default(null),
    city: z.string().nullable().default(null),
    address: z.string().nullable().default(null),
    timezone: z.string().default(''),
    check_in: z.string().default('15:00'),
    check_out: z.string().default('11:00'),
  }),
  currency: z.string().default(''),
  room_types: z.array(aiSetupRoomTypeSchema).default([]),
  rate_plan: z.looseObject({
    name: z.string().default(''),
    weekend_uplift_percent: z.number().nullable().default(null),
    min_nights: z.number().default(1),
    non_refundable: z.looseObject({
      enabled: z.boolean().default(false),
      discount_percent: z.number().default(10),
    }),
  }),
  cancellation: z.looseObject({
    preset: aiSetupCancellationPresetSchema.default('free_until'),
    days_before_checkin: z.number().default(0),
    penalty: aiSetupCancellationPenaltySchema.default('full_stay'),
  }),
  charges: z.array(aiSetupChargeSchema).default([]),
  extras: z
    .looseObject({
      sender_name: z.string().nullable().default(null),
      admin_notify_email: z.string().nullable().default(null),
    })
    .default({ sender_name: null, admin_notify_email: null }),
  status: z.record(z.string(), z.string()).default({}),
  skipped: z.array(z.string()).default([]),
})

// Session

/** A step in any other state is one the setup has not reached yet. */
export const aiSetupStepStatusSchema = z
  .enum(['waiting', 'active', 'editing', 'confirmed', 'skipped'])
  .catch('waiting')

export const aiSetupStepSchema = z.looseObject({
  id: z.string(),
  label: z.string(),
  status: aiSetupStepStatusSchema,
  summary: z.string().optional(),
  warnings: z.array(z.string()).default([]),
  ready: z.boolean().default(true),
  stated: z.boolean().optional(),
})

export const aiSetupActionSchema = z.discriminatedUnion('type', [
  z.object({
    type: z.literal('pick_business'),
    business_type: z.string(),
    text: z.string().optional(),
  }),
  z.object({ type: z.literal('accept_step'), step: z.string() }),
  z.object({ type: z.literal('edit_step'), step: z.string() }),
  z.object({ type: z.literal('skip_step'), step: z.string() }),
  z.object({
    type: z.literal('patch'),
    step: z.string(),
    patch: z.record(z.string(), z.unknown()),
  }),
  z.object({
    type: z.literal('add_item'),
    step: z.string(),
    item: z.record(z.string(), z.unknown()),
  }),
  z.object({ type: z.literal('remove_item'), step: z.string(), item_id: z.string() }),
])

export const aiSetupSuggestionSchema = z.looseObject({
  label: z.string(),
  // An action this page does not know is sent as text (its label), never dropped.
  action: aiSetupActionSchema.optional().catch(undefined),
})

export const aiSetupTranscriptLineSchema = z.looseObject({
  role: z.enum(['assistant', 'user', 'system']),
  text: z.string(),
  step: z.string().optional(),
  at: z.string().default(''),
})

// Review, confirm, apply

export const aiSetupWarningSchema = z.looseObject({
  step: z.string(),
  code: z.string(),
  message: z.string(),
  blocking: z.boolean(),
  path: z.string().optional(),
})

export const aiSetupReviewSchema = z.looseObject({
  session_id: z.string(),
  context_version: z.number(),
  ready: z.boolean(),
  snapshot_hash: z.string(),
  rows: z
    .array(
      z.looseObject({
        step: z.string(),
        label: z.string(),
        detail: z.string(),
        warnings: z.array(aiSetupWarningSchema).default([]),
      }),
    )
    .default([]),
  warnings: z.array(aiSetupWarningSchema).default([]),
})

export const aiSetupPlanOperationSchema = z.looseObject({
  op: z.string(),
  entity: z.string(),
  client_ref: z.string(),
})

export const aiSetupConfirmationSchema = z.looseObject({
  session_id: z.string(),
  status: z.string(),
  plan_id: z.string(),
  expires_at: z.string().default(''),
  operations_count: z.number().default(0),
  apply_plan: z
    .looseObject({ operations: z.array(aiSetupPlanOperationSchema).default([]) })
    .default({ operations: [] }),
  /** The reviewed draft the plan was confirmed from: "Confirm again" sends it back. */
  snapshot_hash: z.string().default(''),
  /** The plan can no longer be applied as it is (it expired, or no longer decodes). */
  expired: z.boolean().default(false),
  /** The session's version after this confirm, from a platform that raises it on confirm. */
  context_version: z.number().optional(),
})

export const aiSetupApplyOutcomeSchema = z.enum(['applied', 'partial', 'failed'])

/** What the plugin returns after applying a plan (AI or manual); never the plan token. */
export const aiSetupReceiptSchema = z.looseObject({
  plan_id: z.string().nullable().default(null),
  outcome: aiSetupApplyOutcomeSchema,
  created: z.record(z.string(), z.number()).default({}),
  updated: z.record(z.string(), z.number()).default({}),
  /** Settings of the plan this site does not use. */
  not_applied: z.array(z.string()).optional(),
  errors: z
    .array(
      z.looseObject({
        client_ref: z.string().default(''),
        code: z.string().default(''),
        message: z.string().default(''),
      }),
    )
    .default([]),
  applied_at: z.string().default(''),
  /**
   * A `failed` run whose plan can no longer run (expired, no longer verifies, the site's plan changed):
   * why, as the plugin decided it with its own clock. Trying again would run nothing.
   */
  plan_error: z
    .looseObject({
      code: z.string(),
      message: z.string().default(''),
    })
    .optional(),
})

export const aiSetupSessionSchema = z.looseObject({
  session_id: z.string(),
  status: z.string(),
  context_version: z.number(),
  current_step: z.string(),
  steps: z.array(aiSetupStepSchema),
  draft: aiSetupDraftSchema,
  transcript: z.array(aiSetupTranscriptLineSchema).default([]),
  suggestions: z.array(aiSetupSuggestionSchema).default([]),
  ready_for_review: z.boolean().default(false),
  resumed: z.boolean().default(false),
  /**
   * The plan a confirmed session is confirmed with (null otherwise). Only a platform that lets a
   * confirmed session be reviewed and changed sends the field: absent, it does not (no default,
   * so absent stays apart from null).
   */
  apply_plan_id: z.string().nullable().optional(),
  expires_at: z.string().optional(),
  /** A confirmed setup the plugin still holds, brought back on a reload. */
  confirmation: aiSetupConfirmationSchema.optional(),
  /** The apply receipt of that plan, when it ran (a `failed` one may run again). */
  receipt: aiSetupReceiptSchema.optional(),
})

/** "Change something": the plugin dropped the confirmed plan. */
export const aiSetupReopenSchema = z.looseObject({
  session_id: z.string(),
  reopened: z.boolean().default(true),
})

// Manual setup

/** The cancellation presets of the manual setup (`CancellationPolicyPresets` in the plugin). */
export const manualSetupPolicySchema = z.enum(['flexible', 'moderate', 'strict'])

export const manualSetupPayloadSchema = z.object({
  property: z.object({
    name: z.string(),
    type: aiSetupPropertyTypeSchema,
    address: z.string().optional(),
    city: z.string().optional(),
    country_code: z.string(),
    timezone: z.string(),
    currency: z.string(),
    /** `HH:MM`; the plugin's defaults (15:00 / 11:00) when left out. */
    check_in: z.string().optional(),
    check_out: z.string().optional(),
    /** Where booking notifications go; the site's admin email when left out. */
    notification_email: z.string().optional(),
  }),
  room_types: z.array(
    z.object({
      name: z.string(),
      max_occupancy: z.number(),
      /** Guests the base price is for; two (or the maximum when lower) when left out. */
      base_occupancy: z.number().optional(),
      units: z.number(),
      /** Base nightly price in major units; the plugin converts. */
      price: z.number(),
    }),
  ),
  /** `flexible` when left out. */
  policy: manualSetupPolicySchema.optional(),
  tax: z.object({ name: z.string(), rate_percent: z.number() }).optional(),
})
