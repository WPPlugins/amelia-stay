import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { calendarBookingAdjustmentSchema } from '../../schemas/calendar-booking-drawer'
import { transactionAdjustBalanceRequestSchema } from '../../schemas/transactions'
import { validateApiResponse } from '../validation'

/**
 * Booking-drawer entry point of AMST-159: write off part of what the guest owes, with a
 * required reason. Not a payment and not a refund: collected and refunded totals stay as
 * they are. The Transactions page records the same adjustment through
 * `admin/transactions/{id}/adjust-balance`.
 */
export const adjustBalanceRequestSchema = transactionAdjustBalanceRequestSchema.extend({
  /** Transaction staff started from, so its drawer activity shows the adjustment. */
  payment_id: z.number().int().positive().optional(),
})
export type AdjustBalanceRequest = z.infer<typeof adjustBalanceRequestSchema>
export type CalendarBookingAdjustment = z.infer<typeof calendarBookingAdjustmentSchema>

const adjustBalanceResponseSchema = apiEnvelopeSchema(
  z.object({ adjustment: calendarBookingAdjustmentSchema }),
)

export const adjustCalendarBookingBalance = async (
  client: ApiClient,
  bookingId: number,
  request: AdjustBalanceRequest,
): Promise<CalendarBookingAdjustment> => {
  const endpoint = `admin/bookings/${bookingId}/adjust-balance`
  return validateApiResponse(
    adjustBalanceResponseSchema,
    await client.post(endpoint, adjustBalanceRequestSchema.parse(request)),
    `POST ${endpoint}`,
  ).data.adjustment
}
