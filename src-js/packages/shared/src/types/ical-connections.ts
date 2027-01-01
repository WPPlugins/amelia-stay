import type * as z from 'zod'
import type { icalExternalBlockSchema } from '../schemas/ical-connections'
export type ICalExternalBlock = z.infer<typeof icalExternalBlockSchema>
