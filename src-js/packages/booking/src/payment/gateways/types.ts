/**
 * Payment gateway contract.
 *
 * The `ameliastay/payment` store owns the checkout flow; a gateway only knows its provider.
 * One run of the flow (`host.submit()`, also what the "Confirm booking" button calls) is:
 *
 *   1. `checkout.validate()` (synchronous)
 *   2. `gateway.prepare()`         — or the `prepared` promise passed to `host.submit()`
 *   3. `POST public/booking/confirm` with the fields `prepare` returned — done by the store,
 *      at most once per booking: a retry reuses the pending booking and its `client_secret`
 *   4. `gateway.complete(booking)` — finish the payment with the provider
 *   5. the store applies the returned `GatewayResult` to `state.status`
 *
 * When anything in 2–4 throws, the store calls `gateway.abort(error)` and shows the error.
 * Throw `GatewayError` with a guest-facing message; any other error shows the generic one.
 *
 * Gateways are loaded with a dynamic `import()` only when the property enables them, and
 * mounted once the amount due now is known (> 0). They load their SDK from the provider's
 * domain and must not bundle it.
 */
import type { PublicClient } from '../../api/publicClient'
import type {
  ConfirmPaymentFields,
  GatewayMethodConfig,
  GatewayMethodName,
  MethodConfigFor,
} from '../../api/types'
import type { PaymentLabels } from '../labels'

/** Fields a gateway adds to the confirm request (Square: the token from `tokenize()`). */
export type ConfirmExtras = Pick<
  ConfirmPaymentFields,
  'square_source_id' | 'square_verification_token'
>

/** The booking `confirm` created, as the store keeps it in `state.booking`. */
export interface PendingBooking {
  confirmationToken?: string
  returnUrl?: string
  id: number
  bookingNumber: string
  /** Booking status from the server (`pending`, `confirmed`, …). */
  status: string
  paymentMethod: string | null
  /** What the provider's script needs to take the payment. Empty when there is none. */
  clientSecret: string
  /** The provider's id of the payment or order. */
  paymentIntentId: string
  /** Amount this payment charges, in cents. */
  amountCents: number
  /** Uppercase ISO 4217. */
  currency: string
}

export interface GuestDetails {
  firstName: string
  lastName: string
  email: string
}

export interface Amount {
  cents: number
  /** Uppercase ISO 4217. */
  currency: string
}

export type GatewayResult =
  /** Paid and recorded; the booking is confirmed. */
  | { status: 'succeeded'; bookingNumber?: string }
  /**
   * The provider accepted the payment; the store polls `payment-status` until the server records it.
   */
  | { status: 'verify'; paymentIntentId: string }
  /** The provider takes over the page (redirect) or waits for the guest elsewhere. */
  | { status: 'requires_action' }
  /**
   * Paid, but the booking waits for the property to review it (e.g. a capture whose amount
   * could not be verified). Shown as "being processed"; nothing can be retried.
   */
  | { status: 'pending_review' }
  /** Declined or failed; `message` is guest-facing (falls back to `errorPaymentFailed`). */
  | {
      status: 'failed'
      message?: string
      /**
       * The provider can no longer charge this booking (it was cancelled there):
       * the store unlocks it and the next attempt runs `confirm` again.
       */
      bookingClosed?: boolean
    }
  /** The guest closed the provider's window. The pending booking is kept for a retry. */
  | { status: 'cancelled' }

/** Parameters the provider appended to the return URL. */
export interface ProviderReturn {
  bookingId: number
  paymentIntentId: string
  clientSecret: string
  redirectStatus: string
  bookingNumber?: string
}

export interface SubmitOptions {
  /**
   * Payment fields obtained before the flow started, instead of calling `prepare()`.
   * For wallet buttons that must tokenize synchronously inside their click handler
   * (Square Apple Pay / Google Pay): call `tokenize()` in the click, then pass the promise.
   */
  prepared?: Promise<ConfirmExtras>
}

/** What the store gives a gateway. */
export interface GatewayHost<C extends GatewayMethodConfig = GatewayMethodConfig> {
  readonly method: C['method']
  /** This method's entry from `payment-config` `methods[]`. */
  readonly config: C
  readonly labels: PaymentLabels
  /** WordPress locale, e.g. `en_US`. */
  readonly locale: string
  /** Stylesheet with the theme's web fonts for card fields in iframes; empty or absent when none. */
  readonly fontCssUrl?: string
  readonly api: PublicClient
  /**
   * Element with `data-amst-mount="<name>"` inside the payment section, or null.
   * Names start with the method, like `square-card`; a method paid on another page has none.
   */
  mountPoint: (name: string) => HTMLElement | null
  /** The payment section element (for reading `--amst-*` tokens). */
  readonly root: HTMLElement
  /** Amount charged now. Comes from the server; never compute it in the browser. */
  amount: () => Amount
  /** Synchronous `checkout.validate()`; safe to call inside a click handler before `resolve()`. */
  validate: () => boolean
  /**
   * Run the flow for this method (selects it first). Starts synchronously: validation happens
   * before the first `await`. Concurrent calls share one run.
   */
  submit: (options?: SubmitOptions) => Promise<void>
  /** Show that the guest has to act in the provider's UI (popup, 3DS, redirect). */
  requiresAction: () => void
  /** Show or hide the express area above the methods. */
  setExpressAvailable: (available: boolean) => void
  /** Session token of the checkout. */
  sessionToken: () => string
  /**
   * Guest details from the booking form (`ameliastay/checkout` `state.guest`), trimmed.
   * Use them as billing details instead of asking again.
   */
  guest: () => GuestDetails
  /**
   * The provider refused the current amount (e.g. below its minimum) after mounting. The store
   * marks the method unusable for this amount and moves the selection; a larger amount later
   * makes it usable again (`updateAmount` is called then). At mount time, throw
   * `GatewayAmountError` instead.
   */
  rejectAmount: () => void
  /** Booking page URL with `amst_confirmation`, for providers that redirect back. */
  returnUrl: () => string
}

export interface Gateway {
  /**
   * True when the gateway renders its own pay button; the
   * "Confirm booking" button is then hidden while this method is selected. The gateway's
   * click handler calls `host.validate()`, starts the provider synchronously, then
   * `host.submit()`; `complete()` receives the booking with the order id.
   */
  readonly ownsSubmitButton: boolean
  /** Load the SDK and render into the mount points. Reject to mark the method unavailable. */
  mount: () => Promise<void>
  /** The amount due now changed (new quote). */
  updateAmount: (amount: Amount) => void
  /** Validate and collect payment details before the booking is created. */
  prepare: () => Promise<ConfirmExtras>
  /** Finish the payment for the booking `confirm` created (or the reused pending one). */
  complete: (booking: PendingBooking) => Promise<GatewayResult>
  /** The run failed before `complete` resolved; release provider UI (e.g. `paymentFailed()`). */
  abort?: (error: unknown) => void
  /**
   * The page loaded on a provider's return URL (full-page 3DS or bank redirect).
   * Called after `mount()`; report how the payment ended.
   */
  resume?: (back: ProviderReturn) => Promise<GatewayResult>
  destroy: () => void
}

export type GatewayFactory<M extends GatewayMethodName = GatewayMethodName> = (
  host: GatewayHost<MethodConfigFor<M>>,
) => Gateway

/** Error with a message the guest may read. */
export class GatewayError extends Error {
  constructor(message: string) {
    super(message)
    this.name = 'GatewayError'
  }
}

/**
 * The provider cannot take the current amount (below its minimum). Thrown from `mount()`: the
 * method is shown as unavailable for this amount, not broken, and mounts again when it grows.
 */
export class GatewayAmountError extends GatewayError {
  constructor(message = '') {
    super(message)
    this.name = 'GatewayAmountError'
  }
}

/**
 * The guest closed the provider's sheet or dialog before anything was charged (e.g. a wallet
 * sheet during `prepare`). The store goes back to `idle` and shows the message, not a failure.
 */
export class GatewayCancelledError extends GatewayError {
  constructor(message: string) {
    super(message)
    this.name = 'GatewayCancelledError'
  }
}

export type GatewayLoaders = {
  [M in GatewayMethodName]?: () => Promise<GatewayFactory<M>>
}
