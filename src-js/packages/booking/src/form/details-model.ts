import type { BookingSummary } from './details-types'
import type { FormState } from './state'
import { buildRoomModel } from './room'
import { bedLabels, dateLong, formatCents, guestsLabel, rangeShort, timeLabel } from './format'
import { nightsBetween } from './calendar/dates'
import { plural, t } from './labels'

export const buildDetailsModel = (state: FormState, paymentMethodCount: number) => {
  const quote = state.quote
  const stay = quote?.stay
  const answer = quote?.response
  const type = state.catalog.accommodation_types.find(
    (room) => room.id === stay?.accommodationTypeId,
  )
  const nights = stay ? nightsBetween(stay.checkIn, stay.checkOut) : 0
  const money = (cents: number) =>
    formatCents(cents, answer?.currency ?? state.catalog.property.currency, state.priceFormat)
  const room = buildRoomModel({
    labels: state.labels,
    plurals: state.plurals,
    pluralIndex: state.pluralIndex,
    pluralEnglish: state.pluralEnglish,
    catalog: state.catalog,
    preferredRatePlanId: state.preferredRatePlanId,
    locale: state.locale,
    priceFormat: state.priceFormat,
    room: {
      ...state.room,
      typeId: stay?.accommodationTypeId ?? null,
      ratePlanId: stay?.ratePlanId ?? null,
      mode: 'rates',
    },
    calendar: state.calendars.room,
    paymentMethodCount,
    response:
      stay && answer
        ? {
            property_id: state.propertyId,
            check_in: stay.checkIn,
            check_out: stay.checkOut,
            adults: stay.adults,
            children: stay.children,
            currency: answer.currency,
            nights,
            accommodation_types: [
              {
                accommodation_type_id: stay.accommodationTypeId,
                bookable: true,
                reason: null,
                violations: [],
                units_left: null,
                from_total_cents: answer.total_amount_cents,
                rate_plan_count: 1,
                rate_plans: [{ ...answer, bookable: true, reason: null, violations: [] }],
              },
            ],
          }
        : null,
  })
  const nightly = answer?.nightly_rates ?? []
  const nightLabel = plural(state, 'nights', nights)
  const rate = room.rates[0]
  const from = state.catalog.property.check_in?.from
  const until = state.catalog.property.check_out?.until
  const summary: BookingSummary = {
    roomName: type?.name ?? '',
    roomMeta: type
      ? [
          plural(state, 'upToGuests', type.max_occupancy),
          bedLabels(state, type.bed_configurations[0]?.beds ?? []),
        ]
          .filter(Boolean)
          .join(' · ')
      : '',
    photo: type?.photos[0] ?? null,
    rateName: rate?.name ?? '',
    cancellation: rate?.cancellation ?? '',
    cancellationFree: rate?.cancellationFree ?? false,
    checkIn: stay ? dateLong(stay.checkIn, state.locale) : '',
    checkInTime: from ? t(state, 'checkInFrom', { time: timeLabel(from, state.locale) }) : '',
    checkOut: stay ? dateLong(stay.checkOut, state.locale) : '',
    checkOutTime: until ? t(state, 'checkOutUntil', { time: timeLabel(until, state.locale) }) : '',
    nights: String(nights),
    guests: stay ? guestsLabel(state, stay.adults, stay.children) : '',
    prices: answer
      ? [
          {
            key: 'nights',
            label:
              nightly.length &&
              nightly.every((night) => night.amount_cents === nightly[0]!.amount_cents)
                ? t(state, 'nightsTimesAverage', {
                    nights: nightLabel,
                    amount: money(nightly[0]!.amount_cents),
                  })
                : nightLabel,
            value: money(
              answer.accommodation_subtotal_before_discount_cents ??
                answer.accommodation_subtotal_cents,
            ),
          },
          ...room.breakdown.filter((row) => !row.key.startsWith('night-')),
        ]
      : [],
    total: room.total,
    paySplit: room.paySplit,
    stickySubline: stay
      ? t(state, 'stickySubline', {
          range: rangeShort(state, stay.checkIn, stay.checkOut, state.locale),
          nights: nightLabel,
          guests: guestsLabel(state, stay.adults, stay.children),
        })
      : '',
  }
  return {
    summary,
    checkInLine: room.checkInLine,
    cancellationNotice: answer?.policy_summary.cancellation ?? '',
    noAccountNote: answer?.cancellation.free_until
      ? t(state, 'noAccountFreeCancel', {
          date: dateLong(answer.cancellation.free_until, state.locale),
        })
      : t(state, 'noAccountNote'),
  }
}
