import type * as z from 'zod'
import type { bookingListItemSchema, bookingListPageSchema } from '../schemas/bookings'

export type BookingListItem = z.infer<typeof bookingListItemSchema>
export type BookingView = 'upcoming' | 'in_house' | 'needs_action' | 'past' | 'all'
export type BookingDateType = 'check_in' | 'check_out' | 'stay' | 'created_at'
export type BookingListSort =
  | 'booking_number'
  | 'status'
  | 'total_amount_cents'
  | 'check_in'
  | 'check_out'
  | 'created_at'
  | 'guest'
  | 'payment_state'
  | 'urgency'
export interface BookingListParams {
  view?: BookingView
  payment_state?: string[]
  source?: string[]
  issue?: string[]
  property_id: number
  search: string
  statuses: string[]
  accommodation_type_ids: number[]
  date_type: BookingDateType
  date_from: string
  date_to: string
  page: number
  per_page: number
  order_by: BookingListSort
  order_dir: 'asc' | 'desc'
}

export type BookingListPage = z.infer<typeof bookingListPageSchema>
