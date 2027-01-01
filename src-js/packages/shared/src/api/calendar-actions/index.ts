import type { ApiClient } from '../client'
import { fetchUntilShortPage } from '../pagination'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  calendarBookingCreatePayloadSchema,
  calendarBookingCreateResponseSchema,
  calendarBookingChangeCommitRequestSchema,
  calendarBookingChangePreviewRequestSchema,
  calendarBookingPricePreviewRequestSchema,
  calendarBookingPricePreviewSchema,
  calendarRatePlanOptionSchema,
  calendarServicePeriodCreatePayloadSchema,
  calendarServicePeriodCreateResponseSchema,
  calendarServicePeriodDeleteResponseSchema,
  calendarServicePeriodDrawerDetailSchema,
  calendarServicePeriodUpdatePayloadSchema,
  calendarServicePeriodUpdateResponseSchema,
  calendarChangeCommitRequestSchema,
  calendarChangeCommitResponseSchema,
  calendarChangePreviewRequestSchema,
  calendarChangePreviewSchema,
} from '@shared/schemas'
import type {
  CalendarBookingCreatePayload,
  CalendarBookingCreateResponse,
  CalendarBookingPricePreview,
  CalendarBookingPricePreviewRequest,
  CalendarRatePlanOption,
  CalendarServicePeriodCreatePayload,
  CalendarServicePeriodCreateResponse,
  CalendarServicePeriodDeleteResponse,
  CalendarServicePeriodDrawerDetail,
  CalendarServicePeriodUpdatePayload,
  CalendarServicePeriodUpdateResponse,
  CalendarChangeCommitRequest,
  CalendarChangeCommitResponse,
  CalendarChangePreview,
  CalendarChangePreviewRequest,
} from '../../types'

const bookingCreateEnvelopeSchema = apiEnvelopeSchema(calendarBookingCreateResponseSchema)
const bookingPricePreviewEnvelopeSchema = apiEnvelopeSchema(calendarBookingPricePreviewSchema)
const ratePlanListEnvelopeSchema = apiEnvelopeSchema(calendarRatePlanOptionSchema.array())
const servicePeriodCreateEnvelopeSchema = apiEnvelopeSchema(
  calendarServicePeriodCreateResponseSchema,
)
const servicePeriodUpdateEnvelopeSchema = apiEnvelopeSchema(
  calendarServicePeriodUpdateResponseSchema,
)
const servicePeriodDeleteEnvelopeSchema = apiEnvelopeSchema(
  calendarServicePeriodDeleteResponseSchema,
)
const servicePeriodDrawerEnvelopeSchema = apiEnvelopeSchema(calendarServicePeriodDrawerDetailSchema)
const calendarChangePreviewEnvelopeSchema = apiEnvelopeSchema(calendarChangePreviewSchema)
const calendarChangeCommitEnvelopeSchema = apiEnvelopeSchema(calendarChangeCommitResponseSchema)

export const listCalendarRatePlans = async (
  client: ApiClient,
  propertyId: number,
): Promise<CalendarRatePlanOption[]> => {
  const endpoint = `admin/properties/${propertyId}/rate-plans`

  return fetchUntilShortPage(
    async (page) =>
      validateApiResponse(
        ratePlanListEnvelopeSchema,
        await client.get(endpoint, {
          status: 'active',
          is_public: 'true',
          page: String(page),
          per_page: '100',
        }),
        `GET ${endpoint}`,
      ).data,
    100,
  )
}

export const createCalendarBooking = async (
  client: ApiClient,
  payload: CalendarBookingCreatePayload,
): Promise<CalendarBookingCreateResponse> => {
  const normalizedPayload = calendarBookingCreatePayloadSchema.parse(payload)
  const envelope = validateApiResponse(
    bookingCreateEnvelopeSchema,
    await client.post('admin/bookings', normalizedPayload),
    'POST admin/bookings',
  )

  return envelope.data
}

export const getCalendarBookingPricePreview = async (
  client: ApiClient,
  payload: CalendarBookingPricePreviewRequest,
): Promise<CalendarBookingPricePreview> => {
  const normalizedPayload = calendarBookingPricePreviewRequestSchema.parse(payload)
  const params = Object.fromEntries(
    Object.entries(normalizedPayload)
      .filter(([, value]) => value !== null && typeof value !== 'undefined')
      .map(([key, value]) => [key, String(value)]),
  )
  const endpoint = 'admin/bookings/price-preview'
  const envelope = validateApiResponse(
    bookingPricePreviewEnvelopeSchema,
    await client.get(endpoint, params),
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const createCalendarServicePeriod = async (
  client: ApiClient,
  payload: CalendarServicePeriodCreatePayload,
): Promise<CalendarServicePeriodCreateResponse> => {
  const normalizedPayload = calendarServicePeriodCreatePayloadSchema.parse(payload)
  const envelope = validateApiResponse(
    servicePeriodCreateEnvelopeSchema,
    await client.post('admin/accommodation-service-periods', normalizedPayload),
    'POST admin/accommodation-service-periods',
  )

  return envelope.data
}

export const updateCalendarServicePeriod = async (
  client: ApiClient,
  id: number,
  payload: CalendarServicePeriodUpdatePayload,
): Promise<CalendarServicePeriodUpdateResponse> => {
  const normalizedPayload = calendarServicePeriodUpdatePayloadSchema.parse(payload)
  const endpoint = `admin/accommodation-service-periods/${id}`
  const envelope = validateApiResponse(
    servicePeriodUpdateEnvelopeSchema,
    await client.patch(endpoint, normalizedPayload),
    `PATCH ${endpoint}`,
  )

  return envelope.data
}

export const deleteCalendarServicePeriod = async (
  client: ApiClient,
  id: number,
  propertyId: number,
): Promise<CalendarServicePeriodDeleteResponse> => {
  const endpoint = `admin/accommodation-service-periods/${id}`
  const envelope = validateApiResponse(
    servicePeriodDeleteEnvelopeSchema,
    await client.request(endpoint, {
      method: 'DELETE',
      params: { property_id: String(propertyId) },
    }),
    `DELETE ${endpoint}`,
  )

  return envelope.data
}

export const getCalendarServicePeriodDrawerDetail = async (
  client: ApiClient,
  id: number,
  propertyId: number,
): Promise<CalendarServicePeriodDrawerDetail> => {
  const endpoint = `admin/accommodation-service-periods/${id}`
  const envelope = validateApiResponse(
    servicePeriodDrawerEnvelopeSchema,
    await client.get(endpoint, { property_id: String(propertyId) }),
    `GET ${endpoint}`,
  )

  return envelope.data
}

const calendarChangeEndpoint = (
  kind: 'booking' | 'service_period',
  id: number,
  action: 'preview' | 'commit',
) =>
  kind === 'booking'
    ? `admin/bookings/${id}/calendar-change/${action}`
    : `admin/accommodation-service-periods/${id}/calendar-change/${action}`

export const previewCalendarChange = async (
  client: ApiClient,
  kind: 'booking' | 'service_period',
  id: number,
  payload: CalendarChangePreviewRequest,
): Promise<CalendarChangePreview> => {
  const requestSchema =
    kind === 'booking'
      ? calendarBookingChangePreviewRequestSchema
      : calendarChangePreviewRequestSchema
  const normalizedPayload = requestSchema.parse(payload)
  const endpoint = calendarChangeEndpoint(kind, id, 'preview')
  const envelope = validateApiResponse(
    calendarChangePreviewEnvelopeSchema,
    await client.post(endpoint, normalizedPayload),
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const commitCalendarChange = async (
  client: ApiClient,
  kind: 'booking' | 'service_period',
  id: number,
  payload: CalendarChangeCommitRequest,
): Promise<CalendarChangeCommitResponse> => {
  const requestSchema =
    kind === 'booking'
      ? calendarBookingChangeCommitRequestSchema
      : calendarChangeCommitRequestSchema
  const normalizedPayload = requestSchema.parse(payload)
  const endpoint = calendarChangeEndpoint(kind, id, 'commit')
  const envelope = validateApiResponse(
    calendarChangeCommitEnvelopeSchema,
    await client.post(endpoint, normalizedPayload),
    `POST ${endpoint}`,
  )

  return envelope.data
}
