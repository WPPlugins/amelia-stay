<template>
  <!-- Placement Slot -->
  <button
    v-if="slotStyle"
    class="amst-calendar-unassigned-ghost am-flex am-align-items-center am-justify-content-center am-gap-6"
    :class="{
      'is-hovered': props.hovered,
      'continues-before': slotGeometry?.continuesBefore,
      'continues-after': slotGeometry?.continuesAfter,
      'is-warning': props.option.eligibility === 'warning',
    }"
    type="button"
    :style="slotStyle"
    :aria-label="accessibleLabel"
    @click.stop="emit('select')"
    @focus="emit('hover', true)"
    @blur="emit('hover', false)"
    @mouseenter="emit('hover', true)"
    @mouseleave="emit('hover', false)"
  >
    <AmIcon v-if="props.option.eligibility === 'warning'" name="warning" type="line" size="xs" />
    <span class="medium-12">
      {{ t('calendar.unassigned.placement.ghostLabel', { guest: props.booking.guest.name }) }}
    </span>
  </button>
  <!-- /Placement Slot -->
</template>

<script setup lang="ts">
import type { BookingAssignmentOption, UnassignedBooking } from '@ameliastay/shared'
import { getCalendarEventGeometry } from '../../calendarTimeline'

const props = defineProps<{
  booking: UnassignedBooking
  dayWidth: number
  from: string
  hovered: boolean
  option: BookingAssignmentOption
  timezone: string
  to: string
}>()

const emit = defineEmits<{
  hover: [hovered: boolean]
  select: []
}>()

const { t } = useI18n()
const slotGeometry = computed(() =>
  props.option.eligibility === 'blocked'
    ? null
    : getCalendarEventGeometry(
        {
          kind: 'booking',
          start_date: props.booking.check_in,
          end_date: props.booking.check_out,
        },
        props.from,
        props.to,
        props.timezone,
        props.dayWidth,
      ),
)
const slotStyle = computed(() =>
  slotGeometry.value
    ? {
        left: `${slotGeometry.value.left}px`,
        width: `${slotGeometry.value.width}px`,
      }
    : null,
)
const accessibleLabel = computed(() =>
  t(
    props.option.eligibility === 'warning'
      ? 'calendar.unassigned.placement.ghostWarning'
      : 'calendar.unassigned.placement.ghostAvailable',
    {
      guest: props.booking.guest.name,
      room: props.option.accommodation_number,
    },
  ),
)
</script>

<style scoped lang="scss">
// Placement Slot
.amst-calendar-unassigned-ghost {
  height: 32px;
  padding: 0 8px;
  border: 1px dashed var(--map-brand-primary-stroke-0);
  border-radius: 6px;
  box-sizing: border-box;
  position: absolute;
  z-index: 5;
  top: 11px;
  overflow: hidden;
  color: var(--map-brand-primary-symbol-0);
  background: var(--theme-accent-purple--4);
  cursor: pointer;

  span {
    min-width: 0;
    color: inherit;
    text-align: center;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  // Continuation Edges
  &.continues-before {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
  }

  &.continues-after {
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
  }

  // Interaction
  &:hover,
  &:focus-visible,
  &.is-hovered {
    border-style: solid;
  }

  // Keyboard Focus
  &:focus-visible {
    outline: 2px solid var(--map-brand-primary-stroke-0);
    outline-offset: 2px;
  }

  &.is-warning {
    border-color: var(--map-status-warning-stroke--2);
    color: var(--map-status-warning-symbol-2);
    background: var(--map-status-warning-fill--3);
  }
}
</style>
