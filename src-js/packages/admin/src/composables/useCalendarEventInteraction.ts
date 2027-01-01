import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarAccommodationType, CalendarChangeTarget } from '@ameliastay/shared'
import { useEventListener, useRafFn } from '@vueuse/core'
import type { ComputedRef, Ref } from 'vue'
import {
  getCalendarChangeTarget,
  getCalendarEventInteractionWidth,
  getCalendarInteractionDayDelta,
  canMoveCalendarEvent,
  canResizeCalendarEventEnd,
  canResizeCalendarEventStart,
  CALENDAR_EVENT_DRAG_END_EVENT,
  CALENDAR_EVENT_DRAG_START_EVENT,
  isCalendarChangeTargetUnchanged,
  type CalendarInteractionRect,
  type CalendarDragValidity,
  type CalendarEventGesture,
  validateCalendarChangeLocally,
} from '@admin/views/calendar/calendarEventInteraction'

export type CalendarClientRect = CalendarInteractionRect

export interface CalendarEventDragState {
  event: CalendarRenderedEvent
  gesture: CalendarEventGesture
  target: CalendarChangeTarget
  validity: CalendarDragValidity
  reason: string | null
  reasons: string[]
  avoidRects: CalendarClientRect[]
  blockingRect: CalendarClientRect | null
  blockingEventLabel: string | null
  isNoop: boolean
  left: number
  top: number
  width: number
}

interface CalendarDragCandidate {
  event: CalendarRenderedEvent
  gesture: CalendarEventGesture
  originClientX: number
  originClientY: number
  originScrollLeft: number
  pointerId: number
  rect: DOMRect
  element: HTMLElement
}

export const useCalendarEventInteraction = (options: {
  accommodationTypes: ComputedRef<CalendarAccommodationType[]> | Ref<CalendarAccommodationType[]>
  dayWidth: ComputedRef<number>
  events: ComputedRef<CalendarRenderedEvent[]> | Ref<CalendarRenderedEvent[]>
  from: ComputedRef<string> | Ref<string>
  resourceWidth: ComputedRef<number>
  root: Readonly<Ref<HTMLElement | null>>
  timezone: ComputedRef<string> | Ref<string>
  to: ComputedRef<string> | Ref<string>
  onDrop: (state: CalendarEventDragState) => void
  onBlocked?: (event: CalendarRenderedEvent) => void
}) => {
  const dragState = shallowRef<CalendarEventDragState | null>(null)
  const isDragging = computed(() => dragState.value !== null)
  let candidate: CalendarDragCandidate | null = null
  let lastPointerEvent: PointerEvent | null = null
  let trailingClickCleanup: (() => void) | null = null

  const suppressTrailingClick = () => {
    trailingClickCleanup?.()

    let timeoutId: number | null = null
    const cleanup = () => {
      window.removeEventListener('click', handleClick, true)
      if (timeoutId !== null) {
        window.clearTimeout(timeoutId)
      }
      if (trailingClickCleanup === cleanup) {
        trailingClickCleanup = null
      }
    }
    const handleClick = (clickEvent: MouseEvent) => {
      clickEvent.preventDefault()
      clickEvent.stopImmediatePropagation()
      cleanup()
    }

    window.addEventListener('click', handleClick, true)
    timeoutId = window.setTimeout(cleanup, 0)
    trailingClickCleanup = cleanup
  }

  const setDraggingCursor = (active: boolean) => {
    document.body.classList.toggle('is-calendar-event-dragging', active)
  }

  const scrollContainer = () =>
    options.root.value?.querySelector<HTMLElement>('.el-scrollbar__wrap') ?? null

  const timelineBounds = () => {
    const scroll = scrollContainer()
    if (!scroll) {
      return null
    }

    const bounds = scroll.getBoundingClientRect()
    return {
      left: bounds.left + options.resourceWidth.value,
      right: bounds.right,
      top: bounds.top,
      bottom: bounds.bottom,
    }
  }

  const eventRect = (key: string | null): CalendarClientRect | null => {
    const element = key
      ? options.root.value?.querySelector<HTMLElement>(`[data-calendar-event-hit-key="${key}"]`)
      : null
    if (!element) {
      return null
    }

    const rect = element.getBoundingClientRect()
    return { bottom: rect.bottom, left: rect.left, right: rect.right, top: rect.top }
  }

  const eventRects = (excludedKey: string): CalendarClientRect[] =>
    Array.from(
      options.root.value?.querySelectorAll<HTMLElement>('[data-calendar-event-hit-key]') ?? [],
    ).flatMap((element) => {
      if (element.dataset.calendarEventHitKey === excludedKey) {
        return []
      }

      const rect = element.getBoundingClientRect()
      return [{ bottom: rect.bottom, left: rect.left, right: rect.right, top: rect.top }]
    })

  const resolveRoom = (clientX: number, clientY: number) => {
    const root = options.root.value
    const elements =
      typeof document.elementsFromPoint === 'function'
        ? document.elementsFromPoint(clientX, clientY)
        : [document.elementFromPoint(clientX, clientY)].filter(
            (element): element is Element => element !== null,
          )
    const row = elements
      .map((element) => element.closest<HTMLElement>('[data-calendar-room-id]'))
      .find((candidate) => candidate !== null && root?.contains(candidate))
    if (!row) {
      return null
    }

    return {
      accommodationId: Number(row.dataset.calendarRoomId),
      accommodationTypeId: Number(row.dataset.calendarRoomTypeId),
      rect: row.getBoundingClientRect(),
    }
  }

  const resolveEventRoom = (event: CalendarRenderedEvent) => {
    if (event.accommodation_id === null) {
      return null
    }

    for (const type of options.accommodationTypes.value) {
      if (type.accommodations.some((room) => room.id === event.accommodation_id)) {
        const row = options.root.value?.querySelector<HTMLElement>(
          `[data-calendar-room-id="${event.accommodation_id}"]`,
        )
        return row
          ? {
              accommodationId: event.accommodation_id,
              accommodationTypeId: type.id,
              rect: row.getBoundingClientRect(),
            }
          : null
      }
    }

    return null
  }

  const autoScroll = (clientX: number, clientY: number) => {
    const scroll = scrollContainer()
    if (!scroll) {
      return
    }
    const bounds = scroll.getBoundingClientRect()
    const horizontalStart = bounds.left + options.resourceWidth.value
    const edge = 40
    const step = 12
    if (clientX < horizontalStart + edge) scroll.scrollLeft -= step
    if (clientX > bounds.right - edge) scroll.scrollLeft += step
    if (clientY < bounds.top + edge) scroll.scrollTop -= step
    if (clientY > bounds.bottom - edge) scroll.scrollTop += step
  }

  const update = (event: PointerEvent, fromAutoScroll = false) => {
    if (!candidate || candidate.pointerId !== event.pointerId) {
      return
    }

    const distance = Math.hypot(
      event.clientX - candidate.originClientX,
      event.clientY - candidate.originClientY,
    )
    if (!dragState.value && distance < 5) {
      return
    }
    candidate.element.classList.add('is-calendar-drag-source')
    setDraggingCursor(true)

    lastPointerEvent = event
    if (!fromAutoScroll) {
      autoScroll(event.clientX, event.clientY)
    }
    const scrollDelta =
      (scrollContainer()?.scrollLeft ?? candidate.originScrollLeft) - candidate.originScrollLeft
    const room =
      candidate.gesture === 'move'
        ? resolveRoom(event.clientX, event.clientY)
        : resolveEventRoom(candidate.event)
    if (!room) {
      if (dragState.value) {
        dragState.value = {
          ...dragState.value,
          validity: 'invalid',
          reason: 'invalid_room',
          reasons: ['invalid_room'],
          blockingRect: null,
          blockingEventLabel: null,
          isNoop: false,
        }
      }
      return
    }

    const viewport = timelineBounds()
    const interactionClientX = viewport
      ? Math.min(Math.max(event.clientX, viewport.left), viewport.right)
      : event.clientX
    let dayDelta = getCalendarInteractionDayDelta({
      clientX: interactionClientX,
      dayWidth: options.dayWidth.value,
      from: options.from.value,
      originClientX: candidate.originClientX,
      scrollDelta,
      timezone: options.timezone.value,
    })
    if (
      candidate.event.kind === 'booking' &&
      candidate.event.booking_status === 'checked_in' &&
      candidate.gesture === 'move'
    ) {
      dayDelta = 0
    }
    if (
      candidate.event.kind === 'service_period' &&
      candidate.event.end_date === null &&
      candidate.gesture === 'move'
    ) {
      dayDelta = 0
    }

    const target = getCalendarChangeTarget({
      dayDelta,
      event: candidate.event,
      gesture: candidate.gesture,
      targetAccommodationId: room.accommodationId,
      targetAccommodationTypeId: room.accommodationTypeId,
      timezone: options.timezone.value,
    })
    const validation = validateCalendarChangeLocally({
      accommodationTypes: options.accommodationTypes.value,
      event: candidate.event,
      events: options.events.value,
      from: options.from.value,
      gesture: candidate.gesture,
      target,
      timezone: options.timezone.value,
      to: options.to.value,
    })
    const deltaPixels = dayDelta * options.dayWidth.value
    const rawLeft =
      candidate.rect.left -
      scrollDelta +
      (candidate.gesture === 'resize_start' || candidate.gesture === 'move' ? deltaPixels : 0)
    const rawWidth = getCalendarEventInteractionWidth({
      dayWidth: options.dayWidth.value,
      deltaPixels,
      gesture: candidate.gesture,
      sourceWidth: candidate.rect.width,
    })

    const rawRight = rawLeft + rawWidth
    const left = viewport
      ? Math.min(Math.max(rawLeft, viewport.left), Math.max(viewport.left, viewport.right - 1))
      : rawLeft
    const visibleRight = viewport ? Math.min(rawRight, viewport.right) : rawRight
    const width =
      visibleRight > left
        ? visibleRight - left
        : Math.min(options.dayWidth.value, Math.max(1, (viewport?.right ?? rawRight) - left))
    const isNoop = isCalendarChangeTargetUnchanged(candidate.event, validation.target)

    dragState.value = {
      event: candidate.event,
      gesture: candidate.gesture,
      target: validation.target,
      validity: validation.validity,
      reason: validation.reason,
      reasons: validation.reasons,
      avoidRects: eventRects(`${candidate.event.kind}-${candidate.event.id}`),
      blockingRect: eventRect(validation.blockingEventKey),
      blockingEventLabel: validation.blockingEventLabel,
      isNoop,
      left,
      top: room.rect.top + Math.max(0, (room.rect.height - 32) / 2),
      width,
    }
    resumeAutoScroll()
    event.preventDefault()
  }

  const { pause: pauseAutoScroll, resume: resumeAutoScroll } = useRafFn(
    () => {
      if (!candidate || !dragState.value || !lastPointerEvent) {
        return
      }
      autoScroll(lastPointerEvent.clientX, lastPointerEvent.clientY)
      update(lastPointerEvent, true)
    },
    { immediate: false },
  )

  const finish = (event: PointerEvent) => {
    if (!candidate || candidate.pointerId !== event.pointerId) {
      return
    }

    const completed = dragState.value
    if (completed) {
      suppressTrailingClick()
    }
    candidate.element.classList.remove('is-calendar-drag-source')
    setDraggingCursor(false)
    candidate = null
    lastPointerEvent = null
    pauseAutoScroll()
    dragState.value = null
    window.dispatchEvent(new CustomEvent(CALENDAR_EVENT_DRAG_END_EVENT))
    if (completed && completed.validity !== 'invalid' && !completed.isNoop) {
      options.onDrop(completed)
    }
  }

  const cancel = () => {
    const hadCandidate = candidate !== null
    candidate?.element.classList.remove('is-calendar-drag-source')
    setDraggingCursor(false)
    candidate = null
    lastPointerEvent = null
    pauseAutoScroll()
    dragState.value = null
    if (hadCandidate) {
      window.dispatchEvent(new CustomEvent(CALENDAR_EVENT_DRAG_END_EVENT))
    }
  }

  const start = (
    event: PointerEvent,
    calendarEvent: CalendarRenderedEvent,
    gesture: CalendarEventGesture,
    element: HTMLElement,
  ) => {
    if (!event.isPrimary || event.button !== 0) {
      return
    }

    window.dispatchEvent(new CustomEvent(CALENDAR_EVENT_DRAG_START_EVENT))

    if (
      (gesture === 'move' && !canMoveCalendarEvent(calendarEvent)) ||
      (gesture === 'resize_start' && !canResizeCalendarEventStart(calendarEvent)) ||
      (gesture === 'resize_end' && !canResizeCalendarEventEnd(calendarEvent))
    ) {
      options.onBlocked?.(calendarEvent)
      window.dispatchEvent(new CustomEvent(CALENDAR_EVENT_DRAG_END_EVENT))
      return
    }

    candidate = {
      event: calendarEvent,
      gesture,
      originClientX: event.clientX,
      originClientY: event.clientY,
      originScrollLeft: scrollContainer()?.scrollLeft ?? 0,
      pointerId: event.pointerId,
      rect: element.getBoundingClientRect(),
      element,
    }
  }

  useEventListener(window, 'pointermove', update)
  useEventListener(window, 'pointerup', finish)
  useEventListener(window, 'pointercancel', cancel)
  useEventListener(window, 'keydown', (event) => {
    if (event.key === 'Escape' && (candidate || dragState.value)) {
      event.preventDefault()
      cancel()
    }
  })
  onBeforeUnmount(() => {
    cancel()
    trailingClickCleanup?.()
  })

  return {
    cancel,
    dragState,
    isDragging,
    start,
  }
}
