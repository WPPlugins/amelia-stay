import * as z from 'zod'

export const calendarStatusSchema = z.enum([
  'confirmed_paid',
  'confirmed_balance_due',
  'tentative',
  'checked_in',
  'checked_out',
  'cancelled',
  'no_show',
  'out_of_order',
  'out_of_service',
])

export const calendarBookingSourceSchema = z.enum(['online', 'manual', 'phone', 'ical'])

export const calendarBaseRatePlanSchema = z.discriminatedUnion('status', [
  z.object({
    status: z.literal('resolved'),
    rate_plan_id: z.number().int().positive(),
    rate_plan_name: z.string(),
  }),
  z.object({ status: z.literal('no_root') }),
  z.object({ status: z.literal('multiple_roots') }),
])

export const calendarDailyStatisticSchema = z.object({
  date: z.iso.date(),
  rooms_left: z.number().int().nonnegative(),
  physical_overbooked_rooms: z.number().int().nonnegative().optional(),
  occupied_rooms: z.number().int().nonnegative(),
  external_block_units: z.number().int().nonnegative().optional(),
  sellable_rooms: z.number().int().nonnegative(),
  occupancy_percent: z.number().nonnegative().nullable(),
  base_nightly_rate: z
    .object({
      amount_cents: z.number().int().nonnegative(),
      currency: z.string().length(3),
    })
    .nullable(),
})

export const calendarAccommodationSchema = z.object({
  id: z.number().int().positive(),
  accommodation_number: z.string(),
  floor: z.string().nullable(),
  housekeeping_status: z.enum(['clean', 'dirty', 'inspected']),
})

export const calendarAccommodationTypeSchema = z.object({
  id: z.number().int().positive(),
  name: z.string(),
  base_occupancy: z.number().int().positive(),
  max_occupancy: z.number().int().positive(),
  max_adults: z.number().int().positive(),
  max_children: z.number().int().nonnegative(),
  buffer_nights_before: z.number().int().nonnegative(),
  buffer_nights_after: z.number().int().nonnegative(),
  accommodations: z.array(calendarAccommodationSchema),
  daily_statistics: z.array(calendarDailyStatisticSchema),
})

export const calendarBookingEventSchema = z.object({
  kind: z.literal('booking'),
  id: z.number().int().positive(),
  booking_number: z.string(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  guest_id: z.number().int().positive(),
  guest_name: z.string(),
  start_date: z.iso.date(),
  end_date: z.iso.date(),
  booking_status: z.enum([
    'tentative',
    'confirmed',
    'checked_in',
    'checked_out',
    'cancelled',
    'no_show',
  ]),
  calendar_status: calendarStatusSchema.exclude(['out_of_order', 'out_of_service']),
  payment_condition: z.string(),
  paid_amount_cents: z.number().int().nonnegative(),
  refunded_amount_cents: z.number().int().nonnegative(),
  net_collected_cents: z.number().int().nonnegative(),
  balance_due_cents: z.number().int().nonnegative(),
  total_amount_cents: z.number().int().nonnegative(),
  currency: z.string().length(3),
  source: calendarBookingSourceSchema,
  hold_expires_at: z.string().nullable(),
})

export const calendarServicePeriodEventSchema = z.object({
  kind: z.literal('service_period'),
  id: z.number().int().positive(),
  accommodation_id: z.number().int().positive(),
  calendar_status: z.enum(['out_of_order', 'out_of_service']),
  service_status: z.enum(['out_of_order', 'out_of_service']),
  inventory_impact: z.enum(['blocked', 'advisory']),
  reason: z.enum(['owner_block', 'maintenance', 'damage', 'renovation', 'other']),
  notes: z.string().nullable(),
  start_date: z.iso.date(),
  end_date: z.iso.date().nullable(),
  booking_conflicts: z.array(z.number().int().positive()),
})

// A blocked-dates event.
export const calendarIcalBlockEventSchema = z.object({
  kind: z.literal('ical_block'),
  id: z.number().int().positive(),
  source: z.enum(['manual', 'ical']).optional(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive().nullable(),
  start_date: z.iso.date(),
  end_date: z.iso.date(),
  notes: z.string().nullable().optional(),
  version: z.string().optional(),
})

export const calendarRoomConflictSchema = z.object({
  date: z.iso.date(),
  accommodation_id: z.number().int().positive(),
  excess_units: z.number().int().positive(),
})

export const calendarTimelineEventSchema = z.discriminatedUnion('kind', [
  calendarBookingEventSchema,
  calendarServicePeriodEventSchema,
  calendarIcalBlockEventSchema,
])

export const calendarOverbookingConflictSchema = z.object({
  date: z.iso.date(),
  accommodation_type_id: z.number().int().positive(),
  excess_units: z.number().int().positive(),
})

export const calendarRatePlanOptionSchema = z.object({
  id: z.number().int().positive(),
  name: z.string(),
  parent_rate_plan_id: z.number().int().positive().nullable(),
})

export const calendarTimelineResponseSchema = z.object({
  range: z.object({
    from: z.iso.date(),
    to: z.iso.date(),
  }),
  base_rate_plan: calendarBaseRatePlanSchema,
  rate_plans: z.array(calendarRatePlanOptionSchema).default([]),
  accommodation_types: z.array(calendarAccommodationTypeSchema),
  unassigned_booking_ids: z.array(z.number().int().positive()),
  overbooking_conflicts: z.array(calendarOverbookingConflictSchema),
  events: z.array(calendarTimelineEventSchema),
})

export const calendarConflictsResponseSchema = z.object({
  room_conflicts: z.array(calendarRoomConflictSchema),
  attention: z
    .array(
      z.object({
        id: z.number().int(),
        issues: z.array(z.enum(['unassigned', 'on_hold', 'calendar_conflict', 'transfer_overdue'])),
        urgency: z.string(),
        check_in: z.string(),
      }),
    )
    .optional(),
  events: z.array(calendarTimelineEventSchema),
  overbooking_conflicts: z.array(calendarOverbookingConflictSchema),
})
