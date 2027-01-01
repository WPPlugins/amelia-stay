<template>
  <div
    class="amst-calendar-service-bar"
    :class="`is-${props.event.calendar_status}`"
    :aria-label="label"
    role="button"
    tabindex="0"
    @click.stop="emit('open', props.event)"
    @keydown.enter.prevent.stop="emit('open', props.event)"
    @keydown.space.prevent.stop="emit('open', props.event)"
  >
    <span class="amst-calendar-service-bar__label">{{ label }}</span>
    <span v-if="durationLabel" class="amst-calendar-service-bar__duration">
      · {{ durationLabel }}
    </span>
  </div>
</template>

<script setup lang="ts">
import type { CalendarServicePeriodEvent } from '@ameliastay/shared'
import { DateTime } from 'luxon'

const { t } = useI18n()

const props = defineProps<{
  event: CalendarServicePeriodEvent
}>()

const emit = defineEmits<{
  open: [event: CalendarServicePeriodEvent]
}>()

const reasonTranslationKeys: Record<CalendarServicePeriodEvent['reason'], string> = {
  owner_block: 'calendar.serviceReasons.ownerBlock',
  maintenance: 'calendar.serviceReasons.maintenance',
  damage: 'calendar.serviceReasons.damage',
  renovation: 'calendar.serviceReasons.renovation',
  other: 'calendar.serviceReasons.other',
}

const label = computed(
  () =>
    props.event.notes?.trim() ||
    t(reasonTranslationKeys[props.event.reason] ?? 'calendar.serviceReasons.other'),
)

const durationLabel = computed(() => {
  if (!props.event.end_date) {
    return null
  }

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

.amst-calendar-service-bar {
  width: 100%;
  height: 32px;
  padding: 0 8px;
  border-radius: 6px;
  box-sizing: border-box;
  position: relative;
  display: flex;
  align-items: center;
  gap: 4px;
  overflow: hidden;
  color: var(--theme-main-text--1);
  border: 0;
  font-size: 12px;
  font-weight: 500;
  line-height: 16px;

  &__label {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__duration {
    flex: 0 0 auto;
  }

  &.is-out_of_order {
    @include status-backgrounds.out-of-order;
  }

  &.is-out_of_service {
    @include status-backgrounds.out-of-service;
  }
}
</style>
