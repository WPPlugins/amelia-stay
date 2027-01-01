import type { z } from 'zod'
import type {
  amenityAssignmentSchema,
  amenityApplicabilitySchema,
  amenityAssignableToSchema,
  amenityCategorySchema,
  amenityListOrderBySchema,
  amenityListOrderSchema,
  amenityListParamsSchema,
  amenityListResponseSchema,
  amenityMutationPayloadSchema,
  amenityPaginationSchema,
  amenitySchema,
} from '@shared/schemas'

export type AmenityAssignment = z.infer<typeof amenityAssignmentSchema>
export type AmenityApplicability = z.infer<typeof amenityApplicabilitySchema>
export type AmenityAssignableTo = z.infer<typeof amenityAssignableToSchema>
export type AmenityCategory = z.infer<typeof amenityCategorySchema>
export type Amenity = z.infer<typeof amenitySchema>
export type AmenityListOrderBy = z.infer<typeof amenityListOrderBySchema>
export type AmenityListOrder = z.infer<typeof amenityListOrderSchema>
export type AmenityListParams = z.infer<typeof amenityListParamsSchema>
export type AmenityListResponse = z.infer<typeof amenityListResponseSchema>
export type AmenityMutationPayload = z.infer<typeof amenityMutationPayloadSchema>
export type AmenityPagination = z.infer<typeof amenityPaginationSchema>
