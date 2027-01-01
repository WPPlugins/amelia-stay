import type { Registration, IdDocument } from '../form/details-types'
/**
 * Contract of the `ameliastay/checkout` store, the booking form that owns the stay and the
 * guest. The payment section reads only what is declared here. The booking form (AMST-38)
 * implements this contract.
 */
import type { ConfirmPayload } from '../api/types'

export const CHECKOUT_NAMESPACE = 'ameliastay/checkout'

export interface CheckoutGuest {
  firstName: string
  lastName: string
  email: string
  /** Normalized international phone number. */
  phone: string
}

/** Seeded by PHP (`wp_interactivity_state`). */
export interface CheckoutServerState extends Registration {
  restUrl: string
  propertyId: number
  /** Null when the shortcode did not set it. */
  accommodationTypeId: number | null
  ratePlanId: number | null
  checkIn: string
  checkOut: string
  adults: number
  children: number
  /** ISO 4217, any case (`payment-config` sends it lowercase). */
  currency: string
  /** From `initiate`; empty until the stay is quoted. */
  sessionToken: string
  /** One key per session token, unchanged for every confirm resend. */
  idempotencyKey: string
  /** `payment_terms.deposit_amount_cents` from `initiate`. */
  amountDueNowCents: number
  /** `payment_terms.remaining_balance_cents` from `initiate`. */
  amountAtArrivalCents: number
  /** `total_amount_cents` from `initiate`. */
  totalCents: number
  /**
   * The guest as typed in the form. The payment section reads it (`host.guest()`) as billing
   * details for card payments, so payment never asks for name or email again.
   */
  guest: CheckoutGuest
  specialRequests: string
  returnPageUrl: string
}

/** What the payment section reads from `ameliastay/checkout`. */
export interface CheckoutState extends CheckoutServerState {
  /** Every field of `POST public/booking/confirm` except the payment ones. */
  readonly confirmPayload: ConfirmPayload
  readonly submitBlocked: boolean
  /** A guest field is still highlighted by the last `validate()`; editing a field clears its own. */
  readonly hasFieldErrors: boolean
}

export interface ConfirmRefusal {
  code: string
  status: number
  data: Record<string, unknown>
}

export interface CheckoutActions {
  /**
   * Validate the guest details and accepted policies, show the errors, and say whether the
   * booking may go ahead. Must stay synchronous: wallets call it inside a click.
   */
  validate: () => boolean
  /**
   * Quote the stay again and put the new `sessionToken` (and amounts) in the state. `confirm`
   * uses up the session's hold, also when the payment then fails and the booking is dropped, so
   * the payment section calls this before the guest may try again. Resolves when done; must not
   * throw. Optional: without it the guest has to reload after such a failure.
   */
  requote?: () => Promise<void>
  handleConfirmError?: (refusal: ConfirmRefusal) => { handled: boolean; requote: boolean }
  /** Discard the validate() snapshot only when gateway preparation ended before any confirm. */
  discardUnsentConfirm?: () => void
  /** The current confirm received this confirmation token: bind the stored checkout to it. */
  bindConfirmation?: (token: string) => void
}

export interface CheckoutStore {
  state: CheckoutState
  actions: CheckoutActions
}

/** Uppercase ISO code, or undefined when there is none (`confirm` rejects anything else). */
export const normalizeCurrency = (currency: string | null | undefined): string | undefined => {
  const code = (currency ?? '').trim().toUpperCase()

  return /^[A-Z]{3}$/.test(code) ? code : undefined
}

export const buildConfirmPayload = (
  state: CheckoutServerState,
  guest = state.guest,
  specialRequests = state.specialRequests,
  document: IdDocument | null = state.idDocumentMode === 'optional' ||
  state.idDocumentMode === 'required'
    ? (state.idDocument ?? null)
    : null,
  /** Other fields of the request: those of a sent one, or what the form adds to a new one. */
  fields: Partial<ConfirmPayload> = {},
): ConfirmPayload => {
  const currency = normalizeCurrency(state.currency)

  return {
    ...fields,
    property_id: state.propertyId,
    ...(state.accommodationTypeId ? { accommodation_type_id: state.accommodationTypeId } : {}),
    ...(state.ratePlanId ? { rate_plan_id: state.ratePlanId } : {}),
    check_in: state.checkIn,
    check_out: state.checkOut,
    adults: state.adults,
    children: state.children,
    ...(currency ? { currency } : {}),
    session_token: state.sessionToken,
    idempotency_key: state.idempotencyKey,
    first_name: guest.firstName.trim(),
    last_name: guest.lastName.trim(),
    email: guest.email.trim(),
    phone: guest.phone,
    ...(document && (document.type || document.number.trim() || document.country)
      ? {
          id_document_type: document.type,
          id_document_number: document.number.trim(),
          id_document_country: document.country,
        }
      : {}),
    ...(state.returnPageUrl ? { return_page_url: state.returnPageUrl } : {}),
    ...(specialRequests.trim() ? { special_requests: specialRequests.trim() } : {}),
    accepted_total_cents: state.totalCents,
  }
}
