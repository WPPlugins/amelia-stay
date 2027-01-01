import type { z } from 'zod'
import type {
  rateCalendarSchema,
  rateCalendarCellSchema,
  pricingPreviewSchema,
} from '../schemas/pricing'

export type RateCalendar = z.infer<typeof rateCalendarSchema>
export type RateCalendarCell = z.infer<typeof rateCalendarCellSchema>
export interface RateCalendarParams {
  start_date: string
  end_date: string
  accommodation_type_ids?: number[]
  rate_plan_ids?: number[]
  include_occupancy?: boolean
}

export type PricingPreview = z.infer<typeof pricingPreviewSchema>
export type DerivedOverrideRequest = {
  rate_plan_id: number
  accommodation_type_id: number
  date: string
} & ({ action: 'set_override'; amount_cents: number } | { action: 'restore' })
export interface PricingPrecondition {
  revision: string
  operation_id: string
}

export type RestrictionEdit<T> = { action: 'keep' | 'clear' } | { action: 'set'; value: T }
export type PricingWeekday =
  | 'monday'
  | 'tuesday'
  | 'wednesday'
  | 'thursday'
  | 'friday'
  | 'saturday'
  | 'sunday'
export interface PricingRestrictionEdits {
  min_los?: RestrictionEdit<number>
  max_los?: RestrictionEdit<number>
  cta?: RestrictionEdit<boolean>
  ctd?: RestrictionEdit<boolean>
  stop_sell?: RestrictionEdit<boolean>
}
/** One date of one accommodation type: its price for one rate plan and its availability rules. */
export interface DatePricingRequest {
  rate_plan_id: number
  accommodation_type_id: number
  date: string
  amount_cents?: number | null
  restriction_scope?: 'plan' | 'type'
  restrictions?: PricingRestrictionEdits
}
