<template>
  <!-- Status -->
  <AmBadge
    class="amst-calendar-status-badge"
    :class="`is-${props.status}`"
    :color="badgeColor"
    size="s"
  >
    <slot />
  </AmBadge>
  <!-- /Status -->
</template>

<script setup lang="ts">
import type { CalendarBookingDrawerStatus, CalendarStatus } from '@ameliastay/shared'
import {
  bookingStatusBadgeColors,
  type BookingStatusBadgeColor,
} from '../../bookingStatusPresentation'

const statusBadgeColors: Record<
  CalendarStatus | CalendarBookingDrawerStatus,
  BookingStatusBadgeColor
> = {
  ...bookingStatusBadgeColors,
  confirmed_paid: 'purple',
  confirmed_balance_due: 'purple',
  out_of_order: 'dusk',
  out_of_service: 'dusk',
}

const props = defineProps<{
  status: CalendarStatus | CalendarBookingDrawerStatus
}>()

const badgeColor = computed(() => statusBadgeColors[props.status])
</script>

<style scoped lang="scss">
@use '../calendarStatusBackgrounds' as status-backgrounds;

.amst-calendar-status-badge {
  // Room Statuses
  &.is-out_of_order {
    @include status-backgrounds.out-of-order;
    color: var(--theme-main-text--1);
  }

  &.is-out_of_service {
    @include status-backgrounds.out-of-service;
    color: var(--theme-main-text--1);
  }

  // No Show
  &.is-no_show {
    @include status-backgrounds.no-show;
    color: var(--theme-accent-error-2);
  }
}
</style>
