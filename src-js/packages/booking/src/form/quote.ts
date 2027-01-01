import type { InitiateRequest, InitiateResponse } from '../api/types'
import { normalizeCurrency } from '../checkout/contract'
import { newIdempotencyKey } from '../checkout/idempotencyKey'
import type { FormState, StayQuery } from './state'
import { holdDeadline } from './hold'
import { PublicApiError } from '../api/publicClient'
import type { PublicClient } from '../api/publicClient'
import { toErrorView } from './errors'
import { t } from './labels'
import { logError } from '../log'

export interface BookSelection extends StayQuery {
  accommodationTypeId: number
  ratePlanId: number | null
}

/**
 * Capture the displayed answer before issuing a request that creates a hold.
 *
 * `confirmedToken` is set only while this quote's confirm created a booking (`acceptQuote()` clears
 * it), so the old token's payment hold is released only by the page that knows that booking. A tab
 * copied before the confirm answered sends the token alone and leaves the payment hold alone.
 */
export const initiateBody = (state: FormState, selection: BookSelection): InitiateRequest => ({
  property_id: state.propertyId,
  accommodation_type_id: selection.accommodationTypeId,
  ...(selection.ratePlanId ? { rate_plan_id: selection.ratePlanId } : {}),
  check_in: selection.checkIn,
  check_out: selection.checkOut,
  adults: selection.adults,
  children: selection.children,
  currency: normalizeCurrency(state.catalog.property.currency),
  ...(state.sessionToken ? { session_token: state.sessionToken } : {}),
  ...(state.sessionToken && state.confirmedToken
    ? { abandon_confirmation_token: state.confirmedToken }
    : {}),
})

/** Publish the token only after the matching quote, key and storage record are ready. */
export const acceptQuote = (
  state: FormState,
  selection: BookSelection,
  response: InitiateResponse,
  save: (token: string) => void,
  createKey = newIdempotencyKey,
  now = Date.now(),
): void => {
  state.quote = {
    stay: { ...selection, ratePlanId: response.rate_plan_id },
    response,
    holdDeadline: holdDeadline(response.expires_at, now),
  }
  state.holdExpired = false
  state.roomSold = false
  state.roomSoldHeld = false
  state.priceChange = null
  state.sent = null
  state.confirmedToken = null
  state.checkIn = selection.checkIn
  state.checkOut = selection.checkOut
  state.adults = selection.adults
  state.children = selection.children
  state.accommodationTypeId = selection.accommodationTypeId
  state.ratePlanId = response.rate_plan_id
  state.amountDueNowCents = response.payment_terms.deposit_amount_cents
  state.amountAtArrivalCents = response.payment_terms.remaining_balance_cents
  state.totalCents = response.total_amount_cents
  state.idempotencyKey = createKey()
  save(response.session_token)
  state.sessionToken = response.session_token
}

/** Replacing a consumed hold is explicit and retains the quoted stay and guest data. */
export const requote = async (
  state: FormState,
  api: Pick<PublicClient, 'initiate'>,
  save: (token: string) => void,
  /** False once the caller's view is gone: its late answer then changes nothing in the form. */
  current: () => boolean = () => true,
): Promise<void> => {
  if (!state.quote || state.busy.recheck || state.busy.book) return
  const previous = { totalCents: state.totalCents, dueNowCents: state.amountDueNowCents }
  const selection = { ...state.quote.stay }
  state.busy.recheck = true
  state.detailsError = null
  try {
    const body = initiateBody(state, selection)
    const answer = await api.initiate(body)
    if (!current()) return
    acceptQuote(state, selection, answer, save)
    if (
      previous.totalCents !== state.totalCents ||
      previous.dueNowCents !== state.amountDueNowCents
    )
      state.priceChange = previous
    else state.announcement = t(state, 'stillAvailable')
  } catch (error) {
    logError('Hold re-check failed.', error)
    if (!current()) return
    state.holdExpired = true
    if (
      error instanceof PublicApiError &&
      error.status === 409 &&
      error.code === 'ameliastay_booking_unavailable'
    ) {
      state.roomSold = true
      state.roomSoldHeld = error.data.held === true
      state.announcement = t(state, state.roomSoldHeld ? 'roomHeld' : 'roomSold')
    } else {
      state.now = Date.now()
      state.detailsError = toErrorView(error, 'details', state, state.now)
    }
  } finally {
    state.busy.recheck = false
  }
}
