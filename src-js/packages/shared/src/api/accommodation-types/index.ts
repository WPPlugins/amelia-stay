import type { ApiClient } from '../client'
import { fetchUntilShortPage } from '../pagination'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  accommodationTypeDetailSchema,
  accommodationTypeListItemSchema,
  accommodationTypeListParamsSchema,
  accommodationTypeListResponseSchema,
  accommodationTypeManageMutationPayloadSchema,
  accommodationTypeReorderPayloadSchema,
} from '@shared/schemas'
import type {
  AccommodationTypeDetail,
  AccommodationTypeListItem,
  AccommodationTypeListParams,
  AccommodationTypeListResponse,
  AccommodationTypeManageMutationPayload,
  AccommodationTypeReorderPayload,
} from '../../types'

const accommodationTypesArrayEnvelopeSchema = apiEnvelopeSchema(
  accommodationTypeListItemSchema.array(),
)
const accommodationTypesPageEnvelopeSchema = apiEnvelopeSchema(accommodationTypeListResponseSchema)
const accommodationTypeDetailEnvelopeSchema = apiEnvelopeSchema(accommodationTypeDetailSchema)

/** The most rows the server returns on one page. */
const ACCOMMODATION_TYPES_PAGE_SIZE = 100

const accommodationTypesEndpoint = (propertyId: number): string =>
  `admin/properties/${propertyId}/accommodation-types`

const serializeParams = (
  params?: AccommodationTypeListParams,
): Record<string, string> | undefined => {
  const normalizedParams = accommodationTypeListParamsSchema.parse(params ?? {})
  const entries: Record<string, string> = {}

  if (normalizedParams.page) {
    entries.page = String(normalizedParams.page)
  }

  if (normalizedParams.per_page) {
    entries.per_page = String(normalizedParams.per_page)
  }

  if (normalizedParams.search) {
    entries.search = normalizedParams.search
  }

  if (normalizedParams.status) {
    entries.status = normalizedParams.status
  }

  if (normalizedParams.order_by) {
    entries.order_by = normalizedParams.order_by
  }

  if (normalizedParams.order) {
    entries.order = normalizedParams.order
  }

  return Object.keys(entries).length ? entries : undefined
}

export const listAccommodationTypes = async (
  client: ApiClient,
  propertyId: number,
  params?: AccommodationTypeListParams,
): Promise<AccommodationTypeListItem[]> => {
  const response = await listAccommodationTypesPage(client, propertyId, params)

  return response.items
}

/** Every accommodation type that matches, over as many pages as the list has. */
export const listAllAccommodationTypes = async (
  client: ApiClient,
  propertyId: number,
  params?: Omit<AccommodationTypeListParams, 'page' | 'per_page'>,
): Promise<AccommodationTypeListItem[]> =>
  fetchUntilShortPage(
    (page) =>
      listAccommodationTypes(client, propertyId, {
        ...params,
        page,
        per_page: ACCOMMODATION_TYPES_PAGE_SIZE,
      }),
    ACCOMMODATION_TYPES_PAGE_SIZE,
  )

export const listAccommodationTypesPage = async (
  client: ApiClient,
  propertyId: number,
  params?: AccommodationTypeListParams,
): Promise<AccommodationTypeListResponse> => {
  const endpoint = accommodationTypesEndpoint(propertyId)
  const response = await client.get(endpoint, serializeParams(params))
  const arrayEnvelope = accommodationTypesArrayEnvelopeSchema.safeParse(response)

  if (arrayEnvelope.success) {
    return {
      items: arrayEnvelope.data.data,
      total: arrayEnvelope.data.data.length,
      page: params?.page ?? 1,
      per_page: params?.per_page ?? Math.max(arrayEnvelope.data.data.length, 1),
      total_unit_count: arrayEnvelope.data.data.reduce(
        (total, accommodationType) => total + accommodationType.unit_count,
        0,
      ),
    }
  }

  const envelope = validateApiResponse(
    accommodationTypesPageEnvelopeSchema,
    response,
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const getAccommodationType = async (
  client: ApiClient,
  propertyId: number,
  accommodationTypeId: number,
): Promise<AccommodationTypeDetail> => {
  const endpoint = `${accommodationTypesEndpoint(propertyId)}/${accommodationTypeId}`
  const response = await client.get(endpoint)
  const envelope = validateApiResponse(
    accommodationTypeDetailEnvelopeSchema,
    response,
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const createAccommodationType = async (
  client: ApiClient,
  propertyId: number,
  payload: AccommodationTypeManageMutationPayload,
): Promise<AccommodationTypeDetail> => {
  const endpoint = accommodationTypesEndpoint(propertyId)
  const normalizedPayload = accommodationTypeManageMutationPayloadSchema.parse(payload)
  const response = await client.request(endpoint, {
    method: 'POST',
    body: normalizedPayload,
  })
  const envelope = validateApiResponse(
    accommodationTypeDetailEnvelopeSchema,
    response,
    `POST ${endpoint}`,
  )

  return envelope.data
}

export const patchAccommodationType = async (
  client: ApiClient,
  propertyId: number,
  accommodationTypeId: number,
  payload: AccommodationTypeManageMutationPayload,
): Promise<AccommodationTypeDetail> => {
  const endpoint = `${accommodationTypesEndpoint(propertyId)}/${accommodationTypeId}`
  const normalizedPayload = accommodationTypeManageMutationPayloadSchema.parse(payload)
  const response = await client.request(endpoint, {
    method: 'PATCH',
    body: normalizedPayload,
  })
  const envelope = validateApiResponse(
    accommodationTypeDetailEnvelopeSchema,
    response,
    `PATCH ${endpoint}`,
  )

  return envelope.data
}

export const deleteAccommodationType = async (
  client: ApiClient,
  propertyId: number,
  accommodationTypeId: number,
): Promise<void> => {
  await client.delete<void>(`${accommodationTypesEndpoint(propertyId)}/${accommodationTypeId}`)
}

export const reorderAccommodationTypes = async (
  client: ApiClient,
  propertyId: number,
  payload: AccommodationTypeReorderPayload,
): Promise<void> => {
  await client.put(
    `${accommodationTypesEndpoint(propertyId)}/reorder`,
    accommodationTypeReorderPayloadSchema.parse(payload),
  )
}
