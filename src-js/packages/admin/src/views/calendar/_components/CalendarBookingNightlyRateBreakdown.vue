<template>
  <!-- Nightly Rate Breakdown -->
  <div class="amst-calendar-nightly-rate-breakdown am-flex am-flex-direction-column am-gap-8">
    <!-- Heading -->
    <div class="amst-calendar-nightly-rate-breakdown__heading am-flex am-flex-direction-column">
      <span class="medium-12 text-secondary">{{ props.heading }}</span>
      <span v-if="props.occupancyLabel" class="regular-12 text-secondary">
        {{ t('calendar.bookingPricing.pricedFor', { occupancy: props.occupancyLabel }) }}
      </span>
    </div>
    <!-- /Heading -->

    <!-- Rates -->
    <div
      v-for="group in visibleGroups"
      :key="`${group.startDate}-${group.endDate}-${group.rateAmountCents}-${group.ratePlanId}`"
      class="amst-calendar-nightly-rate-breakdown__row am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="regular-14 text-secondary">{{ groupLabel(group) }}</span>
      <span class="regular-14">{{ formatAmount(group.rateAmountCents * group.nights) }}</span>
    </div>
    <!-- /Rates -->

    <!-- Long Stay Toggle -->
    <AmButtonAction
      v-if="hasHiddenGroups"
      priority="secondary"
      type="ghost"
      size="xs"
      class="amst-calendar-nightly-rate-breakdown__toggle"
      @click="showAllGroups = !showAllGroups"
    >
      {{
        showAllGroups
          ? t('calendar.bookingPricing.showFewerNights')
          : t('calendar.bookingPricing.showAllNights', { count: nightlyCount })
      }}
    </AmButtonAction>
    <!-- /Long Stay Toggle -->

    <!-- Subtotal -->
    <slot name="subtotal">
      <div
        class="amst-calendar-nightly-rate-breakdown__subtotal am-flex am-align-items-center am-justify-content-between am-gap-16"
      >
        <span class="medium-14">{{ t('calendar.bookingPricing.roomSubtotal') }}</span>
        <span class="medium-14">{{ formatAmount(props.roomSubtotalCents) }}</span>
      </div>
    </slot>
    <!-- /Subtotal -->
  </div>
  <!-- /Nightly Rate Breakdown -->
</template>

<script setup lang="ts">
import type { CalendarBookingNightlyRate } from '@ameliastay/shared'
import type { CalendarBookingNightlyRateGroup } from '../calendarBookingPricing'
import { groupCalendarBookingNightlyRates } from '../calendarBookingPricing'
import { DateTime } from 'luxon'

const MAX_VISIBLE_GROUPS = 5

const props = defineProps<{
  currency: string
  heading: string
  locale: string
  nightlyRates: CalendarBookingNightlyRate[]
  occupancyLabel?: string
  roomSubtotalCents: number
  timezone: string
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const showAllGroups = shallowRef(false)

const groups = computed(() => groupCalendarBookingNightlyRates(props.nightlyRates))
const nightlyCount = computed(() => props.nightlyRates.length)
const visibleGroups = computed(() =>
  showAllGroups.value ? groups.value : groups.value.slice(0, MAX_VISIBLE_GROUPS),
)
const hasHiddenGroups = computed(() => groups.value.length > MAX_VISIBLE_GROUPS)

watch(
  () => props.nightlyRates,
  () => {
    showAllGroups.value = false
  },
)

const formatAmount = (amountCents: number): string => formatPrice(amountCents / 100, props.currency)

const groupLabel = (group: CalendarBookingNightlyRateGroup): string => {
  const start = DateTime.fromISO(group.startDate, { zone: props.timezone }).setLocale(props.locale)

  if (group.nights === 1) {
    return t('calendar.bookingPricing.singleNightlyRate', {
      date: start.toFormat('ccc, LLL d'),
      rate: formatAmount(group.rateAmountCents),
    })
  }

  if (groups.value.length === 1) {
    return t('calendar.bookingPricing.uniformNightlyRate', {
      count: group.nights,
      rate: formatAmount(group.rateAmountCents),
    })
  }

  const end = DateTime.fromISO(group.endDate, { zone: props.timezone }).setLocale(props.locale)
  const sameYear = start.year === end.year
  const sameMonth = sameYear && start.month === end.month
  const startLabel = start.toFormat(sameYear ? 'LLL d' : 'LLL d, yyyy')
  let endFormat = 'LLL d, yyyy'

  if (sameMonth) {
    endFormat = 'd'
  } else if (sameYear) {
    endFormat = 'LLL d'
  }

  const endLabel = end.toFormat(endFormat)

  return t('calendar.bookingPricing.variableNightlyRate', {
    count: group.nights,
    end: endLabel,
    rate: formatAmount(group.rateAmountCents),
    start: startLabel,
  })
}
</script>

<style scoped lang="scss">
.amst-calendar-nightly-rate-breakdown {
  // Rows
  &__row,
  &__heading,
  &__subtotal {
    min-width: 0;
  }

  &__row > :first-child {
    min-width: 0;
  }

  // Long Stay Toggle
  &__toggle {
    align-self: flex-start;
  }

  // Subtotal
  &__subtotal {
    padding-top: 8px;
    border-top: 1px solid var(--theme-divider);
  }
}
</style>
