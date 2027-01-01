<template>
  <div class="amst-calendar-change-pricing am-flex am-flex-direction-column am-gap-16">
    <!-- Total -->
    <div
      class="amst-calendar-change-pricing__row am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <div class="am-flex am-flex-direction-column am-gap-4">
        <span class="regular-12 text-secondary">{{ t('calendar.changeDialog.newTotal') }}</span>
        <span class="medium-20">{{ formatAmount(pricing.total) }}</span>
      </div>
      <div class="amst-calendar-change-pricing__delta am-flex am-flex-direction-column am-gap-4">
        <span :class="pricing.difference ? 'medium-16' : 'regular-16 text-secondary'">{{
          pricing.difference
            ? formatAmount(pricing.difference, true)
            : t('calendar.changeDialog.noPriceChange')
        }}</span>
        <span v-if="pricing.difference" class="regular-12 text-secondary">{{
          t('calendar.changeDialog.previously', { total: formatAmount(pricing.oldTotal) })
        }}</span>
        <span
          v-else-if="!pricing.balanceDue && !pricing.overpayment"
          class="regular-12 text-secondary"
          >{{ t('calendar.changeDialog.paidInFull') }}</span
        >
      </div>
    </div>
    <!-- /Total -->

    <!-- Removed Discounts -->
    <span
      v-for="line in removedDiscounts"
      :key="line"
      class="amst-calendar-change-pricing__removed-discount regular-14"
      >{{ line }}</span
    >
    <!-- /Removed Discounts -->

    <!-- Extras -->
    <div
      v-if="extras && extras.old_extras_amount_cents !== extras.extras_amount_cents"
      class="am-flex am-justify-content-between am-gap-12"
    >
      <span>{{ t('calendar.bookingEdit.extras') }}</span>
      <span
        >{{ formatAmount(extras.old_extras_amount_cents) }} →
        {{ formatAmount(extras.extras_amount_cents) }}</span
      >
    </div>
    <!-- /Extras -->
    <!-- Balance -->
    <div
      v-if="pricing.balanceDue || pricing.overpayment"
      class="amst-calendar-change-pricing__balance am-flex am-align-items-center am-justify-content-between am-gap-16 am-px-16 am-py-12"
    >
      <div class="am-flex am-flex-direction-column am-gap-2">
        <span class="medium-14">{{ t('calendar.changeDialog.balanceAfterChange') }}</span>
        <span class="regular-14 text-secondary">{{
          props.paymentNotice ||
          t(
            pricing.overpayment
              ? 'calendar.changeDialog.noAutomaticRefund'
              : 'calendar.changeDialog.noPaymentTaken',
          )
        }}</span>
      </div>
      <span class="amst-calendar-change-pricing__balance-amount medium-18">{{
        t(
          pricing.overpayment
            ? 'calendar.changeDialog.overpaid'
            : 'calendar.changeDialog.amountDue',
          { amount: formatAmount(pricing.overpayment || pricing.balanceDue) },
        )
      }}</span>
    </div>
    <!-- /Balance -->
    <span
      v-if="props.paymentNotice && !pricing.balanceDue && !pricing.overpayment"
      class="regular-14 text-secondary"
      >{{ props.paymentNotice }}</span
    >

    <!-- Rate Explanation -->
    <span v-if="props.rateExplanation" class="regular-14 text-secondary">{{
      props.rateExplanation
    }}</span>
    <!-- /Rate Explanation -->
  </div>
</template>

<script setup lang="ts">
import type { CalendarBookingEvent } from '@ameliastay/shared'
import type { CalendarChangePricingPreview } from '../calendarChangePricing'
import {
  calendarRemovedDiscountKey,
  formatCalendarChangeAmount,
  getCalendarChangePricing,
} from '../calendarChangePricing'

const props = defineProps<{
  event: CalendarBookingEvent
  preview: CalendarChangePricingPreview
  rateExplanation: string
  paymentNotice?: string
}>()
const { t } = useI18n()
const { formatPrice } = utilPrice()
const extras = computed(() =>
  'payment_impact' in props.preview ? props.preview.price_change : null,
)
const pricing = computed(() => getCalendarChangePricing(props.event, props.preview))
const formatAmount = (amount: number, signed = false) =>
  formatCalendarChangeAmount(amount, pricing.value.currency, formatPrice, signed)
// Why the total goes up although nobody asked for another price.
const removedDiscounts = computed(() =>
  (props.preview.price_change?.removed_discounts ?? []).map((discount) =>
    t(calendarRemovedDiscountKey(discount), {
      amount: formatAmount(discount.amount_cents),
      code: discount.code ?? '',
    }),
  ),
)
</script>

<style scoped lang="scss">
.amst-calendar-change-pricing {
  font-variant-numeric: tabular-nums;

  // Total
  &__delta {
    text-align: end;
  }

  // Balance
  &__balance {
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
  }
  &__balance-amount {
    flex-shrink: 0;
    text-align: end;
  }

  // Mobile
  @media (max-width: 480px) {
    &__balance {
      flex-wrap: wrap;
    }
    &__balance-amount {
      width: 100%;
    }
  }
}
</style>
