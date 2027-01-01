import type { ApiClient } from '../client'
import { fetchUntilShortPage } from '../pagination'
import { validateApiRequest, validateApiResponse } from '../validation'
import { apiEnvelopeSchema } from '../../schemas/api'
import {
  ACCOMMODATION_LIST_PAGE_SIZE,
  accommodationBulkCreatePayloadSchema,
  accommodationBulkCreateResponseSchema,
  accommodationCreatePayloadSchema,
  accommodationDeleteResponseSchema,
  accommodationPatchPayloadSchema,
  accommodationSchema,
  accommodationServicePeriodListParamsSchema,
  accommodationServicePeriodListResponseSchema,
} from '../../schemas/accommodations'
import type {
  Accommodation,
  AccommodationBulkCreatePayload,
  AccommodationBulkCreateResponse,
  AccommodationCreatePayload,
  AccommodationDeleteResponse,
  AccommodationPatchPayload,
  AccommodationServicePeriod,
  AccommodationServicePeriodListParams,
} from '../../types/accommodations'

const accommodationEnvelopeSchema = apiEnvelopeSchema(accommodationSchema)
const accommodationListEnvelopeSchema = apiEnvelopeSchema(accommodationSchema.array())
const accommodationBulkEnvelopeSchema = apiEnvelopeSchema(accommodationBulkCreateResponseSchema)
const accommodationDeleteEnvelopeSchema = apiEnvelopeSchema(accommodationDeleteResponseSchema)
const servicePeriodListEnvelopeSchema = apiEnvelopeSchema(
  accommodationServicePeriodListResponseSchema,
)

const accommodationsEndpoint = (propertyId: number): string =>
  `admin/properties/${propertyId}/accommodations`

export const listAccommodations = async (
  client: ApiClient,
  propertyId: number,
): Promise<Accommodation[]> => {
  const endpoint = accommodationsEndpoint(propertyId)

  return fetchUntilShortPage(
    async (page) =>
      validateApiResponse(
        accommodationListEnvelopeSchema,
        await client.get(endpoint, {
          page: String(page),
          per_page: String(ACCOMMODATION_LIST_PAGE_SIZE),
        }),
        `GET ${endpoint}`,
      ).data,
    ACCOMMODATION_LIST_PAGE_SIZE,
  )
}

export const createAccommodation = async (
  client: ApiClient,
  propertyId: number,
  payload: AccommodationCreatePayload,
): Promise<Accommodation> => {
  const endpoint = accommodationsEndpoint(propertyId)
  const body = validateApiRequest(
    accommodationCreatePayloadSchema,
    payload,
    `POST ${endpoint} request`,
  )
  const envelope = validateApiResponse(
    accommodationEnvelopeSchema,
    await client.post(endpoint, body),
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const bulkCreateAccommodations = async (
  client: ApiClient,
  propertyId: number,
  payload: AccommodationBulkCreatePayload,
): Promise<AccommodationBulkCreateResponse> => {
  const endpoint = `${accommodationsEndpoint(propertyId)}/bulk`
  const body = validateApiRequest(
    accommodationBulkCreatePayloadSchema,
    payload,
    `POST ${endpoint} request`,
  )
  const envelope = validateApiResponse(
    accommodationBulkEnvelopeSchema,
    await client.post(endpoint, body),
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const patchAccommodation = async (
  client: ApiClient,
  propertyId: number,
  accommodationId: number,
  payload: AccommodationPatchPayload,
): Promise<Accommodation> => {
  const endpoint = `${accommodationsEndpoint(propertyId)}/${accommodationId}`
  const body = validateApiRequest(
    accommodationPatchPayloadSchema,
    payload,
    `PATCH ${endpoint} request`,
  )
  const envelope = validateApiResponse(
    accommodationEnvelopeSchema,
    await client.patch(endpoint, body),
    `PATCH ${endpoint}`,
  )

  return envelope.data
}

export const deleteAccommodation = async (
  client: ApiClient,
  propertyId: number,
  accommodationId: number,
  // What happens to the accommodation's blocked dates: kept for its accommodation type or
  // deleted. Required by the server only when the accommodation has blocked dates.
  blocks: 'move' | 'delete' | null = null,
): Promise<AccommodationDeleteResponse> => {
  const endpoint = `${accommodationsEndpoint(propertyId)}/${accommodationId}${blocks ? `?blocks=${blocks}` : ''}`
  const envelope = validateApiResponse(
    accommodationDeleteEnvelopeSchema,
    await client.delete(endpoint),
    `DELETE ${endpoint}`,
  )

  return envelope.data
}

export const listAccommodationServicePeriods = async (
  client: ApiClient,
  params: AccommodationServicePeriodListParams,
): Promise<AccommodationServicePeriod[]> => {
  const query = validateApiRequest(
    accommodationServicePeriodListParamsSchema,
    params,
    'GET admin/accommodation-service-periods request',
  )
  const envelope = validateApiResponse(
    servicePeriodListEnvelopeSchema,
    await client.get('admin/accommodation-service-periods', {
      property_id: String(query.property_id),
      from: query.from,
      to: query.to,
    }),
    'GET admin/accommodation-service-periods',
  )

  return envelope.data.items
}
