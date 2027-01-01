import * as z from 'zod'

// Blocked dates that stop an assignment.
export const icalExternalBlockSchema = z.object({
  id: z.number().int().nullable().optional(),
  start_date: z.iso.date(),
  end_date: z.iso.date(),
})
export const icalExternalBlocksSchema = icalExternalBlockSchema.array()
