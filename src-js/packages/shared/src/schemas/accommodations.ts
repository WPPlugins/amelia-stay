import * as z from 'zod'
import { calendarServicePeriodSchema } from './calendar-actions'

export const ACCOMMODATION_BULK_MAX = 500
export const ACCOMMODATION_LIST_PAGE_SIZE = 200

export const accommodationHousekeepingStatusSchema = z.enum(['clean', 'dirty', 'inspected'])
export const accommodationLifecycleStatusSchema = z.enum(['active', 'inactive'])

export const accommodationSchema = z.object({
  id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  accommodation_type_id: z.number().int().positive(),
  accommodation_number: z.string(),
  floor: z.string().nullable(),
  housekeeping_status: accommodationHousekeepingStatusSchema,
  notes: z.string().nullable(),
  sort_order: z.number().int().nonnegative(),
  status: accommodationLifecycleStatusSchema,
  created_at: z.string().nullable(),
  updated_at: z.string().nullable(),
  accommodation_type_name: z.string().nullable().default(null),
  upcoming_booking_count: z.number().int().nonnegative().default(0),
})

export const accommodationListParamsSchema = z.object({
  page: z.number().int().positive(),
  per_page: z.number().int().positive().max(ACCOMMODATION_LIST_PAGE_SIZE),
})

const accommodationNumberSchema = z.string().trim().min(1).max(50)
const accommodationFloorSchema = z.string().trim().max(20).nullable()
const accommodationNotesSchema = z.string().trim().nullable()

export const accommodationCreatePayloadSchema = z.object({
  accommodation_type_id: z.number().int().positive(),
  accommodation_number: accommodationNumberSchema,
  floor: accommodationFloorSchema,
  notes: accommodationNotesSchema,
  housekeeping_status: accommodationHousekeepingStatusSchema,
  status: accommodationLifecycleStatusSchema,
})

export const accommodationBulkCreatePayloadSchema = z.object({
  accommodation_type_id: z.number().int().positive(),
  range: z
    .object({
      // Leading whitespace never survives server-side name trimming; trailing/inner spaces are
      // part of the generated name (`QA 101`) and must reach the API intact.
      prefix: z
        .string()
        .transform((value) => value.trimStart())
        .pipe(z.string().max(40)),
      start: z.number().int().nonnegative(),
      end: z.number().int().nonnegative(),
      floor: accommodationFloorSchema,
    })
    .refine((range) => range.end >= range.start, {
      message: 'Range end must not be before start.',
      path: ['end'],
    })
    .refine((range) => range.end - range.start + 1 <= ACCOMMODATION_BULK_MAX, {
      message: `Cannot create more than ${ACCOMMODATION_BULK_MAX} accommodations at once.`,
      path: ['end'],
    }),
})

export const accommodationBulkCreateResponseSchema = z.object({
  created_count: z.number().int().nonnegative(),
})

export const accommodationPatchPayloadSchema = z
  .object({
    accommodation_type_id: z.number().int().positive(),
    accommodation_number: accommodationNumberSchema,
    floor: accommodationFloorSchema,
    notes: accommodationNotesSchema,
    housekeeping_status: accommodationHousekeepingStatusSchema,
    status: accommodationLifecycleStatusSchema,
  })
  .partial()

export const accommodationDeleteResponseSchema = z
  .object({
    unassigned_booking_count: z.number().int().nonnegative(),
  })
  .nullable()

export const accommodationServicePeriodListParamsSchema = z.object({
  property_id: z.number().int().positive(),
  from: z.iso.date(),
  to: z.iso.date(),
})

export const accommodationServicePeriodListResponseSchema = z.object({
  items: z.array(calendarServicePeriodSchema),
})
