import type { ApiClient } from '../client'
import { apiErrorCode, apiErrorData, apiErrorStatus } from '../apiError'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  bookingSettlementConflictDataSchema,
  bookingSettlementPreviewRequestSchema,
  bookingSettlementSchema,
} from '@shared/schemas'
import type {
  BookingSettlement,
  BookingSettlementExpectation,
  BookingSettlementPreviewRequest,
} from '../../types'

const settlementEnvelopeSchema = apiEnvelopeSchema(bookingSettlementSchema)

/** Error code of a cancel / no-show commit whose amounts changed since the preview. */
export const BOOKING_SETTLEMENT_CHANGED = 'ameliastay_booking_settlement_changed'

/** Error codes of a booking without a usable policy snapshot (retry with `waive_fee: true`). */
export const BOOKING_SETTLEMENT_SNAPSHOT_ERRORS = [
  'ameliastay_booking_missing_policy_snapshot',
  'ameliastay_booking_invalid_policy_snapshot',
] as const

/** Read-only: the amounts cancel or no-show would record now. */
export const previewBookingSettlement = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
  request: BookingSettlementPreviewRequest,
): Promise<BookingSettlement> => {
  const endpoint = `admin/bookings/${bookingId}/settlement-preview`
  const envelope = validateApiResponse(
    settlementEnvelopeSchema,
    await client.post(endpoint, {
      property_id: propertyId,
      ...bookingSettlementPreviewRequestSchema.parse(request),
    }),
    `POST ${endpoint}`,
  )

  return envelope.data
}

/** Previewed amounts to send with a cancel / no-show commit. */
export const bookingSettlementExpectation = (
  settlement: BookingSettlement,
): BookingSettlementExpectation => ({
  penalty_cents: settlement.penalty_cents,
  refund_cents: settlement.refund_cents,
  amount_due_cents: settlement.amount_due_cents,
})

/** The fresh settlement of a 409 stale-amount rejection, or null for any other error. */
export const bookingSettlementConflict = (caught: unknown): BookingSettlement | null => {
  if (apiErrorStatus(caught) !== 409 || apiErrorCode(caught) !== BOOKING_SETTLEMENT_CHANGED) {
    return null
  }
  const parsed = bookingSettlementConflictDataSchema.safeParse(apiErrorData(caught))

  return parsed.success ? parsed.data.settlement : null
}
