<template>
  <!-- Stay -->
  <section class="amst-calendar-booking-stay am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <header class="amst-calendar-booking-stay__header am-flex am-align-items-center am-gap-8">
      <AmIcon name="calendar-mark" type="line" color="var(--map-base-danube-symbol-2)" />
      <span class="amst-calendar-booking-stay__title medium-14">
        {{ t('calendar.bookingDrawer.stay.title') }}
      </span>
    </header>
    <!-- /Header -->

    <!-- Journey -->
    <div class="amst-calendar-booking-stay__journey am-flex am-gap-8">
      <div
        v-for="step in journeySteps"
        :key="step.label"
        class="amst-calendar-booking-stay__journey-step am-flex am-flex-1 am-flex-direction-column am-gap-4"
      >
        <span class="medium-14">{{ step.value }}</span>
        <span class="regular-12 text-secondary">{{ step.label }}</span>
      </div>
    </div>
    <!-- /Journey -->

    <!-- Assigned Room -->
    <div class="amst-calendar-booking-stay__room am-flex am-align-items-center">
      <div class="am-flex am-flex-1 am-flex-direction-column am-gap-2">
        <span class="medium-14">{{ roomLabel }}</span>
        <span class="regular-12 text-secondary">{{ roomMeta }}</span>
      </div>
    </div>
    <!-- /Assigned Room -->

    <!-- Nightly Rates Disclosure -->
    <AmButtonAction
      v-if="hasVariableRates"
      native-type="button"
      class="amst-calendar-booking-stay__nightly-rates-toggle"
      :class="{ 'is-expanded': isNightlyRatesExpanded }"
      priority="secondary"
      type="fill"
      size="xs"
      full-width
      icon-end="arrow-down"
      icon-end-category="arrows"
      icon-end-type="line"
      :aria-expanded="isNightlyRatesExpanded"
      @click="isNightlyRatesExpanded = !isNightlyRatesExpanded"
    >
      {{
        isNightlyRatesExpanded
          ? t('calendar.bookingDrawer.stay.hideNightlyRates')
          : t('calendar.bookingDrawer.stay.showNightlyRates')
      }}
    </AmButtonAction>
    <!-- /Nightly Rates Disclosure -->

    <!-- Nightly Rates Breakdown -->
    <CalendarBookingNightlyRateBreakdown
      v-if="isNightlyRatesExpanded"
      :currency="props.details.currency"
      :heading="t('calendar.bookingDrawer.nightlyRates.title')"
      :locale="props.locale"
      :nightly-rates="nightlyRates"
      :occupancy-label="occupancyLabel"
      :room-subtotal-cents="roomSubtotalCents"
      :timezone="props.timezone"
    />
    <!-- /Nightly Rates Breakdown -->
  </section>
  <!-- /Stay -->
</template>

<script setup lang="ts">
import type {
  CalendarAccommodation,
  CalendarAccommodationType,
  CalendarBookingDrawerDetail,
} from '@ameliastay/shared'
import {
  averageCalendarBookingRateCents,
  calendarBookingRoomSubtotalCents,
  hasVariableCalendarBookingRates,
} from '../calendarBookingDrawerPricing'
import { DateTime } from 'luxon'

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  details: CalendarBookingDrawerDetail
  locale: string
  timezone: string
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const isNightlyRatesExpanded = shallowRef(false)

const accommodationType = computed<CalendarAccommodationType | null>(
  () =>
    props.accommodationTypes.find((type) => type.id === props.details.accommodation_type_id) ??
    null,
)
const room = computed<CalendarAccommodation | null>(() => {
  if (!props.details.accommodation_id) {
    return null
  }

  return (
    accommodationType.value?.accommodations.find(
      (accommodation) => accommodation.id === props.details.accommodation_id,
    ) ?? null
  )
})
const nights = computed(() =>
  Math.max(
    1,
    Math.round(
      DateTime.fromISO(props.details.check_out).diff(
        DateTime.fromISO(props.details.check_in),
        'days',
      ).days,
    ),
  ),
)
const journeySteps = computed(() => [
  {
    label: t('calendar.bookingDrawer.stay.checkIn'),
    value: formatJourneyDate(props.details.check_in),
  },
  {
    label: t('calendar.bookingDrawer.stay.nights', { count: nights.value }),
    value: String(nights.value),
  },
  {
    label: t('calendar.bookingDrawer.stay.checkOut'),
    value: formatJourneyDate(props.details.check_out),
  },
])
const roomLabel = computed(() => {
  const roomName = room.value?.accommodation_number
    ? t('calendar.bookingDrawer.stay.room', { room: room.value.accommodation_number })
    : t('calendar.bookingDrawer.overview.unassigned')

  return accommodationType.value?.name
    ? t('calendar.bookingDrawer.stay.roomAndType', {
        room: roomName,
        type: accommodationType.value.name,
      })
    : roomName
})
const roomSubtotalCents = computed(() => calendarBookingRoomSubtotalCents(props.details))
const averageRateCents = computed(() => averageCalendarBookingRateCents(props.details))
const hasVariableRates = computed(() => hasVariableCalendarBookingRates(props.details))
const rateLabel = computed(() => {
  const plan = props.details.rate_plan_name ?? t('calendar.bookingDrawer.stay.ratePlanUnavailable')
  if (averageRateCents.value === null) {
    return plan
  }

  const amount = formatPrice(averageRateCents.value / 100, props.details.currency)

  return hasVariableRates.value
    ? t('calendar.bookingDrawer.stay.variableRatePlan', { amount, plan })
    : t('calendar.bookingDrawer.stay.flatRatePlan', { amount, plan })
})
const occupancyLabel = computed(() => {
  const parts = [
    t('calendar.bookingDrawer.stay.adults', { count: props.details.adults }),
    props.details.children
      ? t('calendar.bookingDrawer.stay.children', { count: props.details.children })
      : '',
  ].filter(Boolean)

  return parts.join(` ${t('calendar.bookingPricing.formulas.plus')} `)
})
const nightlyRates = computed(() =>
  props.details.items.map((item) => ({
    date: item.stay_date,
    rate_amount_cents: item.rate_amount_cents,
    rate_plan_id: item.rate_plan_id,
  })),
)
const capacityLabel = computed(() => {
  if (!accommodationType.value) {
    return ''
  }

  return t('calendar.bookingDrawer.stay.maxGuests', {
    count: accommodationType.value.max_occupancy,
  })
})
const roomMeta = computed(() =>
  [rateLabel.value, occupancyLabel.value, capacityLabel.value]
    .filter(Boolean)
    .join(t('calendar.bookingDrawer.stay.metaSeparator')),
)

watch(
  () => props.details.id,
  () => {
    isNightlyRatesExpanded.value = false
  },
)

const formatJourneyDate = (value: string): string => {
  const date = DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale)
  const currentYear = DateTime.now().setZone(props.timezone).year
  const checkInYear = DateTime.fromISO(props.details.check_in, { zone: props.timezone }).year
  const checkOutYear = DateTime.fromISO(props.details.check_out, { zone: props.timezone }).year
  const includeYear = checkInYear !== checkOutYear || date.year !== currentYear

  return date.isValid ? date.toFormat(includeYear ? 'ccc, LLL d, yyyy' : 'ccc, LLL d') : value
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-stay {
  // Header
  &__header {
    height: 24px;
  }

  &__title {
    color: var(--theme-main-text-0);
  }

  // Journey
  &__journey-step {
    height: 66px;
    min-width: 0;
    padding: 12px;
    border-radius: 12px;
    box-sizing: border-box;
    background: var(--map-base-danube-fill--4);
  }

  // Room
  &__room {
    height: 50px;
    padding-top: 11px;
    border-top: 1px solid var(--theme-divider);
    box-sizing: border-box;
  }

  // Nightly Rates
  &__nightly-rates-toggle {
    :deep(.am-button-action__icon-end) {
      transition: transform 0.2s ease;
    }

    &.is-expanded :deep(.am-button-action__icon-end) {
      transform: rotate(180deg);
    }
  }

  // Mobile
  @include mobile-only {
    &__journey {
      flex-wrap: wrap;
    }

    &__journey-step {
      height: auto;
      min-height: 66px;
      padding: 12px;
    }

    &__journey-step:nth-child(1) {
      order: 1;
      flex: 1 1 calc(50% - 4px);
    }

    &__journey-step:nth-child(2) {
      order: 3;
      flex: 0 0 100%;
      min-height: 40px;
      flex-direction: row;
      align-items: center;
      justify-content: center;
      padding: 10px 12px;
    }

    &__journey-step:nth-child(3) {
      order: 2;
      flex: 1 1 calc(50% - 4px);
    }

    &__room {
      height: auto;
      min-height: 50px;
    }

    &__room .text-secondary {
      white-space: normal;
      overflow-wrap: anywhere;
    }
  }
}
</style>
