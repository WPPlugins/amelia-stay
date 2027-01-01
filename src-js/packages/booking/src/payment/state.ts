/**
 * State of the `ameliastay/payment` store and the values derived from it.
 */
import type { PriceFormat } from '@shared/price-format'
import type { PaymentMethodConfig, PaymentMethodName } from '../api/types'
import { normalizeCurrency } from '../checkout/contract'
import type { CheckoutState } from '../checkout/contract'
import { formatCents } from './format'
import type { PendingBooking } from './gateways/types'
import { fill, label } from './labels'
import type { PaymentLabels } from './labels'

export const PAYMENT_NAMESPACE = 'ameliastay/payment'

export type PaymentStatus =
  | 'idle'
  | 'processing'
  | 'requires_action'
  | 'succeeded'
  | 'failed'
  | 'awaiting_transfer'

/** Seeded by PHP (`PaymentSection::state()`). */
export interface PaymentServerState {
  restUrl: string
  locale: string
  methods: PaymentMethodConfig[]
  selectedMethod: PaymentMethodName | null
  /** `{ [selectedMethod]: true }`; what the method cards bind, kept by `callbacks.syncSelection`. */
  selected: Partial<Record<PaymentMethodName, boolean>>
  /** Stylesheet with the theme's web fonts for gateway iframes; empty when none. */
  fontCssUrl: string
  status: PaymentStatus
  error: string
  labels: PaymentLabels
  priceFormat: PriceFormat
}

/** Bank transfer instructions from the confirm response, ready to print. */
export interface BankTransferView {
  amount: string
  accountHolder: string
  bankName: string
  accountNumber: string
  reference: string
  dueDate: string
  instructions: string
  summary: string
}

/** Added in the browser. */
export interface PaymentClientState {
  /** The controller retains an unanswered confirm; its method cannot change. */
  confirmationToken: string | null
  confirmUnresolved: boolean
  /** The booking `confirm` created; never created twice. */
  booking: PendingBooking | null
  bankTransfer: BankTransferView
  hasBankTransfer: boolean
  /** The express checkout has buttons to show on this device. */
  expressAvailable: boolean
  /** Paid, waiting for the server to record it (`payment-status` poll gave up still pending). */
  verifying: boolean
  /** The last submit stopped at `checkout.validate()`; its error lasts while a field is highlighted. */
  validationFailed: boolean
  /** Guest-facing error per gateway that could not be loaded. */
  gatewayErrors: Partial<Record<PaymentMethodName, string>>
  /** Gateways that render their own pay button. */
  buttonOwners: Partial<Record<PaymentMethodName, boolean>>
  /** Minimums the server reported (`ameliastay_payment_amount_too_small`), in cents. */
  learnedMinimums: Partial<Record<PaymentMethodName, number>>
  /** Amounts a provider refused without saying its minimum (safety net), in cents. */
  rejectedAmounts: Partial<Record<PaymentMethodName, number>>
}

export type PaymentState = PaymentServerState & PaymentClientState

export const EMPTY_BANK_TRANSFER: BankTransferView = {
  amount: '',
  accountHolder: '',
  bankName: '',
  accountNumber: '',
  reference: '',
  dueDate: '',
  instructions: '',
  summary: '',
}

export const initialClientState = (): PaymentClientState => ({
  confirmationToken: null,
  confirmUnresolved: false,
  booking: null,
  bankTransfer: { ...EMPTY_BANK_TRANSFER },
  hasBankTransfer: false,
  expressAvailable: false,
  verifying: false,
  validationFailed: false,
  gatewayErrors: {},
  buttonOwners: {},
  learnedMinimums: {},
  rejectedAmounts: {},
})

/**
 * The pending booking when the browser can still pay it without a new `confirm`: by its client
 * secret or its pay page.
 */
export const resumableBooking = ({ booking }: PaymentState): PendingBooking | null =>
  booking !== null && booking.status === 'pending' && booking.clientSecret !== '' ? booking : null

/** Amount charged now, in cents: the pending booking's, else the quote's. */
export const amountDueNow = (state: PaymentState, checkout: CheckoutState | undefined): number =>
  state.booking ? state.booking.amountCents : (checkout?.amountDueNowCents ?? 0)

/** Largest known minimum of a method (configured or reported by the server); 0 = none. */
export const minimumFor = (state: PaymentState, method: PaymentMethodName): number => {
  const config = state.methods.find((entry) => entry.method === method)
  const configured =
    config && 'min_amount_cents' in config && typeof config.min_amount_cents === 'number'
      ? config.min_amount_cents
      : 0

  return Math.max(configured, state.learnedMinimums[method] ?? 0)
}

/**
 * Why a method cannot take this amount, or null when it can. `minimum` is null when the
 * provider refused the amount without saying its minimum. A pending booking already has an
 * accepted amount, so nothing blocks it.
 */
export const amountBlock = (
  state: PaymentState,
  method: PaymentMethodName,
  cents: number,
): { minimum: number | null } | null => {
  if (state.booking || state.confirmUnresolved || cents <= 0 || method === 'bank_transfer')
    return null
  const minimum = minimumFor(state, method)
  if (minimum > cents) return { minimum }
  const rejected = state.rejectedAmounts[method]
  if (rejected !== undefined && cents <= rejected) return { minimum: null }

  return null
}

/** Guest-facing note for a method blocked by the amount. */
export const amountNote = (
  state: PaymentState,
  block: { minimum: number | null },
  currency: string,
): string =>
  block.minimum === null
    ? label(state.labels, 'unavailableForAmount')
    : fill(label(state.labels, 'minimumAmountNote'), {
        amount: formatCents(block.minimum, currency, state.priceFormat),
      })

/** First method that can take the amount (bank transfer always can). */
export const firstUsableMethod = (state: PaymentState, cents: number): PaymentMethodName | null =>
  state.methods.find(
    ({ method }) => !amountBlock(state, method, cents) && !state.gatewayErrors[method],
  )?.method ?? null

/** Everything the template binds that is computed, as plain functions (tested without WP). */
export const derive = (state: PaymentState, checkout: CheckoutState | undefined) => {
  const quoted = (checkout?.sessionToken ?? '') !== ''
  const hideSection = !quoted && state.booking === null
  const isDone = state.status === 'succeeded' || state.status === 'awaiting_transfer'
  const isProcessing = state.status === 'processing' || state.status === 'requires_action'
  const isLocked =
    state.confirmUnresolved || (state.booking !== null && state.booking.status === 'pending')
  // The checkout blocks new confirms (no quote, hold expired, room sold, busy). An unanswered
  // confirm or a pending booking with its client secret or pay page is a retry of what was already
  // sent, so it stays possible even without a quote (e.g. back from a failed redirect, checkout not restored).
  const retryingExisting = state.confirmUnresolved || resumableBooking(state) !== null
  const submitBlocked = checkout?.submitBlocked === true && !retryingExisting
  // The property collects payment when nothing is due online or no methods are enabled.
  const payAtProperty = state.confirmUnresolved
    ? state.selectedMethod === null
    : quoted &&
      (checkout?.amountDueNowCents === 0 || state.methods.length === 0) &&
      state.booking === null
  const currency = state.booking?.currency || checkout?.currency || ''
  const selectedOwnsButton =
    state.selectedMethod !== null && state.buttonOwners[state.selectedMethod] === true
  const amount = (cents: number | undefined) =>
    quoted || state.booking ? formatCents(cents ?? 0, currency, state.priceFormat) : ''

  const statusMessage = (): string => {
    switch (state.status) {
      case 'processing':
        // A booking the property collects, or one paid by transfer later, charges nothing while it is sent.
        return label(
          state.labels,
          state.verifying
            ? 'statusPending'
            : payAtProperty || state.selectedMethod === 'bank_transfer'
              ? 'processingBooking'
              : 'processing',
        )
      case 'requires_action':
        // Leaving for a pay page is not a bank verification.
        return label(state.labels, 'statusRequiresAction')
      case 'succeeded':
        return label(state.labels, 'statusSucceeded')
      case 'awaiting_transfer':
        return label(state.labels, 'statusAwaitingTransfer')
      default:
        return ''
    }
  }

  // Something is due now but no method can take it: every online gateway failed to load
  // (e.g. the currency is not supported) or is below its minimum, and there is no bank
  // transfer. With no methods at all, the property collects the deposit.
  const dueNow = amountDueNow(state, checkout)
  const blocked = (method: PaymentMethodName) => amountBlock(state, method, dueNow) !== null
  const allMethodsFailed =
    state.methods.length > 0 &&
    state.methods.every(
      ({ method }) =>
        method !== 'bank_transfer' && (Boolean(state.gatewayErrors[method]) || blocked(method)),
    )
  const onlyMinimums = allMethodsFailed && state.methods.every(({ method }) => blocked(method))
  const noUsableMethod =
    !payAtProperty && !state.confirmUnresolved && state.booking === null && allMethodsFailed
  const noUsableMessage = label(state.labels, onlyMinimums ? 'errorBelowMinimum' : 'errorNoMethods')

  // The guest corrected every highlighted field: "check the highlighted fields" no longer applies.
  const fieldsCorrected = state.validationFailed && checkout?.hasFieldErrors === false
  const visibleError = (): string => {
    if (state.error !== '' && !fieldsCorrected) return state.error
    if (isDone || payAtProperty) return ''
    if (allMethodsFailed && state.booking === null) return noUsableMessage
    if (state.selectedMethod === null) return ''

    return state.gatewayErrors[state.selectedMethod] ?? ''
  }

  return {
    hideSection,
    isDone,
    isProcessing,
    isLocked,
    payAtProperty,
    isFullPayment: dueNow > 0 && dueNow === checkout?.totalCents,
    submitLabel: payAtProperty
      ? label(state.labels, 'bookPayAtProperty')
      : state.selectedMethod === 'bank_transfer'
        ? label(state.labels, 'bookPayByTransfer')
        : fill(label(state.labels, 'confirmAndPay'), { amount: amount(dueNow) }),
    hideMethods: isDone || payAtProperty || state.methods.length === 0,
    showExpress: state.expressAvailable && !isDone && !isLocked && !payAtProperty && !submitBlocked,
    hideExpress: isDone || isLocked || payAtProperty || submitBlocked,
    showGatewayButton: selectedOwnsButton && !isDone && !payAtProperty && !submitBlocked,
    hideConfirmButton:
      hideSection ||
      isDone ||
      (selectedOwnsButton && !payAtProperty) ||
      state.verifying ||
      submitBlocked,
    isSubmitDisabled: isProcessing || state.verifying || noUsableMethod || submitBlocked,
    submitBlocked,
    noUsableMethod,
    noUsableMessage,
    statusMessage: statusMessage(),
    visibleError: visibleError(),
    bookingNumber: state.booking?.bookingNumber ?? '',
    showBookingNumber: isDone && (state.booking?.bookingNumber ?? '') !== '',
  }
}

export type DerivedPaymentState = ReturnType<typeof derive>

/** What one method card shows: disabled, why, and the note. */
export const methodView = (
  state: PaymentState,
  checkout: CheckoutState | undefined,
  method: PaymentMethodName,
) => {
  const block = amountBlock(state, method, amountDueNow(state, checkout))
  const currency = normalizeCurrency(checkout?.currency ?? '') ?? ''
  const isLocked = derive(state, checkout).isLocked

  return {
    unavailable: block !== null,
    disabled: isLocked || block !== null,
    note: block ? amountNote(state, block, currency) : '',
  }
}
