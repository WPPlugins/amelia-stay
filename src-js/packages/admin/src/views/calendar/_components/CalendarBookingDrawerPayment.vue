<template>
  <!-- Payment -->
  <section class="amst-calendar-booking-payment am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <header class="amst-calendar-booking-payment__header am-flex am-align-items-center am-gap-8">
      <AmIcon name="wallet" type="line" color="var(--map-base-danube-symbol-2)" />
      <span class="medium-14">{{ t('calendar.bookingDrawer.payment.title') }}</span>
    </header>
    <!-- /Header -->

    <!-- Payment State -->
    <div class="am-flex am-justify-content-end">
      <AmBadge :color="paymentStateColor" size="s">{{ paymentStateLabel }}</AmBadge>
    </div>
    <!-- /Payment State -->

    <!-- Collection Progress -->
    <AmProgress
      v-if="showCollectionProgress"
      class="amst-calendar-booking-payment__progress"
      color="var(--map-brand-primary-fill-0)"
      :percentage="collectionPercentage"
      :show-text="false"
      :stroke-width="8"
    />
    <!-- /Collection Progress -->

    <!-- Totals -->
    <div class="amst-calendar-booking-payment__totals am-flex am-flex-direction-column am-gap-8">
      <div
        v-for="row in paymentRows"
        :key="row.label"
        class="amst-calendar-booking-payment__row am-flex am-align-items-center am-justify-content-between am-gap-16"
        :class="{ 'is-derived': row.isDerived, 'is-final': row.isFinal }"
      >
        <span
          :class="
            row.isDerived || row.isFinal ? 'medium-14 text-secondary' : 'regular-12 text-secondary'
          "
        >
          {{ row.label }}
        </span>
        <span
          class="amst-calendar-booking-payment__amount am-flex am-flex-direction-column am-gap-2"
        >
          <span class="medium-14">{{ row.value }}</span>
          <span v-if="row.dueLabel" class="regular-12 text-secondary">{{ row.dueLabel }}</span>
        </span>
      </div>
    </div>
    <!-- /Totals -->

    <!-- Pricing Breakdown Disclosure -->
    <AmButtonAction
      native-type="button"
      v-if="hasPricingBreakdown"
      class="amst-calendar-booking-payment__breakdown-toggle"
      :class="{ 'is-expanded': isPricingBreakdownExpanded }"
      priority="secondary"
      type="fill"
      size="xs"
      full-width
      icon-end="arrow-down"
      icon-end-category="arrows"
      icon-end-type="line"
      :aria-expanded="isPricingBreakdownExpanded"
      @click="isPricingBreakdownExpanded = !isPricingBreakdownExpanded"
    >
      {{
        isPricingBreakdownExpanded
          ? t('calendar.bookingDrawer.payment.hidePricingBreakdown')
          : t('calendar.bookingDrawer.payment.showPricingBreakdown')
      }}
    </AmButtonAction>
    <!-- /Pricing Breakdown Disclosure -->

    <!-- Pricing Breakdown -->
    <CalendarBookingPriceBreakdown
      v-if="isPricingBreakdownExpanded"
      :accommodation-subtotal-before-discount-cents="
        props.details.accommodation_subtotal_before_discount_cents
      "
      :los-discount="props.details.los_discount"
      :coupon="props.details.coupon"
      :added-taxes-and-fees-cents="addedTaxesAndFeesCents"
      :adults="props.details.adults"
      :extras="props.details.extras"
      :charge-lines="props.details.charge_lines"
      :children="props.details.children"
      :currency="props.details.currency"
      :locale="props.locale"
      :nightly-rates="nightlyRates"
      :rate-plan-name="props.details.rate_plan_name"
      room-charges-mode="aggregated"
      :room-subtotal-cents="roomSubtotalCents"
      :timezone="props.timezone"
      :total-amount-cents="props.details.total_amount_cents"
    />
    <!-- /Pricing Breakdown -->
  </section>
  <!-- /Payment -->
</template>

<script setup lang="ts">
import type { CalendarBookingDrawerDetail } from '@ameliastay/shared'
import { calendarBookingRoomSubtotalCaption } from '../calendarBookingCoupon'
import type { CalendarBookingPaymentRowModel } from '../calendarBookingDrawerPricing'
import {
  buildCalendarBookingPaymentRows,
  calendarBookingAddedChargesCents,
  calendarBookingPaymentStateColors,
  calendarBookingPaymentStateTranslationKeys,
  calendarBookingRoomSubtotalCents,
  shouldShowCalendarBookingCollectionProgress,
} from '../calendarBookingDrawerPricing'
import { DateTime } from 'luxon'

interface PaymentRow {
  dueLabel?: string
  isDerived?: boolean
  isFinal?: boolean
  label: string
  value: string
}

const props = defineProps<{
  details: CalendarBookingDrawerDetail
  locale: string
  timezone: string
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const isPricingBreakdownExpanded = shallowRef(false)

const roomSubtotalCents = computed(() => calendarBookingRoomSubtotalCents(props.details))
const addedTaxesAndFeesCents = computed(() => calendarBookingAddedChargesCents(props.details))
const nightlyRates = computed(() =>
  props.details.items.map((item) => ({
    date: item.stay_date,
    rate_amount_cents: item.rate_amount_cents,
    rate_plan_id: item.rate_plan_id,
  })),
)
const hasPricingBreakdown = computed(
  () => nightlyRates.value.length > 0 || props.details.charge_lines.length > 0,
)
const paymentStateLabel = computed(() =>
  t(calendarBookingPaymentStateTranslationKeys[props.details.payment_summary.state]),
)
const paymentStateColor = computed(
  () => calendarBookingPaymentStateColors[props.details.payment_summary.state],
)
const collectionPercentage = computed(() => props.details.payment_summary.collection_percentage)
const showCollectionProgress = computed(() =>
  shouldShowCalendarBookingCollectionProgress(collectionPercentage.value),
)
const balanceDueDateLabel = computed(() => {
  const dueDate = props.details.payment_summary.balance_due_date
  if (!dueDate || props.details.payment_summary.balance_due_cents === 0) {
    return undefined
  }
  if (dueDate === props.details.check_in) {
    return t('calendar.bookingDrawer.payment.dueOnArrival')
  }

  const date = DateTime.fromISO(dueDate, { zone: props.timezone }).setLocale(props.locale)
  return date.isValid
    ? t('calendar.bookingDrawer.payment.dueByDate', { date: date.toFormat('ccc, LLL d') })
    : undefined
})
const paymentRows = computed<PaymentRow[]>(() => {
  return buildCalendarBookingPaymentRows(props.details).map((row) => ({
    dueLabel: finalRowLabel(row),
    isDerived: row.isDerived,
    isFinal: row.isFinal,
    label: rowLabel(row),
    // Refunds left the property and adjustments lower what is owed, so both read as negative amounts.
    value: formatAmount(
      row.key === 'refunded' || row.key === 'adjustments' ? -row.amountCents : row.amountCents,
    ),
  }))
})

watch(
  () => props.details.id,
  () => {
    isPricingBreakdownExpanded.value = false
  },
)

/** Who the final line concerns: owed to the guest, settled, or due by a date. */
const finalRowLabel = (row: CalendarBookingPaymentRowModel): string | undefined => {
  if (row.key === 'refundDue') return t('calendar.bookingDrawer.payment.owedToGuest')
  // What is left after the deposit: due by the policy date, else collected at the property (AMST-396).
  if (row.key === 'remainingBalance') {
    if (props.details.payment_summary.balance_due_cents === 0) return undefined
    return balanceDueDateLabel.value ?? t('calendar.bookingDrawer.payment.atProperty')
  }
  if (row.key !== 'balanceDue') return undefined
  if (row.amountCents === 0 && props.details.payment_summary.paid_amount_cents > 0) {
    return t('calendar.bookingDrawer.payment.settled')
  }
  return balanceDueDateLabel.value
}
/** The deposit row names the booking policy; the subtotal row names its discount and coupon. */
const rowLabel = (row: CalendarBookingPaymentRowModel): string => {
  if (row.key === 'roomSubtotal') {
    return calendarBookingRoomSubtotalCaption(
      props.details.los_discount,
      props.details.coupon,
      t,
      formatAmount,
    )
  }

  return row.key === 'deposit' && props.details.policy_name
    ? t('calendar.bookingDrawer.payment.depositWithPolicy', { policy: props.details.policy_name })
    : t(`calendar.bookingDrawer.payment.${row.key}`)
}
const formatAmount = (amountCents: number): string =>
  formatPrice(amountCents / 100, props.details.currency)
</script>

<style scoped lang="scss">
.amst-calendar-booking-payment {
  // Header
  &__header {
    height: 24px;
  }

  // Progress
  &__progress {
    width: 100%;
  }

  // Totals
  &__totals,
  &__row {
    min-width: 0;
  }

  &__row > span:first-child {
    flex: 1 1 auto;
    min-width: 0;
  }

  &__totals {
    padding-bottom: 8px;
  }

  &__amount {
    flex: 0 0 auto;
    align-items: flex-end;
    text-align: right;
  }

  &__row.is-derived,
  &__row.is-final {
    padding-top: 8px;
    border-top: 1px solid var(--theme-divider);
  }

  // Pricing Breakdown
  &__breakdown-toggle {
    :deep(.am-button-action__icon-end) {
      transition: transform 0.2s ease;
    }

    &.is-expanded :deep(.am-button-action__icon-end) {
      transform: rotate(180deg);
    }
  }
}
</style>
