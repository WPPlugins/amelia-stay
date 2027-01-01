<template>
  <article class="amst-calendar-event-preview">
    <!-- Header -->
    <header class="amst-calendar-event-preview__header">
      <h3 class="amst-calendar-event-preview__title">{{ title }}</h3>
      <CalendarStatusBadge :status="props.event.calendar_status">{{
        statusLabel
      }}</CalendarStatusBadge>
    </header>
    <!-- /Header -->

    <!-- Details -->
    <div class="amst-calendar-event-preview__details text-secondary">
      <span>{{ dateDetails }}</span>
      <span>{{ roomDetails }}</span>
    </div>
    <!-- /Details -->
  </article>
</template>

<script setup lang="ts">
import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarBookingSource, CalendarStatus } from '@ameliastay/shared'
import { DateTime } from 'luxon'

const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const props = defineProps<{
  event: CalendarRenderedEvent
  roomName: string
  timezone: string
}>()

const statusTranslationKeys: Record<CalendarStatus, string> = {
  confirmed_paid: 'calendar.statuses.confirmedPaid',
  confirmed_balance_due: 'calendar.statuses.confirmedBalanceDue',
  tentative: 'calendar.statuses.tentative',
  checked_in: 'calendar.statuses.checkedIn',
  checked_out: 'calendar.statuses.checkedOut',
  cancelled: 'calendar.statuses.cancelled',
  no_show: 'calendar.statuses.noShow',
  out_of_order: 'calendar.statuses.outOfOrder',
  out_of_service: 'calendar.statuses.outOfService',
}

const sourceTranslationKeys: Record<CalendarBookingSource, string> = {
  online: 'calendar.preview.sources.direct',
  manual: 'calendar.preview.sources.manual',
  phone: 'calendar.preview.sources.phone',
  ical: 'calendar.preview.sources.ical',
}

const reasonTranslationKeys = {
  owner_block: 'calendar.serviceReasons.ownerBlock',
  maintenance: 'calendar.serviceReasons.maintenance',
  damage: 'calendar.serviceReasons.damage',
  renovation: 'calendar.serviceReasons.renovation',
  other: 'calendar.serviceReasons.other',
} as const

const locale = computed(() => windowSettings.value.wordpress.locale.replaceAll('_', '-'))
const title = computed(() => {
  if (props.event.kind === 'booking') {
    return props.event.guest_name || props.event.booking_number
  }

  return (
    props.event.notes?.trim() ||
    t(reasonTranslationKeys[props.event.reason] ?? 'calendar.serviceReasons.other')
  )
})
const statusLabel = computed(() => t(statusTranslationKeys[props.event.calendar_status]))
const dateDetails = computed(() => {
  const start = formatDate(props.event.start_date)

  if (!props.event.end_date) {
    return t('calendar.preview.openDateRange', {
      start,
      end: t('calendar.preview.untilCleared'),
    })
  }

  const nights = Math.max(
    1,
    Math.round(
      DateTime.fromISO(props.event.end_date).diff(DateTime.fromISO(props.event.start_date), 'days')
        .days,
    ),
  )

  return t('calendar.preview.dateRange', {
    start,
    end: formatDate(props.event.end_date),
    nights: t('calendar.preview.nights', { count: nights }),
  })
})
const roomDetails = computed(() => {
  if (props.event.kind === 'booking') {
    if (props.event.accommodation_id === null) {
      return t('calendar.preview.unassignedAndSource', {
        source: t(sourceTranslationKeys[props.event.source]),
      })
    }

    return t('calendar.preview.roomAndSource', {
      room: props.roomName,
      source: t(sourceTranslationKeys[props.event.source]),
    })
  }

  const availability =
    props.event.calendar_status === 'out_of_order'
      ? t('calendar.preview.unavailable')
      : t('calendar.preview.sellableWithWarning')

  return t('calendar.preview.roomAndAvailability', {
    room: props.roomName,
    availability,
  })
})

const formatDate = (date: string): string => {
  return DateTime.fromISO(date, { zone: props.timezone }).setLocale(locale.value).toFormat('LLL d')
}
</script>

<style scoped lang="scss">
.amst-calendar-event-preview {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 12px;
  color: var(--map-base-yankees-text-0);

  &__header {
    width: 100%;
    min-width: 0;
    display: flex;
    align-items: flex-start;
    gap: 12px;
  }

  &__title {
    flex: 1 1 auto;
    min-width: 0;
    margin: 0;
    font-size: 16px;
    font-weight: 500;
    line-height: 22px;
    overflow-wrap: anywhere;
  }

  :deep(.am-badge) {
    flex: 0 0 auto;
    margin-left: auto;
  }

  &__details {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 14px;
    line-height: 20px;
    overflow-wrap: anywhere;
  }
}
</style>
