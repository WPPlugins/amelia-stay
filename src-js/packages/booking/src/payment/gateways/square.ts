/**
 * Square gateway: Web Payments SDK card form in `square-card`, Apple Pay and Google Pay buttons
 * in `square-wallets`. Only card and wallets: no ACH, gift cards, Afterpay or Cash App Pay.
 *
 * The charge happens inside `POST confirm` (`autocomplete: true` on the server), so this gateway
 * only produces a single-use token:
 *
 * - Card ("Confirm booking"): `prepare()` calls `card.tokenize(verificationDetails)`. Square runs
 *   buyer verification (SCA / 3DS) inside tokenization; `verifyBuyer()` is deprecated for cards,
 *   so there is no verification token on this path.
 * - Wallets: `tokenize()` runs synchronously inside the button click (Apple requires it), then
 *   the token goes through `payments.verifyBuyer()`, which Square's Apple Pay and Google Pay
 *   guides still prescribe for wallet SCA (wallet `tokenize()` takes no verification details);
 *   the promise is handed to `host.submit({ prepared })`.
 *
 * Every attempt tokenizes again (tokens are single-use). After a failed `confirm`
 * (`ameliastay_square_payment_failed`, outcome at Square unknown) nothing retries on its own:
 * the store shows the error and only the guest's next click starts a new attempt.
 *
 * The SDK is loaded from Square's CDN for the configured environment, only when this chunk is
 * imported; it is never bundled.
 */
import type {
  ApplePay,
  BillingContact,
  Card,
  CardClassSelectors,
  ChargeCardVerificationDetails,
  ChargeVerifyBuyerDetails,
  GooglePay,
  Payments,
  PaymentRequest,
  Square,
  TokenResult,
} from '@square/web-payments-sdk-types'
import type { SquareMethodConfig } from '../../api/types'
import { amountDecimalsOf, toSquareAmount } from '../amount'
import { GatewayCancelledError, GatewayError } from './types'
import type { Amount, ConfirmExtras, Gateway, GatewayFactory, GatewayHost } from './types'
import { logError, logWarning } from '../../log'

export const SQUARE_SDK_URLS: Record<SquareMethodConfig['environment'], string> = {
  sandbox: 'https://sandbox.web.squarecdn.com/v1/square.js',
  production: 'https://web.squarecdn.com/v1/square.js',
}

// ---------------------------------------------------------------------------
// SDK loading
// ---------------------------------------------------------------------------

const loading = new Map<string, Promise<Square>>()

const squareGlobal = (): Square | undefined => (window as { Square?: Square }).Square

/** Add Square's `<script>` once per URL; resolves with `window.Square`. */
export const loadSquareSdk = (environment: SquareMethodConfig['environment']): Promise<Square> => {
  const url = SQUARE_SDK_URLS[environment]
  const existing = squareGlobal()
  if (existing) return Promise.resolve(existing)
  const pending = loading.get(url)
  if (pending) return pending

  const promise = new Promise<Square>((resolve, reject) => {
    const script = document.createElement('script')
    script.src = url
    script.async = true
    script.addEventListener('load', () => {
      const square = squareGlobal()
      if (square) {
        resolve(square)
      } else {
        reject(new Error('Square.js loaded without window.Square'))
      }
    })
    script.addEventListener('error', () => {
      script.remove()
      reject(new Error(`Square.js could not be loaded from ${url}`))
    })
    document.head.appendChild(script)
  }).catch((error: unknown) => {
    // Let a later mount try again.
    loading.delete(url)
    throw error
  })
  loading.set(url, promise)

  return promise
}

// ---------------------------------------------------------------------------
// Amounts, country, locale
// ---------------------------------------------------------------------------

/** Square seller countries by the only currency they charge in. */
const COUNTRY_BY_CURRENCY: Record<string, string> = {
  USD: 'US',
  CAD: 'CA',
  GBP: 'GB',
  AUD: 'AU',
  JPY: 'JP',
}
const EURO_COUNTRIES = new Set(['IE', 'FR', 'ES'])

/**
 * Seller country for the wallet payment request. `payment-config` does not send the location's
 * country; the location charges in the property currency, which names the country except for
 * EUR (Ireland, France, Spain), where the site locale decides.
 */
export const squareCountry = (currency: string, locale: string): string => {
  const byCurrency = COUNTRY_BY_CURRENCY[currency]
  if (byCurrency) return byCurrency
  const region = (locale.split(/[_-]/)[1] ?? '').toUpperCase()
  if (currency === 'EUR') return EURO_COUNTRIES.has(region) ? region : 'IE'

  return /^[A-Z]{2}$/.test(region) ? region : 'US'
}

/** WordPress locale (`pt_BR`, `de_DE_formal`) → BCP 47 (`pt-BR`, `de-DE`). */
export const toSquareLocale = (locale: string): string => {
  const [language = '', region = ''] = locale.split(/[_-]/)

  return region ? `${language}-${region.toUpperCase()}` : language
}

// ---------------------------------------------------------------------------
// Card styling
// ---------------------------------------------------------------------------

/** Token defaults; keep equal to the defaults on `.amst-booking` in `styles/tokens.scss`. */
const STYLE_DEFAULTS = {
  '--amst-color-text-primary': '#1a1a1a',
  '--amst-color-text-muted': '#5f5f5f',
  '--amst-color-accent-default': '#1f1f1f',
  '--amst-color-bg-surface': '#ffffff',
  '--amst-color-border-default': '#cfcfcf',
  '--amst-color-danger-default': '#c4261d',
  '--amst-radius-md': '8px',
  '--amst-text-body-lg-size': '16px',
} as const

type StyleToken = keyof typeof STYLE_DEFAULTS

// Square rejects an invalid style value and `attach()` then fails: only pass plain values.
const COLOR = /^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i
const LENGTH = /^\d+(\.\d+)?px$/

const readStyleTokens = (element: Element | null): Record<StyleToken, string> => {
  const style = element ? getComputedStyle(element) : null
  const tokens = { ...STYLE_DEFAULTS } as Record<StyleToken, string>
  ;(Object.keys(STYLE_DEFAULTS) as StyleToken[]).forEach((name) => {
    const value = style?.getPropertyValue(name).trim() ?? ''
    const valid = name.startsWith('--amst-color') ? COLOR.test(value) : LENGTH.test(value)
    if (valid) tokens[name] = value
  })

  return tokens
}

/**
 * Square card styles from the same `--amst-*` tokens as the rest of the form. Square styles
 * only colours, font size and borders of the field container; its height is Square's own.
 */
export const squareCardStyle = (element: Element | null): CardClassSelectors => {
  const tokens = readStyleTokens(element)

  return {
    input: {
      backgroundColor: tokens['--amst-color-bg-surface'],
      color: tokens['--amst-color-text-primary'],
      fontSize: tokens['--amst-text-body-lg-size'],
    },
    'input::placeholder': { color: tokens['--amst-color-text-muted'] },
    '.input-container': {
      borderColor: tokens['--amst-color-border-default'],
      borderRadius: tokens['--amst-radius-md'],
      borderWidth: '1px',
    },
    '.input-container.is-focus': { borderColor: tokens['--amst-color-accent-default'] },
    '.input-container.is-error': { borderColor: tokens['--amst-color-danger-default'] },
    '.message-text.is-error': { color: tokens['--amst-color-danger-default'] },
    '.message-icon.is-error': { color: tokens['--amst-color-danger-default'] },
  }
}

// ---------------------------------------------------------------------------
// Gateway
// ---------------------------------------------------------------------------

type Wallet = { kind: 'apple_pay'; method: ApplePay } | { kind: 'google_pay'; method: GooglePay }

export interface SquareGatewayDeps {
  loadSquare: (environment: SquareMethodConfig['environment']) => Promise<Square | null>
  /** Buyer for SCA (`billingContact`); defaults to the guest from the booking form. */
  billingContact?: (host: GatewayHost<SquareMethodConfig>) => BillingContact
}

/** The guest the booking form already collected, without empty fields. */
export const guestContact = (host: GatewayHost<SquareMethodConfig>): BillingContact => {
  const { firstName, lastName, email } = host.guest()

  return {
    ...(firstName ? { givenName: firstName } : {}),
    ...(lastName ? { familyName: lastName } : {}),
    ...(email ? { email } : {}),
  }
}

export const createSquareGatewayWith =
  (deps: SquareGatewayDeps): GatewayFactory<'square'> =>
  (host: GatewayHost<SquareMethodConfig>): Gateway => {
    const billingContact = deps.billingContact ?? guestContact
    let payments: Payments | null = null
    let card: Card | null = null
    let paymentRequest: PaymentRequest | null = null
    /** An amount `paymentRequest.update()` refused while a wallet sheet was open. */
    let staleAmount: Amount | null = null
    let walletRunning = false
    const wallets: Wallet[] = []
    const cleanups: Array<() => void> = []
    let resizeObserver: ResizeObserver | null = null

    const unavailable = () => new GatewayError(host.labels.errorGatewayUnavailable)
    const failed = () => new GatewayError(host.labels.errorPaymentFailed)

    const total = ({ cents }: Amount) => ({
      amount: toSquareAmount(cents, amountDecimalsOf(host.config)),
      label: host.labels.title || host.labels.squareTitle,
    })

    /** Apply the amount to the wallet payment request; false while a sheet is open. */
    const applyAmount = (amount: Amount): boolean => {
      if (!paymentRequest) return true
      try {
        return paymentRequest.update({ currencyCode: amount.currency, total: total(amount) })
      } catch (error) {
        logError('Square payment request update failed', error)

        return true
      }
    }

    /** Throw a guest-facing error for every token result but `OK`. */
    const tokenOf = (result: TokenResult, invalidMessage: string): string => {
      switch (result.status) {
        case 'OK':
          return result.token
        case 'Cancel':
        case 'Abort':
          // Closed before anything was charged: the store returns to idle.
          throw new GatewayCancelledError(host.labels.errorCancelled)
        case 'Invalid':
          throw new GatewayError(invalidMessage)
        default:
          logError('Square tokenization failed', result)
          throw failed()
      }
    }

    const chargeDetails = (amount: Amount) => ({
      amount: toSquareAmount(amount.cents, amountDecimalsOf(host.config)),
      currencyCode: amount.currency,
      intent: 'CHARGE' as const,
      billingContact: billingContact(host),
    })

    /**
     * Tokenize a wallet. Must be called synchronously inside the click: `tokenize()` runs before
     * the first `await`.
     */
    const tokenizeWallet = async (wallet: Wallet): Promise<ConfirmExtras> => {
      let token: string
      try {
        token = tokenOf(await wallet.method.tokenize(), host.labels.errorPaymentFailed)
      } catch (error) {
        if (error instanceof GatewayError) throw error
        logError('Square wallet tokenization failed', error)
        throw failed()
      }
      const sdk = payments
      if (!sdk) throw unavailable()
      try {
        const details: ChargeVerifyBuyerDetails = chargeDetails(host.amount())
        const verification = await sdk.verifyBuyer(token, details)

        return verification?.token
          ? { square_source_id: token, square_verification_token: verification.token }
          : { square_source_id: token }
      } catch (error) {
        // Never charge a wallet token whose buyer verification failed.
        logError('Square buyer verification failed', error)
        throw failed()
      }
    }

    const onWalletClick = (wallet: Wallet) => (event: Event) => {
      event.preventDefault()
      // The form shows its own errors; the sheet must not open for an invalid form.
      if (walletRunning || !host.validate()) return
      if (staleAmount && applyAmount(staleAmount)) staleAmount = null

      walletRunning = true
      const prepared = tokenizeWallet(wallet)
      // `submit` may join a run already in progress and ignore `prepared`.
      prepared.catch(() => {})
      void host.submit({ prepared }).finally(() => {
        walletRunning = false
      })
    }

    const listen = (element: HTMLElement, wallet: Wallet) => {
      const handler = onWalletClick(wallet)
      element.addEventListener('click', handler)
      cleanups.push(() => {
        element.removeEventListener('click', handler)
        element.remove()
      })
    }

    const mountApplePay = async (sdk: Payments, request: PaymentRequest, target: HTMLElement) => {
      if (!host.config.apple_pay) return
      try {
        // Rejects (PaymentMethodUnsupportedError) where Apple Pay is not available.
        const method = await sdk.applePay(request)
        const button = document.createElement('button')
        button.type = 'button'
        button.className = 'amst-payment__wallet amst-payment__wallet--apple-pay'
        button.setAttribute('aria-label', 'Apple Pay')
        // Safari draws Apple's button: see `.amst-payment__wallet--apple-pay` in styles/style.scss.
        target.appendChild(button)
        const wallet: Wallet = { kind: 'apple_pay', method }
        wallets.push(wallet)
        listen(button, wallet)
      } catch {
        // Not available on this device or browser: no button.
      }
    }

    const mountGooglePay = async (sdk: Payments, request: PaymentRequest, target: HTMLElement) => {
      const container = document.createElement('div')
      container.className = 'amst-payment__wallet amst-payment__wallet--google-pay'
      target.appendChild(container)
      let method: GooglePay | null = null
      try {
        method = await sdk.googlePay(request)
        await method.attach(container, {
          buttonColor: 'black',
          buttonSizeMode: 'fill',
          buttonType: 'long',
          buttonRadius: 8,
        })
        const wallet: Wallet = { kind: 'google_pay', method }
        wallets.push(wallet)
        listen(container, wallet)
      } catch {
        // Not available here: no button, and the empty mount stays hidden.
        container.remove()
        void method?.destroy().catch(() => {})
      }
    }

    const mountWallets = async (sdk: Payments, amount: Amount) => {
      const target = host.mountPoint('square-wallets')
      if (!target) return
      try {
        paymentRequest = sdk.paymentRequest({
          countryCode: squareCountry(amount.currency, host.locale),
          currencyCode: amount.currency,
          total: total(amount),
        })
      } catch (error) {
        logWarning('Square wallets are not available', error)
        return
      }
      await mountApplePay(sdk, paymentRequest, target)
      await mountGooglePay(sdk, paymentRequest, target)
    }

    return {
      ownsSubmitButton: false,

      mount: async () => {
        const target = host.mountPoint('square-card')
        const amount = host.amount()
        const { application_id: applicationId, location_id: locationId } = host.config
        if (!target || amount.cents <= 0 || amount.currency === '') throw unavailable()
        if (!applicationId || !locationId) throw unavailable()

        const square = await deps.loadSquare(host.config.environment)
        if (!square) throw unavailable()
        const sdk = square.payments(applicationId, locationId)
        payments = sdk
        try {
          // Without it the SDK follows the browser language.
          await sdk.setLocale(toSquareLocale(host.locale))
        } catch {
          // FeatureDisabledError or an unsupported locale: keep the browser language.
        }

        const created = await sdk.card({ style: squareCardStyle(host.root) })
        card = created
        await created.attach(target)
        // The method body is `display: none` until Square is selected; Square sizes the card
        // only when it becomes visible again if told to.
        if (typeof ResizeObserver !== 'undefined') {
          let visible = target.offsetWidth > 0
          resizeObserver = new ResizeObserver(() => {
            const now = target.offsetWidth > 0
            if (now && !visible) created.recalculateSize()
            visible = now
          })
          resizeObserver.observe(target)
        }
        await mountWallets(sdk, amount)
      },

      updateAmount: (amount: Amount) => {
        if (amount.cents <= 0) return
        staleAmount = applyAmount(amount) ? null : amount
      },

      prepare: async (): Promise<ConfirmExtras> => {
        if (!card) throw unavailable()
        const verificationDetails: ChargeCardVerificationDetails = {
          ...chargeDetails(host.amount()),
          customerInitiated: true,
          sellerKeyedIn: false,
        }
        let result: TokenResult
        try {
          // Buyer verification (3DS) happens inside tokenization.
          result = await card.tokenize(verificationDetails)
        } catch (error) {
          logError('Square card tokenization failed', error)
          throw failed()
        }

        return { square_source_id: tokenOf(result, host.labels.errorValidation) }
      },

      complete: async (booking) => {
        // The charge ran inside `confirm`; a booking that is not confirmed was not paid now.
        if (booking.status === 'confirmed') {
          return { status: 'succeeded', bookingNumber: booking.bookingNumber }
        }

        return {
          status: 'failed',
          message: booking.status === 'pending' ? host.labels.statusPending : undefined,
          bookingClosed: true,
        }
      },

      abort: () => {
        // Nothing to release: the token is spent and the next attempt tokenizes again. No retry
        // here — after `ameliastay_square_payment_failed` the outcome at Square is unknown.
        walletRunning = false
      },

      destroy: () => {
        resizeObserver?.disconnect()
        resizeObserver = null
        cleanups.splice(0).forEach((cleanup) => cleanup())
        wallets.splice(0).forEach(({ method }) => void method.destroy().catch(() => {}))
        void card?.destroy().catch(() => {})
        card = null
        paymentRequest = null
        payments = null
      },
    }
  }

export const createSquareGateway: GatewayFactory<'square'> = createSquareGatewayWith({
  loadSquare: loadSquareSdk,
})
