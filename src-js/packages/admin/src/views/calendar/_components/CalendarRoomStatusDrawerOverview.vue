<template>
  <article class="amst-room-status-overview am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <header class="amst-room-status-overview__header am-flex am-gap-12">
      <div class="amst-room-status-overview__identity am-flex am-flex-direction-column">
        <h3 class="amst-room-status-overview__title medium-18">{{ periodTitle }}</h3>
        <span class="regular-12 text-secondary">{{ periodMeta }}</span>
      </div>
      <CalendarStatusBadge
        class="amst-room-status-overview__status"
        :status="props.detail.period.service_status"
      >
        {{ statusLabel }}
      </CalendarStatusBadge>
    </header>
    <!-- /Header -->

    <!-- Availability -->
    <div class="amst-room-status-overview__availability am-flex am-align-items-center am-p-12">
      <span class="regular-12 text-secondary">{{ availabilitySummary }}</span>
    </div>
    <!-- /Availability -->

    <!-- Period -->
    <div class="amst-room-status-overview__period">
      <div
        class="amst-room-status-overview__date am-flex am-flex-direction-column am-gap-2 am-p-12"
      >
        <span class="medium-14">{{ formatWeekdayDate(props.detail.period.start_date) }}</span>
        <span class="regular-12 text-secondary">{{
          t('calendar.roomStatusDrawer.overview.starts')
        }}</span>
      </div>
      <div
        class="amst-room-status-overview__date am-flex am-flex-direction-column am-gap-2 am-p-12"
      >
        <span class="amst-room-status-overview__duration medium-14">{{
          nights === null ? t('calendar.roomStatusDrawer.overview.ongoing') : nights
        }}</span>
        <span class="regular-12 text-secondary">{{
          nights === null
            ? t('calendar.roomStatusDrawer.overview.duration')
            : t('calendar.roomStatusDrawer.overview.nights', nights)
        }}</span>
      </div>
      <div
        class="amst-room-status-overview__date am-flex am-flex-direction-column am-gap-2 am-p-12"
      >
        <span class="medium-14">{{
          props.detail.period.end_date
            ? formatWeekdayDate(props.detail.period.end_date)
            : t('calendar.roomStatusDrawer.overview.untilCleared')
        }}</span>
        <span class="regular-12 text-secondary">{{
          t('calendar.roomStatusDrawer.overview.ends')
        }}</span>
      </div>
    </div>
    <!-- /Period -->

    <!-- Metadata -->
    <div class="amst-room-status-overview__metadata">
      <div class="am-flex am-flex-direction-column am-gap-2">
        <span class="regular-12 text-secondary">{{
          t('calendar.roomStatusDrawer.overview.reason')
        }}</span>
        <span class="regular-14">{{ reasonLabel }}</span>
      </div>
      <div class="am-flex am-flex-direction-column am-gap-2">
        <span class="regular-12 text-secondary">{{
          t('calendar.roomStatusDrawer.overview.accommodation')
        }}</span>
        <span class="regular-14">{{ props.accommodationTypeName }}</span>
      </div>
      <div class="am-flex am-flex-direction-column am-gap-2">
        <span class="regular-12 text-secondary">{{
          t('calendar.roomStatusDrawer.overview.createdByLabel')
        }}</span>
        <span class="regular-14">{{
          t('calendar.roomStatusDrawer.overview.creatorDetails', {
            name: props.detail.period.created_by_name,
            date: formatShortDate(props.detail.period.created_at),
          })
        }}</span>
      </div>
    </div>
    <!-- /Metadata -->

    <!-- Actions -->
    <div
      class="amst-room-status-overview__actions am-flex am-align-items-center am-justify-content-between am-gap-8"
    >
      <AmButtonAction
        priority="primary"
        type="border"
        :disabled="props.isUpdating"
        @click="emit('edit')"
      >
        {{ t('calendar.roomStatusDrawer.actions.editPeriod') }}
      </AmButtonAction>
      <AmButtonAction
        v-if="canChangeToOutOfService"
        priority="primary"
        type="fill"
        :loading="props.isUpdating"
        @click="emit('changeToOutOfService')"
      >
        {{ t('calendar.roomStatusDrawer.actions.changeToOutOfService') }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </article>
</template>

<script setup lang="ts">
import type { CalendarServicePeriodDrawerDetail } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import {
  getCalendarRoomStatusLifecycle,
  getCalendarRoomStatusNights,
} from '../calendarRoomStatusDrawer'

const props = defineProps<{
  accommodationTypeName: string
  detail: CalendarServicePeriodDrawerDetail
  isUpdating: boolean
  locale: string
  roomName: string
  timezone: string
}>()

const emit = defineEmits<{
  changeToOutOfService: []
  edit: []
}>()

const { t } = useI18n()

const reasonTranslationKeys: Record<CalendarServicePeriodDrawerDetail['period']['reason'], string> =
  {
    owner_block: 'calendar.serviceReasons.ownerBlock',
    maintenance: 'calendar.serviceReasons.maintenance',
    damage: 'calendar.serviceReasons.damage',
    renovation: 'calendar.serviceReasons.renovation',
    other: 'calendar.serviceReasons.other',
  }

const today = computed(() => DateTime.now().setZone(props.timezone).toISODate() ?? '')
const lifecycle = computed(() =>
  getCalendarRoomStatusLifecycle(
    props.detail.period.start_date,
    props.detail.period.end_date,
    today.value,
  ),
)
const nights = computed(() =>
  getCalendarRoomStatusNights(props.detail.period.start_date, props.detail.period.end_date),
)
const reasonLabel = computed(() => t(reasonTranslationKeys[props.detail.period.reason]))
const periodTitle = computed(
  () => props.detail.period.notes?.trim().split(/\r?\n/)[0] || reasonLabel.value,
)
const lifecycleLabel = computed(() => t(`calendar.roomStatusDrawer.overview.${lifecycle.value}`))
const periodMeta = computed(() =>
  t('calendar.roomStatusDrawer.overview.periodMeta', {
    room: props.roomName,
    type: props.accommodationTypeName,
    state: lifecycleLabel.value,
    reference: props.detail.period.id,
  }),
)
const statusLabel = computed(() =>
  props.detail.period.service_status === 'out_of_order'
    ? t('calendar.statuses.outOfOrder')
    : t('calendar.statuses.outOfService'),
)
const availabilityLabel = computed(() =>
  props.detail.period.inventory_impact === 'blocked'
    ? t('calendar.roomStatusDrawer.overview.unavailable')
    : t('calendar.roomStatusDrawer.overview.sellableWithWarning'),
)
const affectedBookingsLabel = computed(() => {
  if (props.detail.period.service_status === 'out_of_service') {
    return ''
  }
  if (props.detail.conflicts.length === 0) {
    return t('calendar.roomStatusDrawer.overview.noBookingsAffected')
  }

  return t('calendar.roomStatusDrawer.overview.affectedBookings', {
    count: props.detail.conflicts.length,
  })
})
const availabilitySummary = computed(() =>
  [
    t('calendar.roomStatusDrawer.overview.availability'),
    availabilityLabel.value,
    affectedBookingsLabel.value,
  ]
    .filter(Boolean)
    .join(' · '),
)
const canChangeToOutOfService = computed(
  () =>
    props.detail.period.service_status === 'out_of_order' &&
    props.detail.period.reason !== 'owner_block',
)

const formatWeekdayDate = (value: string) =>
  DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale).toFormat('ccc, LLL d')

const formatShortDate = (value: string) => {
  const parsed = DateTime.fromISO(value, { zone: 'utc' }).setZone(props.timezone)
  return parsed.isValid ? parsed.setLocale(props.locale).toFormat('LLL d') : value
}
</script>

<style scoped lang="scss">
.amst-room-status-overview {
  color: var(--map-base-yankees-text-0);

  // Header
  &__header {
    align-items: center;
  }

  &__identity {
    flex: 1 1 auto;
    min-width: 0;
    gap: 3px;
  }

  &__title {
    margin: 0;
    overflow-wrap: anywhere;
  }

  :deep(.am-badge) {
    flex: 0 0 auto;
  }

  // Availability
  &__availability {
    min-height: 44px;
    box-sizing: border-box;
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
  }

  // Period and Metadata
  &__period,
  &__metadata {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
  }

  &__date {
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
  }

  &__metadata > div,
  &__date {
    min-width: 0;
    overflow-wrap: anywhere;
  }

  &__duration {
    color: var(--map-brand-primary-symbol-0);
  }

  // Actions
  &__actions {
    flex-wrap: wrap;
  }

  // Mobile
  @include mobile-only {
    &__header {
      align-items: flex-start;
    }

    &__metadata {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      row-gap: 12px;
    }

    &__actions {
      flex-direction: column;
      align-items: stretch;
    }
  }
}
</style>
