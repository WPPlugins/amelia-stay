import type { z } from 'zod'
import type {
  propertyDetailsSchema,
  propertyGeneralDetailsSchema,
  propertyGeneralInputSchema,
  propertyPatchSchema,
} from '../schemas/properties'

export type PropertyDetails = z.infer<typeof propertyDetailsSchema>

export type PropertyGeneralDetails = z.infer<typeof propertyGeneralDetailsSchema>
export type PropertyGeneralInput = z.infer<typeof propertyGeneralInputSchema>
export type PropertyPatch = z.infer<typeof propertyPatchSchema>
