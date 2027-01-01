import { DateTime } from 'luxon'

const ISO_DAY_PATTERN = /^\d{4}-\d{2}-\d{2}$/

/**
 * Charge applicability bounds ("Starts at" / "Ends at") are plain YYYY-MM-DD
 * calendar days and the window is inclusive: a charge may start and end on the
 * same day. Date picker cells arrive as browser-local midnights, so they are
 * compared as local ISO days; reading their UTC components shifts the day in
 * zones east of UTC, which disables the "Starts at" day itself in the "Ends at"
 * picker and allows the day after "Ends at" in the "Starts at" picker.
 */
const utilChargeApplicability = () => {
  /** The calendar day a date picker cell stands for, in the browser's zone. */
  const pickerDay = (date: Date): string => DateTime.fromJSDate(date).toISODate()!

  /** A bound is only enforced when it holds a well-formed YYYY-MM-DD day. */
  const boundDay = (value: string | null | undefined): string | null =>
    value && ISO_DAY_PATTERN.test(value) ? value : null

  /** "Ends at" may be the same day as "Starts at" or any later day. */
  const isEndsAtOnOrAfterStartsAt = (
    startsAt: string | null | undefined,
    endsAt: string | null | undefined,
  ): boolean => {
    const startsAtDay = boundDay(startsAt)
    const endsAtDay = boundDay(endsAt)

    return startsAtDay === null || endsAtDay === null || endsAtDay >= startsAtDay
  }

  const isStartsAtDateDisabled = (date: Date, endsAt: string | null | undefined): boolean => {
    const endsAtDay = boundDay(endsAt)

    return endsAtDay !== null && pickerDay(date) > endsAtDay
  }

  const isEndsAtDateDisabled = (date: Date, startsAt: string | null | undefined): boolean => {
    const startsAtDay = boundDay(startsAt)

    return startsAtDay !== null && pickerDay(date) < startsAtDay
  }

  return {
    pickerDay,
    isEndsAtOnOrAfterStartsAt,
    isStartsAtDateDisabled,
    isEndsAtDateDisabled,
  }
}

export default utilChargeApplicability
