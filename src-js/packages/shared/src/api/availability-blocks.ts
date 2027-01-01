import * as z from 'zod'
import type { ApiClient } from './client'
import { validateApiResponse } from './validation'
import { apiEnvelopeSchema } from '../schemas/api'

// Blocked dates: dates closed for one accommodation, or for one unit of an accommodation
// type when no accommodation is set.
export const availabilityBlockSchema = z.object({
  id: z.number().int().nonnegative(),
  property_id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  start_date: z.iso.date(),
  end_date: z.iso.date(),
  notes: z.string().nullable(),
  source: z.enum(['manual', 'ical']),
  updated_at: z.string().nullable(),
  version: z.string(),
})

export const availabilityBlockConflictsSchema = z.object({
  type_nights: z.array(
    z.object({
      accommodation_type_id: z.number().int().positive(),
      from: z.iso.date(),
      to: z.iso.date(),
    }),
  ),
  room_nights: z.array(
    z.object({
      accommodation_id: z.number().int().positive(),
      date: z.iso.date(),
      excess_units: z.number().int().positive(),
    }),
  ),
})

export const availabilityBlockResultSchema = z.object({
  block: availabilityBlockSchema,
  conflicts: availabilityBlockConflictsSchema,
  outcome: z.enum(['valid', 'confirmation_required']),
})

export type AvailabilityBlock = z.infer<typeof availabilityBlockSchema>
export type AvailabilityBlockConflicts = z.infer<typeof availabilityBlockConflictsSchema>
export type AvailabilityBlockResult = z.infer<typeof availabilityBlockResultSchema>
export interface AvailabilityBlockPayload {
  accommodation_type_id: number
  accommodation_id: number | null
  start_date: string
  end_date: string
  notes: string | null
}

const endpoint = (propertyId: number) => `admin/properties/${propertyId}/blocks`
const resultEnvelope = apiEnvelopeSchema(availabilityBlockResultSchema)

export const getAvailabilityBlock = async (
  client: ApiClient,
  propertyId: number,
  id: number,
): Promise<AvailabilityBlock> => {
  const path = `${endpoint(propertyId)}/${id}`
  return validateApiResponse(
    apiEnvelopeSchema(z.object({ block: availabilityBlockSchema })),
    await client.get(path),
    `GET ${path}`,
  ).data.block
}

export const previewAvailabilityBlock = async (
  client: ApiClient,
  propertyId: number,
  payload: AvailabilityBlockPayload,
  id: number | null = null,
): Promise<AvailabilityBlockResult> => {
  const path = `${endpoint(propertyId)}/preview`
  return validateApiResponse(
    resultEnvelope,
    await client.post(path, null === id ? payload : { ...payload, id }),
    `POST ${path}`,
  ).data
}

export const createAvailabilityBlock = async (
  client: ApiClient,
  propertyId: number,
  payload: AvailabilityBlockPayload,
): Promise<AvailabilityBlockResult> => {
  const path = endpoint(propertyId)
  return validateApiResponse(resultEnvelope, await client.post(path, payload), `POST ${path}`).data
}

export const updateAvailabilityBlock = async (
  client: ApiClient,
  propertyId: number,
  id: number,
  payload: AvailabilityBlockPayload,
  version: string,
): Promise<AvailabilityBlockResult> => {
  const path = `${endpoint(propertyId)}/${id}`
  return validateApiResponse(
    resultEnvelope,
    await client.patch(path, { ...payload, version }),
    `PATCH ${path}`,
  ).data
}

// With the version the user saw, a block that changed meanwhile is kept and the API answers 409.
export const deleteAvailabilityBlock = async (
  client: ApiClient,
  propertyId: number,
  id: number,
  version?: string,
): Promise<void> => {
  const path =
    `${endpoint(propertyId)}/${id}` +
    (undefined === version ? '' : `?version=${encodeURIComponent(version)}`)
  validateApiResponse(
    apiEnvelopeSchema(z.object({ deleted: z.literal(true) })),
    await client.delete(path),
    `DELETE ${path}`,
  )
}
