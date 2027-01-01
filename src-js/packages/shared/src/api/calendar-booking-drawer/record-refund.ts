import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { transactionRecordRefundRequestSchema } from '../../schemas/transactions'
import { validateApiResponse } from '../validation'

/**
 * Booking-drawer entry point of AMST-184: a refund staff paid out by hand
 * (cash, external terminal, bank transfer). The Transactions page records the
 * same refund through `admin/transactions/{id}/record-refund`.
 */
export const recordRefundRequestSchema = transactionRecordRefundRequestSchema
export type RecordRefundRequest = z.infer<typeof recordRefundRequestSchema>

const recordRefundResponseSchema = apiEnvelopeSchema(
  z.object({ refund_id: z.number().int().positive() }),
)

export const recordCalendarBookingRefund = async (
  client: ApiClient,
  bookingId: number,
  paymentId: number,
  request: RecordRefundRequest,
): Promise<{ refund_id: number }> => {
  const endpoint = `admin/bookings/${bookingId}/payments/${paymentId}/record-refund`
  return validateApiResponse(
    recordRefundResponseSchema,
    await client.post(endpoint, recordRefundRequestSchema.parse(request)),
    `POST ${endpoint}`,
  ).data
}

/** A completed manual payment that still holds money the guest can get back. */
const refundablePaymentSchema = z.object({
  id: z.number().int().positive(),
  method: z.enum(['cash', 'external_terminal', 'bank_transfer']),
  amount_cents: z.number().int().positive(),
  refundable_cents: z.number().int().positive(),
  currency: z.string().length(3),
  /** When the money was received, UTC. */
  received_at: z.string(),
})
export type RefundablePayment = z.infer<typeof refundablePaymentSchema>

export const getBookingRefundablePayments = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
): Promise<RefundablePayment[]> => {
  const endpoint = `admin/bookings/${bookingId}/payments/refundable`
  return validateApiResponse(
    apiEnvelopeSchema(z.object({ items: z.array(refundablePaymentSchema) })),
    await client.get(endpoint, { property_id: String(propertyId) }),
    `GET ${endpoint}`,
  ).data.items
}
