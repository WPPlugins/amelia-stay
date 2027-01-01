import type { z } from 'zod'
import type {
  accommodationTypeAmenitySchema,
  accommodationTypeBedConfigurationSchema,
  accommodationTypeBedSchema,
  accommodationTypeBedTypeSchema,
  accommodationTypeDetailSchema,
  accommodationTypeDetailsMutationPayloadSchema,
  accommodationTypeListItemSchema,
  accommodationTypeListOrderBySchema,
  accommodationTypeListOrderSchema,
  accommodationTypeListParamsSchema,
  accommodationTypeListResponseSchema,
  accommodationTypeManageMutationPayloadSchema,
  accommodationTypePhotoMutationSchema,
  accommodationTypePhotoSchema,
  accommodationTypeReorderPayloadSchema,
  accommodationTypeSchema,
  accommodationTypeStatusSchema,
} from '@shared/schemas'

export type AccommodationType = z.infer<typeof accommodationTypeSchema>
export type AccommodationTypeAmenity = z.infer<typeof accommodationTypeAmenitySchema>
export type AccommodationTypeBed = z.infer<typeof accommodationTypeBedSchema>
export type AccommodationTypeBedConfiguration = z.infer<
  typeof accommodationTypeBedConfigurationSchema
>
export type AccommodationTypeBedType = z.infer<typeof accommodationTypeBedTypeSchema>
export type AccommodationTypeDetail = z.infer<typeof accommodationTypeDetailSchema>
export type AccommodationTypeDetailsMutationPayload = z.infer<
  typeof accommodationTypeDetailsMutationPayloadSchema
>
export type AccommodationTypeListItem = z.infer<typeof accommodationTypeListItemSchema>
export type AccommodationTypeListOrder = z.infer<typeof accommodationTypeListOrderSchema>
export type AccommodationTypeListOrderBy = z.infer<typeof accommodationTypeListOrderBySchema>
export type AccommodationTypeReorderPayload = z.infer<typeof accommodationTypeReorderPayloadSchema>
export type AccommodationTypeStatus = z.infer<typeof accommodationTypeStatusSchema>
export type AccommodationTypeListParams = z.infer<typeof accommodationTypeListParamsSchema>
export type AccommodationTypeListResponse = z.infer<typeof accommodationTypeListResponseSchema>
export type AccommodationTypeManageMutationPayload = z.infer<
  typeof accommodationTypeManageMutationPayloadSchema
>
export type AccommodationTypePhoto = z.infer<typeof accommodationTypePhotoSchema>
export type AccommodationTypePhotoMutation = z.infer<typeof accommodationTypePhotoMutationSchema>
