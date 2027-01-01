export type DashboardBookingView = 'all' | 'arrivals' | 'departures' | 'inHouse'
export type DashboardBookingCompletion = 'all' | 'remaining' | 'completed'

export interface DashboardProgressMetric {
  completed: number
  key: 'arrivals' | 'departures'
  nextArrival?: { time: string; overdue: boolean }
  total: number
}

/** The tiles: arrivals, departures and in-house. */
export type DashboardMetric =
  | DashboardProgressMetric
  | { key: 'inHouse'; total: number; staying: number }

export interface DashboardBookingSort {
  column: 'time' | 'accommodation'
  order: 'asc' | 'desc'
}

export interface DashboardBooking {
  accommodation: string | null
  accommodationType: string
  bookingNumber: string
  guest: string
  id: number
  nights: number
  overdue?: boolean
  dueOut?: boolean
  nightsRemaining?: number
  status: 'confirmed' | 'checkedIn' | 'checkedOut' | 'tentative'
  time: string
  view: Exclude<DashboardBookingView, 'all'>
}

export interface DashboardSnapshot {
  bookings: DashboardBooking[]
  metrics: DashboardMetric[]
  selectedDate: string
  updatedAt: string
}
