import type { CatalogPhoto } from '../api/types'
import type { PriceRow } from './room-types'

/** Shared bindings for the details, summary and field templates. */
export interface BookingSummary {
  roomName: string
  roomMeta: string
  photo: CatalogPhoto | null
  rateName: string
  cancellation: string
  cancellationFree: boolean
  checkIn: string
  checkInTime: string
  checkOut: string
  checkOutTime: string
  nights: string
  guests: string
  prices: PriceRow[]
  total: string
  paySplit: PriceRow[]
  stickySubline: string
}
export interface PhoneCountry {
  region: string
  callingCode: string
  label: string
}
export interface PhoneResult {
  number: string
  valid: boolean
  example: string
}

export interface IdDocument {
  type: string
  number: string
  country: string
}

export interface Registration {
  idDocument?: IdDocument
  idDocumentMode?: 'off' | 'optional' | 'required'
}
