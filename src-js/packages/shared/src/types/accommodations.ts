import type * as z from 'zod'
import type {
  accommodationBulkCreatePayloadSchema,
  accommodationBulkCreateResponseSchema,
  accommodationCreatePayloadSchema,
  accommodationDeleteResponseSchema,
  accommodationHousekeepingStatusSchema,
  accommodationLifecycleStatusSchema,
  accommodationPatchPayloadSchema,
  accommodationSchema,
  accommodationServicePeriodListParamsSchema,
} from '../schemas/accommodations'
import type { calendarServicePeriodSchema } from '../schemas/calendar-actions'

export type Accommodation = z.infer<typeof accommodationSchema>
export type AccommodationHousekeepingStatus = z.infer<typeof accommodationHousekeepingStatusSchema>
export type AccommodationLifecycleStatus = z.infer<typeof accommodationLifecycleStatusSchema>
export type AccommodationCreatePayload = z.infer<typeof accommodationCreatePayloadSchema>
export type AccommodationBulkCreatePayload = z.infer<typeof accommodationBulkCreatePayloadSchema>
export type AccommodationBulkCreateResponse = z.infer<typeof accommodationBulkCreateResponseSchema>
export type AccommodationPatchPayload = z.infer<typeof accommodationPatchPayloadSchema>
export type AccommodationDeleteResponse = z.infer<typeof accommodationDeleteResponseSchema>
export type AccommodationServicePeriod = z.infer<typeof calendarServicePeriodSchema>
export type AccommodationServicePeriodListParams = z.infer<
  typeof accommodationServicePeriodListParamsSchema
>
