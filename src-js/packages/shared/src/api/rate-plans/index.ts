import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { fetchUntilShortPage } from '../pagination'
import { validateApiResponse } from '../validation'
import { pricingPlanSchema } from '../../schemas/pricing'

/** Meal plan keys, in the order the admin lists them. */
export const MEAL_PLANS = [
  'room_only',
  'breakfast',
  'half_board',
  'full_board',
  'all_inclusive',
] as const
export type MealPlan = (typeof MEAL_PLANS)[number]
/** A stored key outside the list reads as not set. */
export const isMealPlan = (value: unknown): value is MealPlan =>
  MEAL_PLANS.includes(value as MealPlan)

export const ratePlanSchema = pricingPlanSchema.extend({
  property_id: z.number().int(),
  slug: z.string(),
  description: z.string().nullable(),
  // Any string, so an unknown key never fails the list; optional for a core without meal plans.
  meal_plan: z.string().nullable().optional(),
  cancellation_policy_id: z.number().int().nullable(),
  min_advance_hours: z.number().int(),
  dow_adjustment: z.union([z.record(z.string(), z.number()), z.tuple([])]).nullable(),
  sort_order: z.number().int(),
  derivation: z
    .object({
      type: z.enum(['percentage', 'fixed']),
      percentage_factor: z.number().nullable(),
      fixed_delta_cents: z.number().int().nullable(),
      cost_floor_cents: z.number().int().nullable(),
      cascade_stop_sell: z.boolean(),
    })
    .nullable(),
})
export type RatePlan = z.infer<typeof ratePlanSchema>
export interface RatePlanPayload {
  name: string
  slug?: string
  description: string | null
  /** Without the key the stored meal plan is kept; `null` clears it. */
  meal_plan?: MealPlan | null
  status: 'active' | 'inactive'
  is_public: boolean
  parent_rate_plan_id: number | null
  derivation_type: 'percentage' | 'fixed' | null
  derivation_value: number | null
  cost_floor: number | null
  /** Without the key a replace keeps the stored value. */
  cascade_stop_sell?: boolean | null
  min_advance_hours: number
  cancellation_policy_id: number | null
  dow_adjustment: Record<string, number> | null
  sort_order?: number
}
const coverageSchema = z.object({
  from: z.string(),
  through: z.string(),
  prices: z.array(
    z.object({
      accommodation_type_id: z.number().int(),
      amount_cents: z.number().int().nullable(),
    }),
  ),
})
export type RatePlanCoverage = z.infer<typeof coverageSchema>
const setupSchema = z.object({
  version: z.number().int(),
  status: z.enum(['none', 'pending', 'complete']),
  coverage: coverageSchema.nullable(),
})
export type RatePlanSetup = z.infer<typeof setupSchema>
const summarySchema = setupSchema
  .pick({ version: true, status: true })
  .extend({ rate_plan_id: z.number().int() })
export type RatePlanSetupSummary = z.infer<typeof summarySchema>
const setupPreviewSchema = z.object({
  revision: z.string(),
  version: z.number().int(),
  currency: z.string(),
  protected_overrides: z.number().int(),
})
export type RatePlanSetupPreview = z.infer<typeof setupPreviewSchema>
const draftPreviewSchema = z.object({
  currency: z.string(),
  from: z.string(),
  through: z.string(),
  cells: z.array(
    z.object({
      accommodation_type_id: z.number().int(),
      date: z.string(),
      parent_amount_cents: z.number().int(),
      amount_cents: z.number().int(),
      floor_applied: z.boolean(),
    }),
  ),
})
export type RatePlanDraftPreview = z.infer<typeof draftPreviewSchema>
const endpoint = (propertyId: number) => `admin/properties/${propertyId}/rate-plans`
const read = <T>(schema: z.ZodType<T>, response: unknown): T =>
  validateApiResponse(apiEnvelopeSchema(schema), response, 'Rate plans').data

export const listRatePlans = async (client: ApiClient, propertyId: number): Promise<RatePlan[]> =>
  fetchUntilShortPage(
    async (page) =>
      read(
        ratePlanSchema.array(),
        await client.get(endpoint(propertyId), { page: String(page), per_page: '100' }),
      ),
    100,
  )
export const getRatePlan = async (client: ApiClient, propertyId: number, id: number) =>
  read(ratePlanSchema, await client.get(`${endpoint(propertyId)}/${id}`))
export const updateRatePlan = async (
  client: ApiClient,
  propertyId: number,
  id: number,
  plan: RatePlanPayload,
) => read(ratePlanSchema, await client.put(`${endpoint(propertyId)}/${id}`, plan))
export const deleteRatePlan = async (client: ApiClient, propertyId: number, id: number) => {
  await client.delete(`${endpoint(propertyId)}/${id}`)
}
export const listRatePlanSetups = async (client: ApiClient, propertyId: number) =>
  read(summarySchema.array(), await client.get(`${endpoint(propertyId)}/setup`))
export const getRatePlanSetup = async (client: ApiClient, propertyId: number, id: number) =>
  read(setupSchema, await client.get(`${endpoint(propertyId)}/${id}/setup`))
export const createRatePlanSetup = async (
  client: ApiClient,
  propertyId: number,
  plan: RatePlanPayload,
  coverage: RatePlanCoverage | null,
  operation_id: string,
) =>
  read(
    z.object({ plan: ratePlanSchema, setup: setupSchema }),
    await client.post(`${endpoint(propertyId)}/setup`, { plan, coverage, operation_id }),
  )
export const updateRatePlanSetup = async (
  client: ApiClient,
  propertyId: number,
  id: number,
  coverage: RatePlanCoverage,
  version: number,
  operation_id: string,
) =>
  read(
    setupSchema,
    await client.put(`${endpoint(propertyId)}/${id}/setup`, { coverage, version, operation_id }),
  )
export const previewRatePlanSetup = async (client: ApiClient, propertyId: number, id: number) =>
  read(setupPreviewSchema, await client.post(`${endpoint(propertyId)}/${id}/setup/preview`))
export const commitRatePlanSetup = async (
  client: ApiClient,
  propertyId: number,
  id: number,
  input: { version: number; revision: string; operation_id: string },
) => read(setupSchema, await client.post(`${endpoint(propertyId)}/${id}/setup/commit`, input))
export const previewRatePlanDraft = async (
  client: ApiClient,
  propertyId: number,
  plan: RatePlanPayload,
  from: string,
  through: string,
  id?: number,
) =>
  read(
    draftPreviewSchema,
    await client.post(`${endpoint(propertyId)}/preview`, { plan, from, through, id }),
  )
