import * as z from 'zod'
import { calendarBookingLifecycleSummarySchema } from './calendar-booking-drawer'
import { calendarBookingSourceSchema } from './calendar'

const utcVersionSchema = z.string().regex(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/)

export const bookingAssignmentIssueSchema = z.object({
  code: z.string(),
  message: z.string(),
})

export const bookingAssignmentSummarySchema = z.object({
  state: z.enum(['assignable', 'warning_only', 'blocked']),
  assignable_count: z.number().int().nonnegative(),
  warning_count: z.number().int().nonnegative(),
  blocked_count: z.number().int().nonnegative(),
  recommended_accommodation: z
    .object({
      id: z.number().int().positive(),
      number: z.string(),
    })
    .nullable(),
})

export const unassignedBookingSchema = z.object({
  id: z.number().int().positive(),
  booking_number: z.string(),
  version: utcVersionSchema,
  guest: z.object({
    id: z.number().int().positive(),
    name: z.string().nullable(),
  }),
  accommodation_type: z.object({
    id: z.number().int().positive(),
    name: z.string(),
  }),
  check_in: z.iso.date(),
  check_out: z.iso.date(),
  nights: z.number().int().positive(),
  status: z.enum(['tentative', 'confirmed', 'checked_in']),
  source: calendarBookingSourceSchema,
  assignment_summary: bookingAssignmentSummarySchema,
})

export const unassignedBookingListParamsSchema = z.object({
  property_id: z.number().int().positive(),
  search: z.string().optional(),
  accommodation_type_id: z.number().int().positive().optional(),
  status: z.enum(['tentative', 'confirmed', 'checked_in']).optional(),
  check_in_date: z.iso.date().optional(),
  page: z.number().int().positive().optional(),
  per_page: z.number().int().min(1).max(100).optional(),
  order_by: z.enum(['check_in', 'booking_number', 'created_at']).optional(),
  order_dir: z.enum(['ASC', 'DESC']).optional(),
})

export const unassignedBookingListResponseSchema = z.object({
  items: z.array(unassignedBookingSchema),
  total: z.number().int().nonnegative(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  summary: z.object({
    total: z.number().int().nonnegative(),
    arriving_today: z.number().int().nonnegative(),
    auto_assignable: z.number().int().nonnegative().nullable(),
  }),
})

export const bookingAssignmentOptionSchema = z.object({
  accommodation_id: z.number().int().positive(),
  accommodation_number: z.string(),
  floor: z.string().nullable(),
  housekeeping_status: z.enum(['inspected', 'clean', 'dirty']),
  eligibility: z.enum(['assignable', 'warning', 'blocked']),
  reasons: z.array(bookingAssignmentIssueSchema),
  warnings: z.array(bookingAssignmentIssueSchema),
  rank: z.number().int().positive().nullable(),
  recommended: z.boolean(),
  auto_assignable: z.boolean(),
  ranking_reasons: z.array(z.string()),
})

export const bookingAssignmentOptionsResponseSchema = z.object({
  ranking_strategy: z.literal('operational_readiness_v1'),
  booking: z.object({
    id: z.number().int().positive(),
    accommodation_type_id: z.number().int().positive(),
    current_accommodation_id: z.number().int().positive().nullable(),
    check_in: z.iso.date(),
    check_out: z.iso.date(),
    version: utcVersionSchema,
  }),
  options: z.array(bookingAssignmentOptionSchema),
})

export const bookingAssignmentRequestSchema = z.object({
  property_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive(),
  expected_version: utcVersionSchema,
})

export const bookingAssignmentResponseSchema = z.object({
  booking: calendarBookingLifecycleSummarySchema.extend({ version: utcVersionSchema }),
  warnings: z.array(bookingAssignmentIssueSchema),
})

export const bookingAutoAssignmentProposalSchema = z.object({
  booking_id: z.number().int().positive(),
  booking_number: z.string(),
  expected_version: utcVersionSchema,
  accommodation_id: z.number().int().positive(),
  accommodation_number: z.string(),
  rank: z.number().int().positive(),
  ranking_reasons: z.array(z.string()),
})

export const bookingAutoAssignmentSkipSchema = z.object({
  booking_id: z.number().int().positive(),
  booking_number: z.string().optional(),
  code: z.string(),
  message: z.string(),
})

export const bookingAutoAssignmentPreviewRequestSchema = z.object({
  property_id: z.number().int().positive(),
  booking_ids: z.array(z.number().int().positive()).min(1).max(250).optional(),
})

export const bookingAutoAssignmentPreviewSchema = z.object({
  outcome: z.enum(['ready', 'partial', 'none']),
  ranking_strategy: z.literal('operational_readiness_v1'),
  summary: z.object({
    requested: z.number().int().nonnegative(),
    proposed: z.number().int().nonnegative(),
    skipped: z.number().int().nonnegative(),
  }),
  proposals: z.array(bookingAutoAssignmentProposalSchema),
  skipped: z.array(bookingAutoAssignmentSkipSchema),
  version_token: z.string().nullable(),
})

export const bookingAutoAssignmentCommitProposalSchema = bookingAutoAssignmentProposalSchema.pick({
  booking_id: true,
  accommodation_id: true,
  expected_version: true,
})

export const bookingAutoAssignmentCommitRequestSchema = z.object({
  property_id: z.number().int().positive(),
  version_token: z.string().min(1),
  proposals: z.array(bookingAutoAssignmentCommitProposalSchema).min(1).max(250),
})

export const bookingAutoAssignmentResultItemSchema = z.object({
  booking_id: z.number().int().positive(),
  accommodation_id: z.number().int().positive(),
  version: utcVersionSchema,
})

export const bookingAutoAssignmentCommitResponseSchema = z.object({
  outcome: z.enum(['complete', 'partial', 'none']),
  summary: z.object({
    requested: z.number().int().nonnegative(),
    assigned: z.number().int().nonnegative(),
    unchanged: z.number().int().nonnegative(),
    skipped: z.number().int().nonnegative(),
  }),
  assigned: z.array(bookingAutoAssignmentResultItemSchema),
  unchanged: z.array(bookingAutoAssignmentResultItemSchema),
  skipped: z.array(bookingAutoAssignmentSkipSchema),
})
