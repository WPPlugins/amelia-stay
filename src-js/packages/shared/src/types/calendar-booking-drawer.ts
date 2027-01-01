import type * as z from 'zod'
import type {
  calendarBookingAuditItemSchema,
  calendarBookingAuditLogSchema,
  calendarBookingActionCapabilitySchema,
  calendarBookingActionUnavailableReasonSchema,
  calendarBookingActionWarningSchema,
  calendarBookingAvailableActionsSchema,
  calendarBookingDrawerDetailSchema,
  calendarBookingDrawerItemSchema,
  calendarBookingDrawerStatusSchema,
  calendarBookingPaymentStateSchema,
  calendarBookingPaymentSummarySchema,
  calendarBookingEditableFieldSchema,
  calendarBookingEditPolicySchema,
  calendarBookingEditTargetSchema,
  calendarBookingEditRequestSchema,
  calendarBookingEditCommitRequestSchema,
  calendarBookingEditIssueSchema,
  calendarBookingEditPriceChangeSchema,
  calendarBookingEditPaymentImpactSchema,
  calendarBookingEditPreviewSchema,
  calendarBookingEditCommitResponseSchema,
  calendarBookingLifecycleResponseSchema,
  calendarBookingLifecycleSummarySchema,
  calendarBookingConflictSchema,
  calendarBookingConflictResolutionSchema,
  calendarBookingServicePeriodConflictSchema,
  calendarBookingBookingConflictSchema,
} from '../schemas/calendar-booking-drawer'

export type CalendarBookingDrawerStatus = z.infer<typeof calendarBookingDrawerStatusSchema>
export type CalendarBookingActionUnavailableReason = z.infer<
  typeof calendarBookingActionUnavailableReasonSchema
>
export type CalendarBookingActionWarning = z.infer<typeof calendarBookingActionWarningSchema>
export type CalendarBookingActionCapability = z.infer<typeof calendarBookingActionCapabilitySchema>
export type CalendarBookingAvailableActions = z.infer<typeof calendarBookingAvailableActionsSchema>
export type CalendarBookingDrawerDetail = z.infer<typeof calendarBookingDrawerDetailSchema>
export type CalendarRemovedDiscount = NonNullable<
  CalendarBookingEditPriceChange['removed_discounts']
>[number]
export type CalendarBookingCoupon = NonNullable<CalendarBookingDrawerDetail['coupon']>
export type CalendarBookingDrawerItem = z.infer<typeof calendarBookingDrawerItemSchema>
export type CalendarBookingPaymentState = z.infer<typeof calendarBookingPaymentStateSchema>
export type CalendarBookingPaymentSummary = z.infer<typeof calendarBookingPaymentSummarySchema>
export type CalendarBookingEditableField = z.infer<typeof calendarBookingEditableFieldSchema>
export type CalendarBookingEditPolicy = z.infer<typeof calendarBookingEditPolicySchema>
export type CalendarBookingEditTarget = z.infer<typeof calendarBookingEditTargetSchema>
export type CalendarBookingEditRequest = z.infer<typeof calendarBookingEditRequestSchema>
export type CalendarBookingEditCommitRequest = z.infer<
  typeof calendarBookingEditCommitRequestSchema
>
export type CalendarBookingEditIssue = z.infer<typeof calendarBookingEditIssueSchema>
export type CalendarBookingEditPriceChange = z.infer<typeof calendarBookingEditPriceChangeSchema>
export type CalendarBookingEditPaymentImpact = z.infer<
  typeof calendarBookingEditPaymentImpactSchema
>
export type CalendarBookingEditPreview = z.infer<typeof calendarBookingEditPreviewSchema>
export type CalendarBookingEditCommitResponse = z.infer<
  typeof calendarBookingEditCommitResponseSchema
>
export type CalendarBookingAuditItem = z.infer<typeof calendarBookingAuditItemSchema>
export type CalendarBookingAuditLog = z.infer<typeof calendarBookingAuditLogSchema>
export type CalendarBookingLifecycleSummary = z.infer<typeof calendarBookingLifecycleSummarySchema>
export type CalendarBookingLifecycleResponse = z.infer<
  typeof calendarBookingLifecycleResponseSchema
>
export type CalendarBookingConflict = z.infer<typeof calendarBookingConflictSchema>
export type CalendarBookingConflictResolution = z.infer<
  typeof calendarBookingConflictResolutionSchema
>
export type CalendarBookingServicePeriodConflict = z.infer<
  typeof calendarBookingServicePeriodConflictSchema
>
export type CalendarBookingBookingConflict = z.infer<typeof calendarBookingBookingConflictSchema>

export type CalendarBookingLifecycleAction = 'confirm' | 'check-in' | 'check-out'
