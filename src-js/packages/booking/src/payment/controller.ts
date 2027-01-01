/**
 * Checkout flow of the payment section, free of the Interactivity runtime so it can be tested
 * with fake gateways. `store.ts` wires it to `ameliastay/payment`.
 */
import {
  forgetConfirmationToken,
  confirmationUrl,
  rememberConfirmationToken,
} from '../confirmation/token'
import { PublicApiError } from '../api/publicClient'
import type { PublicClient } from '../api/publicClient'
import type {
  ConfirmRequest,
  ConfirmResponse,
  GatewayMethodConfig,
  GatewayMethodName,
  PaymentMethodName,
} from '../api/types'
import { normalizeCurrency } from '../checkout/contract'
import type { CheckoutStore } from '../checkout/contract'
import { confirmOutcomeUnknown, confirmWithRetry } from './confirmRetry'
import { formatCents } from './format'
import { GatewayAmountError, GatewayCancelledError, GatewayError } from './gateways/types'
import type {
  Amount,
  ConfirmExtras,
  Gateway,
  GatewayFactory,
  GatewayHost,
  GatewayLoaders,
  GatewayResult,
  PendingBooking,
  SubmitOptions,
} from './gateways/types'
import { fill, label } from './labels'
import type { PaymentLabelKey } from './labels'
import { buildReturnUrl, clearResume, stripReturnParams, takeReturnConfirmation } from './redirect'
import { bindSiteStorage } from '../storage/site'
import {
  amountBlock,
  amountNote,
  derive,
  EMPTY_BANK_TRANSFER,
  firstUsableMethod,
  resumableBooking,
} from './state'
import type { PaymentState } from './state'
import { logError } from '../log'

const GATEWAY_METHODS: readonly GatewayMethodName[] = ['square']

export interface PageAccess {
  href(): string
  replaceUrl(url: string): void
}

export interface PaymentControllerDeps {
  state: PaymentState
  checkout: () => CheckoutStore | undefined
  api: PublicClient
  loaders: GatewayLoaders
  page?: PageAccess
  sleep?: (ms: number) => Promise<void>
  /** Runs `run` once after `ms`; the wait for the browser to leave for a pay page. */
  later?: (run: () => void, ms: number) => void
  /** `payment-status` polls after the provider accepted a payment. */
  pollAttempts?: number
  pollIntervalMs?: number
}

/** How long the form waits for the browser to leave for the pay page before the button works again. */
export const PAY_PAGE_LEAVE_MS = 10_000

const isGatewayMethod = (method: PaymentMethodName | null): method is GatewayMethodName =>
  method !== null && (GATEWAY_METHODS as readonly string[]).includes(method)

const browserPage: PageAccess = {
  href: () => window.location.href,
  replaceUrl: (url) => window.history.replaceState(window.history.state, '', url),
}

const toPendingBooking = (response: ConfirmResponse): PendingBooking => ({
  id: response.id,
  confirmationToken: response.confirmation_token,
  returnUrl: response.return_url,
  bookingNumber: response.booking_number ?? '',
  status: response.status,
  paymentMethod: response.payment_method ?? null,
  clientSecret: response.client_secret ?? '',
  paymentIntentId: response.payment_intent_id ?? '',
  amountCents: response.deposit_amount_cents ?? 0,
  currency: normalizeCurrency(response.currency ?? '') ?? '',
})

/** Server codes whose message is the payment provider's raw answer. */
/** `confirm` refused: the chosen method's minimum is above the amount (nothing was created). */
const AMOUNT_TOO_SMALL = 'ameliastay_payment_amount_too_small'

const GATEWAY_ERROR_CODES: ReadonlySet<string> = new Set([
  'ameliastay_square_payment_declined',
  'ameliastay_square_payment_failed',
  'ameliastay_payment_gateway_error',
])

export const createPaymentController = (deps: PaymentControllerDeps) => {
  const { state, api } = deps
  const page = deps.page ?? browserPage
  const sleep = deps.sleep ?? ((ms: number) => new Promise((resolve) => setTimeout(resolve, ms)))
  const later =
    deps.later ??
    ((run: () => void, ms: number) => {
      setTimeout(run, ms)
    })
  const pollAttempts = deps.pollAttempts ?? 8
  const pollIntervalMs = deps.pollIntervalMs ?? 1500

  const gateways = new Map<GatewayMethodName, Gateway>()
  const mounting = new Map<GatewayMethodName, Promise<Gateway | null>>()
  let root: HTMLElement | null = null
  let running: Promise<void> | null = null
  let generation = 0
  let confirming: Promise<PendingBooking> | null = null
  /** Frozen until confirm gives a definite answer, including across manual retries. */
  let unresolvedConfirm: ConfirmRequest | null = null
  let unresolvedHasGatewayFields = false
  /** Amount key each mounted gateway was last given. */
  const appliedAmounts = new Map<GatewayMethodName, string>()

  const text = (key: PaymentLabelKey) => label(state.labels, key)
  const checkout = () => deps.checkout()
  const derived = () => derive(state, checkout()?.state)
  /** `checkout.validate()`; false until the checkout form registered its actions. */
  const validate = (): boolean => {
    // An unanswered confirm already captured the guest and stay. A pending booking also
    // needs no form (e.g. back from a failed redirect), and reuses the booking without confirm.
    // Neither is a new confirm, so the checkout's submit block does not apply to them.
    if (unresolvedConfirm || reusableBooking()) return true
    if (checkout()?.state.submitBlocked) return false
    const actions = checkout()?.actions
    return typeof actions?.validate === 'function' ? actions.validate() : false
  }

  const amount = (): Amount => {
    if (state.booking) {
      return { cents: state.booking.amountCents, currency: state.booking.currency }
    }
    const current = checkout()?.state

    return {
      cents: current?.amountDueNowCents ?? 0,
      currency: normalizeCurrency(current?.currency ?? '') ?? '',
    }
  }

  const errorMessage = (error: unknown): string => {
    if (error instanceof GatewayError && error.message !== '') return error.message
    if (error instanceof PublicApiError && error.code === AMOUNT_TOO_SMALL) {
      const minimum = Number(error.data.minimum_amount_cents)
      const currency =
        normalizeCurrency(typeof error.data.currency === 'string' ? error.data.currency : '') ??
        amount().currency
      return Number.isFinite(minimum) && minimum > 0
        ? fill(text('errorAmountTooSmall'), {
            amount: formatCents(minimum, currency, state.priceFormat),
          })
        : text('errorPaymentFailed')
    }
    if (error instanceof PublicApiError) {
      // A gateway's own wording ("Authorization error: 'CVV_FAILURE'") is not for guests.
      if (GATEWAY_ERROR_CODES.has(error.code)) return text('errorPaymentFailed')
      if (
        ['ameliastay_payment_method_not_enabled', 'ameliastay_payment_method_required'].includes(
          error.code,
        )
      )
        return text('errorGatewayUnavailable')
      if (error.status === 429) return text('errorRateLimited')
      if (error.status === 0) return text('errorNetwork')
    }

    return text('errorGeneric')
  }

  const fail = (message: string) => {
    state.status = 'failed'
    state.error = message
  }

  // ---------------------------------------------------------------------------
  // Gateways
  // ---------------------------------------------------------------------------

  const createHost = <M extends GatewayMethodName>(
    method: M,
    config: GatewayMethodConfig,
    element: HTMLElement,
  ): GatewayHost =>
    ({
      method,
      config: { ...config },
      labels: state.labels,
      locale: state.locale,
      fontCssUrl: state.fontCssUrl ?? '',
      api,
      root: element,
      mountPoint: (name: string) =>
        element.querySelector<HTMLElement>(`[data-amst-mount="${name}"]`),
      amount,
      validate: () => {
        if (!state.booking && !state.confirmUnresolved) state.selectedMethod = method
        const valid = validate()
        // Wallet preflight can end without a confirm event. run() saves again before sending.
        discardUnsent()
        return valid
      },
      submit: (options?: SubmitOptions) => submit(method, options),
      requiresAction: () => {
        state.status = 'requires_action'
      },
      setExpressAvailable: (available: boolean) => {
        state.expressAvailable = available
      },
      sessionToken: () => checkout()?.state.sessionToken ?? '',
      rejectAmount: () => rejectAmount(method),
      guest: () => {
        const guest = checkout()?.state.guest
        return {
          firstName: (guest?.firstName ?? '').trim(),
          lastName: (guest?.lastName ?? '').trim(),
          email: (guest?.email ?? '').trim(),
        }
      },
      returnUrl: () =>
        state.booking?.returnUrl ?? buildReturnUrl(page.href(), state.booking?.confirmationToken),
    }) as GatewayHost

  const loadGateway = async (method: GatewayMethodName): Promise<Gateway | null> => {
    const config = state.methods.find((entry) => entry.method === method) ?? undefined
    if (!root || !config || config.method === 'bank_transfer') return null

    const loader = deps.loaders[method]
    if (!loader) return null
    try {
      const factory = (await loader()) as GatewayFactory
      const gateway = factory(createHost(method, config, root) as never)
      state.buttonOwners = { ...state.buttonOwners, [method]: gateway.ownsSubmitButton }
      await gateway.mount()
      gateways.set(method, gateway)

      return gateway
    } catch (error) {
      if (error instanceof GatewayAmountError) {
        // Not broken: unusable for this amount only. Mount again when the amount grows.
        mounting.delete(method)
        rejectAmount(method)

        return null
      }
      logError(`${method} gateway is unavailable`, error)
      state.gatewayErrors = {
        ...state.gatewayErrors,
        [method]:
          error instanceof GatewayError && error.message !== ''
            ? error.message
            : text('errorGatewayUnavailable'),
      }

      return null
    }
  }

  const ensureGateway = (method: GatewayMethodName): Promise<Gateway | null> => {
    const existing = mounting.get(method)
    if (existing) return existing
    const loading = loadGateway(method)
    mounting.set(method, loading)

    return loading
  }

  /** The method is blocked by the amount due now (below its minimum). */
  const blockedByAmount = (method: PaymentMethodName) =>
    amountBlock(state, method, amount().cents) !== null

  /** Move the selection off a method that cannot take the amount (never while locked). */
  const ensureUsableSelection = () => {
    if (state.booking || state.confirmUnresolved || unresolvedConfirm) return
    const selected = state.selectedMethod
    if (
      selected !== null &&
      state.methods.some(({ method }) => method === selected) &&
      !blockedByAmount(selected)
    )
      return
    const usable = firstUsableMethod(state, amount().cents)
    state.selectedMethod = usable
  }

  /** The provider refused the current amount: unusable until the amount grows. */
  const rejectAmount = (method: PaymentMethodName) => {
    state.rejectedAmounts = { ...state.rejectedAmounts, [method]: amount().cents }
    if (isGatewayMethod(method)) appliedAmounts.delete(method)
    ensureUsableSelection()
  }

  /**
   * Mount enabled gateways once the amount is known and pass amount changes on. A method below
   * its minimum is neither mounted nor updated (no SDK, no provider error) until it is usable.
   */
  const syncAmount = () => {
    const current = amount()
    // Paid and under review (or still settling): no gateway to set up.
    if (!root || unresolvedConfirm || current.cents <= 0 || derived().isDone || state.verifying)
      return

    const key = `${current.cents}:${current.currency}`
    state.methods.forEach(({ method }) => {
      if (!isGatewayMethod(method) || blockedByAmount(method)) return
      const gateway = gateways.get(method)
      if (gateway) {
        if (appliedAmounts.get(method) !== key) gateway.updateAmount(current)
        appliedAmounts.set(method, key)
      } else {
        void ensureGateway(method).then((mounted) => {
          if (mounted) appliedAmounts.set(method, key)
        })
      }
    })
    ensureUsableSelection()
  }

  // ---------------------------------------------------------------------------
  // Booking
  // ---------------------------------------------------------------------------

  /** A pending booking with its client secret or pay page is paid again, never confirmed again. */
  const reusableBooking = (): PendingBooking | null => resumableBooking(state)

  /** One confirm attempt per booking; concurrent callers share its bounded resends. */
  const confirmBooking = (
    method: PaymentMethodName | null,
    extras: ConfirmExtras,
  ): Promise<PendingBooking> => {
    const reusable = reusableBooking()
    if (reusable) return Promise.resolve(reusable)
    if (confirming) return confirming

    const payload = unresolvedConfirm ?? checkout()?.state.confirmPayload
    if (!payload) return Promise.reject(new GatewayError(text('errorGeneric')))

    const body = unresolvedConfirm ?? {
      ...payload,
      ...(method ? { payment_method: method } : {}),
      ...extras,
    }
    if (!unresolvedConfirm) {
      forgetConfirmationToken()
      unresolvedHasGatewayFields = Object.keys(extras).length > 0
    }
    unresolvedConfirm = body
    state.confirmUnresolved = true
    const version = generation
    const attempt = confirmWithRetry(api, body)
      .then((response) => {
        if (version !== generation) return toPendingBooking(response)
        unresolvedConfirm = null
        unresolvedHasGatewayFields = false
        state.confirmUnresolved = false
        if (response.confirmation_token) {
          state.confirmationToken = response.confirmation_token
          rememberConfirmationToken(response.confirmation_token)
          checkout()?.actions.bindConfirmation?.(response.confirmation_token)
        }
        const booking = toPendingBooking(response)
        state.booking = booking
        if (response.bank_transfer) {
          const details = response.bank_transfer
          state.bankTransfer = {
            amount: formatCents(details.amount_cents, details.currency, state.priceFormat),
            accountHolder: details.account_holder ?? '',
            bankName: details.bank_name ?? '',
            accountNumber: details.account_number ?? '',
            reference: details.payment_reference ?? '',
            dueDate: details.due_date ?? '',
            instructions: details.instructions ?? '',
            summary: details.summary ?? '',
          }
          state.hasBankTransfer = true
        }

        return booking
      })
      .catch((error: unknown) => {
        if (
          version === generation &&
          error instanceof PublicApiError &&
          typeof error.data.confirmation_token === 'string'
        ) {
          state.confirmationToken = error.data.confirmation_token
          rememberConfirmationToken(error.data.confirmation_token)
          checkout()?.actions.bindConfirmation?.(error.data.confirmation_token)
        }
        throw error
      })
      .finally(() => {
        if (confirming === attempt) confirming = null
      })

    confirming = attempt
    return attempt
  }

  const markConfirmed = (bookingNumber?: string) => {
    if (state.booking) {
      state.booking = {
        ...state.booking,
        status: 'confirmed',
        bookingNumber: bookingNumber || state.booking.bookingNumber,
      }
    }
    state.verifying = false
    state.status = 'succeeded'
    state.error = ''
    clearResume()
  }

  const applyResult = async (result: GatewayResult, booking: PendingBooking) => {
    switch (result.status) {
      case 'succeeded':
        markConfirmed(result.bookingNumber)
        return
      case 'verify':
        return
      case 'requires_action':
        state.status = 'requires_action'
        return
      case 'pending_review':
        // Paid, not confirmed yet: no retry and no polling, the property decides.
        state.verifying = true
        state.status = 'processing'
        return
      case 'cancelled':
        state.status = 'idle'
        state.error = text('errorCancelled')
        return
      default:
        if (result.bookingClosed) {
          // The provider cannot charge this booking any more: unlock, the next try confirms anew.
          state.booking = null
        }
        fail(result.message || text('errorPaymentFailed'))
    }
  }

  // ---------------------------------------------------------------------------
  // Flow
  // ---------------------------------------------------------------------------

  const runGateway = async (
    method: GatewayMethodName,
    gateway: Gateway,
    options: SubmitOptions,
  ) => {
    const version = generation
    try {
      // Keep captured tokens, but gateways without them still need prepare (their own form check).
      const extras =
        unresolvedConfirm && unresolvedHasGatewayFields
          ? {}
          : await (options.prepared ?? gateway.prepare())
      if (version !== generation) return
      const booking = await confirmBooking(method, extras)
      if (version !== generation) return
      const result = await gateway.complete(booking)
      if (version !== generation) return
      await applyResult(result, booking)
    } catch (error) {
      if (version !== generation) return
      gateway.abort?.(error)
      throw error
    }
  }

  const discardUnsent = () => {
    if (!state.confirmUnresolved && !unresolvedConfirm && !state.booking)
      checkout()?.actions.discardUnsentConfirm?.()
  }

  const run = async (requested: PaymentMethodName | null, options: SubmitOptions) => {
    if (derived().submitBlocked) return
    const version = generation
    const alreadyUnresolved = state.confirmUnresolved
    const current = derived()
    const method = unresolvedConfirm
      ? (unresolvedConfirm.payment_method ?? null)
      : current.payAtProperty
        ? null
        : ((state.booking?.paymentMethod as PaymentMethodName | null) ?? requested)
    const gateway = isGatewayMethod(method) ? gateways.get(method) : undefined
    // Every exit below either starts a request or leaves a visible message.
    // `verifying`: the payment is recorded or still settling, so a second charge must not start.
    if (current.isDone || state.verifying) return
    state.validationFailed = false
    if (current.noUsableMethod) {
      discardUnsent()
      state.error = text('errorNoMethods')
      return
    }
    // Not quoted yet (initiate still running or failed): say so instead of a field error.
    if (!unresolvedConfirm && !reusableBooking() && (checkout()?.state.sessionToken ?? '') === '') {
      discardUnsent()
      state.error = text('errorQuote')
      return
    }

    if (method !== null && !state.booking) {
      const block = amountBlock(state, method, amount().cents)
      if (block) {
        discardUnsent()
        state.error = amountNote(state, block, amount().currency)
        return
      }
    }
    if (!current.payAtProperty && method === null) {
      discardUnsent()
      state.error = text('errorChooseMethod')
      return
    }
    // Synchronous part: wallets call this inside their click handler.
    state.error = ''
    state.selectedMethod = method
    if (!validate()) {
      discardUnsent()
      gateway?.abort?.(new GatewayError(text('errorValidation')))
      state.error = text('errorValidation')
      state.validationFailed = true
      if (state.status === 'failed') state.status = 'idle'
      return
    }
    state.selectedMethod = method
    state.status = 'processing'
    state.verifying = false
    // Preparation can await an SDK. Keep the held stay fixed until it either sends or exits.
    if (!state.booking) state.confirmUnresolved = true

    try {
      // A reload can retain a frozen confirm after its gateway was disabled or left the site. Ask
      // the server for that same outcome before any SDK preparation; never replace it with another
      // payment. A booking it made is shown; a refusal means none was made and unlocks the methods.
      // A Square body carries its card nonce, which a reload loses, so only the frozen body in
      // memory can replay it; without it the tab stays blocked rather than risk a second charge.
      if (
        alreadyUnresolved &&
        method !== null &&
        method !== 'bank_transfer' &&
        (method !== 'square' || unresolvedConfirm !== null) &&
        !state.methods.some((entry) => entry.method === method)
      ) {
        const booking = await confirmBooking(method, {})
        if (version !== generation) return
        if (booking.confirmationToken) {
          state.verifying = true
          state.status = 'processing'
        } else {
          fail(text('errorGatewayUnavailable'))
        }
        return
      }
      if (method === null || method === 'bank_transfer') {
        const booking = await confirmBooking(method, {})
        if (version !== generation) return
        if (state.hasBankTransfer) {
          state.status = 'awaiting_transfer'
        } else {
          markConfirmed(booking.bookingNumber)
        }
        return
      }

      const ready = gateway ?? (await ensureGateway(method))
      if (!ready)
        throw new GatewayError(state.gatewayErrors[method] ?? text('errorGatewayUnavailable'))
      if (version !== generation) return
      await runGateway(method, ready, options)
    } catch (error) {
      if (version !== generation) return
      if (!alreadyUnresolved && !unresolvedConfirm && !state.booking) {
        state.confirmUnresolved = false
        checkout()?.actions.discardUnsentConfirm?.()
      }
      if (error instanceof GatewayCancelledError) {
        // Closed before anything was charged: back to the start, not a failure.
        state.status = 'idle'
        state.error = error.message || text('errorCancelled')
        return
      }
      logError('payment failed', error)
      // A kept Square booking with an indeterminate charge is read by token, never re-quoted.
      if (error instanceof PublicApiError && typeof error.data.confirmation_token === 'string') {
        unresolvedConfirm = null
        unresolvedHasGatewayFields = false
        state.confirmUnresolved = false
        state.verifying = true
        state.status = 'processing'
        state.error = ''
        return
      }
      // Let checkout distinguish a refused confirm from a hold consumed after commit.
      if (
        error instanceof PublicApiError &&
        state.booking === null &&
        !confirmOutcomeUnknown(error)
      ) {
        unresolvedConfirm = null
        unresolvedHasGatewayFields = false
        state.confirmUnresolved = false
        const refusal = checkout()?.actions.handleConfirmError?.({
          code: error.code,
          status: error.status,
          data: error.data,
        }) ?? { handled: false, requote: true }
        ensureUsableSelection()
        if (refusal.requote) {
          await checkout()?.actions.requote?.()
          // resetBooking() or a newer run during the requote owns the status now.
          if (version !== generation) return
        }
        if (refusal.handled) {
          state.status = 'idle'
          state.error = ''
          return
        }
      }
      fail(errorMessage(error))
      if (error instanceof PublicApiError && error.code === AMOUNT_TOO_SMALL) {
        // Nothing was created: learn the minimum, disable that card, offer the next method.
        const reported = typeof error.data.gateway === 'string' ? error.data.gateway : ''
        const gatewayName =
          state.methods.find((entry) => entry.method === reported)?.method ?? method
        const minimum = Number(error.data.minimum_amount_cents)
        if (gatewayName && Number.isFinite(minimum) && minimum > 0) {
          state.learnedMinimums = { ...state.learnedMinimums, [gatewayName]: minimum }
        }
        ensureUsableSelection()
      }
    }
  }

  /** Run the checkout for a method. One run at a time; a second call joins the first. */
  const submit = (
    method?: PaymentMethodName | null,
    options: SubmitOptions = {},
  ): Promise<void> => {
    if (running) return running
    const attempt = run(method === undefined ? state.selectedMethod : method, options).finally(
      () => {
        if (running === attempt) running = null
      },
    )
    running = attempt

    return attempt
  }

  const selectMethod = (method: string) => {
    if (derived().isLocked || derived().isProcessing || derived().isDone) return
    const config = state.methods.find((entry) => entry.method === method)
    if (!config || blockedByAmount(config.method)) return
    state.selectedMethod = config.method
    state.error = ''
    if (state.status === 'failed') state.status = 'idle'
  }

  // ---------------------------------------------------------------------------
  // Page load
  // ---------------------------------------------------------------------------

  /** Back from a payment page: restore the booking and ask the server how it went. */
  const resumeFromRedirect = async (): Promise<boolean> => {
    const version = generation
    const href = page.href()
    // Whatever the outcome: without a matching resume record the confirmation token takes over,
    // and the client secret must not stay in the address bar either way.
    const clean = stripReturnParams(href)
    if (clean !== href) page.replaceUrl(clean)
    return false
  }

  const init = async (element: HTMLElement) => {
    root = element
    bindSiteStorage(state.restUrl)
    const token = takeReturnConfirmation(page.href())
    if (token) {
      const url = confirmationUrl(page.href(), token)
      if (url !== page.href()) page.replaceUrl(url)
    }
    if (!(await resumeFromRedirect())) syncAmount()
  }

  /**
   * The browser showed this page again from its back/forward cache, e.g. Back from the
   * pay page: the page is as it was when it left, waiting for that page. The guest
   * came back without finishing there, so the button works again and its next click reuses the
   * booking and its pay page (no second `confirm`).
   */
  const pageRestored = () => {
    return
  }

  return {
    init,
    syncAmount,
    submit,
    selectMethod,
    pageRestored,
    resetBooking: () => {
      generation += 1
      running = null
      confirming = null
      unresolvedConfirm = null
      unresolvedHasGatewayFields = false
      state.booking = null
      state.confirmationToken = null
      state.confirmUnresolved = false
      state.status = 'idle'
      state.verifying = false
      state.error = ''
      state.bankTransfer = { ...EMPTY_BANK_TRANSFER }
      state.hasBankTransfer = false
      clearResume()
      ensureUsableSelection()
    },
    /** For tests and the store: the mounted gateway of a method. */
    gateway: (method: GatewayMethodName) => gateways.get(method),
  }
}

export type PaymentController = ReturnType<typeof createPaymentController>
