import type { CatalogType, SearchRatePlan, SearchType, SearchViolation } from '../api/types'
import type { BookingFormLabelKey } from './labels'
import type { EmptyState, RoomCard, SearchModel, SearchModelInput } from './search-types'
import { addDays } from './calendar/dates'
import { bedLabels, dateShort, formatCents, guestsLabel, rangeShort, sizeLabel } from './format'
import { plural, t } from './labels'

const REASONS = {
  minStay: 'ameliastay_restriction_min_los',
  cta: 'ameliastay_restriction_cta',
  ctd: 'ameliastay_restriction_ctd',
  maxStay: 'ameliastay_restriction_max_los',
  minAdvance: 'ameliastay_restriction_min_advance',
} as const
/** A night of the stay has no nightly rate: nothing is booked, the night is not for sale (PR 17). */
export const NO_RATES = 'ameliastay_availability_missing_rates'
const SOLD_OUT = new Set([
  'ameliastay_availability_no_accommodations',
  'ameliastay_restriction_stop_sell',
  NO_RATES,
  // A turnover or preparation buffer night of another booking blocks the stay: the search API calls it sold out.
  'ameliastay_availability_buffer_night_conflict',
])
interface JoinedType {
  type: CatalogType
  row: SearchType
}
const occupancy = ({ row }: JoinedType): boolean =>
  row.reason?.endsWith('_invalid_occupancy') ?? false
const violation = (row: SearchType, reason: string): SearchViolation | undefined =>
  row.violations.find((item) => item.code === reason)
export const heldOnly = (row: SearchType): boolean =>
  row.reason === 'ameliastay_availability_no_accommodations' &&
  violation(row, row.reason)?.detail.held === true
const positiveCount = (value: unknown): number | null =>
  typeof value === 'number' && Number.isInteger(value) && value > 0 ? value : null
const countDetail = (row: SearchType, reason: string, key: string): number | null =>
  positiveCount(violation(row, reason)?.detail[key])
const hasReason = (row: SearchType, reason: string): boolean =>
  row.reason === reason || row.violations.some((item) => item.code === reason)

/** Exclusive taxes and fees sit on top of the accommodation price, so the copy must not call them included. */
export const addsTaxesAndFees = (plan: SearchRatePlan | undefined): boolean =>
  (plan?.exclusive_tax_amount_cents ?? 0) + (plan?.fee_amount_cents ?? 0) > 0
/** The bookable plan whose total the card shows. */
const fromPlan = (row: SearchType): SearchRatePlan | undefined =>
  row.rate_plans.find((plan) => plan.bookable && plan.total_amount_cents === row.from_total_cents)

const roomReason = (input: SearchModelInput, row: SearchType): string => {
  const reason = row.reason ?? ''
  const first = violation(row, reason) ?? row.violations[0]
  const date = first?.stay_date
  const values: Record<string, string> = {}
  let key: BookingFormLabelKey = 'reasonGeneric'
  if (SOLD_OUT.has(reason) && reason !== NO_RATES && date) {
    key = heldOnly(row) ? 'reasonHeld' : 'reasonSoldOut'
    values.date = dateShort(date, input.locale)
  } else if (reason === REASONS.cta || reason === REASONS.ctd) {
    key = reason === REASONS.cta ? 'reasonCta' : 'reasonCtd'
    values.date = dateShort(
      date ?? (reason === REASONS.cta ? input.query.checkIn : input.query.checkOut),
      input.locale,
    )
  } else if (reason === REASONS.minStay || reason === REASONS.maxStay) {
    const count = countDetail(row, reason, reason === REASONS.minStay ? 'min_los' : 'max_los')
    if (count !== null) {
      key = reason === REASONS.minStay ? 'reasonMinStay' : 'reasonMaxStay'
      values.nights = plural(input, 'nights', count)
    }
  } else if (reason === REASONS.minAdvance) {
    const count = countDetail(row, reason, 'min_advance_hours')
    if (count !== null) {
      key = 'reasonMinAdvance'
      values.hours = plural(input, 'hours', count)
    }
  }
  return t(input, key, values)
}

const amenities = (input: SearchModelInput, type: CatalogType): RoomCard['amenities'] => {
  const catalog = new Map(input.catalog.amenities.map((amenity) => [amenity.id, amenity]))
  const known = type.amenities.filter((amenity) => catalog.has(amenity.id))
  const featured = known.filter((amenity) => amenity.featured)
  return (featured.length ? featured : known).slice(0, 4).map(({ id }) => {
    const amenity = catalog.get(id)!
    return { id, name: amenity.name, iconHref: `#amst-i-${amenity.icon_symbol}` }
  })
}
const roomCard = (input: SearchModelInput, joined: JoinedType, index: number): RoomCard => {
  const { type, row } = joined
  const amount = row.bookable ? row.from_total_cents : null
  const money = (cents: number) => formatCents(cents, input.response.currency, input.priceFormat)
  const nights = plural(input, 'nights', input.response.nights)
  return {
    id: type.id,
    name: type.name,
    available: row.bookable,
    photo: type.photos[0] ?? null,
    photoLoading: index === 0 ? 'eager' : 'lazy',
    placeholder: (['green', 'purple', 'blue'] as const)[index % 3]!,
    guests: plural(input, 'upToGuests', type.max_occupancy),
    beds: bedLabels(input, type.bed_configurations[0]?.beds ?? []),
    size: sizeLabel(input, type.size, input.locale),
    amenities: amenities(input, type),
    unitsLabel:
      !row.bookable || row.units_left === null || row.units_left < 1
        ? ''
        : row.units_left === 1
          ? t(input, 'onlyOneLeft')
          : plural(input, 'roomsLeft', row.units_left),
    lastUnit: row.bookable && row.units_left === 1,
    freeCancellation:
      row.bookable &&
      row.rate_plans.some(
        (plan) =>
          plan.bookable &&
          !!(plan.cancellation?.free_until || plan.cancellation?.free_before_arrival),
      ),
    fromLabel: row.bookable && row.rate_plan_count > 1 ? t(input, 'fromLabel') : '',
    total: amount === null ? '' : money(amount),
    nightsTaxes: row.bookable
      ? t(input, addsTaxesAndFees(fromPlan(row)) ? 'nightsTaxesAdded' : 'nightsTaxesIncluded', {
          nights,
        })
      : '',
    perNight:
      amount === null || input.response.nights < 1
        ? ''
        : t(input, 'fromPerNight', {
            amount: money(Math.round(amount / input.response.nights)),
            rates: plural(input, 'rates', row.rate_plan_count),
          }),
    unavailableLabel: row.bookable
      ? ''
      : t(input, 'notAvailableFor', {
          range: rangeShort(input, input.query.checkIn, input.query.checkOut, input.locale),
        }),
    reason: row.bookable ? '' : roomReason(input, row),
  }
}

const blankEmpty = (input: SearchModelInput): EmptyState => ({
  kind: 'none',
  title: '',
  text: '',
  iconHref: '',
  action: 'dates',
  actionLabel: t(input, 'changeDates'),
  minimumLabel: '',
  suggestionLabel: '',
  suggestedCheckOut: '',
})
interface MinimumStay {
  nights: number
  rooms: string[]
}
/** The smallest minimum stay among min-stay-only types, with the room types it applies to. */
const minimumStay = (fitting: JoinedType[]): MinimumStay | null => {
  const counts = fitting.flatMap(({ type, row }) => {
    if (
      row.reason !== REASONS.minStay ||
      !row.violations.length ||
      row.violations.some((item) => item.code !== REASONS.minStay)
    )
      return []
    return row.violations
      .map((item) => positiveCount(item.detail.min_los))
      .filter((count): count is number => count !== null)
      .map((nights) => ({ nights, name: type.name }))
  })
  if (!counts.length) return null
  const nights = Math.min(...counts.map((count) => count.nights))
  const rooms = counts.filter((count) => count.nights === nights).map((count) => count.name)
  return { nights, rooms: [...new Set(rooms)] }
}
const minStayEmpty = (
  input: SearchModelInput,
  { nights: count, rooms }: MinimumStay,
): EmptyState => {
  const nights = plural(input, 'nights', count)
  const suggestedCheckOut = count <= 90 ? addDays(input.query.checkIn, count) : ''
  return {
    ...blankEmpty(input),
    kind: 'minStay',
    title: t(input, 'minStayCardTitle', { nights }),
    text: t(input, 'minStayCardText', {
      from: dateShort(input.query.checkIn, input.locale),
      to: dateShort(input.query.checkOut, input.locale),
      searched: plural(input, 'nights', input.response.nights),
      rooms: rooms.join(', '),
      nights,
    }),
    iconHref: '#amst-i-moon',
    minimumLabel: plural(input, 'nights', input.response.nights),
    suggestionLabel: suggestedCheckOut
      ? t(input, 'searchMinStay', {
          range: rangeShort(input, input.query.checkIn, suggestedCheckOut, input.locale),
          nights,
        })
      : '',
    suggestedCheckOut,
  }
}
const REASON_EMPTY: Array<{
  kind: 'cta' | 'ctd' | 'maxStay' | 'minAdvance'
  icon: string
  title: BookingFormLabelKey
  text: BookingFormLabelKey
}> = [
  { kind: 'cta', icon: 'info', title: 'emptyCtaTitle', text: 'emptyCtaText' },
  { kind: 'ctd', icon: 'info', title: 'emptyCtdTitle', text: 'emptyCtdText' },
  { kind: 'maxStay', icon: 'moon', title: 'emptyMaxTitle', text: 'emptyMaxText' },
  { kind: 'minAdvance', icon: 'clock', title: 'emptyAdvanceTitle', text: 'emptyAdvanceText' },
]
/** Every type lacking rates is not "booked": those nights are not open for booking yet. */
const soldOutText = (fitting: JoinedType[], allSoldOut: boolean): BookingFormLabelKey => {
  if (!allSoldOut) return 'reasonGeneric'
  if (fitting.some(({ row }) => heldOnly(row))) return 'emptyHeldText'
  return fitting.every(({ row }) => row.reason === NO_RATES)
    ? 'emptyNoRatesText'
    : 'emptySoldOutText'
}
const emptyState = (
  input: SearchModelInput,
  fitting: JoinedType[],
  hidden: JoinedType[],
): EmptyState => {
  const empty = blankEmpty(input)
  if (fitting.some(({ row }) => row.bookable)) return empty
  if (!fitting.length && hidden.length) {
    const maximum = Math.max(...hidden.map(({ type }) => type.max_occupancy))
    return {
      ...empty,
      kind: 'occupancy',
      title: t(input, 'emptyOccupancyTitle', {
        guests: guestsLabel(input, input.query.adults, input.query.children),
      }),
      text: t(input, 'emptyOccupancyText', { max: plural(input, 'guestsCount', maximum) }),
      iconHref: '#amst-i-users',
      action: 'guests',
      actionLabel: t(input, 'changeGuests'),
    }
  }
  const allSoldOut =
    fitting.length > 0 && fitting.every(({ row }) => SOLD_OUT.has(row.reason ?? ''))
  if (!allSoldOut) {
    const minimum = minimumStay(fitting)
    if (minimum !== null) return minStayEmpty(input, minimum)
    for (const { kind, icon, title, text } of REASON_EMPTY) {
      const row = fitting.find((item) => hasReason(item.row, REASONS[kind]))?.row
      if (!row) continue
      const count = countDetail(
        row,
        REASONS[kind],
        kind === 'maxStay' ? 'max_los' : 'min_advance_hours',
      )
      if ((kind === 'maxStay' || kind === 'minAdvance') && count === null) continue
      const values = {
        date: dateShort(kind === 'ctd' ? input.query.checkOut : input.query.checkIn, input.locale),
        nights: count === null ? '' : plural(input, 'nights', count),
        hours: count === null ? '' : plural(input, 'hours', count),
      }
      return {
        ...empty,
        kind,
        title: t(input, title, values),
        text: t(input, text, values),
        iconHref: `#amst-i-${icon}`,
      }
    }
  }
  return {
    ...empty,
    kind: 'soldOut',
    title: t(input, 'emptySoldOutTitle', {
      from: dateShort(input.query.checkIn, input.locale),
      to: dateShort(input.query.checkOut, input.locale),
    }),
    text: t(input, soldOutText(fitting, allSoldOut)),
    iconHref: '#amst-i-calendar',
  }
}

/** Join public availability with the seeded catalog; never infer bookability from catalog metadata. */
export const buildSearchModel = (input: SearchModelInput): SearchModel => {
  const answers = new Map(
    input.response.accommodation_types.map((row) => [row.accommodation_type_id, row]),
  )
  const typeIds = input.typeIds ?? (input.typeId === null ? [] : [input.typeId])
  const joined = input.catalog.accommodation_types.flatMap((type): JoinedType[] => {
    const row = answers.get(type.id)
    return row && (!typeIds.length || typeIds.includes(type.id)) ? [{ type, row }] : []
  })
  const hidden = joined.filter(occupancy)
  const fitting = joined.filter((item) => !occupancy(item))
  const available = fitting.filter(({ row }) => row.bookable)
  const unavailable = fitting.filter(({ row }) => !row.bookable)
  const cards = [...available, ...unavailable].map((joined, index) =>
    roomCard(input, joined, index),
  )
  return {
    available: cards.slice(0, available.length),
    unavailable: cards.slice(available.length),
    hiddenNotice: hidden.length
      ? plural(input, 'hiddenRooms', hidden.length, {
          names: hidden
            .map(({ type }) =>
              t(input, 'hiddenRoomName', {
                name: type.name,
                guests: plural(input, 'guestsCount', type.max_occupancy),
              }),
            )
            .join(', '),
        })
      : '',
    title: plural(input, 'roomTypesAvailable', available.length),
    subtitle: t(
      input,
      available.some(({ row }) => addsTaxesAndFees(fromPlan(row)))
        ? 'resultsSubtitleTaxesAdded'
        : 'resultsSubtitle',
      {
        nights: plural(input, 'nights', input.response.nights),
        guests: guestsLabel(input, input.query.adults, input.query.children),
      },
    ),
    roomsAt: t(input, 'roomsAt', { property: input.catalog.property.name }),
    empty: emptyState(input, fitting, hidden),
  }
}
