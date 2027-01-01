/**
 * Booking policies (AMST-189): the REST collection is `booking-policies`.
 * `cancellationRuleSchema`, `cancellationPreview*` and `previewCancellationRefund`
 * intentionally keep the cancellation wording because they describe a policy's
 * cancellation terms and refund maths, not the resource itself.
 */
import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { validateApiResponse } from '../validation'

export const cancellationRuleSchema = z.object({
  days_before_checkin: z.number().int().nonnegative(),
  penalty_type: z.enum(['none', 'percentage', 'nights', 'full']),
  penalty_value: z.string(),
})
export const bookingPolicyPayloadSchema = z.object({
  name: z.string(),
  deposit_type: z.enum(['none', 'percentage', 'first_night', 'full_prepayment']),
  deposit_value: z.string(),
  balance_due_days_before: z.number().int().nonnegative().nullable(),
  rules: cancellationRuleSchema.array(),
})
export const bookingPolicySchema = bookingPolicyPayloadSchema.extend({
  id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  is_default: z.boolean(),
})
export type CancellationRule = z.infer<typeof cancellationRuleSchema>
export type BookingPolicyPayload = z.infer<typeof bookingPolicyPayloadSchema>
export type BookingPolicy = z.infer<typeof bookingPolicySchema>

export const bookingPolicyInUseSchema = z.object({
  policy_id: z.number().int().positive(),
  rate_plan_ids: z.array(z.number().int().positive()),
  rate_plans: z.array(
    z.object({
      id: z.number().int().positive(),
      name: z.string(),
      status: z.enum(['active', 'inactive']),
      parent_rate_plan_id: z.number().int().positive().nullable(),
      parent_rate_plan_name: z.string().nullable(),
    }),
  ),
})
export type BookingPolicyInUse = z.infer<typeof bookingPolicyInUseSchema>
const previewInputs = z.object({
  booking_total_cents: z.number().int().nonnegative(),
  first_night_cents: z.number().int().nonnegative(),
  paid_amount_cents: z.number().int().nonnegative(),
  days_before_checkin: z.number().int().nonnegative(),
})
export const cancellationPreviewRequestSchema = z.discriminatedUnion('mode', [
  previewInputs.extend({ mode: z.literal('id'), policy_id: z.number().int().positive() }),
  previewInputs.extend({
    mode: z.literal('inline'),
    policy: bookingPolicyPayloadSchema.partial({ name: true }),
  }),
])
export type CancellationPreviewRequest = z.infer<typeof cancellationPreviewRequestSchema>
export const cancellationPreviewSchema = z.object({
  matched_rule: cancellationRuleSchema.nullable(),
  penalty_cents: z.number().int().nonnegative(),
  refund_cents: z.number().int().nonnegative(),
  amount_due_cents: z.number().int().nonnegative(),
  retained_cents: z.number().int().nonnegative(),
  paid_amount_cents: z.number().int().nonnegative(),
  booking_total_cents: z.number().int().nonnegative().nullable(),
  currency: z.string(),
  waived: z.boolean(),
  explanation: z.string(),
})
export type CancellationPreview = z.infer<typeof cancellationPreviewSchema>
export const bookingPoliciesEndpoint = (propertyId: number) =>
  `admin/properties/${propertyId}/booking-policies`
const endpoint = bookingPoliciesEndpoint
const read = <T>(schema: z.ZodType<T>, response: unknown): T =>
  validateApiResponse(apiEnvelopeSchema(schema), response, 'Booking policies').data
export const listBookingPolicies = async (client: ApiClient, propertyId: number) =>
  read(bookingPolicySchema.array(), await client.get(endpoint(propertyId)))
export const getBookingPolicy = async (client: ApiClient, propertyId: number, id: number) =>
  read(bookingPolicySchema, await client.get(`${endpoint(propertyId)}/${id}`))
export const createBookingPolicy = async (
  client: ApiClient,
  propertyId: number,
  payload: BookingPolicyPayload,
) => read(bookingPolicySchema, await client.post(endpoint(propertyId), payload))
export const updateBookingPolicy = async (
  client: ApiClient,
  propertyId: number,
  id: number,
  payload: BookingPolicyPayload,
) => read(bookingPolicySchema, await client.put(`${endpoint(propertyId)}/${id}`, payload))
export const deleteBookingPolicy = async (client: ApiClient, propertyId: number, id: number) =>
  read(z.object({ deleted: z.literal(true) }), await client.delete(`${endpoint(propertyId)}/${id}`))
export const setDefaultBookingPolicy = async (client: ApiClient, propertyId: number, id: number) =>
  read(bookingPolicySchema.array(), await client.post(`${endpoint(propertyId)}/${id}/default`))
export const previewCancellationRefund = async (
  client: ApiClient,
  propertyId: number,
  payload: CancellationPreviewRequest,
) =>
  read(
    cancellationPreviewSchema,
    await client.post(`${endpoint(propertyId)}/preview-refund`, payload),
  )
