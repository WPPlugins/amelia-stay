import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarDay } from './calendarDate'
import {
  CALENDAR_EVENT_DAY_OFFSET,
  CALENDAR_EVENT_EDGE_INSET,
  addCalendarDays,
} from './calendarDate'
import { CALENDAR_INTERACTION_CHIP_GAP } from './calendarInteraction'

export const CALENDAR_DRAG_SELECTION_START_EVENT = 'amst-calendar-drag-selection-start'
export const CALENDAR_SELECTION_OVERLAP_NAME_MAX_LENGTH = 18

export interface CalendarDateSelection {
  accommodationId: number
  accommodationNumber: string
  accommodationTypeId: number
  accommodationTypeName: string
  endDate: string
  endIndex: number
  startDate: string
  startIndex: number
}

interface CreateCalendarDateSelectionOptions {
  accommodationId: number
  accommodationNumber: string
  accommodationTypeId: number
  accommodationTypeName: string
  anchorIndex: number
  days: CalendarDay[]
  focusIndex: number
  timezone: string
}

export const getCalendarDayIndex = (
  clientX: number,
  timelineLeft: number,
  dayWidth: number,
  dayCount: number,
): number => {
  if (dayCount === 0 || dayWidth <= 0) {
    return 0
  }

  const index = Math.floor((clientX - timelineLeft) / dayWidth)

  return Math.min(Math.max(index, 0), dayCount - 1)
}

export const createCalendarDateSelection = ({
  accommodationId,
  accommodationNumber,
  accommodationTypeId,
  accommodationTypeName,
  anchorIndex,
  days,
  focusIndex,
  timezone,
}: CreateCalendarDateSelectionOptions): CalendarDateSelection | null => {
  if (days.length === 0) {
    return null
  }

  const startIndex = Math.min(anchorIndex, focusIndex)
  const endIndex = Math.max(anchorIndex, focusIndex)
  const startDay = days[startIndex]
  const endDay = days[endIndex]

  if (!startDay || !endDay) {
    return null
  }

  return {
    accommodationId,
    accommodationNumber,
    accommodationTypeId,
    accommodationTypeName,
    startDate: startDay.date,
    endDate: addCalendarDays(endDay.date, 1, timezone),
    startIndex,
    endIndex,
  }
}

export const getCalendarSelectionStyle = (
  selection: CalendarDateSelection,
  accommodationId: number,
  dayWidth: number,
): { left: string; width: string } | null => {
  if (selection.accommodationId !== accommodationId) {
    return null
  }

  const left =
    (selection.startIndex + CALENDAR_EVENT_DAY_OFFSET) * dayWidth + CALENDAR_EVENT_EDGE_INSET
  const right =
    (selection.endIndex + 1 + CALENDAR_EVENT_DAY_OFFSET) * dayWidth - CALENDAR_EVENT_EDGE_INSET

  return {
    left: `${left}px`,
    width: `${Math.max(dayWidth - CALENDAR_EVENT_EDGE_INSET * 2, right - left)}px`,
  }
}

export const getCalendarSelectionOverlaps = (
  selection: CalendarDateSelection,
  events: CalendarRenderedEvent[],
): CalendarRenderedEvent[] =>
  events.filter(
    (event) =>
      event.start_date < selection.endDate &&
      (event.end_date === null || event.end_date > selection.startDate),
  )

export const getCalendarSelectionActiveEdge = (
  anchorIndex: number,
  focusIndex: number,
  dayWidth: number,
): number => {
  const activeShoulder =
    focusIndex < anchorIndex
      ? (focusIndex + CALENDAR_EVENT_DAY_OFFSET) * dayWidth + CALENDAR_EVENT_EDGE_INSET
      : (focusIndex + 1 + CALENDAR_EVENT_DAY_OFFSET) * dayWidth - CALENDAR_EVENT_EDGE_INSET

  return activeShoulder
}

export const getCalendarSelectionEdges = (
  startIndex: number,
  endIndex: number,
  dayWidth: number,
): { end: number; start: number } => ({
  start: (startIndex + CALENDAR_EVENT_DAY_OFFSET) * dayWidth + CALENDAR_EVENT_EDGE_INSET,
  end: (endIndex + 1 + CALENDAR_EVENT_DAY_OFFSET) * dayWidth - CALENDAR_EVENT_EDGE_INSET,
})

interface CalendarSelectionHintPositionOptions {
  activeEdge: number
  direction: 'backward' | 'forward'
  hintHeight: number
  hintWidth: number
  resourceWidth: number
  selectionEndEdge: number
  selectionStartEdge: number
  timelineBottom: number
  timelineLeft: number
  timelineTop: number
  viewportLeft: number
  viewportRight: number
  viewportTop: number
}

export const getCalendarSelectionHintPosition = ({
  activeEdge,
  direction,
  hintHeight,
  hintWidth,
  resourceWidth,
  selectionEndEdge,
  selectionStartEdge,
  timelineBottom,
  timelineLeft,
  timelineTop,
  viewportLeft,
  viewportRight,
  viewportTop,
}: CalendarSelectionHintPositionOptions): {
  left: number
  placement: 'above' | 'left' | 'right'
  top: number
} => {
  const inset = 8
  const offset = CALENDAR_INTERACTION_CHIP_GAP
  const visibleLeft = Math.min(viewportRight, viewportLeft + resourceWidth)
  const minimumEdge = visibleLeft + inset
  const maximumEdge = Math.max(minimumEdge, viewportRight - inset)
  const activeEdgePosition = timelineLeft + activeEdge
  const selectionLeftPosition = timelineLeft + selectionStartEdge
  const selectionRightPosition = timelineLeft + selectionEndEdge
  const leftEdge = selectionLeftPosition - offset
  const rightEdge = selectionRightPosition + offset
  const canFitLeft = leftEdge <= maximumEdge && leftEdge - hintWidth >= minimumEdge
  const canFitRight = rightEdge >= minimumEdge && rightEdge + hintWidth <= maximumEdge
  const preferredPlacement = direction === 'backward' ? 'left' : 'right'
  const fallbackPlacement = preferredPlacement === 'left' ? 'right' : 'left'
  const canFitPreferred = preferredPlacement === 'left' ? canFitLeft : canFitRight
  const canFitFallback = fallbackPlacement === 'left' ? canFitLeft : canFitRight

  if (canFitPreferred || canFitFallback) {
    const placement = canFitPreferred ? preferredPlacement : fallbackPlacement

    return {
      left: placement === 'left' ? leftEdge : rightEdge,
      placement,
      top: timelineTop + (timelineBottom - timelineTop) / 2,
    }
  }

  const minimumCenter = minimumEdge + hintWidth / 2
  const maximumCenter = Math.max(minimumCenter, maximumEdge - hintWidth / 2)
  const left = Math.min(Math.max(activeEdgePosition, minimumCenter), maximumCenter)

  return {
    left,
    placement: 'above',
    top: Math.max(viewportTop + hintHeight, timelineTop - offset),
  }
}

export const truncateCalendarSelectionOverlapName = (
  name: string,
  maximumLength = CALENDAR_SELECTION_OVERLAP_NAME_MAX_LENGTH,
): string => {
  const characters = Array.from(name.trim())

  if (maximumLength < 2 || characters.length <= maximumLength) {
    return characters.slice(0, Math.max(0, maximumLength)).join('')
  }

  return `${characters.slice(0, maximumLength - 1).join('')}…`
}

export const getCalendarSelectionEventsByAccommodation = (
  events: CalendarRenderedEvent[],
): Map<number, CalendarRenderedEvent[]> => {
  const groupedEvents = new Map<number, CalendarRenderedEvent[]>()

  events.forEach((event) => {
    if (
      event.accommodation_id === null ||
      (event.kind === 'booking' &&
        !['tentative', 'confirmed', 'checked_in'].includes(event.booking_status))
    ) {
      return
    }

    groupedEvents.set(event.accommodation_id, [
      ...(groupedEvents.get(event.accommodation_id) ?? []),
      event,
    ])
  })

  return groupedEvents
}

export const getCalendarTurnoverBookingTarget = (
  events: CalendarRenderedEvent[],
  date: string,
  cellProgress: number,
): Extract<CalendarRenderedEvent, { kind: 'booking' }> | null => {
  const bookings = events.filter(
    (event): event is Extract<CalendarRenderedEvent, { kind: 'booking' }> =>
      event.kind === 'booking',
  )
  const departing = bookings.find((event) => event.end_date === date)
  const arriving = bookings.find((event) => event.start_date === date)

  if (!departing || !arriving) {
    return null
  }

  return cellProgress < CALENDAR_EVENT_DAY_OFFSET ? departing : arriving
}
