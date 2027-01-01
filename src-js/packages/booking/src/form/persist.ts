import type { FormState, QuoteState, SentConfirm, StayQuery } from './state'
import type { ConfirmPayload, PaymentMethodName } from '../api/types'
import { isDate, nightsBetween } from './calendar/dates'
import { siteKey, siteSession } from '../storage/site'

export const storageKey = (
  propertyId: number,
  filter: number[] | number | null,
  mode: 'flow' | 'single' = 'flow',
): string => {
  const ids = [...new Set(Array.isArray(filter) ? filter : filter === null ? [] : [filter])].sort(
    (a, b) => a - b,
  )
  const suffix = mode === 'single' ? `a${ids[0]}` : ids.join('-') || '0'
  return siteKey(`checkout:v1:${propertyId}:${suffix}`)
}
export interface StoredDraft {
  v: 1
  savedAt: number
  draft: StayQuery
  view?: 'search' | 'results' | 'room' | 'details' | 'confirmation'
  quote?: (QuoteState & { sessionToken: string; idempotencyKey: string }) | null
  query?: StayQuery | null
  room?: { typeId: number | null; ratePlanId: number | null }
  guest?: {
    idDocument?: FormState['idDocument']
    firstName: string
    lastName: string
    email: string
    phoneRegion: string
    phoneNational: string
    specialRequests: string
  }
  selectedMethod?: PaymentMethodName | null
  sent?: SentConfirm | null
  confirmedToken?: string | null
}
const validDraft = (value: unknown): value is StayQuery => {
  if (!value || typeof value !== 'object') return false
  const draft = value as StayQuery
  return (
    typeof draft.checkIn === 'string' &&
    typeof draft.checkOut === 'string' &&
    Number.isInteger(draft.adults) &&
    draft.adults >= 1 &&
    Number.isInteger(draft.children) &&
    draft.children >= 0 &&
    ((draft.checkIn === '' && draft.checkOut === '') ||
      (isDate(draft.checkIn) &&
        (draft.checkOut === '' ||
          (isDate(draft.checkOut) &&
            nightsBetween(draft.checkIn, draft.checkOut) > 0 &&
            nightsBetween(draft.checkIn, draft.checkOut) <= 90))))
  )
}
const isMethod = (value: unknown): value is PaymentMethodName | null =>
  value === null || (typeof value === 'string' && /^[a-z_]+$/.test(value))
const validDocument = (value: unknown) =>
  value === undefined || stringFields(value, ['type', 'number', 'country'])
const stringFields = (value: unknown, keys: string[]): boolean =>
  !!value &&
  typeof value === 'object' &&
  keys.every((key) => typeof (value as Record<string, unknown>)[key] === 'string')
// `today` is '' for a sent quote, which is kept whatever its dates (§5.7). An unsent quote saved
// before the property's midnight is dropped once its free cancellation date has passed, so the
// details step never shows "free until" a past day.
const validQuote = (quote: StoredDraft['quote'], today: string): boolean =>
  !!quote &&
  validDraft(quote.stay) &&
  !!quote.stay.checkOut &&
  quote.stay.checkIn >= today &&
  (quote.response?.cancellation?.free_until ?? today) >= today &&
  Number.isInteger(quote.stay.accommodationTypeId) &&
  Number.isInteger(quote.stay.ratePlanId) &&
  Number.isFinite(quote.holdDeadline) &&
  typeof quote.sessionToken === 'string' &&
  !!quote.sessionToken &&
  typeof quote.idempotencyKey === 'string' &&
  !!quote.idempotencyKey &&
  !!quote.response?.payment_terms &&
  !!quote.response.policy_summary &&
  !!quote.response.cancellation &&
  Number.isFinite(quote.response.total_amount_cents) &&
  Number.isFinite(quote.response.payment_terms.deposit_amount_cents) &&
  Number.isFinite(quote.response.payment_terms.remaining_balance_cents)
/** Fields of the sent request that other code added; a resend repeats them. */
const sentFields = (record: StoredDraft): Partial<ConfirmPayload> => {
  const stored = record.sent?.fields
  if (stored && typeof stored === 'object') return stored
  return {}
}
export const loadForm = (
  key: string,
  today: string,
  now = Date.now(),
  storage?: Storage,
): (StoredDraft & { pastDates: boolean }) | null => {
  try {
    const target = storage ?? siteSession()
    if (!target) return null
    const raw = target.getItem(key)
    if (!raw) return null
    let record: StoredDraft
    try {
      record = JSON.parse(raw) as StoredDraft
    } catch {
      target.removeItem(key)
      return null
    }
    if (!record || typeof record !== 'object') {
      target.removeItem(key)
      return null
    }
    if (
      record.v !== 1 ||
      !Number.isFinite(record.savedAt) ||
      now - record.savedAt > 86_400_000 ||
      record.savedAt > now ||
      !validDraft(record.draft)
    ) {
      target.removeItem(key)
      return null
    }
    const pastDates = !!record.draft.checkIn && record.draft.checkIn < today
    const query =
      validDraft(record.query) && record.query.checkOut && record.query.checkIn >= today
        ? record.query
        : null
    // A confirm sent for this quote's key keeps the quote, even once its dates are past: until the
    // confirm has an answer, a resend must reuse that key and body (§5.7).
    const sentForQuote =
      !!record.quote &&
      record.sent?.idempotencyKey === record.quote.idempotencyKey &&
      stringFields(record.sent, ['firstName', 'lastName', 'email', 'phone', 'specialRequests']) &&
      validDocument(record.sent.idDocument) &&
      isMethod(record.sent.method)
    const fields = sentFields(record)
    const quote = (
      sentForQuote ? validQuote(record.quote, '') : !pastDates && validQuote(record.quote, today)
    )
      ? record.quote!
      : null
    const guest =
      validDocument(record.guest?.idDocument) &&
      stringFields(record.guest, [
        'firstName',
        'lastName',
        'email',
        'phoneRegion',
        'phoneNational',
        'specialRequests',
      ])
        ? record.guest
        : undefined
    const sent =
      quote && sentForQuote
        ? { ...record.sent!, ...(Object.keys(fields).length ? { fields } : {}) }
        : null
    const confirmedToken =
      quote &&
      typeof record.confirmedToken === 'string' &&
      /^[0-9a-f]{64}$/.test(record.confirmedToken)
        ? record.confirmedToken
        : null
    return {
      ...record,
      quote,
      guest,
      sent,
      confirmedToken,
      selectedMethod: isMethod(record.selectedMethod) ? record.selectedMethod : null,
      draft: pastDates ? { ...record.draft, checkIn: '', checkOut: '' } : record.draft,
      view:
        record.view === 'confirmation'
          ? 'confirmation'
          : record.view === 'details' && quote
            ? 'details'
            : record.view === 'room'
              ? 'room'
              : record.view === 'results' && query
                ? 'results'
                : 'search',
      query,
      pastDates,
    }
  } catch {
    return null
  }
}
export const loadDraft = (
  key: string,
  today: string,
  now = Date.now(),
  storage?: Storage,
): StayQuery | null => loadForm(key, today, now, storage)?.draft ?? null

export const saveDraft = (
  key: string,
  draft: StayQuery,
  now = Date.now(),
  storage?: Storage,
  navigation: Omit<StoredDraft, 'v' | 'savedAt' | 'draft'> = {},
): void => {
  try {
    ;(storage ?? siteSession())?.setItem(
      key,
      JSON.stringify({ v: 1, savedAt: now, draft, ...navigation }),
    )
  } catch {
    /* Storage is optional in private browsing. */
  }
}

/** Restore a held quote without creating a new token/key or publishing mismatched amounts. */
export const restoreCheckout = (state: FormState, record: StoredDraft): void => {
  if (record.guest) {
    const guest = record.guest
    state.guest = {
      firstName: guest.firstName,
      lastName: guest.lastName,
      email: guest.email,
      phone: '',
    }
    state.phone = { region: guest.phoneRegion, national: guest.phoneNational }
    state.specialRequests = guest.specialRequests
    if (
      (state.idDocumentMode === 'optional' || state.idDocumentMode === 'required') &&
      guest.idDocument
    )
      state.idDocument = { ...guest.idDocument }
  }
  if (!record.quote) return
  const { sessionToken, idempotencyKey, ...quote } = record.quote
  state.quote = { ...quote }
  Object.assign(state, quote.stay)
  state.ratePlanId = quote.response.rate_plan_id
  state.amountDueNowCents = quote.response.payment_terms.deposit_amount_cents
  state.amountAtArrivalCents = quote.response.payment_terms.remaining_balance_cents
  state.totalCents = quote.response.total_amount_cents
  state.idempotencyKey = idempotencyKey
  state.sent = record.sent ?? null
  state.confirmedToken = record.confirmedToken ?? null
  state.sessionToken = sessionToken
  state.holdExpired = !state.sent && quote.holdDeadline <= Date.now()
}

/** Clear the checkout record independently of optional confirmation-token storage. */
export const clearForm = (key: string, storage?: Storage): void => {
  try {
    ;(storage ?? siteSession())?.removeItem(key)
  } catch {
    // Storage is optional in private browsing.
  }
}
