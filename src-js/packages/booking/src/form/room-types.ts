import type { Catalog, CatalogPhoto, SearchResultsResponse } from '../api/types'
import type { PriceFormat } from '@shared/price-format'
import type { LabelSource } from './labels'
import type { CalendarState, RoomState, StayQuery } from './state'

/** Shared room-model contract for the store and PHP template lanes. */
export interface RoomModelInput extends LabelSource {
  catalog: Catalog
  response: SearchResultsResponse | null
  room: RoomState
  calendar: CalendarState
  preferredRatePlanId: number | null
  paymentMethodCount: number
  locale: string
  priceFormat: PriceFormat
}
export interface RoomRate {
  id: number
  name: string
  selected: boolean
  /** Meal plan label; empty when the plan has none or a key without a label. */
  meal: string
  mealIcon: string
  cancellation: string
  cancellationIcon: string
  cancellationFree: boolean
  total: string
  oldTotal?: string
  discountLabel?: string
  discountApplied?: boolean
  perNight: string
}
export interface RoomPhoto extends CatalogPhoto {
  key: string
  index: number
  selected: boolean
  more: string
}
export interface PriceRow {
  discount?: boolean
  key: string
  label: string
  value: string
}
export interface RoomModel {
  title: string
  description: string
  photos: RoomPhoto[]
  thumbnails: RoomPhoto[]
  photo: RoomPhoto | null
  photoCounter: string
  facts: Array<{ key: string; label: string; iconHref: string }>
  amenities: Array<{ id: number; name: string; iconHref: string }>
  rates: RoomRate[]
  rateName: string
  breakdown: PriceRow[]
  total: string
  totalLabel: string
  paySplit: PriceRow[]
  bookLabel: string
  caption: string
  unitsLine: string
  unavailableBadge: string
  unavailableLead: string
  unavailableReason: string
  checkInLine: string
  cancellation: string
  stickySubline: string
  pick: {
    visible: boolean
    canUse: boolean
    loading: boolean
    price: string
    reason: string
    summary: string
    caption: string
    subline: string
    stay: StayQuery | null
  }
}
