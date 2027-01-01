import { z } from 'zod'
import type { ApiClient } from '../client'
import { fetchUntilShortPage } from '../pagination'
import { validateApiResponse } from '../validation'
import { apiEnvelopeSchema } from '../../schemas/api'
import {
  rateCalendarSchema,
  pricingPlanSchema,
  rateCalendarPreferencesSchema,
  pricingPreviewSchema,
} from '../../schemas/pricing'
import type {
  RateCalendar,
  RateCalendarParams,
  DerivedOverrideRequest,
  PricingPrecondition,
  PricingPreview,
  DatePricingRequest,
} from '../../types/pricing'

export const getRateCalendar = async (
  client: ApiClient,
  propertyId: number,
  params: RateCalendarParams,
): Promise<RateCalendar> => {
  const query: Record<string, string> = {
    view: 'calendar',
    start_date: params.start_date,
    end_date: params.end_date,
    include_occupancy: params.include_occupancy ? '1' : '0',
  }
  if (params.accommodation_type_ids?.length) {
    query.accommodation_type_ids = params.accommodation_type_ids.join(',')
  }
  if (params.rate_plan_ids?.length) query.rate_plan_ids = params.rate_plan_ids.join(',')
  return validateApiResponse(
    apiEnvelopeSchema(rateCalendarSchema),
    await client.get(`admin/properties/${propertyId}/rates`, query),
    'GET rate calendar',
  ).data
}

export const previewDerivedOverride = async (
  client: ApiClient,
  propertyId: number,
  input: DerivedOverrideRequest,
): Promise<PricingPreview> =>
  validateApiResponse(
    apiEnvelopeSchema(pricingPreviewSchema),
    await client.post(`admin/properties/${propertyId}/rates/override/preview`, input),
    'POST override preview',
  ).data

export const commitDerivedOverride = async (
  client: ApiClient,
  propertyId: number,
  input: DerivedOverrideRequest & PricingPrecondition,
): Promise<PricingPreview> =>
  validateApiResponse(
    apiEnvelopeSchema(pricingPreviewSchema),
    await client.post(`admin/properties/${propertyId}/rates/override/commit`, input),
    'POST override commit',
  ).data

export const previewDatePricing = async (
  client: ApiClient,
  propertyId: number,
  input: DatePricingRequest,
): Promise<PricingPreview> =>
  validateApiResponse(
    apiEnvelopeSchema(pricingPreviewSchema),
    await client.post(`admin/properties/${propertyId}/rates/date/preview`, input),
    'POST date pricing preview',
  ).data

export const commitDatePricing = async (
  client: ApiClient,
  propertyId: number,
  input: DatePricingRequest & PricingPrecondition,
): Promise<PricingPreview> =>
  validateApiResponse(
    apiEnvelopeSchema(pricingPreviewSchema),
    await client.post(`admin/properties/${propertyId}/rates/date/commit`, input),
    'POST date pricing commit',
  ).data

export type PricingPlan = z.infer<typeof pricingPlanSchema>
export type RateCalendarPreferences = z.infer<typeof rateCalendarPreferencesSchema>
export const DEFAULT_RATE_CALENDAR_PREFERENCES: RateCalendarPreferences = {
  occupancy_percentage: false,
  remaining_rooms: true,
  length_of_stay: true,
}

export const listPricingPlans = async (
  client: ApiClient,
  propertyId: number,
): Promise<PricingPlan[]> =>
  fetchUntilShortPage(
    async (page) =>
      validateApiResponse(
        apiEnvelopeSchema(pricingPlanSchema.array()),
        await client.get(`admin/properties/${propertyId}/rate-plans`, {
          page: String(page),
          per_page: '100',
        }),
        'GET pricing plans',
      ).data,
    100,
  )

const preferencesEnvelope = apiEnvelopeSchema(
  z.object({ preferences: rateCalendarPreferencesSchema }),
)
export const getRateCalendarPreferences = async (
  client: ApiClient,
): Promise<RateCalendarPreferences> =>
  validateApiResponse(
    preferencesEnvelope,
    await client.get('admin/rate-calendar/preferences'),
    'GET rate preferences',
  ).data.preferences

export const updateRateCalendarPreferences = async (
  client: ApiClient,
  preferences: RateCalendarPreferences,
): Promise<RateCalendarPreferences> =>
  validateApiResponse(
    preferencesEnvelope,
    await client.put('admin/rate-calendar/preferences', { preferences }),
    'PUT rate preferences',
  ).data.preferences
