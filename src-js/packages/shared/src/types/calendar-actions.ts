import type * as z from 'zod'
import type {
  bookingPreviewViolationSchema,
  calendarActionWarningSchema,
  calendarBookingChargeLineSchema,
  calendarBookingCreatePayloadSchema,
  calendarBookingCreateResponseSchema,
  calendarBookingNightlyRateSchema,
  calendarBookingPricePreviewRequestSchema,
  calendarBookingPricePreviewSchema,
  calendarRatePlanOptionSchema,
  calendarServicePeriodCreatePayloadSchema,
  calendarServicePeriodCreateResponseSchema,
  calendarServicePeriodDeleteResponseSchema,
  calendarServicePeriodDrawerDetailSchema,
  calendarServicePeriodUpdatePayloadSchema,
  calendarServicePeriodUpdateResponseSchema,
  calendarChangeCommitRequestSchema,
  calendarChangeCommitResponseSchema,
  calendarChangeIssueSchema,
  calendarChangePreviewRequestSchema,
  calendarChangePreviewSchema,
  calendarChangePriceSchema,
  calendarChangeTargetSchema,
} from '../schemas/calendar-actions'

export type CalendarActionWarning = z.infer<typeof calendarActionWarningSchema>
export type CalendarBookingChargeLine = z.infer<typeof calendarBookingChargeLineSchema>
export type CalendarBookingNightlyRate = z.infer<typeof calendarBookingNightlyRateSchema>
export type CalendarBookingPricePreviewRequest = z.infer<
  typeof calendarBookingPricePreviewRequestSchema
>
export type CalendarBookingPricePreview = z.infer<typeof calendarBookingPricePreviewSchema>
export type BookingPreviewViolation = z.infer<typeof bookingPreviewViolationSchema>
export type CalendarRatePlanOption = z.infer<typeof calendarRatePlanOptionSchema>
export type CalendarBookingCreatePayload = z.infer<typeof calendarBookingCreatePayloadSchema>
export type CalendarBookingCreateResponse = z.infer<typeof calendarBookingCreateResponseSchema>
export type CalendarServicePeriodCreatePayload = z.infer<
  typeof calendarServicePeriodCreatePayloadSchema
>
export type CalendarServicePeriodCreateResponse = z.infer<
  typeof calendarServicePeriodCreateResponseSchema
>
export type CalendarServicePeriodDeleteResponse = z.infer<
  typeof calendarServicePeriodDeleteResponseSchema
>
export type CalendarServicePeriodDrawerDetail = z.infer<
  typeof calendarServicePeriodDrawerDetailSchema
>
export type CalendarServicePeriodUpdatePayload = z.infer<
  typeof calendarServicePeriodUpdatePayloadSchema
>
export type CalendarServicePeriodUpdateResponse = z.infer<
  typeof calendarServicePeriodUpdateResponseSchema
>
export type CalendarChangeTarget = z.infer<typeof calendarChangeTargetSchema>
export type CalendarChangeIssue = z.infer<typeof calendarChangeIssueSchema>
export type CalendarChangePrice = z.infer<typeof calendarChangePriceSchema>
export type CalendarChangePreviewRequest = z.infer<typeof calendarChangePreviewRequestSchema>
export type CalendarChangePreview = z.infer<typeof calendarChangePreviewSchema>
export type CalendarChangeCommitRequest = z.infer<typeof calendarChangeCommitRequestSchema>
export type CalendarChangeCommitResponse = z.infer<typeof calendarChangeCommitResponseSchema>
