import { losPricingFields } from './los-discount'
import * as z from 'zod'
import {
  calendarBookingDrawerStatusSchema,
  calendarBookingAvailableActionsSchema,
  calendarBookingEditPolicySchema,
  calendarBookingPaymentSummarySchema,
  calendarBookingPaymentStateSchema,
} from './calendar-booking-drawer'

export const bookingListOptionsSchema = z.object({
  accommodation_types: z.array(z.object({ id: z.number().int().positive(), name: z.string() })),
})

export const bookingViewCountsSchema = z.object({
  upcoming: z.number().int().nonnegative(),
  in_house: z.number().int().nonnegative(),
  needs_action: z.number().int().nonnegative(),
  past: z.number().int().nonnegative(),
  all: z.number().int().nonnegative(),
})

export const bookingListItemSchema = z.object({
  id: z.number().int().positive(),
  cancellation_reason: z.string().nullable().optional(),
  hold_expires_at: z.string().nullable(),
  nights: z.number().int().nonnegative(),
  available_actions: calendarBookingAvailableActionsSchema,
  edit_policy: calendarBookingEditPolicySchema,
  retained_cents: z.number().int().nonnegative(),
  property_id: z.number().int().positive(),
  guest_id: z.number().int(),
  booking_number: z.string(),
  guest: z.object({
    id: z.number().int(),
    name: z.string().nullable(),
    email: z.string().nullable(),
  }),
  status: calendarBookingDrawerStatusSchema,
  check_in: z.string(),
  check_out: z.string(),
  accommodation_type_id: z.number().int(),
  accommodation_id: z.number().int().nullable(),
  accommodation_type_name: z.string().nullable(),
  accommodation_number: z.string().nullable(),
  adults: z.number().int(),
  children: z.number().int(),
  accommodation_type: z.object({ id: z.number().int(), name: z.string().nullable() }),
  accommodation: z.object({ id: z.number().int(), number: z.string().nullable() }).nullable(),
  total_cents: z.number().int(),
  paid_cents: z.number().int().nonnegative(),
  balance_due_cents: z.number().int().nonnegative(),
  payment_state: calendarBookingPaymentStateSchema,
  ...losPricingFields,
  total_amount_cents: z.number().int(),
  currency: z.string(),
  source: z.string(),
  created_at: z.string(),
  payment_summary: calendarBookingPaymentSummarySchema,
})

export const bookingListPageSchema = z.object({
  items: z.array(bookingListItemSchema),
  view_counts: bookingViewCountsSchema,
  facet_counts: z
    .object({
      status: z.record(z.string(), z.number().int().nonnegative()),
      issue: z.record(z.string(), z.number().int().nonnegative()),
    })
    .optional(),
  total: z.number().int().nonnegative(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
})
