import type { Catalog } from '../api/types'
import type { CalendarState, StayQuery, View } from './state'
import type { LabelSource } from './labels'
import { isDate, nightsBetween } from './calendar/dates'
import { plural, t } from './labels'

export const canSearch = (stay: StayQuery, today: string): boolean =>
  isDate(stay.checkIn) &&
  isDate(stay.checkOut) &&
  stay.checkIn >= today &&
  nightsBetween(stay.checkIn, stay.checkOut) >= 1 &&
  nightsBetween(stay.checkIn, stay.checkOut) <= 90 &&
  stay.adults >= 1

export const canApplyDates = (calendar: CalendarState, draft: StayQuery, today: string): boolean =>
  !calendar.checkingMinimum &&
  calendar.departures?.[calendar.checkOut]?.valid !== false &&
  canSearch({ ...draft, checkIn: calendar.checkIn, checkOut: calendar.checkOut }, today)

export const guestLimits = (catalog: Catalog, filter: number[] | number | null) => {
  const ids = Array.isArray(filter) ? filter : filter === null ? [] : [filter]
  const types = catalog.accommodation_types.filter((type) => !ids.length || ids.includes(type.id))
  return {
    adults: Math.max(1, ...types.map((type) => type.max_adults)),
    children: Math.max(0, ...types.map((type) => type.max_children)),
    total: Math.max(1, ...types.map((type) => type.max_occupancy)),
  }
}
/**
 * Room types the search calendar asks about: those of the filter that take the party, so the
 * picker applies their minimum stay. The filter itself when every type, or none, takes it.
 */
export const fittingTypeIds = (
  catalog: Catalog,
  filter: number[],
  stay: Pick<StayQuery, 'adults' | 'children'>,
): number[] => {
  const types = catalog.accommodation_types.filter(
    (type) => !filter.length || filter.includes(type.id),
  )
  const fitting = types.filter(
    (type) =>
      stay.adults <= type.max_adults &&
      stay.children <= type.max_children &&
      stay.adults + stay.children <= type.max_occupancy,
  )
  return fitting.length && fitting.length < types.length ? fitting.map((type) => type.id) : filter
}
export const clampGuests = (stay: StayQuery, limits: ReturnType<typeof guestLimits>): StayQuery => {
  const adults = Math.max(1, Math.min(stay.adults, limits.adults, limits.total))
  return {
    ...stay,
    adults,
    children: Math.max(0, Math.min(stay.children, limits.children, limits.total - adults)),
  }
}
/** Explains a disabled + in the guests popover with the room limits that stop the party growing. */
export const guestLimitNote = (
  source: LabelSource,
  stay: Pick<StayQuery, 'adults' | 'children'>,
  limits: ReturnType<typeof guestLimits>,
): string => {
  const full =
    stay.adults + stay.children >= limits.total ||
    stay.adults >= limits.adults ||
    (limits.children > 0 && stay.children >= limits.children)
  if (!full) return ''
  const adults = limits.adults < limits.total
  const children = limits.children > 0 && limits.children < limits.total
  return t(
    source,
    adults && children
      ? 'maxGuestsBoth'
      : adults
        ? 'maxGuestsAdults'
        : children
          ? 'maxGuestsChild'
          : 'maxGuests',
    {
      guests: plural(source, 'guestsCount', limits.total),
      adults: plural(source, 'adults', limits.adults),
      children: plural(source, 'children', limits.children),
    },
  )
}
export const canVisit = (view: View, hasQuote: boolean, hasToken: boolean): boolean =>
  view === 'details'
    ? hasQuote
    : view === 'confirmation'
      ? hasToken
      : ['search', 'results', 'room'].includes(view)

/** The accommodation page replaces the search/results steps; details and confirmation are shared. */
export const viewForMode = (view: View, mode: 'flow' | 'single'): View =>
  mode === 'single' && (view === 'search' || view === 'results') ? 'room' : view
