import { z } from 'zod'

export const effectiveRestrictionsSchema = z.object({
  min_los: z.number().int().nullable(),
  max_los: z.number().int().nullable(),
  cta: z.boolean(),
  ctd: z.boolean(),
  stop_sell: z.boolean(),
  direct_rules: z.array(
    z.object({
      rate_plan_id: z.number().int().nullable(),
      scope: z.enum(['type', 'plan']),
      min_los: z.number().int().nullable(),
      max_los: z.number().int().nullable(),
      cta: z.boolean(),
      ctd: z.boolean(),
      stop_sell: z.boolean(),
    }),
  ),
  sources: z.union([
    z.record(
      z.string(),
      z.array(
        z.object({
          rate_plan_id: z.number().int().nullable(),
          scope: z.enum(['type', 'plan', 'ancestor']),
          value: z.union([z.number().int(), z.boolean()]),
        }),
      ),
    ),
    z.tuple([]),
  ]),
})

export const rateCalendarCellSchema = z.object({
  accommodation_type_id: z.number().int(),
  rate_plan_id: z.number().int(),
  date: z.string(),
  editable: z.boolean(),
  amount_cents: z.number().int().nullable(),
  amount_adjusted_cents: z.number().int().nullable(),
  is_override: z.boolean(),
  source: z.enum(['missing', 'base', 'derived', 'override']),
  parent_rate_plan_id: z.number().int().nullable(),
  derivation_type: z.string().nullable(),
  derivation_factor: z.number().nullable(),
  derivation_delta_cents: z.number().int().nullable(),
  cost_floor_cents: z.number().int().nullable(),
  current_dow_multiplier: z.number(),
  restrictions: effectiveRestrictionsSchema,
})

const occupancySchema = z.object({
  date: z.string(),
  occupied_rooms: z.number().int(),
  sellable_rooms: z.number().int(),
  occupancy_percent: z.number().nullable(),
})

const inventorySchema = occupancySchema.extend({
  rooms_left: z.number().int(),
  physical_rooms_left: z.number().int(),
})

export const rateCalendarSchema = z.object({
  property_id: z.number().int(),
  currency: z.string(),
  timezone: z.string(),
  today: z.string(),
  revision: z.string(),
  cells: z.array(rateCalendarCellSchema),
  inventory: z.union([z.record(z.string(), z.array(inventorySchema)), z.tuple([])]),
  inventory_observed_at: z.string(),
  occupancy: z.array(occupancySchema).nullable(),
})

// One recorded before/after change. The editor preview shows the same rows that history records.
export const pricingChangeSchema = z.object({
  kind: z.enum(['plans', 'rates', 'restrictions']),
  rate_plan_id: z.number().int().nullable(),
  accommodation_type_id: z.number().int().nullable(),
  stay_date: z.string().nullable(),
  currency: z.string(),
  before: z.record(z.string(), z.unknown()).nullable(),
  after: z.record(z.string(), z.unknown()).nullable(),
})

export const pricingChangesSchema = z.array(pricingChangeSchema)

export const pricingPreviewSchema = z.object({
  revision: z.string(),
  currency: z.string(),
  timezone: z.string(),
  changes: pricingChangesSchema,
  effective_restrictions: pricingChangesSchema.default([]),
  selected_cells: z.number().int(),
  selected_dates: z.array(z.string()),
  changed_cells: z.number().int(),
  calculation: z.object({
    parent_rate_plan_id: z.number().int().nullable(),
    dow_adjustment: z.union([z.record(z.string(), z.number()), z.tuple([])]).nullable(),
    derivation: z
      .object({
        type: z.enum(['percentage', 'fixed']),
        percentage_factor: z.number().nullable(),
        fixed_delta_cents: z.number().int().nullable(),
        cost_floor_cents: z.number().int().nullable(),
        cascade_stop_sell: z.boolean(),
      })
      .nullable(),
  }),
  protected_overrides: z.array(
    z.object({
      rate_plan_id: z.coerce.number().int(),
      accommodation_type_id: z.coerce.number().int(),
      date: z.string(),
    }),
  ),
  operation_id: z.string().optional(),
})

export const pricingPlanSchema = z.object({
  id: z.number().int(),
  name: z.string(),
  status: z.enum(['active', 'inactive']),
  is_public: z.boolean(),
  parent_rate_plan_id: z.number().int().nullable(),
})

export const rateCalendarPreferencesSchema = z.object({
  occupancy_percentage: z.boolean(),
  remaining_rooms: z.boolean(),
  length_of_stay: z.boolean(),
})
