import { DateTime } from 'luxon'

export const validHoldExpiry = (value: string, checkIn: string, timezone: string): boolean => {
  if (!value) return true
  const expiry = DateTime.fromISO(value, { zone: timezone }).endOf('day')
  const arrival = DateTime.fromISO(checkIn, { zone: timezone }).startOf('day')
  return expiry.isValid && arrival.isValid && expiry > DateTime.now() && expiry < arrival
}

export const disabledHoldDate = (date: Date, checkIn: string, timezone: string): boolean =>
  !validHoldExpiry(
    DateTime.fromObject(
      { year: date.getFullYear(), month: date.getMonth() + 1, day: date.getDate() },
      { zone: timezone },
    ).toISODate() ?? 'invalid',
    checkIn,
    timezone,
  )
