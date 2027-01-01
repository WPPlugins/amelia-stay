import { z } from 'zod'
import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import { apiEnvelopeSchema } from '../../schemas/api'
import { propertyDetailsSchema, propertyPatchSchema } from '../../schemas/properties'
import type { PropertyDetails, PropertyPatch } from '../../types/properties'

export interface PropertiesApi {
  get(propertyId: number): Promise<PropertyDetails>
  patch(propertyId: number, input: PropertyPatch): Promise<PropertyDetails>
}

const path = (propertyId: number) =>
  `admin/properties/${z.number().int().positive().parse(propertyId)}`
const envelope = apiEnvelopeSchema(propertyDetailsSchema)

export const createPropertiesHttpApi = (client: ApiClient): PropertiesApi => ({
  get: async (propertyId) =>
    validateApiResponse(envelope, await client.get(path(propertyId)), 'property read').data,
  patch: async (propertyId, input) =>
    validateApiResponse(
      envelope,
      await client.patch(path(propertyId), propertyPatchSchema.parse(input)),
      'property patch',
    ).data,
})
