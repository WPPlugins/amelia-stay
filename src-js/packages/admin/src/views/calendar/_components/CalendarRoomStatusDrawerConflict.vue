<template>
  <section class="amst-room-status-conflict am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <div class="am-flex am-align-items-center am-gap-8">
      <AmIcon name="warning" type="line" color="var(--theme-accent-error-2)" />
      <span class="medium-14">{{ t('calendar.roomStatusDrawer.conflict.title') }}</span>
    </div>
    <span class="regular-14">{{ summary }}</span>
    <!-- /Header -->

    <!-- Single Booking Comparison -->
    <div v-if="!isMultiple && firstBooking" class="amst-room-status-conflict__comparison">
      <div class="amst-room-status-conflict__entity am-flex am-flex-direction-column am-gap-4">
        <span class="medium-12 amst-room-status-conflict__eyebrow">
          {{
            isOwnerBlock
              ? t('calendar.roomStatusDrawer.conflict.ownerBlock')
              : t('calendar.roomStatusDrawer.conflict.servicePeriod')
          }}
        </span>
        <span class="medium-14">{{ servicePeriodLabel }}</span>
        <span class="regular-12 text-secondary">{{ periodRange }}</span>
      </div>
      <div class="amst-room-status-conflict__entity am-flex am-flex-direction-column am-gap-4">
        <span class="medium-12 amst-room-status-conflict__eyebrow">
          {{ t('calendar.roomStatusDrawer.conflict.affectedBooking') }}
        </span>
        <span class="medium-14">{{ firstBooking.guest_name }}</span>
        <span class="regular-12 text-secondary">{{ stayRange(firstBooking) }}</span>
      </div>
    </div>
    <!-- /Single Booking Comparison -->

    <!-- Multiple Bookings -->
    <template v-else-if="isMultiple">
      <div class="amst-room-status-conflict__entity am-flex am-flex-direction-column am-gap-4">
        <span class="medium-12 amst-room-status-conflict__eyebrow">
          {{ t('calendar.roomStatusDrawer.conflict.servicePeriod') }}
        </span>
        <span class="medium-14">{{ servicePeriodLabel }}</span>
        <span class="regular-12 text-secondary">{{ periodRange }}</span>
      </div>
      <span class="medium-14 text-secondary">{{
        t('calendar.roomStatusDrawer.conflict.affectedBookings')
      }}</span>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <button
          v-for="booking in props.detail.conflicts"
          :key="booking.id"
          class="amst-room-status-conflict__booking-row regular-12"
          type="button"
          @click="emit('openBooking', booking.id)"
        >
          <i18n-t
            keypath="calendar.roomStatusDrawer.conflict.bookingRow"
            tag="span"
            scope="global"
            class="text-secondary"
          >
            <template #name
              ><span class="medium-14">{{ booking.guest_name }}</span></template
            >
            <template #start>{{ formatDate(booking.check_in) }}</template>
            <template #end>{{ formatDate(booking.check_out) }}</template>
          </i18n-t>
        </button>
      </div>
    </template>
    <!-- /Multiple Bookings -->

    <!-- Resolution -->
    <div class="amst-room-status-conflict__resolution am-flex am-flex-direction-column am-gap-2">
      <span class="medium-14 text-danger">{{ impactLabel }}</span>
      <span class="regular-12 text-secondary">{{ recommendation }}</span>
    </div>
    <!-- /Resolution -->

    <!-- Actions -->
    <div
      class="amst-room-status-conflict__actions am-flex am-align-items-center am-gap-8"
      :class="[
        splitRecommendedActions ? 'am-justify-content-between' : 'am-justify-content-end',
        { 'has-recommendation': splitRecommendedActions },
      ]"
    >
      <AmButtonAction
        v-if="!isMultiple && firstBooking"
        priority="primary"
        type="border"
        :disabled="props.isUpdating"
        @click="emit('openBooking', firstBooking.id)"
      >
        {{ t('calendar.roomStatusDrawer.actions.openBooking') }}
      </AmButtonAction>
      <AmButtonAction
        v-if="isOwnerBlock"
        priority="primary"
        type="border"
        :disabled="props.isUpdating"
        @click="emit('edit')"
      >
        {{ t('calendar.roomStatusDrawer.actions.editPeriod') }}
      </AmButtonAction>
      <AmButtonAction
        v-else
        priority="primary"
        type="fill"
        :loading="props.isUpdating"
        @click="emit('changeToOutOfService')"
      >
        {{ t('calendar.roomStatusDrawer.actions.changeToOutOfService') }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </section>
</template>

<script setup lang="ts">
import type { CalendarServicePeriodDrawerDetail } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { getCalendarRoomStatusCombinedOverlap } from '../calendarRoomStatusDrawer'

type ConflictBooking = CalendarServicePeriodDrawerDetail['conflicts'][number]

const props = defineProps<{
  detail: CalendarServicePeriodDrawerDetail
  isUpdating: boolean
  locale: string
  timezone: string
}>()

const emit = defineEmits<{
  changeToOutOfService: []
  edit: []
  openBooking: [bookingId: number]
}>()

const { t } = useI18n()

const isOwnerBlock = computed(() => props.detail.period.reason === 'owner_block')
const isMultiple = computed(() => props.detail.conflicts.length > 1)
const firstBooking = computed(() => props.detail.conflicts[0] ?? null)
const splitRecommendedActions = computed(
  () => !isOwnerBlock.value && !isMultiple.value && firstBooking.value !== null,
)
const overlap = computed(() => getCalendarRoomStatusCombinedOverlap(props.detail))
const servicePeriodLabel = computed(() =>
  isOwnerBlock.value
    ? t('calendar.roomStatusDrawer.conflict.ownerBlock')
    : t('calendar.statuses.outOfOrder'),
)
const summary = computed(() =>
  t(
    isOwnerBlock.value
      ? 'calendar.roomStatusDrawer.conflict.ownerBlockSummary'
      : 'calendar.roomStatusDrawer.conflict.bookingSummary',
    { count: props.detail.conflicts.length },
  ),
)
const periodRange = computed(() =>
  t(
    props.detail.period.end_date
      ? 'calendar.roomStatusDrawer.conflict.period'
      : 'calendar.roomStatusDrawer.conflict.openPeriod',
    {
      start: formatDate(props.detail.period.start_date),
      end: props.detail.period.end_date ? formatDate(props.detail.period.end_date) : '',
    },
  ),
)
const impactLabel = computed(() => {
  if (!overlap.value) {
    return ''
  }
  const range = formatNightRange(overlap.value.startDate, overlap.value.endDate)

  return isMultiple.value
    ? t('calendar.roomStatusDrawer.conflict.periodImpactMany', {
        range,
        nights: overlap.value.nights,
        count: props.detail.conflicts.length,
      })
    : t('calendar.roomStatusDrawer.conflict.periodImpact', {
        range,
        count: overlap.value.nights,
      })
})
const recommendation = computed(() => {
  if (isOwnerBlock.value) {
    return t('calendar.roomStatusDrawer.conflict.noAutomaticOwnerBlock')
  }

  return isMultiple.value
    ? t('calendar.roomStatusDrawer.conflict.recommendChangeMany', {
        count: props.detail.conflicts.length,
      })
    : t('calendar.roomStatusDrawer.conflict.recommendChange')
})

const formatDate = (value: string) =>
  DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale).toFormat('LLL d')

const formatNightRange = (startDate: string, exclusiveEndDate: string) => {
  const start = DateTime.fromISO(startDate, { zone: props.timezone }).setLocale(props.locale)
  const end = DateTime.fromISO(exclusiveEndDate, { zone: props.timezone })
    .minus({ days: 1 })
    .setLocale(props.locale)

  return start.month === end.month
    ? `${start.toFormat('LLL d')}–${end.toFormat('d')}`
    : `${start.toFormat('LLL d')}–${end.toFormat('LLL d')}`
}

const stayRange = (booking: ConflictBooking) =>
  t('calendar.roomStatusDrawer.conflict.stay', {
    start: formatDate(booking.check_in),
    end: formatDate(booking.check_out),
  })
</script>

<style scoped lang="scss">
.amst-room-status-conflict {
  color: var(--map-base-yankees-text-0);

  // Comparison
  &__comparison {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  &__entity,
  &__booking-row {
    padding: 10px 12px;
    border: 0;
    border-radius: 8px;
    color: inherit;
    background: var(--map-base-danube-fill--4);
    text-align: left;
  }

  &__entity {
    min-width: 0;
    padding: 12px;
    gap: 3px;
  }

  &__eyebrow {
    color: var(--theme-main-text--1);
    text-transform: uppercase;
  }

  &__booking-row {
    width: 100%;
    min-height: 40px;
    cursor: pointer;
  }

  // Resolution
  &__resolution {
    padding: 12px;
    border-radius: 8px;
    background: var(--map-status-error-fill--4);
  }

  // Actions
  &__actions {
    flex-wrap: wrap;
  }

  // Mobile
  @include mobile-only {
    > span,
    &__entity > span,
    &__resolution > span,
    &__booking-row {
      overflow-wrap: anywhere;
    }

    &__comparison {
      grid-template-columns: minmax(0, 1fr);
    }

    &__actions {
      flex-direction: column;
      align-items: stretch;
    }

    &__actions :deep(.am-button-action) {
      width: 100%;
    }
  }
}
</style>
