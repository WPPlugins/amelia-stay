<template>
  <div
    class="amst-calendar-room-row"
    :style="{ height: `${eventLayout.rowHeight}px` }"
    :data-calendar-room-id="props.accommodationId"
    :data-calendar-room-type-id="props.accommodationTypeId"
  >
    <div
      class="amst-calendar-room-row__resource"
      :class="{
        'has-conflict': hasConflict,
        'is-conflict-emphasized': props.conflictEmphasized,
      }"
    >
      <span
        class="amst-calendar-room-row__name"
        :class="{
          'is-search-active': roomSearchKey === props.searchMatchKey,
          'is-search-match': roomMatchesSearch,
        }"
        :data-calendar-search-match-key="roomSearchKey"
      >
        {{ props.roomName }}
      </span>

      <CalendarRowWarningIcon
        v-if="hasConflict"
        class="amst-calendar-room-row__warning is-wide-only"
      />
      <!-- /Room Warnings -->
    </div>

    <div
      ref="timeline"
      class="amst-calendar-room-row__timeline"
      :class="{ 'is-direct-manipulation-disabled': !props.directManipulationEnabled }"
      @pointerdown.capture="handlePointerDownCapture"
      @pointerdown="handlePointerDown"
    >
      <div
        v-for="day in props.days"
        :key="day.date"
        class="amst-calendar-room-row__day"
        :class="{
          'is-today': props.highlightToday && day.isToday,
          'is-weekend': props.highlightWeekends && day.isWeekend,
        }"
      />

      <!-- Unassigned Placement -->
      <CalendarUnassignedGhostSlot
        v-if="props.placementBooking && props.placementOption"
        :booking="props.placementBooking"
        :day-width="props.dayWidth"
        :from="props.from"
        :hovered="props.placementHovered"
        :option="props.placementOption"
        :timezone="props.timezone"
        :to="props.to"
        @hover="emit('placementHover', $event ? props.accommodationId : null)"
        @select="emit('placeBooking', props.placementOption)"
      />
      <!-- /Unassigned Placement -->

      <!-- Date Selection -->
      <div
        v-if="selectionStyle"
        class="amst-calendar-room-row__selection"
        :style="selectionStyle"
      />

      <Teleport to="body">
        <CalendarInteractionChip
          v-if="isDragging && selectionHint"
          ref="selectionHintElement"
          class="amst-calendar-room-row__selection-hint"
          :class="`is-${selectionHintPlacement}`"
          :state="selectionOverlaps.length > 0 ? 'confirmation' : 'valid'"
          :style="selectionHintStyle"
        >
          <AmIcon
            v-if="selectionOverlaps.length > 0"
            name="warning"
            type="line"
            size="xs"
            outer-size="16px"
            color="var(--map-status-warning-symbol-2)"
          />
          {{ selectionHint }}
        </CalendarInteractionChip>
      </Teleport>
      <!-- /Date Selection -->

      <span
        v-if="eventLayout.hiddenCount > 0"
        class="amst-calendar-room-row__overflow"
        :style="overflowStyle"
      >
        +{{ eventLayout.hiddenCount }}
      </span>

      <template
        v-for="positioned in eventLayout.events"
        :key="`${positioned.event.kind}-${positioned.event.id}`"
      >
        <CalendarEventPreviewPopover
          :continues-after="positioned.continuesAfter"
          :continues-before="positioned.continuesBefore"
          :conflicted="
            positioned.event.kind === 'ical_block'
              ? props.externalBlockStates?.get(positioned.event.id) === 'conflict'
              : conflictEventKeys.has(eventKey(positioned.event))
          "
          :conflict-emphasized="
            props.emphasizedConflictEventKeys.includes(eventKey(positioned.event))
          "
          :event="positioned.event"
          :change-pending="
            positioned.event.kind !== 'ical_block' &&
            props.pendingChangeEventId === positioned.event.id
          "
          :draggable="
            positioned.event.kind !== 'ical_block' &&
            props.directManipulationEnabled &&
            canMoveCalendarEvent(positioned.event)
          "
          :interaction-locked="props.interactionLocked"
          :left="positioned.left"
          :dimmed="searchIsActive && !eventMatchesSearch(positioned.event)"
          :room-name="props.roomName"
          :type-name="props.accommodationTypeName"
          :conflict-summary="
            positioned.event.kind === 'ical_block'
              ? props.externalBlockSummaries?.get(positioned.event.id)
              : undefined
          "
          :search-active="eventSearchKey(positioned.event) === props.searchMatchKey"
          :search-match-key="
            eventMatchesSearch(positioned.event) ? eventSearchKey(positioned.event) : undefined
          "
          :timezone="props.timezone"
          :top="positioned.top"
          :width="positioned.width"
          :resize-start="
            props.directManipulationEnabled &&
            !props.interactionLocked &&
            positioned.event.kind !== 'ical_block' &&
            canResizeCalendarEventStart(positioned.event)
          "
          :resize-end="
            props.directManipulationEnabled &&
            !props.interactionLocked &&
            positioned.event.kind !== 'ical_block' &&
            canResizeCalendarEventEnd(positioned.event)
          "
          @pointerdown.stop
          @open-external-block="emit('openExternalBlock', $event)"
        >
          <CalendarBookingBar
            v-if="positioned.event.kind === 'booking'"
            :available-width="positioned.width"
            :event="positioned.event"
            :show-stay-length="props.showStayLength"
            :show-source-icon="props.showSourceIcon"
            @open="emit('openBooking', $event)"
          />
          <CalendarExternalBlockBar
            v-else-if="positioned.event.kind === 'ical_block'"
            :event="positioned.event"
            :state="props.externalBlockStates?.get(positioned.event.id) ?? 'normal'"
            :show-source-icon="props.showSourceIcon !== false"
            :available-width="positioned.width"
            @open="emit('openExternalBlock', $event)"
          />
          <CalendarServicePeriodBar
            v-else
            :event="positioned.event"
            @open="emit('openServicePeriod', $event)"
          />
        </CalendarEventPreviewPopover>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import type {
  CalendarRenderedEvent,
  CalendarTimelineBarEvent,
} from '@admin/views/calendar/calendarRenderedEvent'
import type {
  BookingAssignmentOption,
  UnassignedBooking,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import { useEventListener } from '@vueuse/core'
import { DateTime } from 'luxon'
import type { ExternalBlockState } from '../calendarExternalBlock'
import type { CalendarDay } from '../calendarDate'
import {
  CALENDAR_DRAG_SELECTION_START_EVENT,
  createCalendarDateSelection,
  getCalendarDayIndex,
  getCalendarSelectionActiveEdge,
  getCalendarSelectionEdges,
  getCalendarSelectionHintPosition,
  getCalendarSelectionOverlaps,
  getCalendarSelectionStyle,
  getCalendarTurnoverBookingTarget,
  truncateCalendarSelectionOverlapName,
  type CalendarDateSelection,
} from '../calendarSelection'
import {
  calendarEventMatchesSearch,
  calendarRoomMatchesSearch,
  getCalendarEventSearchKey,
  getCalendarEventLayout,
  getCalendarConflictEventKeys,
  getCalendarRoomSearchKey,
} from '../calendarTimeline'
import {
  canResizeCalendarEventEnd,
  canResizeCalendarEventStart,
  canMoveCalendarEvent,
} from '../calendarEventInteraction'

const props = defineProps<{
  accommodationId: number
  accommodationTypeId: number
  accommodationTypeName: string
  conflictEmphasized: boolean
  dayWidth: number
  days: CalendarDay[]
  directManipulationEnabled: boolean
  events: CalendarRenderedEvent[]
  externalBlocks?: CalendarIcalBlockEvent[]
  externalBlockStates?: Map<number, ExternalBlockState>
  externalBlockSummaries?: Map<number, string>
  showSourceIcon?: boolean
  emphasizedConflictEventKeys: readonly string[]
  from: string
  highlightToday: boolean
  highlightWeekends: boolean
  locale: string
  pendingChangeEventId: number | null
  interactionLocked: boolean
  placementBooking: UnassignedBooking | null
  placementHovered: boolean
  placementOption: BookingAssignmentOption | null
  roomName: string
  resourceWidth: number
  search: string
  searchMatchKey: string | null
  selectionEvents: CalendarRenderedEvent[]
  selection: CalendarDateSelection | null
  showStayLength: boolean
  timezone: string
  to: string
}>()

const emit = defineEmits<{
  openExternalBlock: [event: CalendarIcalBlockEvent]
  openBooking: [event: Extract<CalendarRenderedEvent, { kind: 'booking' }>]
  openServicePeriod: [event: Extract<CalendarRenderedEvent, { kind: 'service_period' }>]
  placeBooking: [option: BookingAssignmentOption]
  placementHover: [accommodationId: number | null]
  selectionDragStart: []
  selectDates: [selection: CalendarDateSelection]
}>()

const { t } = useI18n()
const timeline = useTemplateRef<HTMLDivElement>('timeline')
const selectionHintElement = useTemplateRef<{ element: HTMLSpanElement | null }>(
  'selectionHintElement',
)
const activePointerId = shallowRef<number | null>(null)
const anchorIndex = shallowRef<number | null>(null)
const focusIndex = shallowRef<number | null>(null)
const draftSelection = shallowRef<CalendarDateSelection | null>(null)
const selectionHintLeft = shallowRef(0)
const selectionHintTop = shallowRef(0)
const selectionHintPlacement = shallowRef<'above' | 'left' | 'right'>('right')
const isDragging = computed(() => activePointerId.value !== null)
let autoScrollFrame: number | null = null
let hintPositionFrame: number | null = null
let lastPointerClientX = 0

const AUTO_SCROLL_EDGE_SIZE = 40
const AUTO_SCROLL_MAX_SPEED = 14

const eventLayout = computed(() =>
  getCalendarEventLayout(
    [...props.events, ...(props.externalBlocks ?? [])],
    props.from,
    props.to,
    props.timezone,
    props.dayWidth,
  ),
)
const conflictEventKeys = computed(() => getCalendarConflictEventKeys(props.selectionEvents))
const hasConflict = computed(
  () =>
    conflictEventKeys.value.size > 0 ||
    props.externalBlocks?.some((block) => props.externalBlockStates?.get(block.id) === 'conflict'),
)
const searchIsActive = computed(() => props.search.trim() !== '')
const roomMatchesSearch = computed(() => calendarRoomMatchesSearch(props.roomName, props.search))
const roomSearchKey = computed(() =>
  roomMatchesSearch.value ? getCalendarRoomSearchKey(props.accommodationId) : undefined,
)

const selectionStyle = computed(() => {
  if (!props.directManipulationEnabled) return null

  const visibleSelection = draftSelection.value ?? props.selection

  return visibleSelection
    ? getCalendarSelectionStyle(visibleSelection, props.accommodationId, props.dayWidth)
    : null
})
const selectionOverlaps = computed(() =>
  draftSelection.value
    ? getCalendarSelectionOverlaps(draftSelection.value, props.selectionEvents)
    : [],
)
const selectionHint = computed(() => {
  if (!draftSelection.value) {
    return ''
  }

  const nights = draftSelection.value.endIndex - draftSelection.value.startIndex + 1
  const translatedNights = t('calendar.quickActions.nights', { count: nights })
  const checkout = DateTime.fromISO(draftSelection.value.endDate, {
    zone: props.timezone,
  }).setLocale(props.locale)
  const checkoutDate = checkout.isValid ? checkout.toFormat('LLL d') : draftSelection.value.endDate

  if (selectionOverlaps.value.length === 1) {
    const [overlap] = selectionOverlaps.value
    const label =
      overlap?.kind === 'booking'
        ? overlap.guest_name
        : t(
            `calendar.serviceReasons.${overlap?.reason === 'owner_block' ? 'ownerBlock' : overlap?.reason}`,
          )

    return t('calendar.timeline.selectionOverlapOne', {
      nights: translatedNights,
      date: checkoutDate,
      name: truncateCalendarSelectionOverlapName(label ?? ''),
    })
  }

  if (selectionOverlaps.value.length > 1) {
    return t('calendar.timeline.selectionOverlapMany', {
      nights: translatedNights,
      date: checkoutDate,
      count: selectionOverlaps.value.length,
    })
  }

  return t('calendar.timeline.selectionHint', {
    nights: translatedNights,
    date: checkoutDate,
  })
})
const selectionHintStyle = computed(() => ({
  left: `${selectionHintLeft.value}px`,
  top: `${selectionHintTop.value}px`,
}))
const overflowStyle = computed(() => {
  const timelineWidth = props.days.length * props.dayWidth
  const left = Math.min(eventLayout.value.hiddenLeft ?? 0, Math.max(0, timelineWidth - 36))

  return {
    left: `${left}px`,
    top: '76px',
  }
})

const eventMatchesSearch = (event: CalendarTimelineBarEvent): boolean => {
  return calendarEventMatchesSearch(event, props.search, props.roomName)
}

const eventSearchKey = (event: CalendarTimelineBarEvent): string => {
  return getCalendarEventSearchKey(event)
}

const eventKey = (event: CalendarTimelineBarEvent): string => `${event.kind}-${event.id}`

const updateDraftSelection = (nextFocusIndex: number) => {
  if (anchorIndex.value === null) {
    return
  }

  focusIndex.value = nextFocusIndex
  draftSelection.value = createCalendarDateSelection({
    accommodationId: props.accommodationId,
    accommodationNumber: props.roomName,
    accommodationTypeId: props.accommodationTypeId,
    accommodationTypeName: props.accommodationTypeName,
    anchorIndex: anchorIndex.value,
    days: props.days,
    focusIndex: nextFocusIndex,
    timezone: props.timezone,
  })
}

const updateSelectionAtClientX = (clientX: number) => {
  if (!timeline.value) {
    return
  }

  const bounds = timeline.value.getBoundingClientRect()
  updateDraftSelection(getCalendarDayIndex(clientX, bounds.left, props.dayWidth, props.days.length))
  scheduleHintPosition()
}

const updateHintPosition = () => {
  if (
    !timeline.value ||
    !selectionHintElement.value ||
    anchorIndex.value === null ||
    focusIndex.value === null
  ) {
    return
  }

  const scrollContainer = timeline.value.closest<HTMLElement>('.el-scrollbar__wrap')
  if (!scrollContainer) {
    return
  }

  const timelineBounds = timeline.value.getBoundingClientRect()
  const viewportBounds = scrollContainer.getBoundingClientRect()
  const hintElement = selectionHintElement.value.element
  if (!hintElement) {
    return
  }
  const hintWidth = hintElement.offsetWidth
  const hintHeight = hintElement.offsetHeight
  const edge = getCalendarSelectionActiveEdge(anchorIndex.value, focusIndex.value, props.dayWidth)
  const selectionEdges = getCalendarSelectionEdges(
    Math.min(anchorIndex.value, focusIndex.value),
    Math.max(anchorIndex.value, focusIndex.value),
    props.dayWidth,
  )
  const position = getCalendarSelectionHintPosition({
    activeEdge: edge,
    direction: focusIndex.value < anchorIndex.value ? 'backward' : 'forward',
    hintHeight,
    hintWidth,
    resourceWidth: props.resourceWidth,
    selectionEndEdge: selectionEdges.end,
    selectionStartEdge: selectionEdges.start,
    timelineBottom: timelineBounds.bottom,
    timelineLeft: timelineBounds.left,
    timelineTop: timelineBounds.top,
    viewportLeft: viewportBounds.left,
    viewportRight: viewportBounds.right,
    viewportTop: viewportBounds.top,
  })

  selectionHintLeft.value = position.left
  selectionHintTop.value = position.top
  selectionHintPlacement.value = position.placement
}

const scheduleHintPosition = () => {
  if (hintPositionFrame !== null) {
    globalThis.cancelAnimationFrame(hintPositionFrame)
  }

  hintPositionFrame = globalThis.requestAnimationFrame(() => {
    hintPositionFrame = null
    updateHintPosition()
  })
}

const stopAutoScroll = () => {
  if (autoScrollFrame !== null) {
    globalThis.cancelAnimationFrame(autoScrollFrame)
    autoScrollFrame = null
  }
}

const runAutoScroll = () => {
  if (activePointerId.value === null || !timeline.value) {
    stopAutoScroll()
    return
  }

  const scrollContainer = timeline.value.closest<HTMLElement>('.el-scrollbar__wrap')
  if (!scrollContainer) {
    stopAutoScroll()
    return
  }

  const bounds = scrollContainer.getBoundingClientRect()
  const visibleLeft = Math.min(bounds.right, bounds.left + props.resourceWidth)
  const visibleRight = bounds.right
  let velocity = 0

  if (lastPointerClientX < visibleLeft + AUTO_SCROLL_EDGE_SIZE) {
    const pressure = Math.min(
      1,
      Math.max(
        0,
        (visibleLeft + AUTO_SCROLL_EDGE_SIZE - lastPointerClientX) / AUTO_SCROLL_EDGE_SIZE,
      ),
    )
    velocity = -AUTO_SCROLL_MAX_SPEED * pressure
  } else if (lastPointerClientX > visibleRight - AUTO_SCROLL_EDGE_SIZE) {
    const pressure = Math.min(
      1,
      Math.max(
        0,
        (lastPointerClientX - visibleRight + AUTO_SCROLL_EDGE_SIZE) / AUTO_SCROLL_EDGE_SIZE,
      ),
    )
    velocity = AUTO_SCROLL_MAX_SPEED * pressure
  }

  if (velocity !== 0) {
    const previousScrollLeft = scrollContainer.scrollLeft
    scrollContainer.scrollLeft += velocity

    if (scrollContainer.scrollLeft !== previousScrollLeft) {
      updateSelectionAtClientX(lastPointerClientX)
      scrollContainer.dispatchEvent(new Event('scroll'))
    }
  }

  autoScrollFrame = globalThis.requestAnimationFrame(runAutoScroll)
}

const startAutoScroll = () => {
  if (autoScrollFrame === null) {
    autoScrollFrame = globalThis.requestAnimationFrame(runAutoScroll)
  }
}

const focusTurnoverBooking = (event: PointerEvent): boolean => {
  if (!timeline.value || props.days.length === 0) {
    return false
  }

  const bounds = timeline.value.getBoundingClientRect()
  const relativeX = event.clientX - bounds.left
  const dayIndex = getCalendarDayIndex(
    event.clientX,
    bounds.left,
    props.dayWidth,
    props.days.length,
  )
  const day = props.days[dayIndex]
  if (!day || relativeX < 0 || relativeX >= props.days.length * props.dayWidth) {
    return false
  }

  const cellProgress = (relativeX - dayIndex * props.dayWidth) / props.dayWidth
  const target = getCalendarTurnoverBookingTarget(props.events, day.date, cellProgress)
  if (!target) {
    return false
  }

  const reference = timeline.value.querySelector<HTMLElement>(
    `[data-calendar-event-hit-key="booking-${target.id}"] .amst-calendar-event-preview-anchor__reference`,
  )
  reference?.focus()

  return Boolean(reference)
}

const handlePointerDownCapture = (event: PointerEvent) => {
  if (
    (event.target as Element).closest('[data-calendar-event-kind="ical_block"]') ||
    !props.directManipulationEnabled ||
    props.interactionLocked ||
    props.pendingChangeEventId !== null ||
    !event.isPrimary ||
    event.button !== 0 ||
    !focusTurnoverBooking(event)
  ) {
    return
  }

  event.preventDefault()
  event.stopPropagation()
}

const handlePointerDown = (event: PointerEvent) => {
  if (
    (event.target as Element).closest('[data-calendar-event-kind="ical_block"]') ||
    !props.directManipulationEnabled ||
    props.interactionLocked ||
    props.pendingChangeEventId !== null ||
    !event.isPrimary ||
    event.button !== 0 ||
    !timeline.value ||
    props.days.length === 0
  ) {
    return
  }

  event.preventDefault()
  if (document.activeElement instanceof HTMLElement) {
    document.activeElement.blur()
  }
  window.dispatchEvent(new Event(CALENDAR_DRAG_SELECTION_START_EVENT))
  emit('selectionDragStart')
  const bounds = timeline.value.getBoundingClientRect()
  activePointerId.value = event.pointerId
  anchorIndex.value = getCalendarDayIndex(
    event.clientX,
    bounds.left,
    props.dayWidth,
    props.days.length,
  )
  lastPointerClientX = event.clientX
  timeline.value.setPointerCapture?.(event.pointerId)
  updateDraftSelection(anchorIndex.value)
  void nextTick(scheduleHintPosition)
  startAutoScroll()
}

const handlePointerMove = (event: PointerEvent) => {
  if (event.pointerId !== activePointerId.value) {
    return
  }

  event.preventDefault()
  lastPointerClientX = event.clientX
  updateSelectionAtClientX(event.clientX)
  startAutoScroll()
}

const resetPointerSelection = (pointerId: number) => {
  if (timeline.value?.hasPointerCapture?.(pointerId)) {
    timeline.value.releasePointerCapture(pointerId)
  }

  activePointerId.value = null
  anchorIndex.value = null
  focusIndex.value = null
  draftSelection.value = null
  stopAutoScroll()
}

const handlePointerUp = (event: PointerEvent) => {
  if (event.pointerId !== activePointerId.value) {
    return
  }

  const committedSelection = draftSelection.value
  resetPointerSelection(event.pointerId)

  if (committedSelection && props.directManipulationEnabled) {
    emit('selectDates', committedSelection)
  }
}

const cancelPointerSelection = (event: PointerEvent) => {
  if (event.pointerId === activePointerId.value) {
    resetPointerSelection(event.pointerId)
  }
}

const handleEscape = (event: KeyboardEvent) => {
  if (event.key !== 'Escape' || activePointerId.value === null) {
    return
  }

  event.preventDefault()
  event.stopImmediatePropagation()
  resetPointerSelection(activePointerId.value)
}

watch(
  () => props.directManipulationEnabled,
  (enabled) => {
    if (!enabled && activePointerId.value !== null) {
      resetPointerSelection(activePointerId.value)
    }
  },
)

useEventListener(window, 'pointermove', handlePointerMove)
useEventListener(window, 'pointerup', handlePointerUp)
useEventListener(window, 'pointercancel', cancelPointerSelection)
useEventListener(window, 'keydown', handleEscape)
onBeforeUnmount(() => {
  stopAutoScroll()
  if (hintPositionFrame !== null) {
    globalThis.cancelAnimationFrame(hintPositionFrame)
  }
})
</script>

<style scoped lang="scss">
.amst-calendar-room-row {
  height: 54px;
  box-sizing: border-box;
  display: grid;
  grid-template-columns: var(--calendar-resource-width) 1fr;
  border-bottom: 1px solid var(--theme-divider);
  background: var(--theme-ground-level-1-foreground);

  &__resource {
    padding: 0 16px;
    position: sticky;
    left: 0;
    z-index: 6;
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--theme-ground-level-1-foreground);
    color: var(--map-base-yankees-text-0);

    // Mobile
    @include mobile-only {
      padding: 0 9px;
      border-inline-end: 1px solid var(--theme-divider);
      box-sizing: border-box;
    }

    &.has-conflict::before {
      width: 3px;
      content: '';
      position: absolute;
      top: 0;
      bottom: 0;
      left: 0;
      border-radius: 0 8px 8px 0;
      background: var(--theme-accent-error-2);
    }

    &.is-conflict-emphasized {
      animation: amst-calendar-conflict-rail-emphasis 700ms ease-in-out 2;
    }
  }

  // Room Warnings
  &__warning {
    margin-left: auto;
    flex-shrink: 0;

    @include mobile-only {
      position: absolute;
      top: 2px;
      right: 1px;
      transform: scale(0.75);
      transform-origin: top right;
      &.is-wide-only {
        display: none;
      }
    }
  }

  &__name {
    overflow: visible;
    padding: 2px 4px;
    border-radius: 4px;
    font-size: 14px;
    font-weight: 500;
    line-height: 20px;
    text-overflow: ellipsis;
    white-space: nowrap;

    // Mobile
    @include mobile-only {
      padding: 0;
      font-size: 12px;
      line-height: 16px;
    }

    &.is-search-match {
      color: var(--map-brand-primary-symbol-0);
      background: var(--theme-main-brand-o10);
    }

    &.is-search-active {
      outline: 2px solid var(--map-brand-primary-stroke-0);
      outline-offset: 2px;
    }
  }

  &__timeline {
    min-width: 0;
    position: relative;
    display: grid;
    grid-template-columns: repeat(var(--calendar-days), var(--calendar-day-width));
    overflow: hidden;
    cursor: crosshair;
    user-select: none;

    &.is-direct-manipulation-disabled {
      cursor: default;
    }
  }

  &__day {
    // The Sticky Rail Owns The First Divider
    @include mobile-only {
      &:first-child {
        border-left: 0;
      }
    }

    border-left: 1px solid var(--theme-divider);
    box-sizing: border-box;

    &.is-weekend {
      background: var(--map-base-danube-fill--4);
    }

    &.is-today {
      background: var(--map-brand-primary-fill--3);
    }
  }

  &__selection {
    position: absolute;
    z-index: 5;
    top: 3px;
    bottom: 3px;
    border: 1.5px dashed var(--map-brand-primary-fill-0);
    border-radius: 6px;
    box-sizing: border-box;
    pointer-events: none;
    background: var(--theme-main-brand-o10);
  }

  &__selection-hint {
    position: fixed;
    z-index: 5000;

    :deep(.am-icon) {
      flex: 0 0 16px;
    }

    &.is-left {
      transform: translate(-100%, -50%);
    }

    &.is-right {
      transform: translate(0, -50%);
    }

    &.is-above {
      transform: translate(-50%, -100%);
    }
  }

  &__overflow {
    min-width: 30px;
    height: 20px;
    padding: 0 6px;
    border: 1px solid var(--theme-accent-error-0);
    border-radius: 10px;
    box-sizing: border-box;
    position: absolute;
    z-index: 4;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: var(--theme-accent-error-2);
    background: var(--map-status-error-fill--4);
    font-size: 10px;
    font-weight: 500;
    line-height: 14px;
    pointer-events: none;
  }
}

@keyframes amst-calendar-conflict-rail-emphasis {
  50% {
    background: var(--map-status-error-fill--4);
    box-shadow: inset 0 0 0 2px var(--theme-accent-error-2);
  }
}
</style>
