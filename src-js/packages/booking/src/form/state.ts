import type { IdDocument } from './details-types'
import type { CheckoutServerState } from '../checkout/contract'
import type {
  AvailabilityDay,
  BookingConfirmation,
  Catalog,
  DepartureOption,
  InitiateResponse,
  PaymentMethodName,
  SearchResultsResponse,
} from '../api/types'
import type { PriceFormat } from '@shared/price-format'
import type { LabelSource } from './labels'
import type { ErrorView } from './errors'

export interface ConfirmationState {
  status: 'loading' | 'ready' | 'notFound'
  booking: BookingConfirmation | null
  gaveUp: boolean
}
export type ConfirmationKind =
  | 'loading'
  | 'notFound'
  | 'notCompleted'
  | 'cancelled'
  | 'closed'
  | 'confirmed'
  | 'failed'
  | 'processing'
  | 'review'
  | 'transfer'
export interface ConfirmationRow {
  key: string
  label: string
  value: string
  strong: boolean
}
export interface ConfirmationView {
  kind: ConfirmationKind
  title: string
  subtitle: string
  tone: 'success' | 'warning' | 'danger'
  icon: string
  reference: string
  rows: ConfirmationRow[]
  bankRows: ConfirmationRow[]
  bankInstructions: string
  badge: { label: string; tone: 'success' | 'warning' | 'danger' | 'neutral'; icon: string } | null
  policy: { payment: string; cancellation: string; text: string }
  emailNotice: string
  holdNotice: string
  showSummary: boolean
  showReference: boolean
  showPolicy: boolean
  showCalendar: boolean
  showPayAgain: boolean
  showChooseMethod: boolean
  showRecheck: boolean
  showStartNewSearch: boolean
  showCheckAgain: boolean
  showBankDetails: boolean
  showBankMissing: boolean
  showRefund: boolean
}

export type View = 'search' | 'results' | 'room' | 'details' | 'confirmation'
export type GuestField =
  | 'firstName'
  | 'lastName'
  | 'email'
  | 'phone'
  | 'specialRequests'
  | 'id_document_type'
  | 'id_document_number'
  | 'id_document_country'
export interface SentConfirm {
  idDocument?: IdDocument
  idempotencyKey: string
  firstName: string
  lastName: string
  email: string
  phone: string
  specialRequests: string
  method: PaymentMethodName | null
  /** Other fields of the sent request, which a resend repeats. */
  fields?: Partial<import('../api/types').ConfirmPayload>
}
export interface QuoteState {
  stay: StayQuery & { accommodationTypeId: number; ratePlanId: number }
  response: InitiateResponse
  holdDeadline: number
}
export type BookArea = 'search' | 'results' | 'room' | 'details'
export type CalendarId = 'search' | 'room' | 'page'
export type CalendarRequest = 'months' | 'departures'
export interface StayQuery {
  checkIn: string
  checkOut: string
  adults: number
  children: number
}
export interface CalendarState {
  open: boolean
  typeId: number | null
  firstMonth: string
  phase: 'checkIn' | 'checkOut'
  checkIn: string
  checkOut: string
  focusDate: string
  focusPending: boolean
  departures: Record<string, DepartureOption> | null
  minNights: number | null
  dates: Record<string, AvailabilityDay>
  today: string
  loading: boolean
  checkingMinimum: boolean
  visibleMonths: number
}
export interface RoomState {
  open: boolean
  typeId: number | null
  ratePlanId: number | null
  mode: 'rates' | 'dates'
  pick: { status: 'idle' | 'loading' | 'ready' | 'error'; response: SearchResultsResponse | null }
  photo: number
}
export interface FormState extends CheckoutServerState, LabelSource {
  mode: 'flow' | 'single'
  /** Stable, sorted shortcode filter; independent of the quoted accommodation type. */
  typeIds: number[]
  galleryOpen: boolean
  catalog: Catalog
  locale: string
  startOfWeek: number
  priceFormat: PriceFormat
  /** Phone country candidates in order: property country, locale region. */
  phoneRegions: string[]
  idDocumentCountryCodes?: string[]
  preferredRatePlanId: number | null
  specialRequests: string
  view: View
  draft: StayQuery
  query: StayQuery | null
  results: {
    status: 'idle' | 'loading' | 'ready' | 'error'
    response: SearchResultsResponse | null
  }
  searchError: ErrorView | null
  searchNotice: string
  searchExpanded: boolean
  room: RoomState
  roomError: ErrorView | null
  quote: QuoteState | null
  holdExpired: boolean
  roomSoldHeld: boolean
  roomSold: boolean
  bookingInProgress: boolean
  priceChange: { totalCents: number; dueNowCents: number } | null
  confirmation: ConfirmationState | null
  confirmationError: ErrorView | null
  detailsError: ErrorView | null
  sent: SentConfirm | null
  /** Confirmation token the confirm for this quote's key received; binds the record to a booking. */
  confirmedToken: string | null
  phone: { region: string; national: string }
  phoneReady: boolean
  fieldErrors: Partial<Record<GuestField, string>>
  summaryOpen: boolean
  bookError: ErrorView | null
  bookNotice: string
  bookErrorArea: BookArea
  roomJustBooked: boolean
  busy: { search: boolean; pick: boolean; book: boolean; recheck: boolean; confirmation: boolean }
  guestsOpen: boolean
  calendars: Record<CalendarId, CalendarState>
  errors: Record<CalendarId, Partial<Record<CalendarRequest, ErrorView>>>
  announcement: string
  now: number
}
export const emptyCalendar = (): CalendarState => ({
  open: false,
  typeId: null,
  firstMonth: '',
  phase: 'checkIn',
  checkIn: '',
  checkOut: '',
  focusDate: '',
  focusPending: false,
  departures: null,
  minNights: null,
  dates: {},
  today: '',
  loading: false,
  checkingMinimum: false,
  visibleMonths: 1,
})
export const initialClientState = () => ({
  galleryOpen: false,
  draft: { checkIn: '', checkOut: '', adults: 2, children: 0 },
  query: null as StayQuery | null,
  results: { status: 'idle', response: null } as FormState['results'],
  searchError: null as ErrorView | null,
  searchNotice: '',
  searchExpanded: false,
  room: {
    open: false,
    typeId: null,
    ratePlanId: null,
    mode: 'rates',
    pick: { status: 'idle', response: null },
    photo: 0,
  } as RoomState,
  roomError: null as ErrorView | null,
  quote: null as QuoteState | null,
  holdExpired: false,
  roomSoldHeld: false,
  roomSold: false,
  bookingInProgress: false,
  priceChange: null as FormState['priceChange'],
  confirmation: null as ConfirmationState | null,
  confirmationError: null as ErrorView | null,
  detailsError: null as ErrorView | null,
  sent: null as SentConfirm | null,
  confirmedToken: null as string | null,
  returnPageUrl: '',
  phone: { region: '', national: '' },
  phoneReady: false,
  fieldErrors: {} as FormState['fieldErrors'],
  summaryOpen: false,
  bookError: null as ErrorView | null,
  bookNotice: '',
  bookErrorArea: 'room' as BookArea,
  roomJustBooked: false,
  busy: { search: false, pick: false, book: false, recheck: false, confirmation: false },
  guestsOpen: false,
  calendars: { search: emptyCalendar(), room: emptyCalendar(), page: emptyCalendar() },
  errors: { search: {}, room: {}, page: {} } as FormState['errors'],
  announcement: '',
  now: Date.now(),
})
