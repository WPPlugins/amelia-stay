import type * as z from 'zod'
import type {
  calendarPreferencesResponseSchema,
  calendarPreferencesSchema,
  calendarPreferencesUpdatePayloadSchema,
  calendarRangeSchema,
} from '../schemas/calendar-preferences'

export type CalendarRange = z.infer<typeof calendarRangeSchema>
export type CalendarPreferences = z.infer<typeof calendarPreferencesSchema>
export type CalendarPreferencesResponse = z.infer<typeof calendarPreferencesResponseSchema>
export type CalendarPreferencesUpdatePayload = z.infer<
  typeof calendarPreferencesUpdatePayloadSchema
>
