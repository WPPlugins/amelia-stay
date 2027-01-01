import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  bookingSettlementExpectationSchema,
  calendarBookingAuditLogSchema,
  calendarBookingDrawerDetailSchema,
  calendarBookingLifecycleResponseSchema,
  calendarBookingEditRequestSchema,
  calendarBookingEditPreviewSchema,
  calendarBookingEditCommitRequestSchema,
  calendarBookingEditCommitResponseSchema,
} from '@shared/schemas'
import type {
  GuestIdDocumentInput,
  BookingSettlementExpectation,
  CalendarBookingAuditItem,
  CalendarBookingDrawerDetail,
  CalendarBookingLifecycleAction,
  CalendarBookingLifecycleResponse,
  CalendarBookingEditRequest,
  CalendarBookingEditPreview,
  CalendarBookingEditCommitRequest,
  CalendarBookingEditCommitResponse,
} from '../../types'

const bookingDetailEnvelopeSchema = apiEnvelopeSchema(calendarBookingDrawerDetailSchema)
const bookingAuditLogEnvelopeSchema = apiEnvelopeSchema(calendarBookingAuditLogSchema)
const bookingLifecycleEnvelopeSchema = apiEnvelopeSchema(calendarBookingLifecycleResponseSchema)
const bookingEditPreviewEnvelopeSchema = apiEnvelopeSchema(calendarBookingEditPreviewSchema)
const bookingEditCommitEnvelopeSchema = apiEnvelopeSchema(calendarBookingEditCommitResponseSchema)

export const getCalendarBookingDrawerDetail = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
): Promise<CalendarBookingDrawerDetail> => {
  const endpoint = `admin/bookings/${bookingId}`
  const envelope = validateApiResponse(
    bookingDetailEnvelopeSchema,
    await client.get(endpoint, { property_id: String(propertyId) }),
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const getCalendarBookingAuditLog = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
): Promise<CalendarBookingAuditItem[]> => {
  const endpoint = `admin/bookings/${bookingId}/audit-log`
  const envelope = validateApiResponse(
    bookingAuditLogEnvelopeSchema,
    await client.get(endpoint, { property_id: String(propertyId) }),
    `GET ${endpoint}`,
  )

  return envelope.data.items
}

export const transitionCalendarBooking = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
  action: CalendarBookingLifecycleAction,
  confirmWarnings = false,
  extra?: { guestIdDocument?: GuestIdDocumentInput },
): Promise<CalendarBookingLifecycleResponse> => {
  const endpoint = `admin/bookings/${bookingId}/${action}`
  const envelope = validateApiResponse(
    bookingLifecycleEnvelopeSchema,
    await client.post(endpoint, {
      property_id: propertyId,
      confirm_warnings: confirmWarnings,
      ...(action === 'check-in' && extra?.guestIdDocument
        ? { guest_id_document: extra.guestIdDocument }
        : {}),
    }),
    `POST ${endpoint}`,
  )

  return envelope.data
}

/**
 * Cancel with the amounts last previewed (`expected`). A changed settlement is rejected with
 * 409 `ameliastay_booking_settlement_changed`; read it with `bookingSettlementConflict()`.
 */
export const cancelCalendarBooking = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
  reason: string | null,
  waiveFee: boolean,
  expected: BookingSettlementExpectation,
): Promise<CalendarBookingLifecycleResponse> => {
  const endpoint = `admin/bookings/${bookingId}/cancel`
  const envelope = validateApiResponse(
    bookingLifecycleEnvelopeSchema,
    await client.post(endpoint, {
      property_id: propertyId,
      reason,
      waive_fee: waiveFee,
      expected_settlement: bookingSettlementExpectationSchema.parse(expected),
    }),
    `POST ${endpoint}`,
  )

  return envelope.data
}

/** Mark as no-show with the amounts last previewed (`expected`); see {@link cancelCalendarBooking}. */
export const markCalendarBookingNoShow = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
  waiveFee: boolean,
  expected: BookingSettlementExpectation,
): Promise<CalendarBookingLifecycleResponse> => {
  const endpoint = `admin/bookings/${bookingId}/no-show`
  const envelope = validateApiResponse(
    bookingLifecycleEnvelopeSchema,
    await client.post(endpoint, {
      property_id: propertyId,
      waive_fee: waiveFee,
      expected_settlement: bookingSettlementExpectationSchema.parse(expected),
    }),
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const previewCalendarBookingEdit = async (
  client: ApiClient,
  bookingId: number,
  request: CalendarBookingEditRequest,
): Promise<CalendarBookingEditPreview> => {
  const endpoint = `admin/bookings/${bookingId}/edit-preview`
  const payload = calendarBookingEditRequestSchema.parse(request)
  const envelope = validateApiResponse(
    bookingEditPreviewEnvelopeSchema,
    await client.post(endpoint, payload),
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const commitCalendarBookingEdit = async (
  client: ApiClient,
  bookingId: number,
  request: CalendarBookingEditCommitRequest,
): Promise<CalendarBookingEditCommitResponse> => {
  const endpoint = `admin/bookings/${bookingId}`
  const payload = calendarBookingEditCommitRequestSchema.parse(request)
  const envelope = validateApiResponse(
    bookingEditCommitEnvelopeSchema,
    await client.patch(endpoint, payload),
    `PATCH ${endpoint}`,
  )

  return envelope.data
}
