import type {
  CalendarIcalBlockEvent,
  CalendarOverbookingConflict,
  CalendarRoomConflict,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { dateRangeLabel } from './dateRange'
import type { CalendarConflictNavigationTarget } from './calendarTimeline'

export type ExternalBlockState = 'normal' | 'conflict'
export interface ExternalBlockConflictRange {
  start: string
  end: string
  excessUnits: number
}

export const getExternalBlockConflictRanges = (
  block: CalendarIcalBlockEvent,
  typeConflicts: CalendarOverbookingConflict[],
  roomConflicts: CalendarRoomConflict[],
): ExternalBlockConflictRange[] => {
  const nights = (
    block.accommodation_id === null
      ? typeConflicts.filter((night) => night.accommodation_type_id === block.accommodation_type_id)
      : roomConflicts.filter((night) => night.accommodation_id === block.accommodation_id)
  )
    .filter((night) => night.date >= block.start_date && night.date < block.end_date)
    .sort((a, b) => a.date.localeCompare(b.date))
  const ranges: ExternalBlockConflictRange[] = []
  for (const night of nights) {
    const previous = ranges.at(-1)
    if (
      previous &&
      previous.excessUnits === night.excess_units &&
      DateTime.fromISO(previous.end, { zone: 'utc' }).plus({ days: 1 }).toISODate() === night.date
    ) {
      previous.end = night.date
    } else ranges.push({ start: night.date, end: night.date, excessUnits: night.excess_units })
  }
  return ranges
}

export const getExternalBlockState = (
  block: CalendarIcalBlockEvent,
  ranges: ExternalBlockConflictRange[],
): ExternalBlockState => (ranges.length ? 'conflict' : 'normal')

export const formatExternalBlockConflict = (
  ranges: ExternalBlockConflictRange[],
  target: string,
  locale: string,
  _timezone: string,
  t: (key: string, params: Record<string, string | number>, plural: number) => string,
): string =>
  ranges
    .map((range) => {
      const dates = dateRangeLabel(range.start, range.end, locale)
      return t(
        'calendar.externalBlock.conflictSummary',
        { range: dates, count: range.excessUnits, target },
        range.excessUnits,
      )
    })
    .join('; ')

export const getExternalBlockNights = (block: CalendarIcalBlockEvent): number =>
  Math.round(
    DateTime.fromISO(block.end_date, { zone: 'utc' }).diff(
      DateTime.fromISO(block.start_date, { zone: 'utc' }),
      'days',
    ).days,
  )

export const getExternalBlockConflictTarget = (
  block: CalendarIcalBlockEvent,
  ranges: ExternalBlockConflictRange[],
): CalendarConflictNavigationTarget | null => {
  const first = ranges[0]
  if (!first) return null
  if (block.accommodation_id !== null)
    return {
      kind: 'room',
      accommodationId: block.accommodation_id,
      date: first.start,
      eventKeys: [`ical_block-${block.id}`],
      key: `external-block-${block.id}`,
    }
  const nights: CalendarOverbookingConflict[] = []
  for (const range of ranges) {
    let date = DateTime.fromISO(range.start, { zone: 'utc' })
    while (date.toISODate()! <= range.end) {
      nights.push({
        date: date.toISODate()!,
        accommodation_type_id: block.accommodation_type_id,
        excess_units: range.excessUnits,
      })
      date = date.plus({ days: 1 })
    }
  }
  return {
    kind: 'availability',
    accommodationId: null,
    accommodationTypeId: block.accommodation_type_id,
    date: first.start,
    endDate: DateTime.fromISO(ranges.at(-1)!.end, { zone: 'utc' }).plus({ days: 1 }).toISODate()!,
    nights,
    eventKeys: [`ical_block-${block.id}`],
    key: `external-block-${block.id}`,
  }
}
