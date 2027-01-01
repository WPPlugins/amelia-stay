import type { PriceFormat } from '@ameliastay/shared'

export type EditTablePageKeys =
  | 'guestsPage'
  | 'bookingsPage'
  | 'ratePlansPage'
  | 'bookingPoliciesPage'
  | 'financeTaxesPage'
  | 'financeTransactionsPage'
  | 'propertyAccommodationTypesPage'
  | 'propertyAmenitiesPage'
  | 'propertyAccommodationsPage'

export interface EditTableColumn {
  prop: string
  visible: boolean
  width: number
  label: string
  sortable?: boolean
  required?: boolean
  showLabel?: boolean
}

export type PageColumnSettings = Partial<Record<EditTablePageKeys, EditTableColumn[]>> & {}

export interface CommunicationLanguageOption {
  code: string
  label: string
}

export interface CommunicationLanguagesSettings {
  default_language: string
  languages: CommunicationLanguageOption[]
}

export interface CurrentPropertySettings {
  id: number
  name: string
  baseCurrency: string
  timezone: string
  checkInTime?: string
  checkOutTime?: string
}

export type RoomSizeUnit = 'sqm' | 'sqft'

export interface MeasurementSettings {
  roomSizeUnit: RoomSizeUnit
}

/** Settings › General › Price format; the currency symbol is never part of it (AMST-234). */
export type PriceSettings = PriceFormat

export interface WordPressSettings {
  dateFormat: string
  timeFormat: string
  startOfWeek: number
  timeZoneString: string
  gmtOffset: number
  locale: string
  /** The site's title, suggested as the property's name on the welcome setup. */
  siteName?: string
  /** The site's admin email, suggested for booking notifications on the welcome setup. */
  adminEmail?: string
}

/** "Explore with demo data": installed or not, and the demo property's id. */
export interface DemoDataSettings {
  active: boolean
  propertyId: number | null
}

export interface UsageTrackingSettings {
  /** Anonymous usage tracking is on (the stored consent when the page was rendered). */
  enabled?: boolean
  /** Whether the user may turn it on or off: administrators, as for the consent notice. */
  canManage?: boolean
}

export interface WindowSettings {
  currentUserId?: number
  communicationLanguages: CommunicationLanguagesSettings
  currentProperty: CurrentPropertySettings | null
  demo?: DemoDataSettings
  measurementSettings: MeasurementSettings
  pageColumnSettings: PageColumnSettings
  priceSettings: PriceSettings
  /** Time zone → country code; sent only while the site has no property (the welcome setup). */
  timeZoneCountries?: Record<string, string>
  /** Country code → its currency; sent with `timeZoneCountries`. */
  countryCurrencies?: Record<string, string>
  /** Usage tracking state the admin screens need. */
  usageTracking?: UsageTrackingSettings
  wordpress: WordPressSettings
}
