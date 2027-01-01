import type * as z from 'zod'
import type {
  calendarConflictsResponseSchema,
  calendarAccommodationSchema,
  calendarAccommodationTypeSchema,
  calendarBaseRatePlanSchema,
  calendarRatePlanOptionSchema,
  calendarBookingEventSchema,
  calendarIcalBlockEventSchema,
  calendarRoomConflictSchema,
  calendarBookingSourceSchema,
  calendarDailyStatisticSchema,
  calendarOverbookingConflictSchema,
  calendarServicePeriodEventSchema,
  calendarStatusSchema,
  calendarTimelineEventSchema,
  calendarTimelineResponseSchema,
} from '../schemas/calendar'

export type CalendarStatus = z.infer<typeof calendarStatusSchema>
export type CalendarBookingSource = z.infer<typeof calendarBookingSourceSchema>
export type CalendarBaseRatePlan = z.infer<typeof calendarBaseRatePlanSchema>
export type CalendarRatePlanOption = z.infer<typeof calendarRatePlanOptionSchema>
export type CalendarDailyStatistic = z.infer<typeof calendarDailyStatisticSchema>
export type CalendarAccommodation = z.infer<typeof calendarAccommodationSchema>
export type CalendarAccommodationType = z.infer<typeof calendarAccommodationTypeSchema>
export type CalendarBookingEvent = z.infer<typeof calendarBookingEventSchema>
export type CalendarServicePeriodEvent = z.infer<typeof calendarServicePeriodEventSchema>
export type CalendarIcalBlockEvent = z.infer<typeof calendarIcalBlockEventSchema>
export type CalendarRoomConflict = z.infer<typeof calendarRoomConflictSchema>
export type CalendarTimelineEvent = z.infer<typeof calendarTimelineEventSchema>
export type CalendarOverbookingConflict = z.infer<typeof calendarOverbookingConflictSchema>
export type CalendarTimelineResponse = z.infer<typeof calendarTimelineResponseSchema>

export interface CalendarTimelineParams {
  property_id: number
  from: string
  to: string
  statuses?: CalendarStatus[]
  rate_plan_id?: number
}

export type CalendarConflictsResponse = z.infer<typeof calendarConflictsResponseSchema>
