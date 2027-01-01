import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { validateApiResponse } from '../validation'

export const recordPaymentRequestSchema = z.object({
  property_id: z.number().int().positive(),
  amount_cents: z.number().int().positive().max(4294967295),
  currency: z.string().regex(/^[A-Za-z]{3}$/),
  method: z.enum(['cash', 'external_terminal', 'bank_transfer']),
  reference: z.string().max(255),
  pending_payment_id: z.number().int().positive().optional(),
  note: z.string().max(1000).optional(),
  /** When the money was received, property offset; defaults to now on the server. */
  received_at: z.iso.datetime({ offset: true }).optional(),
  request_id: z.uuid(),
})
export type RecordPaymentRequest = z.infer<typeof recordPaymentRequestSchema>

const recordPaymentResponseSchema = apiEnvelopeSchema(
  z.object({ payment_id: z.number().int().positive() }),
)

export const recordCalendarBookingPayment = async (
  client: ApiClient,
  bookingId: number,
  request: RecordPaymentRequest,
): Promise<{ payment_id: number }> => {
  const endpoint = `admin/bookings/${bookingId}/payments/record`
  return validateApiResponse(
    recordPaymentResponseSchema,
    await client.post(endpoint, recordPaymentRequestSchema.parse(request)),
    `POST ${endpoint}`,
  ).data
}

const pendingTransferSchema = z.object({
  id: z.number().int().positive(),
  amount_cents: z.number().int().positive(),
  currency: z.string().length(3),
})
export type PendingBankTransfer = z.infer<typeof pendingTransferSchema>

export const getBookingPendingTransfers = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
): Promise<PendingBankTransfer[]> => {
  const endpoint = `admin/bookings/${bookingId}/payments/pending-transfers`
  return validateApiResponse(
    apiEnvelopeSchema(z.object({ items: z.array(pendingTransferSchema) })),
    await client.get(endpoint, { property_id: String(propertyId) }),
    `GET ${endpoint}`,
  ).data.items
}
