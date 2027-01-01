import type { BookingConfirmation } from '../api/types'
import type { PublicClient } from '../api/publicClient'
import { PublicApiError } from '../api/publicClient'
import { pollConfirmation } from '../confirmation/poll'
import {
  CONFIRMATION_PARAM,
  forgetConfirmationToken,
  showConfirmationToken,
} from '../confirmation/token'
import { takeReturnConfirmation } from '../payment/redirect'
import { logError } from '../log'
import type { PaymentState } from '../payment/state'
import { buildConfirmationView, isFinalConfirmation } from './confirmation'
import { buildBookingIcs } from './ics'
import { toErrorView } from './errors'
import { t } from './labels'
import { clearForm } from './persist'
import { requote } from './quote'
import type { FormState } from './state'

/** Invalid incoming secrets must never fall back to a previous booking in this tab. */
export const takeFormConfirmation = () => {
  const params = new URL(window.location.href).searchParams
  const incoming = params.get(CONFIRMATION_PARAM)
  if (incoming !== null && !/^[0-9a-f]{64}$/.test(incoming)) {
    forgetConfirmationToken()
    return { token: null, notFound: true, resume: false }
  }
  let resume = incoming !== null
  const token = takeReturnConfirmation(window.location.href)
  if (token) showConfirmationToken(token)
  return { token, notFound: false, resume }
}

export const createConfirmationFlow = (deps: {
  state: FormState
  api: PublicClient
  payment: () => PaymentState
  resetPayment: () => void
  clearCheckout: () => void
  key: () => string
  save: (token?: string) => void
  enterDetails: () => void
  enterView: () => void
  focus: () => void
  root: HTMLElement
  initial: ReturnType<typeof takeFormConfirmation>
}) => {
  const { state } = deps
  let token = deps.initial.token
  let generation = 0
  let request: AbortController | null = null
  let timer: ReturnType<typeof setTimeout> | undefined
  let wake: (() => void) | null = null
  let lastPayment = ''
  let activeRead: Promise<BookingConfirmation> | null = null
  let final = false
  let clockTimer: ReturnType<typeof setTimeout> | undefined
  // The stored checkout belongs to the booking on screen only when its confirm received this token.
  const ownsRecord = () => !state.quote || (!!token && state.confirmedToken === token)
  const hasRecord = () =>
    !!state.quote && !!state.sessionToken && !!state.idempotencyKey && !!token && ownsRecord()
  const canPayAgain = () => {
    const { booking, methods } = deps.payment()
    const method = booking?.paymentMethod ?? state.sent?.method
    return !method || methods.some((entry) => entry.method === method) || false
  }
  const model = () =>
    buildConfirmationView(state, state.confirmation, hasRecord(), state.now, canPayAgain())
  const stop = () => {
    generation += 1
    request?.abort()
    activeRead = null
    clearTimeout(timer)
    wake?.()
    wake = null
    state.busy.confirmation = false
  }
  const clearRecord = () => clearForm(deps.key())
  const scheduleClock = () => {
    clearTimeout(clockTimer)
    if (state.view !== 'confirmation') return
    const now = Date.now()
    const hold = Date.parse(state.confirmation?.booking?.payment.hold_expires_at ?? '')
    const retry = state.confirmationError?.retryAt ?? 0
    const deadlines = [now + 60_000, hold, retry].filter(
      (time) => Number.isFinite(time) && time > now,
    )
    clockTimer = setTimeout(
      () => {
        state.now = Date.now()
        scheduleClock()
      },
      Math.min(...deadlines) - now,
    )
  }
  const apply = (booking: BookingConfirmation) => {
    state.now = Date.now()
    const gaveUp = booking.payment.status === 'processing' && !!state.confirmation?.gaveUp
    state.confirmation = { status: 'ready', booking, gaveUp }
    state.confirmationError = null
    final = isFinalConfirmation(booking)
    // Another booking's final outcome leaves this tab's own checkout in place.
    if (!final) deps.save()
    else if (ownsRecord()) clearRecord()
    state.announcement = model().title
    scheduleClock()
  }
  const read = (round: number): Promise<BookingConfirmation> => {
    if (round !== generation || state.view !== 'confirmation' || !token || final)
      return Promise.reject(new Error('Confirmation read stopped.'))
    if (activeRead) return activeRead
    request = new AbortController()
    const current = deps.api
      .bookingConfirmation(token, { signal: request.signal })
      .then((booking) => {
        if (round !== generation || state.view !== 'confirmation')
          throw new Error('Confirmation read stopped.')
        apply(booking)
        return booking
      })
      .catch((error: unknown) => {
        if (round !== generation || state.view !== 'confirmation') throw error
        logError('Confirmation read failed.', error)
        if (error instanceof PublicApiError && error.status === 404) {
          token = null
          forgetConfirmationToken()
          state.confirmation = { status: 'notFound', booking: null, gaveUp: false }
          state.confirmationError = null
          state.announcement = t(state, 'notFoundTitle')
        } else {
          state.now = Date.now()
          state.confirmationError = toErrorView(error, 'confirmation', state, state.now)
          state.announcement = state.confirmationError?.message ?? ''
        }
        stop()
        scheduleClock()
        throw error
      })
      .finally(() => {
        if (activeRead === current) activeRead = null
      })
    activeRead = current
    return current
  }
  const refresh = async (force = false) => {
    if (final || !token || (!force && state.busy.confirmation)) return
    if (state.confirmationError && state.confirmationError.retryAt > Date.now()) return
    stop()
    const round = generation
    state.busy.confirmation = true
    state.confirmationError = null
    if (state.confirmation) state.confirmation = { ...state.confirmation, gaveUp: false }
    const result = await pollConfirmation(() => read(round), {
      intervalMs: 3000,
      maxReads: 20,
      sleep: (ms) =>
        new Promise<void>((resolve) => {
          if (round !== generation || final) return resolve()
          wake = resolve
          timer = setTimeout(() => {
            wake = null
            resolve()
          }, ms)
        }),
    })
    if (round !== generation) return
    state.busy.confirmation = false
    if (
      !final &&
      !state.confirmationError &&
      state.confirmation?.booking?.payment.status === 'processing'
    ) {
      state.confirmation = { ...state.confirmation, gaveUp: result.gaveUp }
    }
  }
  const enter = () => {
    if (token) showConfirmationToken(token)
    deps.enterView()
    state.confirmation ??= { status: 'loading', booking: null, gaveUp: false }
    state.announcement = model().title
    deps.focus()
    deps.save()
    return refresh()
  }
  const initialize = () => {
    if (deps.initial.notFound) {
      state.confirmation = { status: 'notFound', booking: null, gaveUp: false }
      deps.enterView()
      deps.focus()
    } else if (token) void enter()
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState !== 'visible' || state.view !== 'confirmation') return
      state.now = Date.now()
      if (state.confirmation?.booking?.payment.status !== 'processing' || state.confirmationError)
        return
      // A sleeping poll reads now; otherwise read once. Never beside the poll.
      if (wake) {
        clearTimeout(timer)
        const resume = wake
        wake = null
        resume()
      } else if (!state.busy.confirmation) void read(generation).catch(() => {})
    })
  }
  const watchPayment = () => {
    const payment = deps.payment()
    const known = payment.confirmationToken || payment.booking?.confirmationToken
    const signal = `${payment.status}:${payment.verifying}:${known ?? ''}`
    if (signal === lastPayment) return
    lastPayment = signal
    if (final || state.confirmation?.status === 'notFound') return
    const done = ['succeeded', 'awaiting_transfer'].includes(payment.status)
    const verifying = payment.status === 'processing' && payment.verifying
    if (!known) {
      if (done || verifying) {
        stop()
        state.confirmation = { status: 'notFound', booking: null, gaveUp: false }
        state.confirmationError = null
        deps.enterView()
        state.announcement = t(state, 'notFoundTitle')
        deps.focus()
      }
      return
    }
    if (state.view === 'confirmation') {
      if (done || verifying || payment.status === 'failed') {
        token = known
        void refresh(true)
      }
    } else if (done || verifying) {
      token = known
      void enter()
    }
  }
  const startNewSearch = () => {
    stop()
    clearTimeout(clockTimer)
    token = null
    final = false
    forgetConfirmationToken()
    deps.resetPayment()
    state.confirmation = null
    state.confirmationError = null
    deps.clearCheckout()
    clearRecord()
  }
  const payAgain = () => {
    state.now = Date.now()
    if (state.busy.confirmation || state.busy.recheck || !model().showPayAgain || !state.quote)
      return
    stop()
    const until = Date.parse(state.confirmation!.booking!.payment.hold_expires_at!)
    state.quote = { ...state.quote, holdDeadline: until - 15_000 }
    state.holdExpired = false
    deps.payment().verifying = false
    deps.payment().status = 'idle'
    deps.payment().error = ''
    deps.enterDetails()
  }
  const chooseAnotherMethod = async () => {
    state.now = Date.now()
    const view = model()
    if (
      (!view.showChooseMethod && !view.showRecheck) ||
      state.busy.recheck ||
      state.busy.confirmation ||
      (state.confirmationError?.retryAt ?? 0) > Date.now()
    )
      return
    stop()
    const round = generation
    const previous = state.sessionToken
    const here = () => round === generation && state.view === 'confirmation'
    await requote(state, deps.api, deps.save, here)
    // Back, Forward or Start a new search during the requote: its answer changes nothing.
    if (!here()) return
    if (state.sessionToken !== previous && !state.detailsError && !state.roomSold) {
      token = null
      forgetConfirmationToken()
      deps.resetPayment()
      state.confirmation = null
      state.confirmationError = null
      deps.enterDetails()
    } else {
      state.confirmationError = state.detailsError ?? {
        kind: 'server',
        message: t(state, state.roomSoldHeld ? 'roomHeld' : 'roomSold'),
        retryAt: 0,
      }
      state.announcement = state.confirmationError.message
      scheduleClock()
    }
  }
  return {
    initialize,
    watchPayment,
    enter,
    refresh,
    stop,
    isFinal: () => final,
    hasRecord,
    canPayAgain,
    ownsRecord,
    hasToken: () => !!token,
    startNewSearch,
    payAgain,
    chooseAnotherMethod,
    retry: () => (state.detailsError || state.roomSold ? chooseAnotherMethod() : refresh()),
    copyReference: async () => {
      const reference = model().reference
      if (!reference || !model().showReference) return
      try {
        await navigator.clipboard.writeText(reference)
        state.announcement = t(state, 'referenceCopied')
      } catch {
        const element = deps.root.querySelector('[data-amst-reference]')
        if (!element) return
        const range = document.createRange()
        range.selectNodeContents(element)
        const selection = window.getSelection()
        selection?.removeAllRanges()
        selection?.addRange(range)
      }
    },
    addToCalendar: () => {
      if (!model().showCalendar || !state.confirmation?.booking) return
      const booking = state.confirmation.booking
      const url = URL.createObjectURL(
        new Blob([buildBookingIcs(booking, state, window.location.hostname)], {
          type: 'text/calendar;charset=utf-8',
        }),
      )
      const link = document.createElement('a')
      link.href = url
      link.download = `booking-${booking.booking_number.replace(/[^a-zA-Z0-9_-]/g, '-')}.ics`
      link.hidden = true
      // Safari and Firefox start the download after the click returns: keep the URL alive.
      document.body.append(link)
      link.click()
      link.remove()
      setTimeout(() => URL.revokeObjectURL(url), 30_000)
    },
  }
}
