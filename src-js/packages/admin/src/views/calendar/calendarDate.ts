import { DateTime } from 'luxon'

export const CALENDAR_ROOM_ROW_HEIGHT = 54
export const CALENDAR_LANE_ROW_HEIGHT = 44
export const CALENDAR_DAY_WIDTH = 46
export const CALENDAR_MOBILE_DAY_WIDTH = 45
export const CALENDAR_MOBILE_RESOURCE_WIDTH = 45
export const CALENDAR_RESOURCE_WIDTH = 224
export const CALENDAR_DESKTOP_TIMELINE_WIDTH = 944
export const CALENDAR_DESKTOP_DAY_WIDTH =
  (CALENDAR_DESKTOP_TIMELINE_WIDTH - CALENDAR_RESOURCE_WIDTH) / 14
export const CALENDAR_EVENT_EDGE_INSET = 3
export const CALENDAR_EVENT_DAY_OFFSET = 0.5

export type CalendarScale = 4 | 7 | 14 | 21

export interface CalendarDay {
  date: string
  dayNumber: string
  weekday: string
  isToday: boolean
  isWeekend: boolean
}

export interface CalendarDisplayRange {
  start: string
  end: string
}

export const getCalendarDayWidth = (
  viewportWidth: number,
  dayCount: number,
  isMobile: boolean,
): number => {
  const resourceWidth = isMobile ? CALENDAR_MOBILE_RESOURCE_WIDTH : CALENDAR_RESOURCE_WIDTH
  const minimumDayWidth = isMobile ? CALENDAR_MOBILE_DAY_WIDTH : CALENDAR_DESKTOP_DAY_WIDTH

  if (dayCount === 0) {
    return minimumDayWidth
  }

  return Math.max(minimumDayWidth, (viewportWidth - resourceWidth) / dayCount)
}

const parseCalendarDate = (date: string, timezone: string): DateTime =>
  DateTime.fromISO(date, { zone: timezone }).startOf('day')

export const getCalendarToday = (timezone: string): string =>
  DateTime.now().setZone(timezone).toISODate() ?? ''

export const addCalendarDays = (date: string, days: number, timezone: string): string =>
  parseCalendarDate(date, timezone).plus({ days }).toISODate() ?? date

export const enumerateCalendarDays = (
  from: string,
  scale: CalendarScale,
  timezone: string,
  locale: string,
): CalendarDay[] => {
  const start = parseCalendarDate(from, timezone).setLocale(locale)
  const today = getCalendarToday(timezone)

  return Array.from({ length: scale }, (_, index) => {
    const day = start.plus({ days: index })
    const date = day.toISODate() ?? ''

    return {
      date,
      dayNumber: day.toFormat('d'),
      weekday: day.toFormat('ccc').toUpperCase(),
      isToday: date === today,
      isWeekend: day.isWeekend,
    }
  })
}

export const formatCalendarRange = (
  from: string,
  scale: CalendarScale,
  timezone: string,
  locale: string,
): string => {
  const start = parseCalendarDate(from, timezone).setLocale(locale)
  const end = start.plus({ days: scale - 1 })

  if (start.year !== end.year) {
    return `${start.toFormat('LLL d, yyyy')} – ${end.toFormat('LLL d, yyyy')}`
  }

  if (start.month !== end.month) {
    return `${start.toFormat('LLL d')} – ${end.toFormat('LLL d, yyyy')}`
  }

  return `${start.toFormat('LLL d')} – ${end.toFormat('d, yyyy')}`
}

export const formatCalendarStayRange = (
  startDate: string,
  endDate: string,
): CalendarDisplayRange => ({ start: startDate, end: endDate })

export const calendarDayOffset = (from: string, date: string, timezone: string): number =>
  Math.round(parseCalendarDate(date, timezone).diff(parseCalendarDate(from, timezone), 'days').days)

export const clampCalendarEvent = (
  eventStart: string,
  eventEnd: string | null,
  rangeStart: string,
  rangeEnd: string,
  timezone: string,
): { start: string; end: string } | null => {
  const start = parseCalendarDate(eventStart, timezone)
  const end = parseCalendarDate(eventEnd ?? rangeEnd, timezone)
  const visibleStart = parseCalendarDate(rangeStart, timezone)
  const visibleEnd = parseCalendarDate(rangeEnd, timezone)
  const clippedStart = start < visibleStart ? visibleStart : start
  const clippedEnd = end > visibleEnd ? visibleEnd : end

  if (clippedEnd <= clippedStart) {
    return null
  }

  return {
    start: clippedStart.toISODate() ?? rangeStart,
    end: clippedEnd.toISODate() ?? rangeEnd,
  }
}
