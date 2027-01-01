import type { MealPlan } from '@shared/api/rate-plans'
import type { CatalogType, SearchRatePlan, SearchResultsResponse, SearchType } from '../api/types'
import { nightsBetween } from './calendar/dates'
import { canApplyDates, canSearch } from './flow'
import {
  bedLabels,
  dateLong,
  dateShort,
  formatCents,
  guestsLabel,
  rangeShort,
  sizeLabel,
  timeLabel,
} from './format'
import { plural, t } from './labels'
import type { BookingFormLabelKey } from './labels'
import { paysInFull } from './pay-notice'
import type { PriceRow, RoomModel, RoomModelInput, RoomPhoto, RoomRate } from './room-types'
import { buildSearchModel } from './search'
import type { StayQuery } from './state'

const roomType = (input: RoomModelInput): CatalogType | undefined =>
  input.catalog.accommodation_types.find((type) => type.id === input.room.typeId)

const answerType = (input: RoomModelInput, response = input.response): SearchType | undefined =>
  response?.accommodation_types.find((type) => type.accommodation_type_id === input.room.typeId)

const orderedPlans = (input: RoomModelInput): SearchRatePlan[] => {
  const type = answerType(input)
  if (!roomType(input) || !type?.bookable) return []
  const plans = new Map(type.rate_plans.map((plan) => [plan.rate_plan_id, plan]))
  return input.catalog.rate_plans.flatMap(({ id }) => {
    const plan = plans.get(id)
    return plan?.bookable ? [plan] : []
  })
}

/** The shortcode preference applies only when this type can book it; catalog order breaks ties. */
export const defaultRatePlan = (input: RoomModelInput): number | null => {
  const plans = orderedPlans(input)
  return (
    plans.find((plan) => plan.rate_plan_id === input.preferredRatePlanId)?.rate_plan_id ??
    plans[0]?.rate_plan_id ??
    null
  )
}

const money = (input: RoomModelInput, cents: number, response = input.response): string =>
  formatCents(cents, response?.currency ?? input.catalog.property.currency, input.priceFormat)

const stayOf = (response: SearchResultsResponse): StayQuery => ({
  checkIn: response.check_in,
  checkOut: response.check_out,
  adults: response.adults,
  children: response.children,
})

/**
 * Every room getter rebuilds the room model, so the search model behind a reason is built once per
 * answer and reused while the labels, catalog, format and room type stay the same.
 */
const reasons = new WeakMap<SearchResultsResponse, { key: unknown[]; reason: string }>()
const reasonFor = (input: RoomModelInput, response: SearchResultsResponse | null): string => {
  if (!response) return ''
  const key = [
    input.labels,
    input.plurals,
    input.pluralIndex,
    input.pluralEnglish,
    input.catalog,
    input.locale,
    input.priceFormat,
    input.room.typeId,
  ]
  const cached = reasons.get(response)
  if (cached && cached.key.every((part, index) => part === key[index])) return cached.reason
  const model = buildSearchModel({
    ...input,
    response,
    query: stayOf(response),
    typeId: input.room.typeId,
  })
  const reason = model.unavailable[0]?.reason ?? t(input, 'reasonGeneric')
  reasons.set(response, { key, reason })
  return reason
}

const cancellationLine = (
  input: RoomModelInput,
  plan: SearchRatePlan,
): Pick<RoomRate, 'cancellation' | 'cancellationFree' | 'cancellationIcon'> => {
  const terms = plan.cancellation
  const free = !!(terms?.free_until || terms?.free_before_arrival)
  let text = ''
  if (terms?.free_until)
    text = t(input, 'cancelFreeUntil', { date: dateShort(terms.free_until, input.locale) })
  else if (terms?.free_before_arrival) text = t(input, 'cancelFreeBeforeArrival')
  else if (terms?.non_refundable)
    text = t(
      input,
      plan.total_amount_cents !== undefined &&
        plan.payment_terms?.deposit_amount_cents === plan.total_amount_cents
        ? 'cancelNonRefundablePaidInFull'
        : 'cancelNonRefundable',
    )
  else if (terms?.free_ended_on)
    text = t(input, 'cancelFeeAfterFree', {
      date: dateShort(terms.free_ended_on, input.locale),
      amount: money(input, terms.fee_now_cents),
    })
  else if (terms) text = t(input, 'cancelFeeNow', { amount: money(input, terms.fee_now_cents) })
  return {
    cancellation: text,
    cancellationFree: free,
    cancellationIcon: free ? '#amst-i-shield-check' : '#amst-i-info',
  }
}

/** Label and icon of each meal plan the rate card knows. */
const MEAL_LINES: Record<MealPlan, [BookingFormLabelKey, string]> = {
  room_only: ['mealPlanRoomOnly', '#amst-i-bed-double'],
  breakfast: ['mealPlanBreakfast', '#amst-i-coffee'],
  half_board: ['mealPlanHalfBoard', '#amst-i-utensils'],
  full_board: ['mealPlanFullBoard', '#amst-i-utensils'],
  all_inclusive: ['mealPlanAllInclusive', '#amst-i-utensils'],
}

/**
 * The catalog entry gives the card its name and meal line. No meal plan, or a key without a
 * label, gives an empty line that the card hides.
 */
const rateHeading = (
  input: RoomModelInput,
  id: number,
): Pick<RoomRate, 'name' | 'meal' | 'mealIcon'> => {
  const entry = input.catalog.rate_plans.find((rate) => rate.id === id)
  const line =
    entry?.meal_plan && Object.hasOwn(MEAL_LINES, entry.meal_plan)
      ? MEAL_LINES[entry.meal_plan as MealPlan]
      : null
  return {
    name: entry?.name ?? '',
    meal: line ? t(input, line[0]) : '',
    mealIcon: line?.[1] ?? '',
  }
}

const rateCard = (input: RoomModelInput, plan: SearchRatePlan): RoomRate => ({
  id: plan.rate_plan_id,
  ...rateHeading(input, plan.rate_plan_id),
  selected: plan.rate_plan_id === input.room.ratePlanId,
  ...cancellationLine(input, plan),
  total: plan.total_amount_cents === undefined ? '' : money(input, plan.total_amount_cents),
  perNight:
    plan.total_amount_cents === undefined || !input.response?.nights
      ? ''
      : t(input, 'perNight', {
          amount: money(input, Math.round(plan.total_amount_cents / input.response.nights)),
        }),
})

const breakdown = (input: RoomModelInput, plan: SearchRatePlan | undefined): PriceRow[] => {
  if (!plan) return []
  const rows: PriceRow[] = (plan.nightly_rates ?? []).map((night) => ({
    key: `night-${night.date}`,
    label: t(input, 'nightLine', { date: dateShort(night.date, input.locale) }),
    value: money(input, night.amount_cents),
  }))
  const charges = plan.charge_lines ?? []
  const exclusive = charges.filter((line) => !line.is_inclusive)
  rows.push(
    ...exclusive.map((line, index) => ({
      key: `charge-${line.rule_id}-${index}`,
      label: line.rule_name,
      value: money(input, line.charge_amount_cents),
    })),
  )
  if (!exclusive.length && charges.some((line) => line.is_inclusive))
    rows.push({ key: 'included', label: t(input, 'taxesAndFees'), value: t(input, 'included') })
  return rows
}

const paySplit = (input: RoomModelInput, plan: SearchRatePlan | undefined): PriceRow[] => {
  const terms = plan?.payment_terms
  if (!terms) return []
  if (paysInFull(terms))
    return [
      {
        key: 'deposit',
        label: t(input, input.paymentMethodCount === 0 ? 'fullToPropertyRow' : 'payNow'),
        value: money(input, terms.deposit_amount_cents),
      },
    ]
  return [
    {
      key: 'deposit',
      label: t(
        input,
        terms.deposit_amount_cents > 0 && input.paymentMethodCount === 0
          ? 'depositToPropertyRow'
          : 'payNow',
      ),
      value: money(input, terms.deposit_amount_cents),
    },
    {
      key: 'balance',
      label: terms.balance_due_date
        ? t(input, 'payBy', { date: dateLong(terms.balance_due_date, input.locale) })
        : t(input, 'payAtProperty'),
      value: money(input, terms.remaining_balance_cents),
    },
  ]
}

const checkInLine = (input: RoomModelInput): string => {
  const from = input.catalog.property.check_in?.from
  const until = input.catalog.property.check_out?.until
  if (from && until)
    return t(input, 'checkInOutLine', {
      from: timeLabel(from, input.locale),
      until: timeLabel(until, input.locale),
    })
  if (from) return t(input, 'checkInFromOnly', { time: timeLabel(from, input.locale) })
  if (until) return t(input, 'checkOutUntilOnly', { time: timeLabel(until, input.locale) })
  return ''
}

const pickModel = (input: RoomModelInput): RoomModel['pick'] => {
  const { calendar, room, response } = input
  const stay = response
    ? { ...stayOf(response), checkIn: calendar.checkIn, checkOut: calendar.checkOut }
    : null
  const visible = room.mode === 'dates' && !!stay && canSearch(stay, calendar.today)
  const range = visible ? rangeShort(input, calendar.checkIn, calendar.checkOut, input.locale) : ''
  const picked = room.pick.response
  const matches =
    visible &&
    !!picked &&
    picked.property_id === input.catalog.property.id &&
    picked.check_in === stay.checkIn &&
    picked.check_out === stay.checkOut &&
    picked.adults === stay.adults &&
    picked.children === stay.children
  const ready = room.pick.status === 'ready' && matches
  const type = ready ? answerType(input, picked) : undefined
  const bookable = !!type?.bookable && type.from_total_cents !== null
  const loading = visible && room.pick.status === 'loading'
  return {
    visible,
    canUse:
      ready &&
      bookable &&
      canApplyDates(calendar, stay, calendar.today) &&
      defaultRatePlan({ ...input, response: picked }) !== null,
    loading,
    price: loading
      ? t(input, 'checkingPrice')
      : ready
        ? bookable
          ? t(input, 'fromAmount', { amount: money(input, type.from_total_cents!, picked) })
          : t(input, 'notAvailable')
        : '',
    reason: ready && !bookable ? reasonFor(input, picked) : '',
    summary: visible
      ? `${range} · ${plural(input, 'nights', nightsBetween(calendar.checkIn, calendar.checkOut))}`
      : '',
    caption: visible ? t(input, 'searchChangesTo', { range }) : '',
    subline: visible ? t(input, 'newDatesSubline', { range }) : '',
    stay: visible ? stay : null,
  }
}

/** Derive room content from the answer being shown, never from an edited or failed search draft. */
export const buildRoomModel = (input: RoomModelInput): RoomModel => {
  const type = roomType(input)
  const row = answerType(input)
  const response = input.response
  const plans = input.room.mode === 'rates' ? orderedPlans(input) : []
  const selected = plans.find((plan) => plan.rate_plan_id === input.room.ratePlanId)
  const rates = plans.map((plan) => rateCard(input, plan))
  const rateName = rates.find((plan) => plan.selected)?.name ?? ''
  const range = response
    ? rangeShort(input, response.check_in, response.check_out, input.locale)
    : ''
  const nights = response ? plural(input, 'nights', response.nights) : ''
  const photoCount = type?.photos.length ?? 0
  const activePhoto =
    Number.isInteger(input.room.photo) && input.room.photo >= 0 && input.room.photo < photoCount
      ? input.room.photo
      : 0
  const photos: RoomPhoto[] = (type?.photos ?? []).map((photo, index) => ({
    ...photo,
    key: `photo-${index}`,
    alt: photo.alt || photo.caption || type?.name || '',
    index,
    selected: index === activePhoto,
    more: '',
  }))
  const photo = photos.find((item) => item.selected) ?? photos[0] ?? null
  const thumbnails = Array.from(
    { length: Math.min(Math.max(photoCount - 1, 0), 4) },
    (_, index) => ({
      ...photos[(activePhoto + index + 1) % photoCount]!,
      key: `thumbnail-${index}`,
    }),
  )
  if (photos.length > 5 && thumbnails[3])
    thumbnails[3] = {
      ...thumbnails[3],
      more: t(input, 'morePhotos', { count: String(photos.length - 5) }),
    }
  const total =
    selected?.total_amount_cents === undefined ? '' : money(input, selected.total_amount_cents)
  const facts = type
    ? [
        {
          key: 'size',
          label: sizeLabel(input, type.size, input.locale),
          iconHref: '#amst-i-scaling',
        },
        {
          key: 'beds',
          label: bedLabels(input, type.bed_configurations[0]?.beds ?? []),
          iconHref: '#amst-i-bed-double',
        },
        {
          key: 'guests',
          label: plural(input, 'upToGuests', type.max_occupancy),
          iconHref: '#amst-i-users',
        },
      ].filter((fact) => fact.label)
    : []
  const amenities = (type?.amenities ?? []).flatMap(({ id }) => {
    const amenity = input.catalog.amenities.find((item) => item.id === id)
    return amenity ? [{ id, name: amenity.name, iconHref: `#amst-i-${amenity.icon_symbol}` }] : []
  })
  return {
    title: type?.name ?? '',
    description: type?.description || type?.short_description || '',
    photos,
    thumbnails,
    photo,
    photoCounter: photo
      ? t(input, 'photoCounter', { index: String(photo.index + 1), count: String(photos.length) })
      : '',
    facts: input.room.mode === 'dates' ? [...facts].reverse() : facts,
    amenities,
    rates,
    rateName,
    breakdown: breakdown(input, selected),
    total,
    totalLabel: selected ? t(input, 'totalForNights', { nights }) : '',
    paySplit: paySplit(input, selected),
    bookLabel: selected ? t(input, 'bookThisRoomTotal', { amount: total }) : '',
    caption:
      selected && response
        ? t(input, 'roomCaption', {
            from: dateShort(response.check_in, input.locale),
            to: dateShort(response.check_out, input.locale),
            guests: guestsLabel(input, response.adults, response.children),
          })
        : '',
    unitsLine:
      row?.units_left === null || row?.units_left === undefined
        ? t(input, 'onePerBooking')
        : plural(input, 'unitsLeftLine', row.units_left, { range }),
    unavailableBadge:
      input.room.mode === 'dates' && range ? t(input, 'notAvailableFor', { range }) : '',
    unavailableLead:
      input.room.mode === 'dates' && range ? t(input, 'notAvailableLead', { range }) : '',
    unavailableReason: input.room.mode === 'dates' ? reasonFor(input, response) : '',
    checkInLine: checkInLine(input),
    cancellation: selected?.policy_summary?.cancellation ?? '',
    stickySubline: selected ? `${rateName} · ${nights}` : '',
    pick: pickModel(input),
  }
}
