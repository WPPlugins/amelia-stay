<template>
  <section class="amst-calendar-booking-conflict am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <header class="amst-calendar-booking-conflict__header am-flex am-align-items-center am-gap-8">
      <AmIcon name="warning" type="line" size="d" color="var(--theme-accent-error-0)" />
      <span class="medium-14">{{ t('calendar.bookingDrawer.conflict.title') }}</span>
    </header>
    <!-- /Header -->

    <!-- Summary -->
    <span class="regular-14">{{ summary }}</span>
    <!-- /Summary -->

    <!-- Participants -->
    <div class="amst-calendar-booking-conflict__participants am-flex am-gap-8">
      <div
        class="amst-calendar-booking-conflict__participant am-flex am-flex-1 am-flex-direction-column"
      >
        <span class="medium-12 text-secondary">
          {{ t('calendar.bookingDrawer.conflict.booking') }}
        </span>
        <span class="medium-14">{{ props.currentGuestName }}</span>
        <span class="regular-12 text-secondary">
          {{ stayLabel(props.currentCheckIn, props.currentCheckOut) }}
        </span>
      </div>

      <div
        class="amst-calendar-booking-conflict__participant am-flex am-flex-1 am-flex-direction-column"
      >
        <template v-if="props.conflict.kind === 'service_period'">
          <span class="medium-12 text-secondary">
            {{ t('calendar.bookingDrawer.conflict.servicePeriod') }}
          </span>
          <span class="medium-14">
            {{ t('calendar.statuses.outOfOrder') }}
          </span>
          <span class="regular-12 text-secondary">
            {{
              periodLabel(
                props.conflict.service_period.start_date,
                props.conflict.service_period.end_date,
              )
            }}
          </span>
        </template>
        <template v-else>
          <span class="medium-12 text-secondary">
            {{ t('calendar.bookingDrawer.conflict.overlappingBooking') }}
          </span>
          <span class="medium-14">{{ props.conflict.booking.guest_name }}</span>
          <span class="regular-12 text-secondary">
            {{ stayLabel(props.conflict.booking.check_in, props.conflict.booking.check_out) }}
          </span>
        </template>
      </div>
    </div>
    <!-- /Participants -->

    <!-- Impact -->
    <div class="amst-calendar-booking-conflict__impact am-flex am-flex-direction-column am-gap-2">
      <span class="medium-14">{{ affectedNights }}</span>
      <span class="regular-12 text-secondary">{{ resolutionMessage }}</span>
    </div>
    <!-- /Impact -->

    <!-- Actions -->
    <div
      class="amst-calendar-booking-conflict__actions am-flex am-align-items-center am-gap-8"
      :class="[
        hasRecommendedResolution ? 'am-justify-content-between' : 'am-justify-content-end',
        { 'has-recommendation': hasRecommendedResolution },
      ]"
    >
      <AmButtonAction priority="primary" type="border" size="d" @click="openCounterpart">
        {{ counterpartActionLabel }}
      </AmButtonAction>

      <AmButtonAction
        v-if="props.conflict.resolution === 'change_to_out_of_service'"
        priority="primary"
        type="fill"
        size="d"
        :loading="props.isUpdating"
        @click="changeToOutOfService"
      >
        {{ t('calendar.bookingDrawer.conflict.changeToOutOfService') }}
      </AmButtonAction>
      <AmButtonAction
        v-else-if="props.conflict.resolution === 'edit_booking'"
        priority="primary"
        type="fill"
        size="d"
        @click="emit('editBooking')"
      >
        {{ t('calendar.bookingDrawer.conflict.moveBooking', { guest: props.currentGuestName }) }}
      </AmButtonAction>
      <AmButtonAction v-else priority="primary" type="border" size="d" @click="emit('editBooking')">
        {{ t('calendar.bookingDrawer.conflict.editDatesAndRoom') }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </section>
</template>

<script setup lang="ts">
import type {
  CalendarBookingConflict,
  CalendarBookingServicePeriodConflict,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'

const props = defineProps<{
  conflict: CalendarBookingConflict
  currentCheckIn: string
  currentCheckOut: string
  currentGuestName: string
  isUpdating: boolean
  locale: string
  roomName: string
  timezone: string
}>()

const emit = defineEmits<{
  changeToOutOfService: [conflict: CalendarBookingServicePeriodConflict]
  editBooking: []
  openBooking: [bookingId: number]
  openServicePeriod: [servicePeriodId: number]
}>()

const { t } = useI18n()

const formatDate = (value: string): string => {
  const date = DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale)

  return date.isValid ? date.toFormat('LLL d') : value
}

const summary = computed((): string =>
  props.conflict.kind === 'service_period'
    ? t('calendar.bookingDrawer.conflict.servicePeriodSummary', { room: props.roomName })
    : t('calendar.bookingDrawer.conflict.bookingSummary', { room: props.roomName }),
)

const affectedNights = computed((): string => {
  const start = DateTime.fromISO(props.conflict.overlap_start, { zone: props.timezone })
  const end = DateTime.fromISO(props.conflict.overlap_end, { zone: props.timezone })
  const nights = Math.max(1, Math.round(end.diff(start, 'days').days))
  const finalNight = end.minus({ days: 1 })

  if (!start.isValid || !end.isValid || !finalNight.isValid) {
    return `${props.conflict.overlap_start}–${props.conflict.overlap_end}`
  }

  const range =
    nights === 1
      ? start.setLocale(props.locale).toFormat('LLL d')
      : `${start.setLocale(props.locale).toFormat('LLL d')}–${finalNight
          .setLocale(props.locale)
          .toFormat('d')}`

  return t('calendar.bookingDrawer.conflict.affectedNights', { count: nights, range })
})

const stayLabel = (checkIn: string, checkOut: string): string =>
  t('calendar.bookingDrawer.conflict.stay', {
    start: formatDate(checkIn),
    end: formatDate(checkOut),
  })

const periodLabel = (startDate: string, endDate: string | null): string =>
  endDate
    ? t('calendar.bookingDrawer.conflict.period', {
        start: formatDate(startDate),
        end: formatDate(endDate),
      })
    : t('calendar.bookingDrawer.conflict.openPeriod', { start: formatDate(startDate) })

const recommendation = computed((): string => {
  if (props.conflict.resolution === 'change_to_out_of_service') {
    return t('calendar.bookingDrawer.conflict.recommendChangeToOutOfService')
  }
  if (props.conflict.resolution === 'edit_booking') {
    return t('calendar.bookingDrawer.conflict.recommendEditBooking', {
      guest: props.currentGuestName,
    })
  }

  return ''
})

const resolutionReason = computed((): string => {
  if (props.conflict.resolution_reason === 'current_booking_checked_in') {
    return t('calendar.bookingDrawer.conflict.currentBookingCheckedIn')
  }
  if (props.conflict.resolution_reason === 'overlapping_booking_checked_in') {
    return t('calendar.bookingDrawer.conflict.overlappingBookingCheckedIn')
  }

  return t('calendar.bookingDrawer.conflict.reviewManually')
})

const resolutionMessage = computed((): string =>
  recommendation.value
    ? recommendation.value
    : t('calendar.bookingDrawer.conflict.noAutomaticResolution', {
        reason: resolutionReason.value,
      }),
)

const counterpartActionLabel = computed((): string =>
  props.conflict.kind === 'service_period'
    ? t('calendar.bookingDrawer.conflict.openPeriodAction')
    : t('calendar.bookingDrawer.conflict.openOtherBooking'),
)
const hasRecommendedResolution = computed(() => props.conflict.resolution !== 'none')

const openCounterpart = () => {
  if (props.conflict.kind === 'service_period') {
    emit('openServicePeriod', props.conflict.service_period.id)
    return
  }

  emit('openBooking', props.conflict.booking.id)
}

const changeToOutOfService = () => {
  if (props.conflict.kind === 'service_period') {
    emit('changeToOutOfService', props.conflict)
  }
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-conflict {
  &__header {
    min-height: 24px;
  }

  &__participants {
    min-width: 0;
  }

  &__participant {
    min-width: 0;
    padding: 12px;
    gap: 3px;
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
  }

  &__impact {
    padding: 12px;
    border-radius: 8px;
    background: var(--map-status-error-fill--4);

    > .medium-14 {
      color: var(--theme-accent-error-0);
    }
  }

  &__actions {
    flex-wrap: wrap;
  }

  // Mobile
  @include mobile-only {
    &__header,
    &__participants,
    &__impact,
    &__actions {
      min-width: 0;
    }

    &__participants {
      flex-direction: column;
    }

    &__participant > span,
    &__impact > span,
    > span {
      overflow-wrap: anywhere;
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
