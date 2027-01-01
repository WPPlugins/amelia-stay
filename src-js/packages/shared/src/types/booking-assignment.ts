import type * as z from 'zod'
import type {
  bookingAssignmentIssueSchema,
  bookingAssignmentOptionSchema,
  bookingAssignmentOptionsResponseSchema,
  bookingAssignmentRequestSchema,
  bookingAssignmentResponseSchema,
  bookingAssignmentSummarySchema,
  bookingAutoAssignmentCommitProposalSchema,
  bookingAutoAssignmentCommitRequestSchema,
  bookingAutoAssignmentCommitResponseSchema,
  bookingAutoAssignmentPreviewRequestSchema,
  bookingAutoAssignmentPreviewSchema,
  bookingAutoAssignmentProposalSchema,
  bookingAutoAssignmentResultItemSchema,
  bookingAutoAssignmentSkipSchema,
  unassignedBookingListParamsSchema,
  unassignedBookingListResponseSchema,
  unassignedBookingSchema,
} from '../schemas/booking-assignment'

export type BookingAssignmentIssue = z.infer<typeof bookingAssignmentIssueSchema>
export type BookingAssignmentOption = z.infer<typeof bookingAssignmentOptionSchema>
export type BookingAssignmentOptionsResponse = z.infer<
  typeof bookingAssignmentOptionsResponseSchema
>
export type BookingAssignmentRequest = z.infer<typeof bookingAssignmentRequestSchema>
export type BookingAssignmentResponse = z.infer<typeof bookingAssignmentResponseSchema>
export type BookingAssignmentSummary = z.infer<typeof bookingAssignmentSummarySchema>
export type BookingAutoAssignmentCommitProposal = z.infer<
  typeof bookingAutoAssignmentCommitProposalSchema
>
export type BookingAutoAssignmentCommitRequest = z.infer<
  typeof bookingAutoAssignmentCommitRequestSchema
>
export type BookingAutoAssignmentCommitResponse = z.infer<
  typeof bookingAutoAssignmentCommitResponseSchema
>
export type BookingAutoAssignmentPreviewRequest = z.infer<
  typeof bookingAutoAssignmentPreviewRequestSchema
>
export type BookingAutoAssignmentPreview = z.infer<typeof bookingAutoAssignmentPreviewSchema>
export type BookingAutoAssignmentProposal = z.infer<typeof bookingAutoAssignmentProposalSchema>
export type BookingAutoAssignmentResultItem = z.infer<typeof bookingAutoAssignmentResultItemSchema>
export type BookingAutoAssignmentSkip = z.infer<typeof bookingAutoAssignmentSkipSchema>
export type UnassignedBooking = z.infer<typeof unassignedBookingSchema>
export type UnassignedBookingListParams = z.infer<typeof unassignedBookingListParamsSchema>
export type UnassignedBookingListResponse = z.infer<typeof unassignedBookingListResponseSchema>
