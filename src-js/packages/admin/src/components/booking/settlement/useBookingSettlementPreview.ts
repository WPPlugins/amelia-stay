import {
  BOOKING_SETTLEMENT_SNAPSHOT_ERRORS,
  apiErrorCode,
  bookingSettlementConflict,
  bookingSettlementExpectation,
  createApiClient,
  previewBookingSettlement,
} from '@ameliastay/shared'
import type {
  BookingSettlement,
  BookingSettlementAction,
  BookingSettlementExpectation,
} from '@ameliastay/shared'
import { computed, getCurrentScope, onScopeDispose, shallowRef } from 'vue'

/** What the dialog hands to the opener for the commit. */
export type SettlementCommitPayload = {
  reason: string | null
  waiveFee: boolean
  expected: BookingSettlementExpectation
}

export type SettlementPreviewState = 'idle' | 'loading' | 'ready' | 'error' | 'missingSnapshot'

/** A preview older than this is stale: confirm is disabled and the preview is refetched. */
export const SETTLEMENT_PREVIEW_STALE_MS = 60_000

type Options = {
  bookingId: () => number | null
  propertyId: () => number
  action: () => BookingSettlementAction
  now?: () => number
}

const sameAmounts = (a: BookingSettlementExpectation, b: BookingSettlementExpectation) =>
  a.penalty_cents === b.penalty_cents &&
  a.refund_cents === b.refund_cents &&
  a.amount_due_cents === b.amount_due_cents

/**
 * Cancel / no-show settlement preview: fetch on open and on every waive toggle. A preview older
 * than {@link SETTLEMENT_PREVIEW_STALE_MS} is stale: confirm is disabled and it is refetched, also
 * right before the commit. The last previewed amounts go with the commit (409 shows new ones).
 */
export const useBookingSettlementPreview = (options: Options) => {
  const now = options.now ?? Date.now

  const settlement = shallowRef<BookingSettlement | null>(null)
  const state = shallowRef<SettlementPreviewState>('idle')
  const waiveFee = shallowRef(false)
  /** Keep the unwaived fee while toggling or refreshing so the fee choice stays available. */
  const unwaivedPenaltyCents = shallowRef<number | null>(null)
  /** The commit was rejected or the refetch found new amounts; the user must confirm again. */
  const changed = shallowRef(false)
  const snapshotMissing = shallowRef(false)
  const previewedWaiveFee = shallowRef<boolean | null>(null)
  const previewedAt = shallowRef(0)
  /** The amounts on screen are older than the stale limit and are being refetched. */
  const stale = shallowRef(false)

  /** Amounts on screen were calculated for the current inputs. */
  const isCurrent = computed(
    () =>
      state.value === 'ready' &&
      settlement.value !== null &&
      previewedWaiveFee.value === waiveFee.value,
  )
  const canConfirm = computed(() => isCurrent.value && !stale.value)

  let requestId = 0
  let staleTimer: ReturnType<typeof setTimeout> | null = null

  const clearStaleTimer = () => {
    if (staleTimer !== null) clearTimeout(staleTimer)
    staleTimer = null
  }

  /** Mark the amounts stale when they age out, and refetch them. */
  const scheduleStale = () => {
    clearStaleTimer()
    staleTimer = setTimeout(() => {
      staleTimer = null
      void refreshStale()
    }, SETTLEMENT_PREVIEW_STALE_MS)
  }

  /** Refetch a stale preview; returns false when the amounts changed or the refetch failed. */
  const refreshStale = async (): Promise<boolean> => {
    const before = settlement.value
    stale.value = true
    const fresh = await load()
    if (!fresh || !before) return false
    if (sameAmounts(bookingSettlementExpectation(before), bookingSettlementExpectation(fresh))) {
      return true
    }

    changed.value = true
    return false
  }

  const load = async (): Promise<BookingSettlement | null> => {
    const bookingId = options.bookingId()
    if (!bookingId) return null

    const currentRequest = ++requestId
    const waive = waiveFee.value
    state.value = 'loading'
    try {
      const result = await previewBookingSettlement(
        createApiClient(),
        bookingId,
        options.propertyId(),
        { action: options.action(), waive_fee: waive },
      )
      if (currentRequest !== requestId) return null
      settlement.value = result
      if (!waive) unwaivedPenaltyCents.value = result.penalty_cents
      previewedWaiveFee.value = waive
      previewedAt.value = now()
      stale.value = false
      state.value = 'ready'
      scheduleStale()
      return result
    } catch (caught) {
      if (currentRequest !== requestId) return null
      clearStaleTimer()
      settlement.value = null
      previewedWaiveFee.value = null
      stale.value = false
      const code = apiErrorCode(caught)
      if (
        !waive &&
        BOOKING_SETTLEMENT_SNAPSHOT_ERRORS.some((snapshotCode) => snapshotCode === code)
      ) {
        snapshotMissing.value = true
        state.value = 'missingSnapshot'
      } else {
        state.value = 'error'
      }
      return null
    }
  }

  const open = async () => {
    reset()
    await load()
  }

  const setWaiveFee = async (value: boolean) => {
    waiveFee.value = value
    changed.value = false
    await load()
  }

  /**
   * Before the commit: refetch a stale preview. Returns false when nothing may be committed yet
   * (still loading, failed, or the amounts changed and must be confirmed again).
   */
  const ensureFresh = async (): Promise<boolean> => {
    if (!canConfirm.value || !settlement.value) return false
    if (now() - previewedAt.value < SETTLEMENT_PREVIEW_STALE_MS) return true

    // The stale timer can lag (background tab); never commit amounts past the limit.
    return refreshStale()
  }

  /** Amounts to send with the commit. */
  const expectation = (): BookingSettlementExpectation | null =>
    isCurrent.value && settlement.value ? bookingSettlementExpectation(settlement.value) : null

  /** Apply a 409 stale-amount rejection: show the fresh amounts and require a second confirm. */
  const applyCommitError = (caught: unknown): boolean => {
    const fresh = bookingSettlementConflict(caught)
    if (!fresh) return false

    requestId++
    settlement.value = fresh
    if (!waiveFee.value) unwaivedPenaltyCents.value = fresh.penalty_cents
    previewedWaiveFee.value = waiveFee.value
    previewedAt.value = now()
    stale.value = false
    state.value = 'ready'
    changed.value = true
    scheduleStale()
    return true
  }

  const acknowledgeChange = () => {
    changed.value = false
  }

  const reset = () => {
    requestId++
    clearStaleTimer()
    stale.value = false
    settlement.value = null
    state.value = 'idle'
    waiveFee.value = false
    unwaivedPenaltyCents.value = null
    changed.value = false
    snapshotMissing.value = false
    previewedWaiveFee.value = null
    previewedAt.value = 0
  }

  if (getCurrentScope()) onScopeDispose(clearStaleTimer)

  return {
    settlement,
    state,
    waiveFee,
    unwaivedPenaltyCents,
    changed,
    stale,
    snapshotMissing,
    canConfirm,
    open,
    load,
    setWaiveFee,
    ensureFresh,
    expectation,
    applyCommitError,
    acknowledgeChange,
    reset,
  }
}
