<template>
  <div class="amst-calendar-group-row" :data-calendar-group-id="props.accommodationType.id">
    <!-- Room Type -->
    <div
      class="amst-calendar-group-row__resource text-secondary"
      :class="{
        'has-conflict': props.conflicts.length > 0,
        'is-conflict-emphasized': props.conflictEmphasized,
      }"
    >
      <AmButtonAction
        priority="secondary"
        type="ghost"
        size="xxs"
        icon-start="arrow-down"
        icon-start-category="arrows"
        :class="{ 'is-collapsed': props.collapsed }"
        :aria-label="t('calendar.actions.toggleGroup')"
        @click="emit('toggle')"
      />
      <span class="amst-calendar-group-row__name">{{ props.accommodationType.name }}</span>
      <!-- Availability Conflict -->
      <AmTooltip
        v-if="props.conflicts.length > 0"
        class="amst-calendar-group-row__conflict-marker"
        :content="conflictDescription"
        :trigger="['hover', 'focus']"
        placement="top"
      >
        <span class="am-flex am-align-items-center" tabindex="0" :aria-label="conflictDescription">
          <AmIcon name="warning" type="line" color="var(--theme-accent-error-2)" />
        </span>
      </AmTooltip>
      <!-- /Availability Conflict -->
    </div>
    <!-- /Room Type -->

    <!-- Daily Availability -->
    <div
      v-for="day in props.days"
      :key="day.date"
      class="amst-calendar-group-row__day medium-10"
      :class="{
        'is-today': props.highlightToday && day.isToday,
        'is-weekend': props.highlightWeekends && day.isWeekend,
        'has-conflict': !!shortages[day.date],
      }"
      :title="shortageDescriptions[day.date]"
    >
      <!-- Shortage -->
      <span v-if="shortages[day.date]" class="amst-calendar-group-row__shortage">
        {{ t('calendar.timeline.roomsShort', { count: shortages[day.date] }) }}
      </span>
      <!-- /Shortage -->
      <!-- Statistics -->
      <template v-if="statistics[day.date]">
        <span
          v-if="props.showRoomTypeAvailability && !shortages[day.date]"
          class="am-flex am-align-items-center am-gap-2"
        >
          {{ t('calendar.timeline.roomsLeft', { count: statistics[day.date].rooms_left }) }}
          <!-- Physical Overbooking -->
          <AmTooltip
            v-if="overbookingDescriptions[day.date]"
            :content="overbookingDescriptions[day.date]"
            placement="top"
          >
            <span
              class="amst-calendar-group-row__overbooking am-flex am-align-items-center"
              tabindex="0"
              :aria-label="overbookingDescriptions[day.date]"
            >
              <AmIcon name="warning" type="line" size="xs" color="var(--theme-accent-warning-2)" />
            </span>
          </AmTooltip>
          <!-- /Physical Overbooking -->
        </span>
        <span v-if="props.showBaseRoomRate" :title="rateTitle(statistics[day.date])">
          {{ formatRate(statistics[day.date]) }}
        </span>
      </template>
      <!-- /Statistics -->
    </div>
    <!-- /Daily Availability -->
  </div>
</template>

<script setup lang="ts">
import type {
  CalendarAccommodationType,
  CalendarBaseRatePlan,
  CalendarDailyStatistic,
} from '@ameliastay/shared'
import { addCalendarDays, type CalendarDay } from '../calendarDate'
import { formatCalendarBaseRate, getCalendarBaseRateMessage } from '../calendarBaseRate'
import type { CalendarAvailabilityConflictNavigationTarget } from '../calendarTimeline'
import { formatCalendarChangeDate } from '../calendarEventInteraction'

const { t } = useI18n()
const { formatPrice } = utilPrice()

const props = defineProps<{
  accommodationType: CalendarAccommodationType
  baseRatePlan: CalendarBaseRatePlan
  collapsed: boolean
  conflicts: CalendarAvailabilityConflictNavigationTarget[]
  conflictEmphasized: boolean
  days: CalendarDay[]
  locale: string
  timezone: string
  highlightToday: boolean
  highlightWeekends: boolean
  showBaseRoomRate: boolean
  showRoomTypeAvailability: boolean
}>()

const emit = defineEmits<{
  toggle: []
}>()

const statistics = computed<Record<string, CalendarDailyStatistic>>(() =>
  Object.fromEntries(props.accommodationType.daily_statistics.map((item) => [item.date, item])),
)
const overbookingDescriptions = computed<Record<string, string>>(() =>
  Object.fromEntries(
    props.accommodationType.daily_statistics
      .filter((item) => (item.physical_overbooked_rooms ?? 0) > 0)
      .map((item) => [
        item.date,
        t('calendar.timeline.physicalOverbooking', {
          count: item.physical_overbooked_rooms,
          capacity: item.sellable_rooms,
        }),
      ]),
  ),
)
const shortages = computed<Record<string, number>>(() =>
  Object.fromEntries(
    props.conflicts.flatMap((conflict) =>
      conflict.nights.map((night) => [night.date, night.excess_units]),
    ),
  ),
)
const shortageDescriptions = computed<Record<string, string>>(() =>
  Object.fromEntries(
    Object.entries(shortages.value).map(([date, count]) => [
      date,
      t('calendar.timeline.roomTypeShortage', {
        type: props.accommodationType.name,
        date: formatCalendarChangeDate(date, props.locale, props.timezone),
        count,
      }),
    ]),
  ),
)
const conflictDescription = computed(() => {
  const ranges: { start: string; end: string; count: number }[] = []
  props.conflicts.forEach((conflict) => {
    conflict.nights.forEach((night) => {
      const previous = ranges.at(-1)
      if (
        previous?.count === night.excess_units &&
        addCalendarDays(previous.end, 1, props.timezone) === night.date
      ) {
        previous.end = night.date
      } else {
        ranges.push({ start: night.date, end: night.date, count: night.excess_units })
      }
    })
  })
  // These are hotel calendar dates, so format them without shifting their day.
  const formatter = new Intl.DateTimeFormat(props.locale, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    timeZone: 'UTC',
  })
  const descriptions = ranges.map(({ start, end, count }) =>
    t('calendar.timeline.shortageRange', {
      count,
      range: formatter.formatRange(new Date(`${start}T00:00:00Z`), new Date(`${end}T00:00:00Z`)),
    }),
  )

  return t('calendar.timeline.roomTypeShortageSummary', {
    type: props.accommodationType.name,
    shortages: descriptions.join('; '),
    holds: t('calendar.timeline.shortageIncludesHolds'),
  })
})

const formatRate = (statistic: CalendarDailyStatistic | undefined): string => {
  return formatCalendarBaseRate(statistic, formatPrice, t('common.emptyValue'))
}

const rateTitle = (statistic: CalendarDailyStatistic | undefined): string => {
  const message = getCalendarBaseRateMessage(props.baseRatePlan, statistic)

  return message.params ? t(message.key, message.params) : t(message.key)
}
</script>

<style scoped lang="scss">
.amst-calendar-group-row {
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

  &__resource {
    padding: 0 16px 0 10px;
    position: sticky;
    left: 0;
    z-index: 6;
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--map-base-danube-fill--4);

    // Availability Conflict
    &.has-conflict {
      background: var(--map-status-error-fill--4);

      &::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 3px;
        background: var(--theme-accent-error-2);
      }
    }

    &.is-conflict-emphasized {
      animation: amst-calendar-group-conflict-emphasis 700ms ease-in-out 2;
    }

    // Mobile
    @include mobile-only {
      flex: 0 0 var(--calendar-viewport-width);
      width: var(--calendar-viewport-width);
      min-width: 0;
      box-sizing: border-box;
    }
  }

  &__conflict-marker {
    margin-left: auto;
    flex-shrink: 0;
    color: var(--theme-accent-error-2);
    cursor: pointer;
  }

  &__name {
    overflow: hidden;
    font-size: 14px;
    font-weight: 500;
    line-height: 20px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  // Physical Overbooking
  &__overbooking {
    cursor: help;
  }

  &__shortage {
    font-weight: 500;
  }

  :deep(.is-collapsed .am-button-action__icon-start) {
    transform: rotate(-90deg);
  }

  &__day {
    color: var(--theme-main-text--1);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    // Mobile
    @include mobile-only {
      display: none;
    }

    &.is-weekend {
      background: var(--map-base-danube-fill--3);
    }

    &.is-today {
      background: var(--map-brand-primary-fill--3);
    }

    // Availability Conflict
    &.has-conflict {
      color: var(--theme-accent-error-2);
      background: var(--map-status-error-fill--4);
    }
  }

  &__resource + &__day {
    border-left: 1px solid var(--theme-divider);
  }
}

@keyframes amst-calendar-group-conflict-emphasis {
  50% {
    box-shadow: inset 0 0 0 2px var(--theme-accent-error-2);
  }
}
</style>
