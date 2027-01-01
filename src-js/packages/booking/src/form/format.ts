import { dateValue, isoDate } from './calendar/dates'
import { plural, t } from './labels'
import type { LabelSource, PluralKey } from './labels'
export { formatCents } from '../format/money'

export const formatDate = (
  date: string,
  locale: string,
  options: Intl.DateTimeFormatOptions,
): string =>
  new Intl.DateTimeFormat(locale, { ...options, timeZone: 'UTC' }).format(dateValue(date))
export const dateShort = (date: string, locale: string): string =>
  formatDate(date, locale, { weekday: 'short', day: 'numeric', month: 'short' })
export const dateLong = (date: string, locale: string): string =>
  formatDate(date, locale, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
export const dateAria = (date: string, locale: string): string =>
  formatDate(date, locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
export const propertyToday = (timezone: string, now = Date.now()): string => {
  let formatter: Intl.DateTimeFormat
  try {
    formatter = new Intl.DateTimeFormat('en-CA', {
      timeZone: timezone,
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    })
  } catch (error) {
    if (!(error instanceof RangeError)) throw error
    return isoDate(now)
  }
  const parts = formatter.formatToParts(now)
  return ['year', 'month', 'day']
    .map((key) => parts.find((part) => part.type === key)?.value)
    .join('-')
}
export const timeLabel = (time: string, locale: string): string =>
  new Intl.DateTimeFormat(locale, { hour: 'numeric', minute: '2-digit', timeZone: 'UTC' }).format(
    new Date(`2000-01-01T${time.slice(0, 5)}:00Z`),
  )
export const weekdays = (locale: string, start: number): string[] =>
  Array.from({ length: 7 }, (_, index) =>
    formatDate(isoDate(Date.UTC(2026, 10, 1 + ((start + index) % 7))), locale, {
      weekday: 'short',
    }),
  )
export const guestsLabel = (
  source: LabelSource,
  adults: number,
  children: number,
  showChildren = false,
): string => {
  const adultLabel = plural(source, 'adults', adults)
  return children || showChildren
    ? t(source, 'guestsSummary', {
        adults: adultLabel,
        children: plural(source, 'children', children),
      })
    : adultLabel
}
const BED_KEYS: Record<string, PluralKey> = {
  single: 'bedSingle',
  double: 'bedDouble',
  queen: 'bedQueen',
  king: 'bedKing',
  twin: 'bedTwin',
  sofa_bed: 'bedSofaBed',
  bunk: 'bedBunk',
  futon: 'bedFuton',
  crib: 'bedCrib',
}
export const bedLabels = (
  source: LabelSource,
  beds: Array<{ type: string; count: number }>,
): string =>
  beds
    .filter((bed) => BED_KEYS[bed.type])
    .map((bed) => plural(source, BED_KEYS[bed.type]!, bed.count))
    .join(' + ')

const DAY_MONTH: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short' }
const monthBeforeDay = (locale: string): boolean => {
  const types = new Intl.DateTimeFormat(locale, { ...DAY_MONTH, timeZone: 'UTC' })
    .formatToParts(0)
    .map((part) => part.type)
  return types.indexOf('month') < types.indexOf('day')
}
/**
 * "{from} to {to}" with the month written once when both dates share it, on the side the
 * locale writes it: "Dec 4 to 6" (en-US), "4 to 6 Dec" (en-GB). Across months both dates
 * keep their month.
 */
export const rangeShort = (
  source: LabelSource,
  from: string,
  to: string,
  locale: string,
): string => {
  const sameMonth = from.slice(0, 7) === to.slice(0, 7)
  const monthFirst = sameMonth && monthBeforeDay(locale)
  return t(source, 'dateRange', {
    from: formatDate(from, locale, sameMonth && !monthFirst ? { day: 'numeric' } : DAY_MONTH),
    to: formatDate(to, locale, monthFirst ? { day: 'numeric' } : DAY_MONTH),
  })
}
export const sizeLabel = (
  source: LabelSource,
  size: { value: number; unit: 'sqm' | 'sqft' } | null,
  locale: string,
): string =>
  size
    ? t(source, size.unit === 'sqft' ? 'sizeSqft' : 'sizeSqm', {
        value: new Intl.NumberFormat(locale).format(size.value),
      })
    : ''
