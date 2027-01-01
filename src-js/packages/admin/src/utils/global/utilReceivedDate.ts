import { DateTime } from 'luxon'

/**
 * Received dates for manually recorded money: property-local calendar days,
 * never in the future. Today maps to "now", earlier days to local noon, so
 * the stored time is never later than the moment it is recorded.
 */
const utilReceivedDate = (timezone: string, now: () => DateTime = () => DateTime.now()) => {
  const today = (): string => now().setZone(timezone).toISODate()!

  /** Date picker cells are browser-local dates; compare them as property-local days. */
  const isFutureDate = (date: Date): boolean => {
    const day = DateTime.fromObject(
      { year: date.getFullYear(), month: date.getMonth() + 1, day: date.getDate() },
      { zone: timezone },
    ).toISODate()!

    return day > today()
  }

  /** ISO 8601 with the property offset for a picked YYYY-MM-DD day. */
  const receivedAt = (day: string): string =>
    day === today()
      ? now().setZone(timezone).toISO({ suppressMilliseconds: true })!
      : DateTime.fromISO(`${day}T12:00:00`, { zone: timezone }).toISO({
          suppressMilliseconds: true,
        })!

  return { today, isFutureDate, receivedAt }
}

export default utilReceivedDate
