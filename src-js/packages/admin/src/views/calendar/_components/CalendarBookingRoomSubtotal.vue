<template>
  <!-- Discounted Room Subtotal -->
  <div class="amst-calendar-room-subtotal am-flex am-flex-direction-column am-gap-8 am-pt-8">
    <!-- Gross Charges -->
    <div
      v-if="props.showGrossCharges"
      class="amst-calendar-room-subtotal__row am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="regular-14 text-secondary">{{ t('calendar.bookingPricing.roomCharges') }}</span>
      <span class="regular-14">{{ formatAmount(props.grossCents) }}</span>
    </div>
    <!-- /Gross Charges -->
    <!-- Discount -->
    <div
      v-if="props.discount"
      class="amst-calendar-room-subtotal__row am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="regular-14 text-secondary">{{ discountLabel }}</span>
      <span class="regular-14">{{
        t('calendar.bookingPricing.los.negativeAmount', {
          amount: formatAmount(props.discount.amount_cents),
        })
      }}</span>
    </div>
    <!-- /Discount -->
    <!-- Coupon -->
    <div
      v-if="props.coupon"
      class="amst-calendar-room-subtotal__row is-coupon am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="regular-14 text-secondary">{{
        t('calendar.bookingPricing.coupon.breakdown', { code: props.coupon.code })
      }}</span>
      <span class="regular-14">{{
        t('calendar.bookingPricing.coupon.negativeAmount', {
          amount: formatAmount(props.coupon.amount_cents),
        })
      }}</span>
    </div>
    <!-- /Coupon -->
    <!-- Subtotal -->
    <div
      class="amst-calendar-room-subtotal__row am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="medium-14">{{ t('calendar.bookingPricing.roomSubtotal') }}</span>
      <span class="medium-14">{{ formatAmount(props.subtotalCents) }}</span>
    </div>
    <!-- /Subtotal -->
  </div>
  <!-- /Discounted Room Subtotal -->
</template>

<script setup lang="ts">
import type { CalendarBookingCoupon, CalendarBookingPricePreview } from '@ameliastay/shared'
import { calendarBookingLosDiscountLabel } from '../calendarBookingLosDiscount'

const props = withDefaults(
  defineProps<{
    /** Coupon taken off after the length-of-stay discount; only the booking drawer passes one. */
    coupon?: CalendarBookingCoupon | null
    currency: string
    discount?: CalendarBookingPricePreview['los_discount']
    grossCents: number
    showGrossCharges?: boolean
    subtotalCents: number
  }>(),
  { coupon: null, discount: null, showGrossCharges: true },
)

const { t } = useI18n()
const { formatPrice } = utilPrice()
const discountLabel = computed(() =>
  props.discount
    ? calendarBookingLosDiscountLabel(props.discount, 'breakdown', t, formatAmount)
    : '',
)

const formatAmount = (amountCents: number): string => formatPrice(amountCents / 100, props.currency)
</script>

<style scoped lang="scss">
.amst-calendar-room-subtotal {
  border-top: 1px solid var(--theme-divider);

  // Rows
  &__row > :first-child {
    min-width: 0;
    overflow-wrap: anywhere;
  }

  &__row > :last-child {
    flex-shrink: 0;
    white-space: nowrap;
  }
}
</style>
