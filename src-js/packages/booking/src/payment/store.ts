/**
 * `ameliastay/payment` Interactivity store.
 *
 * Only `store`, `getContext` and `getElement` are imported from the runtime: all three exist
 * since WordPress 6.5, the minimum version. Any newer named import would fail to link on older cores.
 */
import { getContext, getElement, store } from '@wordpress/interactivity'
import { createPublicClient } from '../api/publicClient'
import { CHECKOUT_NAMESPACE } from '../checkout/contract'
import type { CheckoutStore } from '../checkout/contract'
import type { PaymentMethodName } from '../api/types'
import { createPaymentController } from './controller'
import type { PaymentController } from './controller'
import { gatewayLoaders } from './gateways/registry'
import { PAYMENT_NAMESPACE, derive, initialClientState, methodView } from './state'
import type { DerivedPaymentState, PaymentState } from './state'
import { logWarning } from '../log'

export interface PaymentStore {
  state: PaymentState &
    DerivedPaymentState & {
      hydrated: boolean
      isMethodDisabled: boolean
      isMethodUnavailable: boolean
      methodNote: string
      methodErrors: boolean[]
      sectionErrors: boolean[]
    }
  actions: {
    selectMethod(event: Event): void
    submit(): Promise<void>
    resetBooking(): void
  }
  callbacks: {
    init(): void
    syncAmount(): void
    syncSelection(): void
  }
}

/** The method of the card being rendered. */
const contextMethod = (): PaymentMethodName => getContext<{ method: PaymentMethodName }>().method

const checkoutStore = (): CheckoutStore | undefined =>
  store<CheckoutStore>(CHECKOUT_NAMESPACE) as CheckoutStore | undefined

export const registerPaymentStore = (): PaymentStore => {
  let controller: PaymentController | null = null
  let root: HTMLElement | null = null
  let state: PaymentState

  const getController = (): PaymentController => {
    controller ??= createPaymentController({
      state,
      checkout: checkoutStore,
      api: createPublicClient({ restUrl: state.restUrl }),
      loaders: gatewayLoaders,
    })

    return controller
  }

  const derived = () => derive(state, checkoutStore()?.state)
  const errorHasMethod = () =>
    !derived().hideMethods && state.methods.some(({ method }) => method === state.selectedMethod)

  const definition = {
    state: {
      ...initialClientState(),
      /** Always true in the browser; undefined while PHP renders (server-only markup). */
      hydrated: true,
      get isDone() {
        return derived().isDone
      },
      get showRetry() {
        return (
          !!derived().visibleError &&
          !derived().isProcessing &&
          !derived().showGatewayButton &&
          !derived().submitBlocked
        )
      },
      get submitLabel() {
        return derived().submitLabel
      },
      get isFullPayment() {
        return derived().isFullPayment
      },
      get isProcessing() {
        return derived().isProcessing
      },
      get isLocked() {
        return derived().isLocked
      },
      get payAtProperty() {
        return derived().payAtProperty
      },
      get showSection() {
        return !derived().hideSection
      },
      get showConfirmButton() {
        return !derived().hideConfirmButton
      },
      get hideSection() {
        return derived().hideSection
      },
      get hideMethods() {
        return derived().hideMethods
      },
      get showExpress() {
        return derived().showExpress
      },
      get hideExpress() {
        return derived().hideExpress
      },
      get showGatewayButton() {
        return derived().showGatewayButton
      },
      get hideConfirmButton() {
        return derived().hideConfirmButton
      },
      // Per method card (`data-wp-context='{"method":"…"}'`).
      get isMethodDisabled() {
        return methodView(state, checkoutStore()?.state, contextMethod()).disabled
      },
      get isMethodUnavailable() {
        return methodView(state, checkoutStore()?.state, contextMethod()).unavailable
      },
      get methodNote() {
        return methodView(state, checkoutStore()?.state, contextMethod()).note
      },
      get noUsableMessage() {
        return derived().noUsableMessage
      },
      get noUsableMethod() {
        return derived().noUsableMethod
      },
      get isSubmitDisabled() {
        return derived().isSubmitDisabled
      },
      get statusMessage() {
        return derived().statusMessage
      },
      // Only one template instantiates a live region: the selected card, or the section fallback.
      get methodErrors() {
        return derived().visibleError &&
          errorHasMethod() &&
          contextMethod() === state.selectedMethod
          ? [true]
          : []
      },
      get sectionErrors() {
        return derived().visibleError && !errorHasMethod() ? [true] : []
      },
      get visibleError() {
        return derived().visibleError
      },
      get bookingNumber() {
        return derived().bookingNumber
      },
      get showBookingNumber() {
        return derived().showBookingNumber
      },
    },
    actions: {
      selectMethod: (event: Event) => {
        const target = event.target as HTMLInputElement | null
        if (target?.value) getController().selectMethod(target.value)
      },
      submit: () => getController().submit(),
      resetBooking: () => getController().resetBooking(),
    },
    callbacks: {
      init: () => {
        const ref = getElement().ref as HTMLElement | null
        if (!ref) return
        // The stores hold one booking, so a page has one form; a second one is taken out.
        if (root !== null && root !== ref) {
          const duplicate = ref.closest<HTMLElement>('.amst-booking-form') ?? ref
          duplicate.hidden = true
          // Its radios would otherwise share a group with the live form's.
          duplicate
            .querySelectorAll('input[name]')
            .forEach((input) => input.removeAttribute('name'))
          const notice = ref
            .closest('[data-amst-booking]')
            ?.querySelector<HTMLElement>('[data-amst-duplicate-notice]')
          if (notice) notice.hidden = false
          logWarning('Only one booking form per page is supported.')
          return
        }
        root = ref
        // Back from a page the form sent the guest to (a pay page), restored as it was.
        window.addEventListener('pageshow', (event: PageTransitionEvent) => {
          if (event.persisted) getController().pageRestored()
        })
        void getController().init(ref)
      },
      syncAmount: () => {
        // Read what the mount depends on so the watch reruns when it changes.
        const checkout = checkoutStore()?.state
        void checkout?.amountDueNowCents
        void checkout?.currency
        void state.booking?.amountCents
        getController().syncAmount()
      },
      // `state.selected` is what the cards bind (`checked`, `is-selected`); PHP seeds it too.
      syncSelection: () => {
        const selected = state.selectedMethod
        state.selected = selected === null ? {} : { [selected]: true }
      },
    },
  }

  const registered = store(PAYMENT_NAMESPACE, definition) as unknown as PaymentStore
  state = registered.state

  return registered
}
