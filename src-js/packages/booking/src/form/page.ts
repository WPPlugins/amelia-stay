import type { FormState } from './state'
import type { RoomModel } from './room-types'
import type { RoomPageModel } from './page-types'
import type { SearchModel } from './search-types'
import { dateShort, guestsLabel, rangeShort, formatCents } from './format'
import { nightsBetween } from './calendar/dates'
import { plural, t } from './labels'
import { addsTaxesAndFees, heldOnly, NO_RATES } from './search'

/** Page copy follows only an answer for the current draft; stale prices can never be booked. */
export const buildRoomPage = (
  state: FormState,
  room: RoomModel,
  search: SearchModel | null,
): RoomPageModel => {
  const { draft, results } = state
  const response = results.response
  const hasDates = !!draft.checkIn && !!draft.checkOut
  const matches =
    hasDates &&
    response?.check_in === draft.checkIn &&
    response.check_out === draft.checkOut &&
    response.adults === draft.adults &&
    response.children === draft.children
  const ready = matches && results.status === 'ready'
  // Dates are chosen but their answer is not here yet (debounce, request or a failed request).
  const pending = hasDates && !ready
  const row = ready
    ? response.accommodation_types.find((type) => type.accommodation_type_id === state.typeIds[0])
    : undefined
  const available = !!row?.bookable && !!room.rates.length && !state.roomJustBooked
  const unavailable = !!ready && !available
  const minimum = unavailable && search?.empty.kind === 'minStay'
  // A stay over nights without a rate is not "fully booked" (PR 17): it gets the room's own reason.
  const booked = search?.empty.kind === 'soldOut' && row?.reason !== NO_RATES
  const held = row && heldOnly(row)
  const minimumCount = Math.min(
    ...(row?.violations ?? [])
      .map((item) => Number(item.detail.min_los))
      .filter((count) => Number.isInteger(count) && count > 0),
  )
  const minimumLabel =
    minimum && Number.isFinite(minimumCount) ? plural(state, 'nights', minimumCount) : ''
  const nights = hasDates
    ? plural(state, 'nights', nightsBetween(draft.checkIn, draft.checkOut))
    : ''
  const range = hasDates ? rangeShort(state, draft.checkIn, draft.checkOut, state.locale) : ''
  const dateLabel = hasDates
    ? `${dateShort(draft.checkIn, state.locale)} → ${dateShort(draft.checkOut, state.locale)}`
    : t(state, 'selectDates')
  const guests = guestsLabel(state, draft.adults, draft.children)
  const plan = row?.rate_plans.find((rate) => rate.rate_plan_id === state.room.ratePlanId)
  // Status copy names the searched stay, so it exists only while an answer for the chosen dates says no.
  const statusText = !unavailable
    ? ''
    : minimum
      ? t(state, 'minStayBoxText', {
          date: dateShort(draft.checkIn, state.locale),
          nights: minimumLabel,
          picked: nights,
        })
      : booked
        ? t(state, held ? 'notAvailableBoxTextHeld' : 'notAvailableBoxText', {
            from: dateShort(draft.checkIn, state.locale),
            to: dateShort(draft.checkOut, state.locale),
          })
        : search?.unavailable[0]?.reason || search?.empty.text || t(state, 'reasonGeneric')
  return {
    beforeDates: !hasDates,
    hasDates,
    available,
    unavailable,
    loading: hasDates && results.status === 'loading',
    priceLine:
      available && plan?.total_amount_cents !== undefined
        ? t(state, addsTaxesAndFees(plan) ? 'stayPriceLineAdded' : 'stayPriceLine', {
            nights,
            amount: formatCents(
              Math.round(plan.total_amount_cents / response!.nights),
              response!.currency,
              state.priceFormat,
            ),
          })
        : '',
    dateLabel,
    dateSubline: hasDates ? `${nights} · ${guests}` : guests,
    stickyTitle: available
      ? room.total
      : unavailable
        ? minimum
          ? t(state, 'minNightsShort', { nights: minimumLabel })
          : t(state, 'notAvailable')
        : room.title,
    stickySubline: available
      ? `${room.rateName} · ${range} · ${nights}`
      : unavailable
        ? minimum
          ? t(state, 'pickedSubline', { range, picked: nights })
          : booked
            ? t(state, held ? 'heldSubline' : 'fullyBookedSubline', { range })
            : range
        : pending
          ? `${range} · ${nights}`
          : t(state, 'pickDatesForPrices'),
    stickyAction: t(
      state,
      available
        ? 'bookNow'
        : unavailable
          ? 'changeDates'
          : pending
            ? 'checkAvailability'
            : 'chooseDates',
    ),
    bookLabel: available
      ? t(state, 'bookNowTotal', { amount: room.total })
      : t(state, 'checkAvailability'),
    statusTitle: minimum ? search.empty.title : t(state, 'notAvailableBoxTitle'),
    statusText,
    statusIcon: minimum ? '#amst-i-moon' : '#amst-i-calendar',
    showAllPhotos: plural(state, 'showAllPhotos', room.photos.length),
  }
}
