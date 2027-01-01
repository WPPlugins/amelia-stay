import type { CalendarIcalBlockEvent, CalendarTimelineEvent } from '@ameliastay/shared'

// Only booking and service events participate in Calendar interactions.
export type CalendarRenderedEvent = Exclude<CalendarTimelineEvent, { kind: 'ical_block' }>

export const isCalendarRenderedEvent = (
  event: CalendarTimelineEvent,
): event is CalendarRenderedEvent => event.kind === 'booking' || event.kind === 'service_period'

export type CalendarTimelineBarEvent = CalendarRenderedEvent | CalendarIcalBlockEvent

export const isCalendarIcalBlockEvent = (
  event: CalendarTimelineEvent,
): event is CalendarIcalBlockEvent => event.kind === 'ical_block'
