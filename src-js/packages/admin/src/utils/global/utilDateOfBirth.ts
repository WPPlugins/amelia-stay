import { DateTime } from 'luxon'

/**
 * A guest's date of birth is a plain YYYY-MM-DD calendar day that may not lie
 * in the future. Date picker cells arrive as browser-local midnights, so they
 * are compared as local ISO days against the local "today"; reading their UTC
 * components shifts the day in zones east of UTC, which lets tomorrow's cell
 * through for most of the day while the typed-value validator rejects it.
 */
const utilDateOfBirth = (now: () => DateTime = () => DateTime.now()) => {
  const today = (): string => now().toISODate()!

  /** The calendar day a date picker cell stands for, in the browser's zone. */
  const pickerDay = (date: Date): string => DateTime.fromJSDate(date).toISODate()!

  /** Whether a YYYY-MM-DD day lies after the local "today". */
  const isFutureDay = (day: string): boolean => day > today()

  const isDateOfBirthDisabled = (date: Date): boolean => isFutureDay(pickerDay(date))

  return {
    today,
    pickerDay,
    isFutureDay,
    isDateOfBirthDisabled,
  }
}

export default utilDateOfBirth
