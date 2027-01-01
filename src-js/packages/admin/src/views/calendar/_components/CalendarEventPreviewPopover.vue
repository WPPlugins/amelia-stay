<template>
  <div
    ref="anchor"
    class="amst-calendar-event-preview-anchor"
    :class="{
      'continues-after': props.continuesAfter,
      'continues-before': props.continuesBefore,
      'is-conflicted': props.conflicted,
      'is-conflict-emphasized': props.conflictEmphasized,
      'is-search-active': props.searchActive,
      'is-search-dimmed': props.dimmed,
      'is-change-pending': props.changePending,
      'is-draggable':
        props.event.kind !== 'ical_block' && props.draggable && !props.interactionLocked,
      'is-interaction-locked': props.interactionLocked,
    }"
    :data-calendar-event-hit-key="`${props.event.kind}-${props.event.id}`"
    :data-calendar-search-match-key="props.searchMatchKey"
    :style="anchorStyle"
    :data-calendar-event-id="props.event.id"
    :data-calendar-event-kind="props.event.kind"
    :data-calendar-gesture="props.event.kind === 'ical_block' ? undefined : 'move'"
    @pointerdown.capture="handlePointerDown"
    @pointerleave="handlePointerLeave"
  >
    <AmPopover
      ref="popover"
      :trigger="popoverTrigger"
      placement="top"
      :width="props.event.kind === 'ical_block' ? 280 : 310"
      :show-after="400"
      :hide-after="150"
      :show-arrow="false"
      :is-with-scrollbar="false"
      popper-background="level-1-foreground"
      :popper-class="
        props.event.kind === 'ical_block'
          ? 'amst-calendar-event-preview-popover is-external-block'
          : 'amst-calendar-event-preview-popover'
      "
    >
      <template #reference>
        <div class="amst-calendar-event-preview-anchor__reference" tabindex="0">
          <span
            v-if="props.event.kind !== 'ical_block' && props.resizeStart"
            class="amst-calendar-event-preview-anchor__resize is-start"
            data-calendar-gesture="resize_start"
            aria-hidden="true"
          />
          <slot />
          <span
            v-if="props.event.kind !== 'ical_block' && props.resizeEnd"
            class="amst-calendar-event-preview-anchor__resize is-end"
            data-calendar-gesture="resize_end"
            aria-hidden="true"
          />
        </div>
      </template>

      <CalendarExternalBlockPreview
        v-if="props.event.kind === 'ical_block'"
        :event="props.event"
        :room-name="props.roomName"
        :type-name="props.typeName ?? ''"
        :timezone="props.timezone"
        :conflict-summary="props.conflictSummary"
        @open="openExternalBlock"
      />
      <CalendarEventPreview
        v-else
        :event="props.event"
        :room-name="props.roomName"
        :timezone="props.timezone"
      />
    </AmPopover>
  </div>
</template>

<script setup lang="ts">
import type { CalendarTimelineBarEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarIcalBlockEvent } from '@ameliastay/shared'
import { useEventListener } from '@vueuse/core'
import { CALENDAR_DRAG_SELECTION_START_EVENT } from '../calendarSelection'
import {
  CALENDAR_EVENT_DRAG_END_EVENT,
  CALENDAR_EVENT_DRAG_START_EVENT,
} from '../calendarEventInteraction'

const props = defineProps<{
  continuesAfter?: boolean
  continuesBefore?: boolean
  conflicted?: boolean
  conflictEmphasized?: boolean
  dimmed?: boolean
  event: CalendarTimelineBarEvent
  left: number
  roomName: string
  typeName?: string
  conflictSummary?: string
  searchActive?: boolean
  searchMatchKey?: string
  timezone: string
  top: number
  width: number
  resizeEnd?: boolean
  resizeStart?: boolean
  changePending?: boolean
  draggable?: boolean
  interactionLocked?: boolean
}>()
const emit = defineEmits<{ openExternalBlock: [event: CalendarIcalBlockEvent] }>()

const popover = useTemplateRef<{ hide: () => void }>('popover')
const anchor = useTemplateRef<HTMLDivElement>('anchor')
const dragActive = shallowRef(false)
const waitForPointerLeave = shallowRef(false)
const popoverTrigger = computed(() =>
  props.interactionLocked || dragActive.value || waitForPointerLeave.value
    ? []
    : ['hover', 'focus'],
)

useEventListener(window, CALENDAR_DRAG_SELECTION_START_EVENT, () => {
  popover.value?.hide()
})
useEventListener(window, CALENDAR_EVENT_DRAG_START_EVENT, () => {
  dragActive.value = true
  popover.value?.hide()
})
useEventListener(window, CALENDAR_EVENT_DRAG_END_EVENT, () => {
  dragActive.value = false
  waitForPointerLeave.value = anchor.value?.matches(':hover') ?? false
})

watch(
  () => props.interactionLocked,
  (locked) => {
    if (locked) popover.value?.hide()
  },
)

const handlePointerLeave = () => {
  waitForPointerLeave.value = false
}

const openExternalBlock = (event: CalendarIcalBlockEvent) => {
  if (props.interactionLocked) return
  popover.value?.hide()
  emit('openExternalBlock', event)
}

const handlePointerDown = (event: PointerEvent) => {
  if (
    (event.target as Element).closest('a, button') ||
    event.button !== 0 ||
    props.interactionLocked
  ) {
    return
  }

  waitForPointerLeave.value = true
  popover.value?.hide()
}

const anchorStyle = computed(() => ({
  left: `${props.left}px`,
  top: `${props.top}px`,
  width: `${props.width}px`,
}))
</script>

<style scoped lang="scss">
.amst-calendar-event-preview-anchor {
  height: 32px;
  border-radius: 6px;
  position: absolute;
  z-index: 3;
  transition: opacity 160ms ease;

  &.is-search-dimmed {
    opacity: 0.24;
  }

  &.is-calendar-drag-source {
    opacity: 0.16;
    outline: 0;
  }

  &.is-change-pending {
    opacity: 0.16;
    pointer-events: none;
  }

  &.is-draggable {
    cursor: grab;
  }

  &.is-interaction-locked {
    cursor: default;
  }

  &.is-conflicted {
    z-index: 4;
    outline: 1.5px solid var(--theme-accent-error-0);
    outline-offset: 0;
  }

  &.is-conflicted.is-calendar-drag-source {
    z-index: 3;
    outline: 0;
  }

  &.is-conflict-emphasized {
    animation: amst-calendar-conflict-event-emphasis 700ms ease-in-out 2;
  }

  &.is-search-active {
    border-radius: 6px;

    &::after {
      position: absolute;
      z-index: 10;
      inset: 0;
      border-radius: inherit;
      box-shadow:
        inset 0 0 0 2px var(--map-brand-primary-stroke-0),
        inset 0 0 0 4px var(--theme-ground-level-1-foreground);
      content: '';
      pointer-events: none;
    }
  }

  &.continues-before {
    border-radius: 0 6px 6px 0;

    :deep(.amst-calendar-bar),
    :deep(.amst-calendar-service-bar),
    :deep(.amst-calendar-external-bar) {
      border-top-left-radius: 0;
      border-bottom-left-radius: 0;
    }
  }

  &.continues-after {
    border-radius: 6px 0 0 6px;

    :deep(.amst-calendar-bar),
    :deep(.amst-calendar-service-bar),
    :deep(.amst-calendar-external-bar) {
      border-top-right-radius: 0;
      border-bottom-right-radius: 0;
    }
  }

  &.continues-before.continues-after {
    border-radius: 0;
  }

  &__reference,
  :deep(.am-popover),
  :deep(.am-popover > div) {
    width: 100%;
    height: 100%;
  }

  &__resize {
    width: 8px;
    position: absolute;
    z-index: 12;
    top: 0;
    bottom: 0;
    cursor: ew-resize;

    &.is-start {
      left: 0;
    }

    &.is-end {
      right: 0;
    }
  }
}

@keyframes amst-calendar-conflict-event-emphasis {
  50% {
    filter: drop-shadow(0 0 5px var(--theme-accent-error-2));
  }
}
</style>

<style lang="scss">
.is-calendar-event-dragging,
.is-calendar-event-dragging * {
  cursor: grabbing !important;
}

// Drag Interaction
.is-calendar-event-dragging .amst-calendar-event-preview-popover.el-popper {
  display: none !important;
  pointer-events: none !important;
}

.amst-calendar-event-preview-popover.el-popper {
  padding: 16px;

  &.is-external-block {
    padding: 0;
  }
}
</style>
