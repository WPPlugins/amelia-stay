import type { Catalog, CatalogPhoto, SearchResultsResponse } from '../api/types'
import type { PriceFormat } from '@shared/price-format'
import type { LabelSource } from './labels'
import type { StayQuery } from './state'

/** Contract between the pure search model, store and server-rendered templates. */
export interface SearchModelInput extends LabelSource {
  catalog: Catalog
  response: SearchResultsResponse
  query: StayQuery
  locale: string
  priceFormat: PriceFormat
  typeId: number | null
  typeIds?: number[]
}
export interface RoomCard {
  id: number
  name: string
  available: boolean
  photo: CatalogPhoto | null
  photoLoading: 'eager' | 'lazy'
  placeholder: 'green' | 'purple' | 'blue'
  guests: string
  beds: string
  size: string
  amenities: Array<{ id: number; name: string; iconHref: string }>
  unitsLabel: string
  lastUnit: boolean
  freeCancellation: boolean
  fromLabel: string
  total: string
  oldTotal?: string
  discountLabel?: string
  discountApplied?: boolean
  nightsTaxes: string
  perNight: string
  unavailableLabel: string
  reason: string
}
export type EmptyKind =
  | 'none'
  | 'soldOut'
  | 'minStay'
  | 'cta'
  | 'ctd'
  | 'maxStay'
  | 'minAdvance'
  | 'occupancy'
export interface EmptyState {
  kind: EmptyKind
  title: string
  text: string
  iconHref: string
  action: 'dates' | 'guests'
  actionLabel: string
  minimumLabel: string
  suggestionLabel: string
  suggestedCheckOut: string
}
export interface SearchModel {
  available: RoomCard[]
  unavailable: RoomCard[]
  hiddenNotice: string
  title: string
  subtitle: string
  roomsAt: string
  empty: EmptyState
}
