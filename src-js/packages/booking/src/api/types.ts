import type { MealPlan } from '@shared/api/rate-plans'

export interface LosHint {
  type: 'percentage' | 'fixed'
  value: number
  min_nights: number
}

export interface LosDiscount extends LosHint {
  amount_cents: number
}

/** Discount code of a booking; `null` when it has none. */
export interface BookingCoupon {
  code: string
  discount_type: 'percentage' | 'fixed_amount'
  discount_value: number
  /** Positive amount taken off the room price. */
  amount_cents: number
}

/**
 * Request and response shapes of the public REST routes (`wp-json/ameliastay/v1/public/...`).
 *
 * Mirrors `BookingController`, `BookingInitiationService` and `PaymentController` in PHP.
 * Amounts are integer cents of the property currency.
 */

export type PaymentMethodName = 'square' | 'bank_transfer'

/** Gateways that run code in the browser; bank transfer needs none. */
export type GatewayMethodName = Exclude<PaymentMethodName, 'bank_transfer'>

export interface SquareMethodConfig {
  method: 'square'
  application_id: string
  location_id: string
  environment: 'sandbox' | 'production'
  /** Square and Apple verified the site domain for this seller. */
  apple_pay: boolean
  /** Smallest amount the provider accepts, in plugin hundredths (like `amountDueNowCents`). */
  min_amount_cents?: number
  /** Decimal places of Square's amounts for the property currency (JPY 0); missing = 2. */
  amount_decimals?: number
  /** Square's integer must be a multiple of this; missing = 1. */
  amount_multiple?: number
}

export interface BankTransferMethodConfig {
  method: 'bank_transfer'
  deadline_days: number
  deadline_basis: string
}

/** One entry of `methods[]` from `GET public/payment-config`. */
export type PaymentMethodConfig = SquareMethodConfig | BankTransferMethodConfig

export type GatewayMethodConfig = Exclude<PaymentMethodConfig, BankTransferMethodConfig>

export type MethodConfigFor<M extends PaymentMethodName> = Extract<
  PaymentMethodConfig,
  { method: M }
>

/** Body of `POST public/booking/initiate`. */
export interface InitiateRequest {
  property_id: number
  accommodation_type_id?: number
  rate_plan_id?: number
  check_in: string
  check_out: string
  adults: number
  children?: number
  /** Uppercase ISO 4217; omitted when unknown. */
  currency?: string
  /** Earlier session; its session hold is replaced by the new one. */
  session_token?: string
  /**
   * Confirmation token of the pending booking created with `session_token`, sent only by the page
   * that shows that booking: its payment hold is released too. Without it the payment hold stays,
   * so a duplicated tab that shares the token cannot put a unit being paid for back on sale (V-01).
   */
  abandon_confirmation_token?: string
}

export interface PaymentTerms {
  /** Charged now. */
  deposit_amount_cents: number
  /** Left to pay later (at arrival or by the balance due date). */
  remaining_balance_cents: number
  balance_due_days_before: number | null
  balance_due_date: string | null
  policy: {
    name: string
    deposit_type: string
    deposit_value: number | string | null
    rules: unknown
  }
}

/** The same terms as `PaymentTerms`, as sentences in the site language (amounts and dates included). */
export interface PolicySummary {
  payment: string
  cancellation: string
}

export interface InitiateResponse {
  rate_plan_id: number
  payment_terms: PaymentTerms
  policy_summary: PolicySummary
  session_token: string
  nightly_rates: Array<{ date: string; amount_cents: number }>
  currency: string
  expires_at: string
  accommodation_subtotal_cents: number
  tax_amount_cents: number
  fee_amount_cents: number
  total_amount_cents: number
  charge_lines: ChargeLine[]
  exclusive_tax_amount_cents: number
  inclusive_tax_amount_cents: number
  cancellation: CancellationTerms
}

/** Every field `confirm` needs except the payment ones; owned by the checkout form. */
export interface ConfirmPayload {
  id_document_type?: string
  id_document_number?: string
  id_document_country?: string
  idempotency_key: string
  property_id: number
  accommodation_type_id?: number
  rate_plan_id?: number
  check_in: string
  check_out: string
  adults: number
  children: number
  currency?: string
  session_token: string
  first_name: string
  last_name: string
  email: string
  phone: string
  special_requests?: string
  /** Total the guest sees; the server books nothing when the stay now costs something else. */
  accepted_total_cents?: number
}

/** Payment fields added by the payment section. */
export interface ConfirmPaymentFields {
  payment_method?: PaymentMethodName
  square_source_id?: string
  square_verification_token?: string
}

export type ConfirmRequest = ConfirmPayload & ConfirmPaymentFields

export interface BankTransferDetails {
  amount_cents: number
  currency: string
  payment_reference: string
  due_date: string | null
  account_holder: string
  bank_name: string
  account_number: string
  instructions: string
  summary: string
}

/** Response of `POST public/booking/confirm`. */
export interface ConfirmResponse {
  /** Absent on answers stored before confirmation tokens shipped. */
  confirmation_token?: string
  return_url?: string
  id: number
  booking_number: string
  property_id: number
  status: string
  currency: string
  total_amount_cents: number
  deposit_amount_cents: number
  payment_method: PaymentMethodName | null
  /** What the provider's script needs to take the payment; empty when it needs nothing. */
  client_secret?: string
  /** The provider's id of the payment or order. */
  payment_intent_id?: string
  bank_transfer: BankTransferDetails | null
  [key: string]: unknown
}

/** Guest status of the payment due at booking. */
export type GuestPaymentStatus =
  | 'paid'
  | 'processing'
  | 'failed'
  | 'pending_bank_transfer'
  | 'no_payment_needed'
  | 'due_at_property'

/** Public read by token: calendar dates are property-local; instants include its offset. */
export interface BookingConfirmation {
  extras?: Array<{
    name: string
    charge_type: 'per_stay' | 'per_night' | 'per_person' | 'per_person_per_night' | 'per_item'
    quantity: number
    amount_cents: number
  }>
  booking_number: string
  status: 'pending' | 'confirmed' | 'checked_in' | 'checked_out' | 'cancelled' | 'no_show'
  property: { name: string; timezone: string; check_in_time: string; check_out_time: string } | null
  accommodation_type: { name: string } | null
  rate_plan: { name: string } | null
  stay: { check_in: string; check_out: string; nights: number; adults: number; children: number }
  guest: { first_name: string; last_name: string; email: string } | null
  currency: string
  amounts: {
    extras_cents?: number
    accommodation_subtotal_before_discount_cents?: number
    los_discount?: LosDiscount | null
    coupon?: BookingCoupon | null
    total_cents: number
    tax_cents: number
    fee_cents: number
    due_at_booking_cents: number
    paid_cents: number
    refunded_cents: number
    balance_cents: number
    balance_due_date: string | null
  }
  payment: {
    status: GuestPaymentStatus
    method: PaymentMethodName | null
    hold_expires_at: string | null
  }
  policy: { text: string; name: string | null; payment: string | null; cancellation: string | null }
  bank_transfer: BankTransferDetails | null
  booked_at: string
  confirmed_at: string | null
}

export interface CatalogPhoto {
  url: string
  width: number | null
  height: number | null
  srcset: string
  alt: string | null
  caption: string | null
}
export interface CatalogType {
  id: number
  name: string
  short_description: string | null
  description: string | null
  max_occupancy: number
  max_adults: number
  max_children: number
  size: { value: number; unit: 'sqm' | 'sqft' } | null
  bed_configurations: Array<{ name: string; beds: Array<{ type: string; count: number }> }>
  photos: CatalogPhoto[]
  amenities: Array<{ id: number; featured: boolean }>
}
export interface Catalog {
  property: {
    id: number
    name: string
    description: string | null
    timezone: string
    currency: string
    price_format: {
      decimal_separator: string
      thousand_separator: string
      decimal_places: number
      symbol_position: string
    }
    check_in: { from: string; until: null }
    check_out: { until: string }
  }
  accommodation_types: CatalogType[]
  amenities: Array<{ id: number; name: string; icon: string; icon_symbol: string }>
  rate_plans: Array<{
    id: number
    name: string
    description: string | null
    /** The rate card shows no meal line for a key without a label. */
    meal_plan: MealPlan | (string & {}) | null
    booking_policy: { name: string; payment: string; cancellation: string; summary: string }
  }>
}
export interface AvailabilityDay {
  held?: boolean
  open_for_arrival: boolean
  closed_to_departure: boolean
}
export interface AvailabilityCalendarRequest {
  property_id: number
  from: string
  to: string
  accommodation_type_id?: number
  /** Comma-separated active type ids; mutually exclusive with the singular parameter. */
  accommodation_type_ids?: string
}
export interface AvailabilityCalendarResponse {
  property_id: number
  accommodation_type_id: number | null
  accommodation_type_ids?: number[]
  from: string
  to: string
  today: string
  dates: Record<string, AvailabilityDay>
}
export type DepartureOption =
  | { valid: true }
  | {
      valid: false
      held?: boolean
      reason: string
      min_los?: number
      max_los?: number
      min_advance_hours?: number
      requested_nights?: number
    }
export interface CheckoutOptionsRequest {
  property_id: number
  check_in: string
  accommodation_type_id?: number
  /** Comma-separated active type ids; mutually exclusive with the singular parameter. */
  accommodation_type_ids?: string
  max_nights: number
}
export interface CheckoutOptionsResponse {
  check_in: string
  accommodation_type_id: number | null
  accommodation_type_ids?: number[]
  rate_plan_id: number | null
  checkout_options: Record<string, DepartureOption>
}

/** Read-only prices for a party and stay, without taking an inventory hold. */
export interface SearchResultsRequest {
  property_id: number
  check_in: string
  check_out: string
  adults: number
  children: number
}
export interface SearchViolation {
  code: string
  stay_date: string | null
  detail: Record<string, unknown>
}
export interface CancellationTerms {
  free_until: string | null
  free_before_arrival: boolean
  non_refundable: boolean
  fee_now_cents: number
  /** Last day (Y-m-d) of a free window that closed before today; absent in quotes saved by older versions. */
  free_ended_on?: string | null
}
export interface ChargeLine {
  rule_id: number
  rule_name: string
  kind: 'tax' | 'fee'
  is_inclusive: boolean
  charge_amount_cents: number
  tax_amount_cents: number
}
export interface SearchRatePlan {
  rate_plan_id: number
  bookable: boolean
  reason: string | null
  violations: SearchViolation[]
  payment_terms?: PaymentTerms
  policy_summary?: PolicySummary
  cancellation?: CancellationTerms
  nightly_rates?: Array<{ date: string; amount_cents: number }>
  accommodation_subtotal_cents?: number
  tax_amount_cents?: number
  exclusive_tax_amount_cents?: number
  inclusive_tax_amount_cents?: number
  fee_amount_cents?: number
  total_amount_cents?: number
  charge_lines?: ChargeLine[]
}
export interface SearchType {
  accommodation_type_id: number
  bookable: boolean
  reason: string | null
  violations: SearchViolation[]
  units_left: number | null
  from_total_cents: number | null
  rate_plan_count: number
  rate_plans: SearchRatePlan[]
}
export interface SearchResultsResponse extends SearchResultsRequest {
  nights: number
  currency: string
  accommodation_types: SearchType[]
}
