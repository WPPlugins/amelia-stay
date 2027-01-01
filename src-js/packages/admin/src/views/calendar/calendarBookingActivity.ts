const DEFAULT_MARKER_COLOR = 'var(--map-base-danube-fill--2)'

type ActivityPayload = Record<string, unknown> | null | undefined

type CalendarBookingActivityActor = {
  actor_name: string | null
  actor_type: 'guest' | 'admin' | 'system'
}

export type CalendarBookingRoomChange =
  | { kind: 'assigned'; room: string }
  | { kind: 'moved'; from: string; to: string }
  | { kind: 'unassigned'; room: string }

export const calendarBookingActivityMarkerColors = {
  'payment.captured.after.cancellation': 'var(--map-status-error-symbol-0)',
  'payment.captured.after.hold.expired': 'var(--map-status-error-symbol-0)',
  'booking.confirmed': 'var(--map-brand-primary-symbol-0)',
  'booking.checked.in': 'var(--map-status-success-symbol-0)',
  'booking.checked.out': 'var(--map-accent-dusk-symbol--2)',
  'booking.hold.expired': 'var(--map-status-error-symbol-0)',
  'booking.cancelled': 'var(--map-status-error-symbol-0)',
  'booking.marked.no.show': 'var(--map-status-error-symbol-0)',
  'booking.no.show': 'var(--map-status-error-symbol-0)',
} as const

export const normalizeCalendarBookingActivityEvent = (event: string): string =>
  event.replaceAll('_', '.').toLowerCase()

export const calendarBookingActivityMarkerColor = (event: string): string => {
  const normalizedEvent = normalizeCalendarBookingActivityEvent(event)

  return (
    calendarBookingActivityMarkerColors[
      normalizedEvent as keyof typeof calendarBookingActivityMarkerColors
    ] ?? DEFAULT_MARKER_COLOR
  )
}

export const calendarBookingAdminActorName = (
  actor: CalendarBookingActivityActor,
): string | null => {
  if ('admin' !== actor.actor_type || !actor.actor_name) {
    return null
  }

  const name = actor.actor_name.trim()

  return name || null
}

const payloadRoomNumber = (payload: ActivityPayload, key: string): string | null => {
  const value = payload?.[key]

  return typeof value === 'string' && value.trim() ? value.trim() : null
}

export const calendarBookingRoomChange = (
  payload: ActivityPayload,
): CalendarBookingRoomChange | null => {
  const from = payloadRoomNumber(payload, 'old_accommodation_number')
  const to = payloadRoomNumber(payload, 'new_accommodation_number')

  if (from && to) {
    return { kind: 'moved', from, to }
  }
  if (to) {
    return { kind: 'assigned', room: to }
  }
  if (from) {
    return { kind: 'unassigned', room: from }
  }

  return null
}
