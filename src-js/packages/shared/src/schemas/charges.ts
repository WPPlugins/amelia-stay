import * as z from 'zod'

export const chargeKindSchema = z.enum(['tax', 'fee'])
export const chargeTypeSchema = z.enum([
  'percentage_of_accommodation',
  'flat_per_person',
  'flat_per_person_per_night',
  'flat_per_booking',
  'flat_per_accommodation_night',
  'flat_per_accommodation',
])
export const percentageBaseSchema = z.enum(['gross_accommodation', 'net_accommodation'])
export const chargeStatusFilterSchema = z.enum(['active', 'inactive'])
export const chargeBehaviorFilterSchema = z.enum(['inclusive', 'exclusive', 'compound'])
export const chargeListOrderBySchema = z.enum([
  'sort_order',
  'name',
  'public_title',
  'internal_name',
  'kind',
  'charge_type',
  'amount',
  'status',
  'starts_at',
])
export const chargeListOrderSchema = z.enum(['asc', 'desc'])

export const chargeRuleAccommodationTypeSchema = z.object({
  id: z.number().int().positive(),
  name: z.string(),
})

export const chargeRuleSchema = z.object({
  id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  kind: chargeKindSchema,
  internal_name: z.string(),
  public_title: z.string(),
  name: z.string(),
  code: z.string().nullable(),
  charge_type: chargeTypeSchema,
  percentage_base: percentageBaseSchema.default('gross_accommodation'),
  rate_percent: z.string().nullable(),
  amount_cents: z.number().int().nonnegative().nullable(),
  adult_amount_cents: z.number().int().nonnegative().nullable(),
  child_amount_cents: z.number().int().nonnegative().nullable(),
  applies_to_adults: z.boolean(),
  applies_to_children: z.boolean(),
  applies_to_all_accommodation_types: z.boolean(),
  accommodation_type_ids: z.array(z.number().int().positive()),
  accommodation_types: z.array(chargeRuleAccommodationTypeSchema),
  starts_at: z.string().nullable(),
  ends_at: z.string().nullable(),
  is_inclusive: z.boolean(),
  is_compound: z.boolean(),
  sort_order: z.number().int().nonnegative(),
  exemption_min_nights: z.number().int().positive().nullable(),
  max_nights_charged: z.number().int().positive().nullable(),
  is_active: z.boolean(),
})

export const chargeRuleMutationPayloadSchema = z.object({
  kind: chargeKindSchema,
  internal_name: z.string().trim().min(1).max(150),
  public_title: z.string().trim().min(1).max(150),
  code: z.string().trim().max(80).nullable(),
  charge_type: chargeTypeSchema,
  percentage_base: percentageBaseSchema.default('gross_accommodation'),
  rate_percent: z.string().nullable().optional(),
  amount_cents: z.number().int().nonnegative().nullable().optional(),
  adult_amount_cents: z.number().int().nonnegative().nullable().optional(),
  child_amount_cents: z.number().int().nonnegative().nullable().optional(),
  applies_to_adults: z.boolean(),
  applies_to_children: z.boolean(),
  applies_to_all_accommodation_types: z.boolean(),
  accommodation_type_ids: z.array(z.number().int().positive()),
  starts_at: z.string().nullable(),
  ends_at: z.string().nullable(),
  is_inclusive: z.boolean(),
  is_compound: z.boolean(),
  sort_order: z.number().int().nonnegative().optional(),
  exemption_min_nights: z.number().int().positive().nullable(),
  max_nights_charged: z.number().int().positive().nullable(),
  is_active: z.boolean(),
})

export const chargeListParamsSchema = z.object({
  search: z.string().optional(),
  status: chargeStatusFilterSchema.optional(),
  kind: chargeKindSchema.optional(),
  charge_type: chargeTypeSchema.optional(),
  behavior: chargeBehaviorFilterSchema.optional(),
  order_by: chargeListOrderBySchema.optional(),
  order: chargeListOrderSchema.optional(),
})

export const chargeReorderPayloadSchema = z.object({
  ordered_ids: z.array(z.number().int().positive()),
})

export const chargePreviewPayloadSchema = z.object({
  accommodation_subtotal: z.string().trim().min(1),
  nights: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive().nullable().optional(),
  adult_count: z.number().int().positive(),
  child_count: z.number().int().nonnegative(),
  check_in: z.string().nullable().optional(),
  check_out: z.string().nullable().optional(),
})

export const chargeBreakdownLineSchema = z.object({
  rule_id: z.number().int().nonnegative(),
  rule_name: z.string(),
  kind: chargeKindSchema,
  charge_type: chargeTypeSchema,
  is_inclusive: z.boolean(),
  base_amount: z.string(),
  charge_amount: z.string(),
  tax_amount: z.string().nullable().optional(),
  rate_percent: z.string().nullable().optional(),
  unit_amount_cents: z.number().int().nonnegative().nullable().optional(),
  adult_unit_amount_cents: z.number().int().nonnegative().nullable().optional(),
  child_unit_amount_cents: z.number().int().nonnegative().nullable().optional(),
  applies_to_adults: z.boolean().optional(),
  applies_to_children: z.boolean().optional(),
  charged_nights: z.number().int().nonnegative().optional(),
  percentage_base: percentageBaseSchema.optional(),
  is_compound: z.boolean().optional(),
})

export const chargePreviewResultSchema = z.object({
  accommodation_subtotal: z.string(),
  exclusive_taxes_total: z.string(),
  inclusive_taxes_total: z.string(),
  fees_total: z.string(),
  grand_total: z.string(),
  lines: z.array(chargeBreakdownLineSchema),
})

export const taxTypeSchema = chargeTypeSchema
export const taxStatusFilterSchema = chargeStatusFilterSchema
export const taxBehaviorFilterSchema = chargeBehaviorFilterSchema
export const taxListOrderBySchema = chargeListOrderBySchema
export const taxListOrderSchema = chargeListOrderSchema
export const taxListParamsSchema = chargeListParamsSchema
export const taxReorderPayloadSchema = chargeReorderPayloadSchema
export const taxPreviewPayloadSchema = chargePreviewPayloadSchema
export const taxBreakdownLineSchema = chargeBreakdownLineSchema
export const taxPreviewResultSchema = chargePreviewResultSchema
