import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  bookingAssignmentOptionsResponseSchema,
  bookingAssignmentRequestSchema,
  bookingAssignmentResponseSchema,
  bookingAutoAssignmentCommitRequestSchema,
  bookingAutoAssignmentCommitResponseSchema,
  bookingAutoAssignmentPreviewRequestSchema,
  bookingAutoAssignmentPreviewSchema,
  unassignedBookingListParamsSchema,
  unassignedBookingListResponseSchema,
} from '@shared/schemas'
import type {
  BookingAssignmentOptionsResponse,
  BookingAssignmentRequest,
  BookingAssignmentResponse,
  BookingAutoAssignmentCommitRequest,
  BookingAutoAssignmentCommitResponse,
  BookingAutoAssignmentPreview,
  BookingAutoAssignmentPreviewRequest,
  UnassignedBookingListParams,
  UnassignedBookingListResponse,
} from '../../types'

const unassignedListEnvelopeSchema = apiEnvelopeSchema(unassignedBookingListResponseSchema)
const assignmentOptionsEnvelopeSchema = apiEnvelopeSchema(bookingAssignmentOptionsResponseSchema)
const assignmentEnvelopeSchema = apiEnvelopeSchema(bookingAssignmentResponseSchema)
const autoAssignmentPreviewEnvelopeSchema = apiEnvelopeSchema(bookingAutoAssignmentPreviewSchema)
const autoAssignmentCommitEnvelopeSchema = apiEnvelopeSchema(
  bookingAutoAssignmentCommitResponseSchema,
)

export const listUnassignedBookings = async (
  client: ApiClient,
  params: UnassignedBookingListParams,
): Promise<UnassignedBookingListResponse> => {
  const normalized = unassignedBookingListParamsSchema.parse(params)
  const query = Object.fromEntries(
    Object.entries(normalized)
      .filter(([, value]) => typeof value !== 'undefined')
      .map(([key, value]) => [key, String(value)]),
  )
  const endpoint = 'admin/bookings/unassigned'
  const envelope = validateApiResponse(
    unassignedListEnvelopeSchema,
    await client.get(endpoint, query),
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const getBookingAssignmentOptions = async (
  client: ApiClient,
  bookingId: number,
  propertyId: number,
): Promise<BookingAssignmentOptionsResponse> => {
  const endpoint = `admin/bookings/${bookingId}/assignment-options`
  const envelope = validateApiResponse(
    assignmentOptionsEnvelopeSchema,
    await client.get(endpoint, { property_id: String(propertyId) }),
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const assignBookingAccommodation = async (
  client: ApiClient,
  bookingId: number,
  request: BookingAssignmentRequest,
): Promise<BookingAssignmentResponse> => {
  const normalized = bookingAssignmentRequestSchema.parse(request)
  const endpoint = `admin/bookings/${bookingId}/assignment`
  const envelope = validateApiResponse(
    assignmentEnvelopeSchema,
    await client.request(endpoint, {
      method: 'PATCH',
      params: { property_id: String(normalized.property_id) },
      body: {
        accommodation_id: normalized.accommodation_id,
        expected_version: normalized.expected_version,
      },
    }),
    `PATCH ${endpoint}`,
  )

  return envelope.data
}

export const previewBookingAutoAssignment = async (
  client: ApiClient,
  request: BookingAutoAssignmentPreviewRequest,
): Promise<BookingAutoAssignmentPreview> => {
  const normalized = bookingAutoAssignmentPreviewRequestSchema.parse(request)
  const endpoint = 'admin/bookings/auto-assignment/preview'
  const envelope = validateApiResponse(
    autoAssignmentPreviewEnvelopeSchema,
    await client.post(endpoint, normalized),
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const commitBookingAutoAssignment = async (
  client: ApiClient,
  request: BookingAutoAssignmentCommitRequest,
): Promise<BookingAutoAssignmentCommitResponse> => {
  const normalized = bookingAutoAssignmentCommitRequestSchema.parse(request)
  const endpoint = 'admin/bookings/auto-assignment/commit'
  const envelope = validateApiResponse(
    autoAssignmentCommitEnvelopeSchema,
    await client.post(endpoint, normalized),
    `POST ${endpoint}`,
  )

  return envelope.data
}
