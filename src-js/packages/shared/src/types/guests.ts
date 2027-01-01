import type { z } from 'zod'
import type {
  guestBookingHistoryItemSchema,
  guestBookingHistoryParamsSchema,
  guestBookingHistoryResponseSchema,
  guestDetailsResponseSchema,
  guestGenderSchema,
  guestListOrderBySchema,
  guestListPaginationSchema,
  guestListParamsSchema,
  guestListResponseSchema,
  guestMutationPayloadSchema,
  guestUpdatePayloadSchema,
  guestNationalityListResponseSchema,
  guestQuickLookupItemSchema,
  guestIdDocumentInputSchema,
  guestIdDocumentSchema,
  guestSchema,
  guestStatsSchema,
} from '@shared/schemas'

export type GuestStats = z.infer<typeof guestStatsSchema>
export type Guest = z.infer<typeof guestSchema>
export type GuestDetailsResponse = z.infer<typeof guestDetailsResponseSchema>
export type GuestMutationPayload = z.infer<typeof guestMutationPayloadSchema>
export type GuestUpdatePayload = z.infer<typeof guestUpdatePayloadSchema>
export type GuestGender = z.infer<typeof guestGenderSchema>
export type GuestListPagination = z.infer<typeof guestListPaginationSchema>
export type GuestListResponse = z.infer<typeof guestListResponseSchema>
export type GuestBookingHistoryItem = z.infer<typeof guestBookingHistoryItemSchema>
export type GuestBookingHistoryParams = z.infer<typeof guestBookingHistoryParamsSchema>
export type GuestBookingHistoryResponse = z.infer<typeof guestBookingHistoryResponseSchema>
export type GuestNationalityListResponse = z.infer<typeof guestNationalityListResponseSchema>
export type GuestQuickLookupItem = z.infer<typeof guestQuickLookupItemSchema>
export type GuestListOrderBy = z.infer<typeof guestListOrderBySchema>
export type GuestListParams = z.infer<typeof guestListParamsSchema>

export type GuestIdDocument = z.infer<typeof guestIdDocumentSchema>
export type GuestIdDocumentInput = z.infer<typeof guestIdDocumentInputSchema>
