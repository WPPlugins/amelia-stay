<template>
  <div
    ref="viewport"
    class="amst-calendar-timeline-skeleton"
    :style="timelineStyle"
    aria-hidden="true"
  >
    <AmSkeleton animated>
      <template #template>
        <div ref="headerViewport" class="amst-calendar-timeline-skeleton__viewport">
          <div class="amst-calendar-timeline-skeleton__canvas" :style="canvasStyle">
            <!-- Header -->
            <div class="amst-calendar-timeline-skeleton__header">
              <div class="amst-calendar-timeline-skeleton__resource">
                <AmSkeletonItem class="amst-calendar-timeline-skeleton__rooms-label" />
              </div>

              <div
                v-for="day in props.days"
                :key="day.date"
                class="amst-calendar-timeline-skeleton__header-day"
                :class="{ 'is-today': day.isToday, 'is-weekend': day.isWeekend }"
              >
                <AmSkeletonItem class="amst-calendar-timeline-skeleton__weekday" />
                <AmSkeletonItem class="amst-calendar-timeline-skeleton__date" />
                <AmSkeletonItem class="amst-calendar-timeline-skeleton__occupancy" />
              </div>
            </div>
            <!-- /Header -->
          </div>
        </div>

        <AmScrollbar class="amst-calendar-timeline-skeleton__body" @scroll="handleScroll">
          <div class="amst-calendar-timeline-skeleton__canvas" :style="canvasStyle">
            <!-- Rows -->
            <template v-for="row in skeletonRows" :key="row.key">
              <div v-if="row.kind === 'group'" class="amst-calendar-timeline-skeleton__group">
                <div
                  class="amst-calendar-timeline-skeleton__resource amst-calendar-timeline-skeleton__group-resource"
                >
                  <AmSkeletonItem class="amst-calendar-timeline-skeleton__group-button" />
                  <AmSkeletonItem class="amst-calendar-timeline-skeleton__group-name" />
                </div>

                <div
                  v-for="day in props.days"
                  :key="day.date"
                  class="amst-calendar-timeline-skeleton__group-day"
                  :class="{ 'is-today': day.isToday, 'is-weekend': day.isWeekend }"
                >
                  <AmSkeletonItem class="amst-calendar-timeline-skeleton__stat" />
                  <AmSkeletonItem class="amst-calendar-timeline-skeleton__rate" />
                </div>
              </div>

              <div
                v-else
                class="amst-calendar-timeline-skeleton__room"
                :style="{ height: `${row.height ?? CALENDAR_SKELETON_ROOM_HEIGHT}px` }"
              >
                <div class="amst-calendar-timeline-skeleton__resource">
                  <AmSkeletonItem class="amst-calendar-timeline-skeleton__room-name" />
                </div>

                <div class="amst-calendar-timeline-skeleton__room-timeline">
                  <div
                    v-for="day in props.days"
                    :key="day.date"
                    class="amst-calendar-timeline-skeleton__room-day"
                    :class="{ 'is-today': day.isToday, 'is-weekend': day.isWeekend }"
                  />
                  <AmSkeletonItem
                    v-if="row.bar"
                    class="amst-calendar-timeline-skeleton__booking"
                    :style="{
                      '--calendar-skeleton-bar-start': row.bar.start,
                      '--calendar-skeleton-bar-days': row.bar.days,
                    }"
                  />
                </div>
              </div>
            </template>
            <!-- /Rows -->
          </div>
        </AmScrollbar>
      </template>
    </AmSkeleton>
  </div>
</template>

<script setup lang="ts">
import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import { useElementSize } from '@vueuse/core'
import type { CalendarDay } from '../calendarDate'
import type { CalendarTimelineRow } from '../calendarTimeline'
import { getCalendarEventLayout, getCalendarTimelineHeight } from '../calendarTimeline'
import {
  CALENDAR_MOBILE_RESOURCE_WIDTH,
  CALENDAR_LANE_ROW_HEIGHT,
  CALENDAR_RESOURCE_WIDTH,
  getCalendarDayWidth,
} from '../calendarDate'

interface CalendarSkeletonBar {
  days: number
  start: number
}

interface CalendarSkeletonRow {
  bar?: CalendarSkeletonBar
  height?: number
  key: string
  kind: 'group' | 'room' | 'lane'
}

const CALENDAR_SKELETON_HEADER_HEIGHT = 56
const CALENDAR_SKELETON_GROUP_HEIGHT = 40
const CALENDAR_SKELETON_ROOM_HEIGHT = 54
const BASE_SKELETON_ROWS: CalendarSkeletonRow[] = [
  { key: 'group-1', kind: 'group' },
  { bar: { days: 3, start: 2 }, key: 'room-1', kind: 'room' },
  { bar: { days: 4, start: 7 }, key: 'room-2', kind: 'room' },
  { key: 'room-3', kind: 'room' },
  { key: 'group-2', kind: 'group' },
  { bar: { days: 3, start: 1 }, key: 'room-4', kind: 'room' },
  { key: 'room-5', kind: 'room' },
  { bar: { days: 4, start: 6 }, key: 'room-6', kind: 'room' },
]
const BASE_SKELETON_ROOMS = BASE_SKELETON_ROWS.filter((row) => row.kind === 'room')
const BASE_SKELETON_HEIGHT =
  CALENDAR_SKELETON_HEADER_HEIGHT +
  BASE_SKELETON_ROWS.reduce(
    (height, row) =>
      height +
      (row.kind === 'group' ? CALENDAR_SKELETON_GROUP_HEIGHT : CALENDAR_SKELETON_ROOM_HEIGHT),
    0,
  )

const props = defineProps<{
  days: CalendarDay[]
  rows: CalendarTimelineRow[]
  eventsByAccommodation: ReadonlyMap<number, CalendarRenderedEvent[]>
  from: string
  to: string
  timezone: string
}>()

const viewport = useTemplateRef<HTMLDivElement>('viewport')
const headerViewport = useTemplateRef<HTMLDivElement>('headerViewport')
const { height: viewportHeight, width: viewportWidth } = useElementSize(viewport)
const { isMobile } = utilResponsive()
const resourceWidth = computed(() =>
  isMobile.value ? CALENDAR_MOBILE_RESOURCE_WIDTH : CALENDAR_RESOURCE_WIDTH,
)
const dayWidth = computed(() =>
  getCalendarDayWidth(viewportWidth.value, props.days.length, isMobile.value),
)
const roomHeights = computed(
  () =>
    new Map(
      props.rows.flatMap((row) =>
        row.kind === 'room'
          ? [
              [
                row.key,
                getCalendarEventLayout(
                  props.eventsByAccommodation.get(row.accommodation.id) ?? [],
                  props.from,
                  props.to,
                  props.timezone,
                  dayWidth.value,
                ).rowHeight,
              ] as const,
            ]
          : [],
      ),
    ),
)
const skeletonRows = computed<CalendarSkeletonRow[]>(() => {
  if (props.rows.length > 0) {
    let roomIndex = 0
    return props.rows.map((row) => {
      const bar =
        row.kind === 'room'
          ? BASE_SKELETON_ROOMS[roomIndex++ % BASE_SKELETON_ROOMS.length]?.bar
          : undefined
      const barDays = Math.min(bar?.days ?? 0, props.days.length)

      return {
        key: row.key,
        kind: row.kind,
        height: row.kind === 'lane' ? CALENDAR_LANE_ROW_HEIGHT : roomHeights.value.get(row.key),
        bar:
          bar && barDays > 0
            ? { days: barDays, start: Math.min(bar.start, props.days.length - barDays) }
            : undefined,
      }
    })
  }

  const fillerRowCount = Math.ceil(
    Math.max(0, viewportHeight.value - BASE_SKELETON_HEIGHT) / CALENDAR_SKELETON_ROOM_HEIGHT,
  )
  const barDays = Math.min(3, props.days.length)
  const barStartCount = Math.max(1, props.days.length - barDays + 1)
  const fillerRows = Array.from<unknown, CalendarSkeletonRow>(
    { length: fillerRowCount },
    (_, index) => ({
      bar:
        index % 3 === 1 && barDays > 0
          ? { days: barDays, start: (index * 3 + 1) % barStartCount }
          : undefined,
      key: `filler-room-${index + 1}`,
      kind: 'room',
    }),
  )

  return [...BASE_SKELETON_ROWS, ...fillerRows]
})
const timelineStyle = computed(() => ({
  '--calendar-content-height':
    props.rows.length > 0
      ? `${getCalendarTimelineHeight(props.rows, roomHeights.value)}px`
      : '100vh',
}))
const canvasWidth = computed(() => resourceWidth.value + props.days.length * dayWidth.value)
const canvasStyle = computed(() => ({
  '--calendar-viewport-width': `${viewportWidth.value}px`,
  '--calendar-day-width': `${dayWidth.value}px`,
  '--calendar-days': props.days.length,
  '--calendar-resource-width': `${resourceWidth.value}px`,
  width: `${canvasWidth.value}px`,
}))

const handleScroll = ({ scrollLeft }: { scrollLeft: number }) => {
  if (headerViewport.value) {
    headerViewport.value.scrollLeft = scrollLeft
  }
}
</script>

<style scoped lang="scss">
.amst-calendar-timeline-skeleton {
  position: relative;
  height: min(var(--calendar-content-height), clamp(360px, calc(100vh - 290px), 680px));
  overflow: hidden;
  box-sizing: border-box;
  background: var(--theme-ground-level-1-foreground);

  // Border
  &::after {
    position: absolute;
    inset: 0;
    z-index: 10;
    content: '';
    border: 1px solid var(--theme-divider);
    box-sizing: border-box;
    pointer-events: none;
  }

  @container calendar-surface (max-width: 700px) {
    height: min(var(--calendar-content-height), clamp(360px, calc(100vh - 342px), 680px));
  }

  // Mobile
  @include mobile-only {
    height: auto;
    min-height: 360px;
    flex: 1;
  }

  :deep(.am-skeleton),
  :deep(.el-skeleton__template) {
    height: 100%;
  }

  &__viewport {
    width: 100%;
    height: 56px;
    overflow: hidden;
  }

  &__body {
    height: calc(100% - 56px);
  }

  &__canvas {
    min-width: 100%;
  }

  // Header
  &__header {
    height: 56px;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: var(--calendar-resource-width) repeat(
        var(--calendar-days),
        var(--calendar-day-width)
      );
    border-bottom: 1px solid var(--theme-divider);
    background: var(--theme-ground-level-1-foreground);
  }

  &__resource {
    padding: 0 16px;
    position: sticky;
    left: 0;
    z-index: 6;
    min-width: 0;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    background: var(--theme-ground-level-1-foreground);

    // Mobile
    @include mobile-only {
      padding: 0 9px;
    }
  }

  // Match The Fixed Room Rail And Header Corner
  &__header > &__resource,
  &__room > &__resource {
    @include mobile-only {
      border-inline-end: 1px solid var(--theme-divider);
    }
  }

  &__header-day,
  &__group-day,
  &__room-day {
    border-left: 1px solid var(--theme-divider);
    box-sizing: border-box;

    &.is-weekend {
      background: var(--map-base-danube-fill--4);
    }

    &.is-today {
      background: var(--map-brand-primary-fill--3);
    }
  }

  &__header-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
  }

  // The Fixed Rail Owns The First Divider
  &__header-day:nth-child(2),
  &__room-day:first-child {
    @include mobile-only {
      border-left: 0;
    }
  }

  &__rooms-label {
    width: 52px;
    height: 12px;

    // Mobile
    @include mobile-only {
      display: none;
    }
  }

  &__weekday {
    width: 22px;
    height: 7px;
  }

  &__date {
    width: 18px;
    height: 12px;
  }

  &__occupancy {
    width: 24px;
    height: 6px;

    // Mobile
    @include mobile-only {
      display: none;
    }
  }

  // Group
  &__group {
    height: 40px;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: var(--calendar-resource-width) repeat(
        var(--calendar-days),
        var(--calendar-day-width)
      );
    border-bottom: 1px solid var(--theme-divider);
    background: var(--map-base-danube-fill--4);

    // Mobile
    @include mobile-only {
      display: flex;
    }
  }

  &__group-resource {
    gap: 8px;
    background: var(--map-base-danube-fill--4);

    // Mobile
    @include mobile-only {
      flex: 0 0 var(--calendar-viewport-width);
      width: var(--calendar-viewport-width);
      box-sizing: border-box;
    }
  }

  &__group-button {
    width: 20px;
    height: 20px;
  }

  &__group-name {
    width: 108px;
    height: 12px;
  }

  &__group-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;

    // Mobile
    @include mobile-only {
      display: none;
    }

    &.is-weekend {
      background: var(--map-base-danube-fill--3);
    }
  }

  &__stat {
    width: 25px;
    height: 6px;
  }

  &__rate {
    width: 30px;
    height: 6px;
  }

  // Room
  &__room {
    height: 54px;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: var(--calendar-resource-width) 1fr;
    border-bottom: 1px solid var(--theme-divider);
    background: var(--theme-ground-level-1-foreground);

    &:last-child {
      border-bottom: 0;
    }
  }

  &__room-name {
    width: 68px;
    height: 12px;

    // Mobile
    @include mobile-only {
      width: 27px;
    }
  }

  &__room-timeline {
    position: relative;
    display: grid;
    grid-template-columns: repeat(var(--calendar-days), var(--calendar-day-width));
  }

  &__booking {
    width: calc(var(--calendar-skeleton-bar-days) * var(--calendar-day-width) - 8px);
    height: 32px;
    position: absolute;
    top: 11px;
    left: calc(var(--calendar-skeleton-bar-start) * var(--calendar-day-width) + 4px);
    z-index: 2;
  }
}
</style>
