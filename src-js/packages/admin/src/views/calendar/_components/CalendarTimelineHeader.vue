<template>
  <div class="amst-calendar-timeline-header">
    <div class="amst-calendar-timeline-header__resource text-secondary">
      {{ t('calendar.timeline.rooms') }}
    </div>
    <div
      v-for="day in props.days"
      :key="day.date"
      class="amst-calendar-timeline-header__day"
      :class="{
        'is-today': props.highlightToday && day.isToday,
        'is-weekend': props.highlightWeekends && day.isWeekend,
      }"
    >
      <span
        class="amst-calendar-timeline-header__weekday medium-10"
        :class="{ 'text-secondary': !props.highlightToday || !day.isToday }"
      >
        {{ day.weekday }}
      </span>
      <strong class="amst-calendar-timeline-header__number medium-14">{{ day.dayNumber }}</strong>
      <span
        v-if="props.showOccupancyPercentage"
        class="amst-calendar-timeline-header__occupancy medium-10 text-secondary"
      >
        {{ formatOccupancy(props.occupancyByDate[day.date]) }}
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { CalendarDay } from '../calendarDate'

const { t } = useI18n()

const props = defineProps<{
  days: CalendarDay[]
  highlightToday: boolean
  highlightWeekends: boolean
  occupancyByDate: Record<string, number | null>
  showOccupancyPercentage: boolean
}>()

const formatOccupancy = (value: number | null | undefined): string =>
  value === null || value === undefined ? t('common.emptyValue') : `${Math.round(value)}%`
</script>

<style scoped lang="scss">
.amst-calendar-timeline-header {
  height: 56px;
  box-sizing: border-box;
  display: grid;
  grid-template-columns: var(--calendar-resource-width) repeat(
      var(--calendar-days),
      var(--calendar-day-width)
    );
  position: sticky;
  top: 0;
  z-index: 8;
  border-bottom: 1px solid var(--theme-divider);
  background: var(--theme-ground-level-1-foreground);

  &__resource {
    padding: 0 16px;
    position: sticky;
    left: 0;
    z-index: 9;
    display: flex;
    align-items: center;
    background: var(--theme-ground-level-1-foreground);
    font-size: 12px;
    font-weight: 500;
    line-height: 16px;
    text-transform: uppercase;

    // Mobile
    @include mobile-only {
      padding: 0;
      border-inline-end: 1px solid var(--theme-divider);
      box-sizing: border-box;
      color: transparent;
      font-size: 0;
    }
  }

  &__day {
    // The Sticky Corner Owns The First Divider
    @include mobile-only {
      &:nth-child(2) {
        border-left: 0;
      }
    }

    border-left: 1px solid var(--theme-divider);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--map-base-yankees-text-0);

    &.is-weekend {
      background: var(--map-base-danube-fill--4);
    }

    &.is-today {
      background: var(--map-brand-primary-fill--3);
      color: var(--map-brand-primary-fill-0);

      .amst-calendar-timeline-header__weekday {
        color: var(--map-brand-primary-fill-0);
      }
    }
  }

  &__number {
    color: inherit;
  }
}
</style>
