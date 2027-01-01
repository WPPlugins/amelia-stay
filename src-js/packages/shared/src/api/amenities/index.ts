import type { ApiClient } from '../client'
import { validateApiRequest, validateApiResponse } from '../validation'
import {
  amenityCategorySchema,
  amenityListParamsSchema,
  amenityListResponseSchema,
  amenityMutationPayloadSchema,
  amenitySchema,
  apiEnvelopeSchema,
} from '@shared/schemas'
import type {
  Amenity,
  AmenityCategory,
  AmenityListParams,
  AmenityListResponse,
  AmenityMutationPayload,
} from '../../types'

const amenityEnvelopeSchema = apiEnvelopeSchema(amenitySchema)
const amenityCategoryListEnvelopeSchema = apiEnvelopeSchema(amenityCategorySchema.array())
const amenityListEnvelopeSchema = apiEnvelopeSchema(amenityListResponseSchema)

const serializeParams = (params: AmenityListParams): Record<string, string> => {
  const normalized = validateApiRequest(
    amenityListParamsSchema,
    params,
    'GET admin/amenities request',
  )
  const entries: Record<string, string> = {
    page: String(normalized.page),
    per_page: String(normalized.per_page),
  }

  if (normalized.search) entries.search = normalized.search
  if (normalized.category_id) entries.category_id = String(normalized.category_id)
  if (typeof normalized.is_system === 'boolean') entries.is_system = String(normalized.is_system)
  if (normalized.order_by) entries.order_by = normalized.order_by
  if (normalized.order) entries.order = normalized.order
  if (normalized.property_id) entries.property_id = String(normalized.property_id)
  if (normalized.assignable_to) entries.assignable_to = normalized.assignable_to

  return entries
}

export const listAmenityCategories = async (client: ApiClient): Promise<AmenityCategory[]> => {
  const envelope = validateApiResponse(
    amenityCategoryListEnvelopeSchema,
    await client.get('admin/amenity-categories'),
    'GET admin/amenity-categories',
  )

  return envelope.data
}

export const listAmenities = async (
  client: ApiClient,
  params: AmenityListParams,
): Promise<AmenityListResponse> => {
  const envelope = validateApiResponse(
    amenityListEnvelopeSchema,
    await client.get('admin/amenities', serializeParams(params)),
    'GET admin/amenities',
  )

  return envelope.data
}

export const getAmenity = async (client: ApiClient, amenityId: number): Promise<Amenity> => {
  const envelope = validateApiResponse(
    amenityEnvelopeSchema,
    await client.get(`admin/amenities/${amenityId}`),
    `GET admin/amenities/${amenityId}`,
  )

  return envelope.data
}

export const createAmenity = async (
  client: ApiClient,
  payload: AmenityMutationPayload,
): Promise<Amenity> => {
  const normalizedPayload = validateApiRequest(
    amenityMutationPayloadSchema,
    payload,
    'POST admin/amenities request',
  )
  const envelope = validateApiResponse(
    amenityEnvelopeSchema,
    await client.post('admin/amenities', normalizedPayload),
    'POST admin/amenities',
  )

  return envelope.data
}

export const updateAmenity = async (
  client: ApiClient,
  amenityId: number,
  payload: AmenityMutationPayload,
): Promise<Amenity> => {
  const normalizedPayload = validateApiRequest(
    amenityMutationPayloadSchema,
    payload,
    `PATCH admin/amenities/${amenityId} request`,
  )
  const envelope = validateApiResponse(
    amenityEnvelopeSchema,
    await client.request(`admin/amenities/${amenityId}`, {
      method: 'PATCH',
      body: normalizedPayload,
    }),
    `PATCH admin/amenities/${amenityId}`,
  )

  return envelope.data
}

export const deleteAmenity = async (client: ApiClient, amenityId: number): Promise<void> => {
  await client.delete<void>(`admin/amenities/${amenityId}`)
}
