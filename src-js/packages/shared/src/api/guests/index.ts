import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  guestBookingHistoryResponseSchema,
  guestDetailsResponseSchema,
  guestListResponseSchema,
  guestMutationPayloadSchema,
  guestUpdatePayloadSchema,
  guestNationalityListResponseSchema,
  guestQuickLookupResponseSchema,
  guestSchema,
} from '@shared/schemas'
import type {
  Guest,
  GuestBookingHistoryParams,
  GuestBookingHistoryResponse,
  GuestMutationPayload,
  GuestUpdatePayload,
  GuestListParams,
  GuestListResponse,
  GuestNationalityListResponse,
  GuestQuickLookupItem,
} from '../../types'

const guestListEnvelopeSchema = apiEnvelopeSchema(guestListResponseSchema)
const guestNationalityListEnvelopeSchema = apiEnvelopeSchema(guestNationalityListResponseSchema)
const guestBookingHistoryEnvelopeSchema = apiEnvelopeSchema(guestBookingHistoryResponseSchema)
const guestEnvelopeSchema = apiEnvelopeSchema(guestSchema)
const guestDetailsEnvelopeSchema = apiEnvelopeSchema(guestDetailsResponseSchema)
const guestQuickLookupEnvelopeSchema = apiEnvelopeSchema(guestQuickLookupResponseSchema)

const serializeParams = (params: GuestListParams): Record<string, string> => {
  const entries: Record<string, string> = {
    page: String(params.page),
    per_page: String(params.per_page),
  }

  if (typeof params.property_id === 'number' && params.property_id > 0) {
    entries.property_id = String(params.property_id)
  }

  if (params.search) {
    entries.search = params.search
  }

  if (params.nationality_code) {
    entries.nationality_code = params.nationality_code
  }

  if (typeof params.is_repeat === 'boolean') {
    entries.is_repeat = String(params.is_repeat)
  }

  if (params.order_by) {
    entries.order_by = params.order_by
  }

  if (params.order) {
    entries.order = params.order
  }

  return entries
}

export const listGuests = async (
  client: ApiClient,
  params: GuestListParams,
): Promise<GuestListResponse> => {
  const envelope = validateApiResponse(
    guestListEnvelopeSchema,
    await client.get('admin/guests', serializeParams(params)),
    'GET admin/guests',
  )

  return envelope.data
}

export const listGuestNationalities = async (
  client: ApiClient,
  params: { property_id?: number } = {},
): Promise<GuestNationalityListResponse> => {
  const queryParams: Record<string, string> = {}

  if (typeof params.property_id === 'number' && params.property_id > 0) {
    queryParams.property_id = String(params.property_id)
  }

  const envelope = validateApiResponse(
    guestNationalityListEnvelopeSchema,
    await client.get('admin/guests/nationalities', queryParams),
    'GET admin/guests/nationalities',
  )

  return envelope.data
}

/** Lightweight guest lookup for booking forms: name, phone digits, or an exact email. */
export const searchGuestsQuick = async (
  client: ApiClient,
  params: { q: string; property_id?: number },
): Promise<GuestQuickLookupItem[]> => {
  const queryParams: Record<string, string> = { q: params.q }

  if (typeof params.property_id === 'number' && params.property_id > 0) {
    queryParams.property_id = String(params.property_id)
  }

  const envelope = validateApiResponse(
    guestQuickLookupEnvelopeSchema,
    await client.get('admin/guests/search', queryParams),
    'GET admin/guests/search',
  )

  return envelope.data
}

export const listGuestBookings = async (
  client: ApiClient,
  guestId: number,
  params: GuestBookingHistoryParams,
): Promise<GuestBookingHistoryResponse> => {
  const envelope = validateApiResponse(
    guestBookingHistoryEnvelopeSchema,
    await client.get(`admin/guests/${guestId}/bookings`, {
      page: String(params.page),
      per_page: String(params.per_page),
    }),
    `GET admin/guests/${guestId}/bookings`,
  )

  return envelope.data
}

export const getGuest = async (client: ApiClient, guestId: number): Promise<Guest> => {
  const envelope = validateApiResponse(
    guestDetailsEnvelopeSchema,
    await client.get(`admin/guests/${guestId}`),
    `GET admin/guests/${guestId}`,
  )

  return {
    ...envelope.data.guest,
    stats: envelope.data.stats,
  }
}

export const createGuest = async (
  client: ApiClient,
  payload: GuestMutationPayload,
): Promise<Guest> => {
  const normalizedPayload = guestMutationPayloadSchema.parse(payload)
  const envelope = validateApiResponse(
    guestEnvelopeSchema,
    await client.post('admin/guests', normalizedPayload),
    'POST admin/guests',
  )

  return envelope.data
}

export const updateGuest = async (
  client: ApiClient,
  guestId: number,
  payload: GuestUpdatePayload,
): Promise<Guest> => {
  const normalizedPayload = guestUpdatePayloadSchema.parse(payload)
  const envelope = validateApiResponse(
    guestEnvelopeSchema,
    await client.put(`admin/guests/${guestId}`, normalizedPayload),
    `PUT admin/guests/${guestId}`,
  )

  return envelope.data
}

export const updateGuestNotes = async (
  client: ApiClient,
  guestId: number,
  notes: string | null,
): Promise<Guest> => {
  const envelope = validateApiResponse(
    guestEnvelopeSchema,
    await client.request(`admin/guests/${guestId}`, {
      method: 'PUT',
      body: { notes },
    }),
    `PUT admin/guests/${guestId}`,
  )

  return envelope.data
}

export const deleteGuest = async (client: ApiClient, guestId: number): Promise<void> => {
  await client.delete<void>(`admin/guests/${guestId}`)
}
