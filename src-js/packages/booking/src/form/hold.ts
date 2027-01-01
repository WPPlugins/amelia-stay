import type { QuoteState } from './state'

const HOLD_DURATION = 15 * 60 * 1000
const SAFETY_MARGIN = 15 * 1000

/** Use the local clock for timers, allowing a full hold when the clocks disagree. */
export const holdDeadline = (expiresAt: string, now = Date.now()): number => {
  const remaining = Date.parse(expiresAt) - now
  const duration =
    Number.isFinite(remaining) && remaining > 0 && remaining <= HOLD_DURATION
      ? remaining
      : HOLD_DURATION

  return now + duration - SAFETY_MARGIN
}

interface HoldTimerOptions {
  getQuote: () => QuoteState | null
  isExpired: () => boolean
  isPaymentInProgress: () => boolean
  expire: () => void
}

/** One timer per form; background tabs also check their deadline when they become active. */
export const createHoldTimer = (options: HoldTimerOptions) => {
  let timer: ReturnType<typeof setTimeout> | undefined
  let disposed = false

  const clear = () => {
    clearTimeout(timer)
    timer = undefined
  }

  const watch = () => {
    if (disposed) return
    clear()
    // Read all dependencies even while blocked, so the store watch can run when they change.
    const quote = options.getQuote()
    const expired = options.isExpired()
    const paymentInProgress = options.isPaymentInProgress()
    if (!quote || expired || paymentInProgress) return

    const remaining = quote.holdDeadline - Date.now()
    if (!Number.isFinite(remaining) || remaining <= 0) {
      options.expire()
      return
    }
    timer = setTimeout(watch, remaining)
  }

  const onVisibilityChange = () => {
    if (document.visibilityState === 'visible') watch()
  }

  document.addEventListener('visibilitychange', onVisibilityChange)
  window.addEventListener('focus', watch)

  return {
    watch,
    dispose: () => {
      disposed = true
      clear()
      document.removeEventListener('visibilitychange', onVisibilityChange)
      window.removeEventListener('focus', watch)
    },
  }
}
