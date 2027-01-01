import { DateTime } from 'luxon'

export const dateRangeLabel = (startIso: string, endIso: string, locale = 'en'): string => {
  const start = DateTime.fromISO(startIso).setLocale(locale.replaceAll('_', '-'))
  const end = DateTime.fromISO(endIso).setLocale(locale.replaceAll('_', '-'))
  if (startIso === endIso) return start.toFormat('LLL d')
  return `${start.toFormat('LLL d')}–${end.toFormat(start.hasSame(end, 'month') ? 'd' : 'LLL d')}`
}
export const nightsBetween = (startIso: string, endIso: string): number =>
  Math.max(1, Math.round(DateTime.fromISO(endIso).diff(DateTime.fromISO(startIso), 'days').days))
