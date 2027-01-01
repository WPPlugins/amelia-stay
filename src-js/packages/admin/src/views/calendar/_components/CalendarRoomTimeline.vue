<template>
  <div ref="timelineRoot" class="amst-calendar-room-timeline" :style="timelineStyle">
    <!-- Header -->
    <div ref="headerViewport" class="amst-calendar-room-timeline__header-viewport">
      <div class="amst-calendar-room-timeline__header-canvas" :style="canvasStyle">
        <CalendarTimelineHeader
          :days="props.days"
          :highlight-today="props.highlightToday"
          :highlight-weekends="props.highlightWeekends"
          :occupancy-by-date="props.occupancyByDate"
          :show-occupancy-percentage="props.showOccupancyPercentage"
        />
      </div>
    </div>
    <!-- /Header -->

    <!-- Rows -->
    <AmScrollbar class="amst-calendar-room-timeline__body" @scroll="handleScroll">
      <div
        class="amst-calendar-room-timeline__canvas"
        :style="canvasStyle"
        @pointerdown.capture="handleEventPointerDown"
      >
        <template v-for="row in props.rows" :key="row.key">
          <CalendarTimelineGroupRow
            v-if="row.kind === 'group'"
            :accommodation-type="row.accommodationType"
            :base-rate-plan="props.baseRatePlan"
            :collapsed="props.collapsedTypeIds.includes(row.accommodationType.id)"
            :conflicts="
              props.availabilityConflictTargets.filter(
                (target) => target.accommodationTypeId === row.accommodationType.id,
              )
            "
            :conflict-emphasized="
              props.conflictNavigationTarget?.kind === 'availability' &&
              props.conflictNavigationTarget.accommodationTypeId === row.accommodationType.id
            "
            :days="props.days"
            :locale="props.locale"
            :timezone="props.timezone"
            :highlight-today="props.highlightToday"
            :highlight-weekends="props.highlightWeekends"
            :show-base-room-rate="props.showBaseRoomRate"
            :show-room-type-availability="props.showRoomTypeAvailability"
            @toggle="handleToggleType(row.accommodationType.id)"
          />

          <CalendarTimelineLaneRow
            v-else-if="row.kind === 'lane'"
            :accommodation-type="row.accommodationType"
            :blocks="props.pooledBlocksByType?.get(row.accommodationType.id) ?? []"
            :bookings="props.unassignedBookingsByType?.get(row.accommodationType.id) ?? []"
            :show-stay-length="props.showStayLength"
            :states="props.externalBlockStates"
            :summaries="props.externalBlockSummaries"
            :emphasized-event-keys="laneConflictEventKeys.get(row.accommodationType.id)"
            :show-source-icon="props.showSourceIcon !== false"
            :interaction-locked="props.interactionLocked"
            :days="props.days"
            :day-width="dayWidth"
            :from="props.from"
            :to="props.to"
            :timezone="props.timezone"
            :highlight-today="props.highlightToday"
            :highlight-weekends="props.highlightWeekends"
            :search="props.search"
            :search-match-key="props.searchMatchKey"
            @open-external-block="emit('openExternalBlock', $event)"
            @open-booking="emit('openBooking', $event)"
          />
          <CalendarTimelineRoomRow
            v-else
            :external-blocks="props.externalBlocksByAccommodation?.get(row.accommodation.id) ?? []"
            :external-block-states="props.externalBlockStates"
            :external-block-summaries="props.externalBlockSummaries"
            :show-source-icon="props.showSourceIcon"
            @open-external-block="emit('openExternalBlock', $event)"
            :day-width="dayWidth"
            :days="props.days"
            :direct-manipulation-enabled="directManipulationEnabled"
            :events="props.eventsByAccommodation.get(row.accommodation.id) ?? []"
            :from="props.from"
            :highlight-today="props.highlightToday"
            :highlight-weekends="props.highlightWeekends"
            :locale="props.locale"
            :accommodation-id="row.accommodation.id"
            :accommodation-type-id="row.accommodationType.id"
            :accommodation-type-name="row.accommodationType.name"
            :conflict-emphasized="
              props.conflictNavigationTarget?.accommodationId === row.accommodation.id
            "
            :emphasized-conflict-event-keys="
              props.conflictNavigationTarget?.accommodationId === row.accommodation.id
                ? props.conflictNavigationTarget.eventKeys
                : []
            "
            :room-name="row.accommodation.accommodation_number"
            :resource-width="resourceWidth"
            :pending-change-event-id="props.interactionEventId"
            :interaction-locked="props.interactionLocked"
            :placement-booking="props.placementBooking"
            :placement-hovered="props.placementHoveredAccommodationId === row.accommodation.id"
            :placement-option="placementOptionsByAccommodation.get(row.accommodation.id) ?? null"
            :search="props.search"
            :search-match-key="props.searchMatchKey"
            :selection-events="props.selectionEventsByAccommodation.get(row.accommodation.id) ?? []"
            :selection="props.selection"
            :show-stay-length="props.showStayLength"
            :timezone="props.timezone"
            :to="props.to"
            @selection-drag-start="emit('selectionDragStart')"
            @select-dates="emit('selectDates', $event)"
            @open-booking="emit('openBooking', $event)"
            @open-service-period="emit('openServicePeriod', $event)"
            @place-booking="emit('placeBooking', $event)"
            @placement-hover="emit('placementHover', $event)"
          />
        </template>
      </div>
    </AmScrollbar>
    <!-- /Rows -->

    <CalendarEventDragOverlay
      v-if="visibleDragState"
      :locale="props.locale"
      :phase="props.interactionPhase"
      :show-chip="props.interactionPhase !== 'awaiting_confirmation' && !visibleDragState.isNoop"
      :show-stay-length="props.showStayLength"
      :show-source-icon="props.showSourceIcon"
      :state="visibleDragState"
      :timezone="props.timezone"
    />
  </div>
</template>

<script setup lang="ts">
import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type {
  CalendarAccommodationType,
  CalendarIcalBlockEvent,
  CalendarBaseRatePlan,
  CalendarBookingEvent,
  BookingAssignmentOption,
  BookingAssignmentOptionsResponse,
  UnassignedBooking,
} from '@ameliastay/shared'
import {
  useCalendarEventInteraction,
  type CalendarEventDragState,
} from '@admin/composables/useCalendarEventInteraction'
import { useElementSize } from '@vueuse/core'
import type { ExternalBlockState } from '../calendarExternalBlock'
import type { CalendarDay } from '../calendarDate'
import {
  CALENDAR_MOBILE_RESOURCE_WIDTH,
  CALENDAR_ROOM_ROW_HEIGHT,
  CALENDAR_LANE_ROW_HEIGHT,
  CALENDAR_RESOURCE_WIDTH,
  getCalendarDayWidth,
} from '../calendarDate'
import type { CalendarDateSelection } from '../calendarSelection'
import type {
  CalendarAvailabilityConflictNavigationTarget,
  CalendarConflictNavigationTarget,
  CalendarTimelineRow,
} from '../calendarTimeline'
import type { CalendarEventInteractionPhase } from '../calendarEventInteraction'
import { canUseCalendarDirectManipulation } from '../calendarEventInteraction'
import { getCalendarEventLayout, getCalendarTimelineHeight } from '../calendarTimeline'
import { getCalendarLaneConflictEventKeys } from '../calendarConflictReview'

interface CalendarScrollPosition {
  scrollLeft: number
  scrollTop: number
}

interface CalendarRowAnchor {
  accommodationId: number
  viewportTop: number
}

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  availabilityConflictTargets: CalendarAvailabilityConflictNavigationTarget[]
  baseRatePlan: CalendarBaseRatePlan
  collapsedTypeIds: readonly number[]
  conflictNavigationRequest: number
  conflictNavigationTarget: CalendarConflictNavigationTarget | null
  days: CalendarDay[]
  eventsByAccommodation: Map<number, CalendarRenderedEvent[]>
  externalBlocksByAccommodation?: Map<number, CalendarIcalBlockEvent[]>
  pooledBlocksByType?: Map<number, CalendarIcalBlockEvent[]>
  unassignedBookingsByType?: Map<number, CalendarBookingEvent[]>
  externalBlockStates?: Map<number, ExternalBlockState>
  externalBlockSummaries?: Map<number, string>
  showSourceIcon?: boolean
  from: string
  highlightToday: boolean
  highlightWeekends: boolean
  locale: string
  occupancyByDate: Record<string, number | null>
  rows: CalendarTimelineRow[]
  search: string
  searchMatchKey: string | null
  searchNavigationRequest: number
  selectionEventsByAccommodation: Map<number, CalendarRenderedEvent[]>
  selection: CalendarDateSelection | null
  showBaseRoomRate: boolean
  showOccupancyPercentage: boolean
  showRoomTypeAvailability: boolean
  showStayLength: boolean
  timezone: string
  to: string
  interactionEventId: number | null
  interactionLocked: boolean
  interactionPhase: CalendarEventInteractionPhase
  pendingDragState: CalendarEventDragState | null
  placementBooking: UnassignedBooking | null
  placementHoveredAccommodationId: number | null
  placementNavigationAccommodationId: number | null
  placementNavigationRequest: number
  placementOptions: BookingAssignmentOptionsResponse | null
}>()

const emit = defineEmits<{
  selectionDragStart: []
  selectDates: [selection: CalendarDateSelection]
  toggleType: [typeId: number]
  changeEvent: [state: CalendarEventDragState]
  blockedEventInteraction: [event: CalendarRenderedEvent]
  openExternalBlock: [event: CalendarIcalBlockEvent]
  openBooking: [event: CalendarBookingEvent]
  openServicePeriod: [event: Extract<CalendarRenderedEvent, { kind: 'service_period' }>]
  placeBooking: [option: BookingAssignmentOption]
  placementHover: [accommodationId: number | null]
}>()

const headerViewport = useTemplateRef<HTMLDivElement>('headerViewport')
const timelineRoot = useTemplateRef<HTMLDivElement>('timelineRoot')
const { width: viewportWidth } = useElementSize(headerViewport)
const { isMobile } = utilResponsive()
const directManipulationEnabled = computed(() => canUseCalendarDirectManipulation(isMobile.value))
const resourceWidth = computed(() =>
  isMobile.value ? CALENDAR_MOBILE_RESOURCE_WIDTH : CALENDAR_RESOURCE_WIDTH,
)
const dayWidth = computed(() =>
  getCalendarDayWidth(viewportWidth.value, props.days.length, isMobile.value),
)
const allEvents = computed(() => Array.from(props.selectionEventsByAccommodation.values()).flat())
const placementOptionsByAccommodation = computed(
  () =>
    new Map(
      (props.placementOptions?.options ?? []).map(
        (option) => [option.accommodation_id, option] as const,
      ),
    ),
)
const { dragState, start: startEventInteraction } = useCalendarEventInteraction({
  accommodationTypes: computed(() => props.accommodationTypes),
  dayWidth,
  events: allEvents,
  from: computed(() => props.from),
  resourceWidth,
  root: timelineRoot,
  timezone: computed(() => props.timezone),
  to: computed(() => props.to),
  onDrop: (state) => emit('changeEvent', state),
  onBlocked: (event) => emit('blockedEventInteraction', event),
})
const visibleDragState = computed(() => dragState.value ?? props.pendingDragState)
const canvasWidth = computed(() => resourceWidth.value + props.days.length * dayWidth.value)
const canvasStyle = computed(() => ({
  '--calendar-day-width': `${dayWidth.value}px`,
  '--calendar-days': props.days.length,
  '--calendar-resource-width': `${resourceWidth.value}px`,
  width: `${canvasWidth.value}px`,
}))
const laneConflictEventKeys = computed(
  () =>
    new Map(
      props.rows.flatMap((row) =>
        row.kind === 'lane'
          ? [
              [
                row.accommodationType.id,
                getCalendarLaneConflictEventKeys(
                  props.conflictNavigationTarget,
                  row.accommodationType.id,
                  props.unassignedBookingsByType?.get(row.accommodationType.id) ?? [],
                ),
              ] as const,
            ]
          : [],
      ),
    ),
)
const rowHeights = computed(
  () =>
    new Map(
      props.rows.flatMap((row) => {
        if (row.kind === 'group') return []
        const events =
          row.kind === 'lane'
            ? [
                ...(props.unassignedBookingsByType?.get(row.accommodationType.id) ?? []),
                ...(props.pooledBlocksByType?.get(row.accommodationType.id) ?? []),
              ]
            : [
                ...(props.eventsByAccommodation.get(row.accommodation.id) ?? []),
                ...(props.externalBlocksByAccommodation?.get(row.accommodation.id) ?? []),
              ]
        return [
          [
            row.key,
            getCalendarEventLayout(
              events,
              props.from,
              props.to,
              props.timezone,
              dayWidth.value,
              row.kind === 'lane' ? CALENDAR_LANE_ROW_HEIGHT : CALENDAR_ROOM_ROW_HEIGHT,
            ).rowHeight,
          ] as const,
        ]
      }),
    ),
)
const timelineStyle = computed(() => ({
  '--calendar-viewport-width': `${viewportWidth.value}px`,
  '--calendar-content-height': `${getCalendarTimelineHeight(props.rows, rowHeights.value)}px`,
}))
let rowAnchor: CalendarRowAnchor | null = null

const handleScroll = ({ scrollLeft }: CalendarScrollPosition) => {
  if (headerViewport.value) {
    headerViewport.value.scrollLeft = scrollLeft
  }
}

const handleEventPointerDown = (pointerEvent: PointerEvent) => {
  if (props.interactionLocked || !directManipulationEnabled.value) {
    return
  }
  const target = pointerEvent.target as HTMLElement
  const anchor = target.closest<HTMLElement>('[data-calendar-event-id]')
  if (!anchor) {
    return
  }

  const event = allEvents.value.find(
    (candidate) =>
      candidate.kind === anchor.dataset.calendarEventKind &&
      candidate.id === Number(anchor.dataset.calendarEventId),
  )
  if (!event) {
    return
  }

  if (
    event.kind === 'booking' &&
    ['checked_out', 'cancelled', 'no_show'].includes(event.booking_status)
  ) {
    return
  }

  const gestureElement = target.closest<HTMLElement>('[data-calendar-gesture]') ?? anchor
  startEventInteraction(
    pointerEvent,
    event,
    gestureElement.dataset.calendarGesture as 'move' | 'resize_start' | 'resize_end',
    anchor,
  )
}

const handleToggleType = (typeId: number) => {
  if (!props.interactionLocked) {
    emit('toggleType', typeId)
  }
}

onBeforeUpdate(() => {
  const targetId = props.pendingDragState?.target.accommodation_id
  const row = targetId
    ? timelineRoot.value?.querySelector<HTMLElement>(`[data-calendar-room-id="${targetId}"]`)
    : null
  rowAnchor =
    targetId && row
      ? { accommodationId: targetId, viewportTop: row.getBoundingClientRect().top }
      : null
})

onUpdated(() => {
  if (!rowAnchor) {
    return
  }

  const scroll = timelineRoot.value?.querySelector<HTMLElement>('.el-scrollbar__wrap')
  const row = timelineRoot.value?.querySelector<HTMLElement>(
    `[data-calendar-room-id="${rowAnchor.accommodationId}"]`,
  )
  if (scroll && row) {
    scroll.scrollTop += row.getBoundingClientRect().top - rowAnchor.viewportTop
  }
  rowAnchor = null
})

const scrollToActiveSearchMatch = async () => {
  if (!props.searchMatchKey) {
    return
  }

  await nextTick()

  const root = timelineRoot.value
  const scrollContainer = root?.querySelector<HTMLElement>(
    '.amst-calendar-room-timeline__body .el-scrollbar__wrap',
  )
  const target = root?.querySelector<HTMLElement>(
    `[data-calendar-search-match-key="${CSS.escape(props.searchMatchKey)}"]`,
  )

  if (!scrollContainer || !target) {
    return
  }

  const scrollBounds = scrollContainer.getBoundingClientRect()
  const targetBounds = target.getBoundingClientRect()
  const isRoomMatch = props.searchMatchKey.startsWith('room-')
  const timelineViewportWidth = Math.max(0, scrollContainer.clientWidth - resourceWidth.value)
  const targetTimelineLeft =
    scrollContainer.scrollLeft + targetBounds.left - scrollBounds.left - resourceWidth.value
  const left = isRoomMatch
    ? scrollContainer.scrollLeft
    : targetTimelineLeft - Math.max(0, (timelineViewportWidth - targetBounds.width) / 2)
  const top =
    scrollContainer.scrollTop +
    targetBounds.top -
    scrollBounds.top -
    Math.max(0, (scrollContainer.clientHeight - targetBounds.height) / 2)

  scrollContainer.scrollTo({
    behavior: 'smooth',
    left: Math.max(0, left),
    top: Math.max(0, top),
  })
}

const scrollToConflict = async () => {
  const navigationTarget = props.conflictNavigationTarget
  if (!navigationTarget) {
    return
  }

  await nextTick()

  const root = timelineRoot.value
  const scrollContainer = root?.querySelector<HTMLElement>(
    '.amst-calendar-room-timeline__body .el-scrollbar__wrap',
  )
  const roomRow = root?.querySelector<HTMLElement>(
    navigationTarget.kind === 'availability'
      ? `[data-calendar-group-id="${navigationTarget.accommodationTypeId}"]`
      : `[data-calendar-room-id="${navigationTarget.accommodationId}"]`,
  )
  if (!scrollContainer || !roomRow) {
    return
  }

  const scrollBounds = scrollContainer.getBoundingClientRect()
  const roomBounds = roomRow.getBoundingClientRect()
  const eventElements = navigationTarget.eventKeys.flatMap((key) => {
    const element = roomRow.querySelector<HTMLElement>(
      `[data-calendar-event-hit-key="${CSS.escape(key)}"]`,
    )
    return element ? [element] : []
  })
  const eventBounds = eventElements.map((element) => element.getBoundingClientRect())
  const dayIndex = props.days.findIndex((day) => day.date === navigationTarget.date)
  const targetLeft =
    eventBounds.length > 0
      ? Math.min(...eventBounds.map((bounds) => bounds.left))
      : roomBounds.left + resourceWidth.value + Math.max(0, dayIndex) * dayWidth.value
  const targetRight =
    eventBounds.length > 0
      ? Math.max(...eventBounds.map((bounds) => bounds.right))
      : targetLeft +
        dayWidth.value *
          (navigationTarget.kind === 'availability' ? navigationTarget.nights.length : 1)
  const targetWidth = targetRight - targetLeft
  const timelineViewportWidth = Math.max(0, scrollContainer.clientWidth - resourceWidth.value)
  const targetTimelineLeft =
    scrollContainer.scrollLeft + targetLeft - scrollBounds.left - resourceWidth.value
  const left = targetTimelineLeft - Math.max(0, (timelineViewportWidth - targetWidth) / 2)
  const top =
    scrollContainer.scrollTop +
    roomBounds.top -
    scrollBounds.top -
    Math.max(0, (scrollContainer.clientHeight - roomBounds.height) / 2)

  scrollContainer.scrollTo({
    behavior: 'smooth',
    left: Math.max(0, left),
    top: Math.max(0, top),
  })

  // Mobile rows use the page for vertical scrolling.
  if (isMobile.value) {
    globalThis.scrollTo({
      behavior: 'smooth',
      top: Math.max(
        0,
        globalThis.scrollY + roomBounds.top - (globalThis.innerHeight - roomBounds.height) / 2,
      ),
    })
  }
}

const scrollToPlacement = async () => {
  const accommodationId = props.placementNavigationAccommodationId
  if (!accommodationId || !props.placementBooking) {
    return
  }

  await nextTick()

  const root = timelineRoot.value
  const scrollContainer = root?.querySelector<HTMLElement>(
    '.amst-calendar-room-timeline__body .el-scrollbar__wrap',
  )
  const roomRow = root?.querySelector<HTMLElement>(`[data-calendar-room-id="${accommodationId}"]`)
  if (!scrollContainer || !roomRow) {
    return
  }

  const scrollBounds = scrollContainer.getBoundingClientRect()
  const roomBounds = roomRow.getBoundingClientRect()
  const placementSlot = roomRow.querySelector<HTMLElement>('.amst-calendar-unassigned-ghost')
  const timelineViewportLeft = scrollBounds.left + resourceWidth.value
  const timelineViewportWidth = Math.max(0, scrollContainer.clientWidth - resourceWidth.value)
  let left = scrollContainer.scrollLeft
  let top = scrollContainer.scrollTop

  if (
    placementSlot &&
    (placementSlot.getBoundingClientRect().left < timelineViewportLeft ||
      placementSlot.getBoundingClientRect().right > scrollBounds.right)
  ) {
    const slotBounds = placementSlot.getBoundingClientRect()
    const slotTimelineLeft = scrollContainer.scrollLeft + slotBounds.left - timelineViewportLeft
    left = slotTimelineLeft - Math.max(0, (timelineViewportWidth - slotBounds.width) / 2)
  }

  if (roomBounds.top < scrollBounds.top || roomBounds.bottom > scrollBounds.bottom) {
    top =
      scrollContainer.scrollTop +
      roomBounds.top -
      scrollBounds.top -
      Math.max(0, (scrollContainer.clientHeight - roomBounds.height) / 2)
  }

  const reduceMotion =
    typeof globalThis.matchMedia === 'function' &&
    globalThis.matchMedia('(prefers-reduced-motion: reduce)').matches
  scrollContainer.scrollTo({
    behavior: reduceMotion ? 'auto' : 'smooth',
    left: Math.max(0, left),
    top: Math.max(0, top),
  })
}

watch(
  () => props.searchNavigationRequest,
  () => {
    void scrollToActiveSearchMatch()
  },
  { flush: 'post' },
)

watch(
  () => props.conflictNavigationRequest,
  () => {
    void scrollToConflict()
  },
  { flush: 'post' },
)

watch(
  () => props.placementNavigationRequest,
  () => {
    void scrollToPlacement()
  },
  { flush: 'post', immediate: true },
)
</script>

<style scoped lang="scss">
.amst-calendar-room-timeline {
  position: relative;
  display: flex;
  flex-direction: column;
  height: min(var(--calendar-content-height), max(360px, calc(100vh - 290px)));

  // Border
  &::after {
    position: absolute;
    inset: 0;
    z-index: 10;
    box-sizing: border-box;
    content: '';
    border: 1px solid var(--theme-divider);
    pointer-events: none;
  }

  @container calendar-surface (max-width: 700px) {
    height: min(var(--calendar-content-height), max(360px, calc(100vh - 342px)));
  }

  // Mobile
  @include mobile-only {
    height: auto;
    min-height: 360px;
    flex: 1;
  }

  &__header-viewport {
    flex-shrink: 0;
    height: 56px;
    overflow: hidden;
  }

  &__header-canvas,
  &__canvas {
    min-width: 100%;
  }

  &__body {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;

    > :deep(.el-scrollbar__wrap) {
      flex: 1;
      min-height: 0;
    }

    // Keep Scrollbars Above Events & Sticky Room Labels
    > :deep(.el-scrollbar__bar) {
      z-index: 7;
    }
  }

  &__canvas {
    > :deep(.amst-calendar-group-row:last-child),
    > :deep(.amst-calendar-room-row:last-child) {
      border-bottom: 0;
    }
  }
}
</style>
