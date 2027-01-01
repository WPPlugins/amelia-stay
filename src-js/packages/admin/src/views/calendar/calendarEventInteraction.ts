import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type {
  CalendarAccommodationType,
  CalendarChangePreview,
  CalendarChangeTarget,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { addCalendarDays, calendarDayOffset } from './calendarDate'
import { CALENDAR_INTERACTION_CHIP_GAP } from './calendarInteraction'

export type CalendarEventGesture = 'move' | 'resize_start' | 'resize_end'
export const CALENDAR_EVENT_DRAG_START_EVENT = 'amst-calendar-event-drag-start'
export const CALENDAR_EVENT_DRAG_END_EVENT = 'amst-calendar-event-drag-end'
export type CalendarDragValidity =
  | 'valid'
  | 'server_check_required'
  | 'confirmation_required'
  | 'invalid'
export type CalendarEventInteractionPhase =
  | 'idle'
  | 'previewing'
  | 'awaiting_confirmation'
  | 'committing'
  | 'refreshing'
  | 'undoing'

export const canUseCalendarDirectManipulation = (isMobile: boolean): boolean => !isMobile

export interface CalendarEventInteractionTarget {
  target: CalendarChangeTarget
  validity: CalendarDragValidity
  reason: string | null
  reasons: string[]
  blockingEventKey: string | null
  blockingEventLabel: string | null
}

export interface CalendarInteractionRect {
  bottom: number
  left: number
  right: number
  top: number
}

export interface CalendarDragChipPosition {
  left: number
  top: number
}

const activeBookingStatuses = new Set(['tentative', 'confirmed', 'checked_in'])

export const canMoveCalendarEvent = (event: CalendarRenderedEvent): boolean =>
  event.kind === 'service_period' ||
  event.booking_status === 'tentative' ||
  event.booking_status === 'confirmed' ||
  event.booking_status === 'checked_in'

export const canResizeCalendarEventStart = (event: CalendarRenderedEvent): boolean =>
  event.kind === 'service_period'
    ? true
    : event.booking_status === 'tentative' || event.booking_status === 'confirmed'

export const canResizeCalendarEventEnd = (event: CalendarRenderedEvent): boolean =>
  event.kind === 'service_period'
    ? event.end_date !== null
    : ['tentative', 'confirmed', 'checked_in'].includes(event.booking_status)

export const shouldConfirmCalendarEventChange = (
  event: CalendarRenderedEvent,
  outcome: CalendarChangePreview['outcome'],
): boolean => event.kind === 'booking' || outcome === 'confirmation_required'

export const getCalendarChangeTarget = (options: {
  dayDelta: number
  event: CalendarRenderedEvent
  gesture: CalendarEventGesture
  targetAccommodationId: number
  targetAccommodationTypeId: number
  timezone: string
}): CalendarChangeTarget => {
  const { dayDelta, event, gesture, targetAccommodationId, targetAccommodationTypeId, timezone } =
    options
  const movesStart = gesture === 'move' || gesture === 'resize_start'
  const movesEnd = gesture === 'move' || gesture === 'resize_end'

  return {
    accommodation_id: targetAccommodationId,
    accommodation_type_id: targetAccommodationTypeId,
    start_date: movesStart
      ? addCalendarDays(event.start_date, dayDelta, timezone)
      : event.start_date,
    end_date:
      event.end_date && movesEnd
        ? addCalendarDays(event.end_date, dayDelta, timezone)
        : event.end_date,
  }
}

export const isCalendarChangeTargetUnchanged = (
  event: CalendarRenderedEvent,
  target: CalendarChangeTarget,
): boolean =>
  event.accommodation_id === target.accommodation_id &&
  event.start_date === target.start_date &&
  event.end_date === target.end_date &&
  (event.kind === 'service_period' || event.accommodation_type_id === target.accommodation_type_id)

export const getCalendarChangeNightCount = (
  target: CalendarChangeTarget,
  timezone: string,
): number | null =>
  target.end_date === null
    ? null
    : Math.max(0, calendarDayOffset(target.start_date, target.end_date, timezone))

export const formatCalendarChangeDate = (
  date: string,
  locale: string,
  timezone: string,
  includeYear = true,
): string => {
  const value = DateTime.fromISO(date, { zone: timezone }).setLocale(locale)

  return value.isValid ? value.toFormat(includeYear ? 'LLL d, yyyy' : 'LLL d') : date
}

const intersectionArea = (
  first: CalendarInteractionRect,
  second: CalendarInteractionRect,
): number => {
  const width = Math.max(0, Math.min(first.right, second.right) - Math.max(first.left, second.left))
  const height = Math.max(
    0,
    Math.min(first.bottom, second.bottom) - Math.max(first.top, second.top),
  )

  return width * height
}

export const getCalendarDragChipPosition = (options: {
  avoidRects: CalendarInteractionRect[]
  blockingRect: CalendarInteractionRect | null
  chipHeight: number
  chipWidth: number
  gap?: number
  overlayRect: CalendarInteractionRect
  viewportHeight: number
  viewportPadding?: number
  viewportWidth: number
}): CalendarDragChipPosition => {
  const gap = options.gap ?? CALENDAR_INTERACTION_CHIP_GAP
  const viewportPadding = options.viewportPadding ?? 8
  const overlayWidth = options.overlayRect.right - options.overlayRect.left
  const overlayHeight = options.overlayRect.bottom - options.overlayRect.top
  const candidates = [
    {
      left: options.overlayRect.right + gap,
      top: options.overlayRect.top + (overlayHeight - options.chipHeight) / 2,
    },
    {
      left: options.overlayRect.left - options.chipWidth - gap,
      top: options.overlayRect.top + (overlayHeight - options.chipHeight) / 2,
    },
    {
      left: options.overlayRect.left + (overlayWidth - options.chipWidth) / 2,
      top: options.overlayRect.top - options.chipHeight - gap,
    },
    {
      left: options.overlayRect.left + (overlayWidth - options.chipWidth) / 2,
      top: options.overlayRect.bottom + gap,
    },
  ]
  const maximumLeft = Math.max(
    viewportPadding,
    options.viewportWidth - viewportPadding - options.chipWidth,
  )
  const maximumTop = Math.max(
    viewportPadding,
    options.viewportHeight - viewportPadding - options.chipHeight,
  )

  const selected = candidates
    .map((candidate, index) => {
      const left = Math.min(Math.max(candidate.left, viewportPadding), maximumLeft)
      const top = Math.min(Math.max(candidate.top, viewportPadding), maximumTop)
      const rect = {
        bottom: top + options.chipHeight,
        left,
        right: left + options.chipWidth,
        top,
      }
      const blockingOverlap = options.blockingRect
        ? intersectionArea(rect, options.blockingRect)
        : 0
      const eventOverlap = options.avoidRects.reduce(
        (total, avoidRect) => total + intersectionArea(rect, avoidRect),
        0,
      )
      const ghostOverlap = intersectionArea(rect, options.overlayRect)
      const clampDistance = Math.abs(candidate.left - left) + Math.abs(candidate.top - top)

      return {
        index,
        left,
        score:
          blockingOverlap * 1_000_000 +
          ghostOverlap * 100_000 +
          eventOverlap * 100 +
          clampDistance +
          index,
        top,
      }
    })
    .sort((first, second) => first.score - second.score)[0]!

  return { left: selected.left, top: selected.top }
}

const overlaps = (target: CalendarChangeTarget, event: CalendarRenderedEvent): boolean =>
  target.start_date < (event.end_date ?? '9999-12-31') &&
  event.start_date < (target.end_date ?? '9999-12-31')

export const validateCalendarChangeLocally = (options: {
  accommodationTypes: CalendarAccommodationType[]
  event: CalendarRenderedEvent
  events: CalendarRenderedEvent[]
  from?: string
  gesture: CalendarEventGesture
  target: CalendarChangeTarget
  timezone?: string
  to?: string
}): CalendarEventInteractionTarget => {
  const { accommodationTypes, event, events, gesture, target } = options
  const targetType = accommodationTypes.find((type) => type.id === target.accommodation_type_id)
  const targetRoom = targetType?.accommodations.find(
    (accommodation) => accommodation.id === target.accommodation_id,
  )

  if (!targetType || !targetRoom) {
    return interactionTarget(target, 'invalid', ['invalid_room'])
  }

  if (!target.end_date || target.end_date <= target.start_date) {
    if (event.kind === 'booking' || event.end_date !== null) {
      return interactionTarget(target, 'invalid', ['minimum_stay'])
    }
  }

  if (event.kind === 'booking' && event.booking_status === 'checked_in') {
    const datesChanged =
      target.start_date !== event.start_date || target.end_date !== event.end_date
    if (gesture === 'resize_start' || (gesture === 'move' && datesChanged)) {
      return interactionTarget(target, 'invalid', ['checked_in_dates_locked'])
    }
  }

  const candidates = events.filter(
    (candidate) =>
      !(candidate.kind === event.kind && candidate.id === event.id) &&
      candidate.accommodation_id === target.accommodation_id &&
      overlaps(target, candidate),
  )
  const outsideLoadedRange = Boolean(
    options.from &&
    options.to &&
    options.timezone &&
    !isCalendarTargetInsideRange(target, options.from, options.to, options.timezone),
  )

  if (event.kind === 'booking') {
    const bookingCollision = candidates.find(
      (candidate) =>
        candidate.kind === 'booking' && activeBookingStatuses.has(candidate.booking_status),
    )
    if (bookingCollision) {
      return interactionTarget(target, 'invalid', ['booking_conflict'], bookingCollision)
    }

    const outOfOrderPeriod = candidates.find(
      (candidate) =>
        candidate.kind === 'service_period' && candidate.service_status === 'out_of_order',
    )
    if (outOfOrderPeriod) {
      return interactionTarget(target, 'invalid', ['out_of_order'], outOfOrderPeriod)
    }

    const hasOutOfServiceOverlap = candidates.some(
      (candidate) =>
        candidate.kind === 'service_period' && candidate.service_status === 'out_of_service',
    )
    const datesChanged =
      target.start_date !== event.start_date || target.end_date !== event.end_date
    const reasons = [
      ...(event.booking_status === 'checked_in' ? ['checked_in_review'] : []),
      ...(hasOutOfServiceOverlap ? ['out_of_service_warning'] : []),
      ...(datesChanged || target.accommodation_type_id !== event.accommodation_type_id
        ? ['price_recalculation']
        : []),
    ]
    if (reasons.length > 0) {
      const blockingPeriod = candidates.find(
        (candidate) =>
          candidate.kind === 'service_period' && candidate.service_status === 'out_of_service',
      )
      return interactionTarget(target, 'confirmation_required', reasons, blockingPeriod ?? null)
    }

    return outsideLoadedRange
      ? interactionTarget(target, 'server_check_required', ['server_check_required'])
      : interactionTarget(target, 'valid')
  }

  const periodCollision = candidates.find((candidate) => candidate.kind === 'service_period')
  if (periodCollision) {
    return interactionTarget(target, 'invalid', ['service_period_conflict'], periodCollision)
  }

  const bookingOverlap = candidates.find(
    (candidate) =>
      candidate.kind === 'booking' && activeBookingStatuses.has(candidate.booking_status),
  )

  if (bookingOverlap) {
    return interactionTarget(target, 'confirmation_required', ['booking_warning'], bookingOverlap)
  }

  return outsideLoadedRange
    ? interactionTarget(target, 'server_check_required', ['server_check_required'])
    : interactionTarget(target, 'valid')
}

const interactionTarget = (
  target: CalendarChangeTarget,
  validity: CalendarDragValidity,
  reasons: string[] = [],
  blockingEvent: CalendarRenderedEvent | null = null,
): CalendarEventInteractionTarget => ({
  target,
  validity,
  reason: reasons[0] ?? null,
  reasons,
  blockingEventKey: blockingEvent ? `${blockingEvent.kind}-${blockingEvent.id}` : null,
  blockingEventLabel:
    blockingEvent?.kind === 'booking' ? blockingEvent.guest_name : (blockingEvent?.notes ?? null),
})

export const getCalendarInteractionDayDelta = (options: {
  clientX: number
  dayWidth: number
  from: string
  originClientX: number
  scrollDelta?: number
  timezone: string
}): number => {
  const rawDelta =
    (options.clientX - options.originClientX + (options.scrollDelta ?? 0)) / options.dayWidth

  return Math.round(rawDelta)
}

export const getCalendarEventInteractionWidth = (options: {
  dayWidth: number
  deltaPixels: number
  gesture: CalendarEventGesture
  sourceWidth: number
}): number => {
  if (options.gesture === 'move') {
    return Math.max(1, options.sourceWidth)
  }

  const resizedWidth =
    options.sourceWidth +
    (options.gesture === 'resize_end' ? options.deltaPixels : -options.deltaPixels)

  return Math.max(options.dayWidth, resizedWidth)
}

export const isCalendarTargetInsideRange = (
  target: CalendarChangeTarget,
  from: string,
  to: string,
  timezone: string,
): boolean =>
  calendarDayOffset(from, target.start_date, timezone) >= 0 &&
  calendarDayOffset(from, target.start_date, timezone) < calendarDayOffset(from, to, timezone) &&
  (target.end_date === null ||
    calendarDayOffset(from, target.end_date, timezone) <= calendarDayOffset(from, to, timezone))
