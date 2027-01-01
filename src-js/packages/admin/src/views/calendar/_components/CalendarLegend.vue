<template>
  <section class="amst-calendar-legend" :aria-label="t('calendar.legend.title')">
    <h2 v-if="props.showTitle" class="amst-calendar-legend__title">
      {{ t('calendar.legend.title') }}
    </h2>

    <!-- Reservation Status -->
    <div class="amst-calendar-legend__section">
      <h3 class="amst-calendar-legend__section-title">
        {{ t('calendar.legend.reservationStatus') }}
      </h3>
      <div class="amst-calendar-legend__items">
        <div
          v-for="item in reservationStatusItems"
          :key="item.status"
          class="amst-calendar-legend__item"
        >
          <span
            class="amst-calendar-legend__swatch"
            :class="`is-${item.status}`"
            aria-hidden="true"
          />
          <span :class="{ 'is-cancelled-label': item.status === 'cancelled' }">
            {{ item.label }}
          </span>
        </div>
      </div>
    </div>
    <!-- /Reservation Status -->

    <div class="amst-calendar-legend__divider" />

    <!-- Room Availability -->
    <div class="amst-calendar-legend__section">
      <h3 class="amst-calendar-legend__section-title">
        {{ t('calendar.legend.roomAvailability') }}
      </h3>
      <div class="amst-calendar-legend__items">
        <div
          v-for="item in roomAvailabilityItems"
          :key="item.status"
          class="amst-calendar-legend__item"
        >
          <span
            class="amst-calendar-legend__swatch"
            :class="`is-${item.status}`"
            aria-hidden="true"
          />
          <span>{{ item.label }}</span>
        </div>
      </div>
    </div>
    <!-- /Room Availability -->

    <div class="amst-calendar-legend__divider" />

    <!-- Booking Source -->
    <div v-if="hasSourceMarks" class="amst-calendar-legend__section">
      <h3 class="amst-calendar-legend__section-title">
        {{ t('calendar.legend.bookingSources') }}
      </h3>
      <div class="amst-calendar-legend__items">
        <div class="amst-calendar-legend__item">
          <CalendarSourceMark source="ical" />
          <span>{{ t('calendar.legend.ical') }}</span>
        </div>
        <div class="amst-calendar-legend__item">
          <span class="amst-calendar-legend__no-mark" aria-hidden="true" />
          <span>{{ t('calendar.legend.direct') }}</span>
        </div>
      </div>
    </div>
    <!-- /Booking Source -->

    <div v-if="hasSourceMarks" class="amst-calendar-legend__divider" />

    <!-- Calendar Indicators -->
    <div class="amst-calendar-legend__section">
      <h3 class="amst-calendar-legend__section-title">
        {{ t('calendar.legend.calendarIndicators') }}
      </h3>
      <div class="amst-calendar-legend__items">
        <div class="amst-calendar-legend__item">
          <span class="amst-calendar-legend__state is-today" aria-hidden="true" />
          <span>{{ t('calendar.legend.today') }}</span>
        </div>
        <div class="amst-calendar-legend__item">
          <span class="amst-calendar-legend__state is-weekend" aria-hidden="true" />
          <span>{{ t('calendar.legend.weekend') }}</span>
        </div>
        <div class="amst-calendar-legend__item">
          <span class="amst-calendar-legend__state is-conflict" aria-hidden="true" />
          <span>{{ t('calendar.legend.overbooking') }}</span>
        </div>
      </div>
    </div>
    <!-- /Calendar Indicators -->
  </section>
</template>

<script setup lang="ts">
import type { CalendarStatus } from '@ameliastay/shared'
import { useCalendarStore } from '@admin/stores/pages/calendar/calendarStore'

const { t } = useI18n()

const props = withDefaults(defineProps<{ showTitle?: boolean }>(), { showTitle: true })

const { timeline } = storeToRefs(useCalendarStore())
// The source section explains the mark on a booking, so it stands beside a mark only.
const hasSourceMarks = computed(() =>
  (timeline.value?.events ?? []).some(
    (event) => event.kind === 'booking' && event.source === 'ical',
  ),
)

const reservationStatusItems: Array<{ status: CalendarStatus; label: string }> = [
  { status: 'confirmed_paid', label: t('calendar.statuses.confirmedPaid') },
  { status: 'confirmed_balance_due', label: t('calendar.statuses.confirmedBalanceDue') },
  { status: 'tentative', label: t('calendar.statuses.tentative') },
  { status: 'checked_in', label: t('calendar.statuses.checkedIn') },
  { status: 'checked_out', label: t('calendar.statuses.checkedOut') },
  { status: 'cancelled', label: t('calendar.statuses.cancelled') },
  { status: 'no_show', label: t('calendar.statuses.noShow') },
]

const roomAvailabilityItems: Array<{ status: CalendarStatus; label: string }> = [
  { status: 'out_of_order', label: t('calendar.legend.outOfOrder') },
  { status: 'out_of_service', label: t('calendar.legend.outOfService') },
]
</script>

<style scoped lang="scss">
@use '../calendarStatusBackgrounds' as status-backgrounds;

.amst-calendar-legend {
  width: 310px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  color: var(--map-base-yankees-text-0);

  &__title,
  &__section-title {
    margin: 0;
  }

  &__title {
    font-size: 16px;
    font-weight: 500;
    line-height: 22px;
  }

  &__section {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  &__section-title {
    color: var(--theme-main-text--1);
    font-size: 12px;
    font-weight: 500;
    line-height: 16px;
    text-transform: uppercase;
  }

  &__items {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  &__item {
    min-height: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    line-height: 20px;
  }

  &__swatch {
    width: 40px;
    height: 16px;
    border-radius: 4px;
    box-sizing: border-box;
    flex: 0 0 40px;
    position: relative;
    overflow: hidden;
    background: var(--map-brand-primary-fill-0);

    &.is-confirmed_balance_due {
      background-color: var(--map-accent-purple-fill--4);
      background-image: repeating-linear-gradient(
        135deg,
        var(--theme-main-brand-o10) 0 4px,
        transparent 4px 9px
      );
      border: 1px solid var(--map-brand-primary-stroke--2);
    }

    &.is-tentative {
      background: var(--map-accent-yellow-fill--4);
      border: 1.5px dashed var(--map-accent-yellow-stroke-0);
    }

    &.is-checked_in {
      background: var(--theme-accent-success-0);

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
      background: var(--map-base-danube-fill--4);
      border: 1px solid var(--theme-divider);
    }

    &.is-cancelled {
      background: var(--map-status-error-fill--4);
    }

    &.is-no_show {
      @include status-backgrounds.no-show;
    }

    &.is-out_of_order {
      @include status-backgrounds.out-of-order;
    }

    &.is-out_of_service {
      @include status-backgrounds.out-of-service;
    }
  }

  &__divider {
    height: 1px;
    background: var(--theme-divider);
  }

  &__no-mark {
    width: 20px;
    height: 20px;
    border-radius: 5px;
    flex: 0 0 20px;
    background: var(--map-base-danube-fill--4);
  }

  &__state {
    width: 40px;
    height: 14px;
    border-radius: 3px;
    box-sizing: border-box;
    flex: 0 0 40px;

    &.is-today {
      background: var(--map-brand-primary-fill--3);
    }

    &.is-weekend {
      background: var(--map-base-danube-fill--4);
    }

    &.is-conflict {
      border: 2px solid var(--map-status-error-stroke-0);
    }
  }
}

.is-cancelled-label {
  text-decoration: line-through;
}
</style>
