<template>
  <!-- Unassigned Lane -->
  <div
    class="amst-calendar-lane"
    :style="{ height: `${layout.rowHeight}px` }"
    :data-calendar-lane-type-id="props.accommodationType.id"
  >
    <div class="amst-calendar-lane__resource am-flex am-align-items-center am-gap-8">
      <div class="amst-calendar-lane__labels am-flex am-flex-direction-column">
        <span class="medium-12">{{ t('calendar.externalBlock.lane.title') }}</span>
        <span v-if="hasBlocks" class="regular-12 text-secondary">{{
          t('calendar.externalBlock.lane.subtitle')
        }}</span>
      </div>
      <span
        class="amst-calendar-lane__info"
        role="img"
        :aria-label="
          t(
            hasBlocks
              ? 'calendar.externalBlock.lane.accessible'
              : 'calendar.externalBlock.lane.accessibleUnassigned',
          )
        "
        ><AmIcon name="calendar-mark" type="line" size="xs" color="var(--map-base-danube-symbol-2)"
      /></span>
    </div>
    <div class="amst-calendar-lane__timeline">
      <!-- Days -->
      <div
        v-for="day in props.days"
        :key="day.date"
        class="amst-calendar-lane__day"
        :class="{
          'is-today': props.highlightToday && day.isToday,
          'is-weekend': props.highlightWeekends && day.isWeekend,
        }"
      />
      <!-- /Days -->
      <!-- Bookings And Blocks -->
      <CalendarEventPreviewPopover
        v-for="item in layout.events"
        :key="eventKey(item.event)"
        :event="item.event"
        :left="item.left"
        :top="item.top"
        :width="item.width"
        :continues-before="item.continuesBefore"
        :continues-after="item.continuesAfter"
        :conflicted="
          item.event.kind === 'ical_block' && props.states?.get(item.event.id) === 'conflict'
        "
        :conflict-emphasized="props.emphasizedEventKeys?.includes(eventKey(item.event))"
        :type-name="props.accommodationType.name"
        room-name=""
        :timezone="props.timezone"
        :interaction-locked="props.interactionLocked"
        :conflict-summary="
          item.event.kind === 'ical_block' ? props.summaries?.get(item.event.id) : undefined
        "
        :dimmed="
          Boolean(props.search?.trim()) &&
          !calendarEventMatchesSearch(item.event, props.search ?? '')
        "
        :search-match-key="
          calendarEventMatchesSearch(item.event, props.search ?? '')
            ? getCalendarEventSearchKey(item.event)
            : undefined
        "
        :search-active="props.searchMatchKey === getCalendarEventSearchKey(item.event)"
        @open-external-block="emit('openExternalBlock', $event)"
      >
        <CalendarBookingBar
          v-if="item.event.kind === 'booking'"
          :available-width="item.width"
          :event="item.event"
          :show-stay-length="props.showStayLength === true"
          :show-source-icon="props.showSourceIcon"
          @open="emit('openBooking', $event)"
        />
        <CalendarExternalBlockBar
          v-else
          :event="item.event"
          :state="props.states?.get(item.event.id) ?? 'normal'"
          :show-source-icon="props.showSourceIcon"
          :available-width="item.width"
          @open="emit('openExternalBlock', $event)"
        />
      </CalendarEventPreviewPopover>
      <span
        v-if="layout.hiddenCount"
        class="amst-calendar-lane__overflow regular-12"
        :style="{ left: `${layout.hiddenLeft ?? 0}px` }"
        >+{{ layout.hiddenCount }}</span
      >
      <!-- /Bookings And Blocks -->
    </div>
  </div>
  <!-- /Unassigned Lane -->
</template>
<script setup lang="ts">
import type {
  CalendarAccommodationType,
  CalendarBookingEvent,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import { CALENDAR_LANE_ROW_HEIGHT, type CalendarDay } from '../calendarDate'
import type { ExternalBlockState } from '../calendarExternalBlock'
import {
  getCalendarEventLayout,
  calendarEventMatchesSearch,
  getCalendarEventSearchKey,
} from '../calendarTimeline'
const { t } = useI18n()
const props = defineProps<{
  accommodationType: CalendarAccommodationType
  blocks: CalendarIcalBlockEvent[]
  // Internal stays of this type that still have no room.
  bookings?: CalendarBookingEvent[]
  days: CalendarDay[]
  dayWidth: number
  from: string
  to: string
  timezone: string
  showSourceIcon: boolean
  showStayLength?: boolean
  highlightToday: boolean
  highlightWeekends: boolean
  interactionLocked?: boolean
  states?: Map<number, ExternalBlockState>
  summaries?: Map<number, string>
  emphasizedEventKeys?: string[]
  search?: string
  searchMatchKey?: string | null
}>()
const emit = defineEmits<{
  openBooking: [event: CalendarBookingEvent]
  openExternalBlock: [event: CalendarIcalBlockEvent]
}>()
const hasBlocks = computed(() => props.blocks.length > 0)
// Booking and block ids come from different tables and can collide.
const eventKey = (event: CalendarBookingEvent | CalendarIcalBlockEvent): string =>
  `${event.kind}-${event.id}`
const layout = computed(() =>
  getCalendarEventLayout<CalendarBookingEvent | CalendarIcalBlockEvent>(
    [...(props.bookings ?? []), ...props.blocks],
    props.from,
    props.to,
    props.timezone,
    props.dayWidth,
    CALENDAR_LANE_ROW_HEIGHT,
  ),
)
</script>
<style scoped lang="scss">
.amst-calendar-lane {
  display: flex;
  border-bottom: 1px solid var(--theme-divider);
  box-sizing: border-box;
  // Rail
  &__resource {
    position: sticky;
    left: 0;
    width: var(--calendar-resource-width);
    flex-shrink: 0;
    padding: 0 16px;
    box-sizing: border-box;
    background: var(--theme-ground-level-1-foreground);
    z-index: 5;
    justify-content: space-between;
    border-right: 1px solid var(--theme-divider);
  }
  &__info {
    display: none;
  }
  // Timeline
  &__timeline {
    position: relative;
    display: flex;
    flex: 1;
    overflow: hidden;
  }
  &__day {
    width: var(--calendar-day-width);
    flex-shrink: 0;
    border-right: 1px solid var(--theme-divider);
    box-sizing: border-box;
  }
  &__day.is-weekend {
    background: var(--map-base-danube-fill--4);
  }
  &__day.is-today {
    background: var(--map-brand-primary-fill--3);
  }
  &__overflow {
    position: absolute;
    bottom: 4px;
    padding: 0 4px;
    color: var(--theme-main-text--1);
  }
  // Mobile
  @include mobile-only {
    &__resource {
      justify-content: center;
      padding: 0;
    }
    &__labels {
      display: none;
    }
    &__info {
      display: inline-flex;
    }
  }
}
</style>
