import * as z from 'zod'

export const calendarRangeSchema = z.enum(['four_days', 'one_week', 'two_weeks', 'three_weeks'])

export const calendarPreferencesSchema = z.object({
  occupancy_percentage: z.boolean(),
  room_type_availability: z.boolean(),
  base_room_rate: z.boolean(),
  base_rate_plan_ids: z
    .union([z.record(z.string().regex(/^[1-9]\d*$/), z.number().int().positive()), z.tuple([])])
    .transform((value): Record<string, number> => Object.fromEntries(Object.entries(value)))
    .default({}),
  booking_source_icon: z.boolean(),
  stay_length: z.boolean(),
  default_range: calendarRangeSchema,
  highlight_today: z.boolean(),
  highlight_weekends: z.boolean(),
  remember_status_filters: z.boolean(),
  remember_expanded_room_types: z.boolean(),
  keyboard_shortcuts: z.boolean(),
})

export const calendarPreferencesResponseSchema = z.object({
  preferences: calendarPreferencesSchema,
})

export const calendarPreferencesUpdatePayloadSchema = z.object({
  preferences: calendarPreferencesSchema,
})

export const DEFAULT_CALENDAR_PREFERENCES: z.infer<typeof calendarPreferencesSchema> = {
  occupancy_percentage: true,
  room_type_availability: true,
  base_room_rate: true,
  base_rate_plan_ids: {},
  booking_source_icon: true,
  stay_length: true,
  default_range: 'two_weeks',
  highlight_today: true,
  highlight_weekends: true,
  remember_status_filters: true,
  remember_expanded_room_types: false,
  keyboard_shortcuts: true,
}
