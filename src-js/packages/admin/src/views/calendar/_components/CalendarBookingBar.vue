<template>
  <div
    class="amst-calendar-bar"
    :class="[`is-${props.event.calendar_status}`, `is-label-${labelMode}`]"
    :aria-label="ariaLabel"
    role="button"
    tabindex="0"
    @click.stop="emit('open', props.event)"
    @keydown.enter.prevent.stop="emit('open', props.event)"
    @keydown.space.prevent.stop="emit('open', props.event)"
  >
    <!-- Full Label -->
    <template v-if="labelMode === 'full'">
      <CalendarSourceMark v-if="props.showSourceIcon !== false" :source="props.event.source" />
      <span class="amst-calendar-bar__label">{{ props.event.guest_name }}</span>
      <span v-if="props.showStayLength" class="amst-calendar-bar__nights">
        · {{ nightsLabel }}
      </span>
    </template>
    <!-- /Full Label -->

    <!-- Compact Label -->
    <span v-else-if="labelMode === 'compact'" class="amst-calendar-bar__compact-label">
      {{ props.showStayLength ? nightsLabel : props.event.guest_name }}
    </span>
    <!-- /Compact Label -->
  </div>
</template>

<script setup lang="ts">
import type { CalendarBookingEvent } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { getCalendarBookingBarLabelMode } from '../calendarTimeline'

const { t } = useI18n()

const props = defineProps<{
  availableWidth?: number
  event: CalendarBookingEvent
  showStayLength: boolean
  showSourceIcon?: boolean
}>()

const emit = defineEmits<{
  open: [event: CalendarBookingEvent]
}>()

const labelMode = computed(() => getCalendarBookingBarLabelMode(props.availableWidth))
const ariaLabel = computed(() =>
  props.showStayLength
    ? `${props.event.guest_name} · ${nightsLabel.value}`
    : props.event.guest_name,
)

const nightsLabel = computed(() => {
  const nights = Math.max(
    1,
    Math.round(
      DateTime.fromISO(props.event.end_date).diff(DateTime.fromISO(props.event.start_date), 'days')
        .days,
    ),
  )

  return t('calendar.timeline.nightsAbbreviation', { count: nights })
})
</script>

<style scoped lang="scss">
@use '../calendarStatusBackgrounds' as status-backgrounds;

.amst-calendar-bar {
  width: 100%;
  height: 32px;
  padding: 0 8px;
  border-radius: 6px;
  box-sizing: border-box;
  position: relative;
  display: flex;
  align-items: center;
  gap: 6px;
  overflow: hidden;
  color: var(--map-brand-primary-symbol-0);
  background: var(--map-brand-primary-fill-0);
  border: 0;
  font-size: 12px;
  font-weight: 500;
  line-height: 16px;
  white-space: nowrap;

  &__label {
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &__nights {
    flex: 0 0 auto;
  }

  &__compact-label {
    overflow: hidden;
    text-overflow: clip;
  }

  &.is-label-compact {
    padding: 0 4px;
    justify-content: center;
  }

  &.is-label-hidden {
    padding: 0;
  }

  &.is-confirmed_paid {
    color: var(--theme-ground-level-1-foreground);
  }

  &.is-confirmed_balance_due {
    color: var(--map-brand-primary-fill-0);
    background-color: var(--map-accent-purple-fill--4);
    background-image: repeating-linear-gradient(
      135deg,
      var(--theme-main-brand-o10) 0 4px,
      transparent 4px 9px
    );
    border: 1px solid var(--map-brand-primary-stroke--2);
  }

  &.is-tentative {
    color: var(--map-accent-yellow-symbol-1);
    background: var(--map-accent-yellow-fill--4);
    border: 1.5px dashed var(--map-accent-yellow-stroke-0);
  }

  &.is-checked_in {
    color: var(--theme-ground-level-1-foreground);
    background: var(--theme-accent-success-0);
    border: 0;

    &::before {
      width: 4px;
      content: '';
      position: absolute;
      top: 0;
      bottom: 0;
      left: 0;
      background: var(--theme-accent-success-2);
    }
  }

  &.is-checked_out {
    color: var(--theme-main-text--1);
    background: var(--map-base-danube-fill--4);
    border: 1px solid var(--theme-divider);
  }

  &.is-cancelled {
    color: var(--theme-accent-error-2);
    background: var(--map-status-error-fill--4);
    text-decoration: line-through;
  }

  &.is-no_show {
    color: var(--theme-accent-error-2);
    @include status-backgrounds.no-show;
  }
}
</style>
