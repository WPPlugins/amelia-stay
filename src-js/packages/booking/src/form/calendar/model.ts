import { addDays, dateValue, lastOfMonth, nightsBetween, shiftMonth } from './dates'
import { dateAria, formatDate } from '../format'
import { t } from '../labels'
import type { LabelSource, BookingFormLabelKey } from '../labels'
import type { CalendarState } from '../state'
import type { DepartureOption } from '../../api/types'

export const minimumNights = (
  checkIn: string,
  departures: Record<string, DepartureOption>,
): number | null => {
  for (let nights = 1; nights <= 90; nights++) {
    const option = departures[addDays(checkIn, nights)]
    if (!option) return null
    if (option.valid) return nights
    if (option.reason !== 'ameliastay_restriction_min_los') return null
  }
  return null
}

export type DayState =
  | 'default'
  | 'selected'
  | 'range'
  | 'unavailable'
  | 'disabled'
  | 'past'
  | 'blank'
export interface Day {
  date: string
  label: string
  ariaLabel: string
  state: DayState
  isToday: boolean
  tabIndex: number
  disabled: boolean
  selected: boolean
  current: string | null
  blank: boolean
}
/** Departure reasons drawn struck: the stay cannot be sold, whatever its length (a night without a rate since PR 17). */
const UNAVAILABLE = new Set([
  'ameliastay_availability_no_accommodations',
  'ameliastay_restriction_stop_sell',
  'ameliastay_availability_missing_rates',
])
export const dayState = (date: string, calendar: CalendarState): DayState => {
  if (date < calendar.today) return 'past'
  if (date.slice(0, 7) > shiftMonth(calendar.today.slice(0, 7), 18)) return 'disabled'
  if (date === calendar.checkIn || date === calendar.checkOut) return 'selected'
  if (calendar.checkIn && calendar.checkOut && date > calendar.checkIn && date < calendar.checkOut)
    return 'range'
  if (calendar.phase === 'checkOut' && date > calendar.checkIn) {
    if (nightsBetween(calendar.checkIn, date) > 90) return 'disabled'
    const option = calendar.departures?.[date]
    if (option && !option.valid) return UNAVAILABLE.has(option.reason) ? 'unavailable' : 'disabled'
    if (calendar.dates[date]?.closed_to_departure) return 'disabled'
    return 'default'
  }
  return calendar.dates[date]?.open_for_arrival === false ? 'unavailable' : 'default'
}
const inWindow = (date: string, calendar: CalendarState): boolean =>
  date >= calendar.today && date.slice(0, 7) <= shiftMonth(calendar.today.slice(0, 7), 18)
/** A day after check-in that can end the stay; days count until checkout-options answers. */
const isDeparture = (date: string, calendar: CalendarState): boolean => {
  if (nightsBetween(calendar.checkIn, date) > 90) return false
  const option = calendar.departures?.[date]
  return (!option || option.valid) && !calendar.dates[date]?.closed_to_departure
}
/**
 * A day after check-in that cannot end this stay but can start a new one: picking it makes it the
 * new check-in (2026-11-26), so a check-in whose later departures are blocked never traps the guest.
 */
export const startsNewStay = (date: string, calendar: CalendarState): boolean =>
  calendar.phase === 'checkOut' &&
  date > calendar.checkIn &&
  inWindow(date, calendar) &&
  !isDeparture(date, calendar) &&
  calendar.dates[date]?.open_for_arrival !== false
export const mayPick = (date: string, calendar: CalendarState): boolean => {
  if (!inWindow(date, calendar)) return false
  if (calendar.phase === 'checkOut' && date > calendar.checkIn)
    return isDeparture(date, calendar) || startsNewStay(date, calendar)
  return calendar.dates[date]?.open_for_arrival !== false
}
export const pickDate = (calendar: CalendarState, date: string): 'arrival' | 'departure' | null => {
  if (!mayPick(date, calendar)) return null
  const departure =
    calendar.phase === 'checkOut' && date > calendar.checkIn && isDeparture(date, calendar)
  if (departure) calendar.checkOut = date
  else {
    calendar.checkIn = date
    calendar.checkOut = ''
    calendar.phase = 'checkOut'
    calendar.departures = null
    calendar.minNights = null
  }
  calendar.focusDate = date
  return departure ? 'departure' : 'arrival'
}
const daySuffix = (
  date: string,
  calendar: CalendarState,
  state: DayState,
): BookingFormLabelKey | null => {
  if (date === calendar.checkIn) return 'dayCheckIn'
  if (date === calendar.checkOut) return 'dayCheckOut'
  if (state === 'range') return 'dayInRange'
  if (state === 'past') return 'dayPast'
  if (state === 'disabled') {
    const option = calendar.departures?.[date]
    const reason = option && !option.valid ? option.reason : ''
    if (
      (calendar.phase === 'checkOut' && nightsBetween(calendar.checkIn, date) > 90) ||
      reason === 'ameliastay_restriction_max_los'
    )
      return 'dayTooLong'
    if (reason === 'ameliastay_restriction_min_los') return 'dayTooShort'
    if (reason === 'ameliastay_restriction_ctd' || calendar.dates[date]?.closed_to_departure)
      return 'dayNoCheckOut'
    return 'dayUnavailable'
  }
  if (state !== 'unavailable') return null
  const option = calendar.departures?.[date]
  const held =
    calendar.phase === 'checkOut' && date > calendar.checkIn
      ? option && !option.valid && option.held
      : calendar.dates[date]?.held
  return held ? 'dayHeld' : 'dayUnavailable'
}
export const monthGrid = (
  month: string,
  calendar: CalendarState,
  source: LabelSource,
  locale: string,
  startOfWeek: number,
) => {
  const first = `${month}-01`
  const blanks = (new Date(dateValue(first)).getUTCDay() - startOfWeek + 7) % 7
  const count = Number(lastOfMonth(month).slice(8))
  const days: Day[] = Array.from({ length: Math.ceil((blanks + count) / 7) * 7 }, (_, index) => {
    const blank = index < blanks || index >= blanks + count
    const date = addDays(first, index - blanks)
    const state = blank ? 'blank' : dayState(date, calendar)
    const restart = !blank && startsNewStay(date, calendar)
    // A day that starts a new stay is unavailable only as this stay's check-out.
    const reason = daySuffix(date, calendar, state)
    const suffix = restart && reason === 'dayUnavailable' ? 'dayNoCheckOut' : reason
    const suffixes = [suffix, restart ? 'dayStartsStay' : null].filter(
      (key): key is BookingFormLabelKey => key !== null,
    )
    return {
      date,
      state,
      blank,
      label: blank ? '' : formatDate(date, locale, { day: 'numeric' }),
      ariaLabel: blank
        ? ''
        : [dateAria(date, locale), ...suffixes.map((key) => t(source, key))].join(', '),
      isToday: date === calendar.today,
      current: date === calendar.today ? 'date' : null,
      tabIndex: !blank && date === calendar.focusDate ? 0 : -1,
      disabled: ['past', 'unavailable', 'disabled'].includes(state) && !restart,
      selected: state === 'selected',
    }
  })
  return {
    key: month,
    title: formatDate(first, locale, { month: 'long', year: 'numeric' }),
    weeks: Array.from({ length: days.length / 7 }, (_, index) => ({
      key: `${month}-${index}`,
      days: days.slice(index * 7, index * 7 + 7),
    })),
  }
}
