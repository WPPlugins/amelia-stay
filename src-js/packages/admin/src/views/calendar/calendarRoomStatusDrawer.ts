import type {
  CalendarServicePeriodDrawerDetail,
  CalendarServicePeriodUpdatePayload,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'

export type CalendarRoomStatusLifecycle = 'active' | 'ended' | 'scheduled'
export type CalendarRoomStatusOverflowAction = 'delete' | 'end'

export interface CalendarRoomStatusOverlap {
  endDate: string
  nights: number
  startDate: string
}

export const buildCalendarRoomStatusNotePayload = (
  period: CalendarServicePeriodDrawerDetail['period'],
  propertyId: number,
  value: string,
): CalendarServicePeriodUpdatePayload => ({
  property_id: propertyId,
  service_status: period.service_status,
  reason: period.reason,
  notes: value.trim() || null,
  start_date: period.start_date,
  end_date: period.end_date,
})

export const getCalendarRoomStatusLifecycle = (
  startDate: string,
  endDate: string | null,
  today: string,
): CalendarRoomStatusLifecycle => {
  if (startDate > today) {
    return 'scheduled'
  }
  if (endDate && endDate <= today) {
    return 'ended'
  }

  return 'active'
}

export const canEndCalendarRoomStatusPeriod = (
  startDate: string,
  endDate: string | null,
  today: string,
): boolean =>
  getCalendarRoomStatusLifecycle(startDate, endDate, today) === 'active' && startDate < today

export const getCalendarRoomStatusNights = (
  startDate: string,
  endDate: string | null,
): number | null => {
  if (!endDate) {
    return null
  }

  return Math.max(
    1,
    Math.round(DateTime.fromISO(endDate).diff(DateTime.fromISO(startDate), 'days').days),
  )
}

export const getCalendarRoomStatusOverlap = (
  period: CalendarServicePeriodDrawerDetail['period'],
  booking: CalendarServicePeriodDrawerDetail['conflicts'][number],
): CalendarRoomStatusOverlap => {
  const startDate = period.start_date > booking.check_in ? period.start_date : booking.check_in
  const endDate =
    !period.end_date || booking.check_out < period.end_date ? booking.check_out : period.end_date

  return {
    startDate,
    endDate,
    nights: Math.max(
      1,
      Math.round(DateTime.fromISO(endDate).diff(DateTime.fromISO(startDate), 'days').days),
    ),
  }
}

export const getCalendarRoomStatusCombinedOverlap = (
  detail: CalendarServicePeriodDrawerDetail,
): CalendarRoomStatusOverlap | null => {
  const overlaps = detail.conflicts.map((booking) =>
    getCalendarRoomStatusOverlap(detail.period, booking),
  )
  if (overlaps.length === 0) {
    return null
  }

  const startDate = overlaps.reduce(
    (earliest, overlap) => (overlap.startDate < earliest ? overlap.startDate : earliest),
    overlaps[0]!.startDate,
  )
  const endDate = overlaps.reduce(
    (latest, overlap) => (overlap.endDate > latest ? overlap.endDate : latest),
    overlaps[0]!.endDate,
  )

  return {
    startDate,
    endDate,
    nights: Math.max(
      1,
      Math.round(DateTime.fromISO(endDate).diff(DateTime.fromISO(startDate), 'days').days),
    ),
  }
}
