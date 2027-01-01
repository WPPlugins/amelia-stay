<template>
  <!-- Price Breakdown -->
  <div class="amst-calendar-booking-price-breakdown am-flex am-flex-direction-column am-gap-12">
    <!-- Room Charges -->
    <CalendarBookingNightlyRateBreakdown
      v-if="props.roomChargesMode === 'nightly'"
      :currency="props.currency"
      :heading="t('calendar.bookingPricing.roomCharges')"
      :locale="props.locale"
      :nightly-rates="props.nightlyRates"
      :occupancy-label="occupancyLabel"
      :room-subtotal-cents="props.roomSubtotalCents"
      :timezone="props.timezone"
    >
      <template v-if="hasRoomDiscount" #subtotal>
        <CalendarBookingRoomSubtotal
          :coupon="props.coupon"
          :currency="props.currency"
          :discount="props.losDiscount"
          :gross-cents="grossRoomChargesCents"
          :subtotal-cents="props.roomSubtotalCents"
        />
      </template>
    </CalendarBookingNightlyRateBreakdown>

    <div
      v-else
      class="amst-calendar-booking-price-breakdown__section am-flex am-flex-direction-column am-gap-8"
    >
      <div
        class="amst-calendar-booking-price-breakdown__heading am-flex am-flex-direction-column am-gap-2"
      >
        <span class="medium-12 text-secondary">
          {{ t('calendar.bookingPricing.roomCharges') }}
        </span>
        <span class="regular-12 text-secondary">
          {{ t('calendar.bookingPricing.pricedFor', { occupancy: occupancyLabel }) }}
        </span>
      </div>
      <div
        class="amst-calendar-booking-price-breakdown__row am-flex am-align-items-center am-justify-content-between am-gap-16"
      >
        <span class="amst-calendar-booking-price-breakdown__label regular-14 text-secondary">
          {{
            t('calendar.bookingPricing.aggregatedRoomCharge', {
              count: props.nightlyRates.length,
              plan: props.ratePlanName || t('calendar.bookingDrawer.stay.ratePlanUnavailable'),
            })
          }}
        </span>
        <span class="regular-14">{{ formatAmount(grossRoomChargesCents) }}</span>
      </div>
    </div>
    <!-- /Room Charges -->

    <!-- Discounted Subtotal -->
    <CalendarBookingRoomSubtotal
      v-if="props.roomChargesMode === 'aggregated' && hasRoomDiscount"
      :show-gross-charges="false"
      :coupon="props.coupon"
      :currency="props.currency"
      :discount="props.losDiscount"
      :gross-cents="grossRoomChargesCents"
      :subtotal-cents="props.roomSubtotalCents"
    />
    <!-- /Discounted Subtotal -->

    <!-- Included in Rate -->
    <div
      v-if="includedChargeLines.length"
      class="amst-calendar-booking-price-breakdown__section is-included am-flex am-flex-direction-column am-gap-8"
    >
      <span class="medium-12 text-secondary">
        {{ t('calendar.bookingPricing.includedInRate') }}
      </span>
      <div
        v-for="line in includedChargeLines"
        :key="line.rule_id"
        class="amst-calendar-booking-price-breakdown__row is-included-charge am-flex am-align-items-center am-justify-content-between am-gap-16"
      >
        <span class="amst-calendar-booking-price-breakdown__label regular-14 text-secondary">
          {{ chargeLabel(line) }}
        </span>
        <span class="medium-14 text-secondary">{{ formatAmount(line.charge_amount_cents) }}</span>
      </div>
    </div>
    <!-- /Included in Rate -->

    <!-- Added Taxes and Fees -->
    <div
      v-if="exclusiveChargeLines.length"
      class="amst-calendar-booking-price-breakdown__section am-flex am-flex-direction-column am-gap-8"
    >
      <span class="medium-12 text-secondary">
        {{ t('calendar.bookingPricing.taxesAndFees') }}
      </span>
      <div
        v-for="line in exclusiveChargeLines"
        :key="line.rule_id"
        class="amst-calendar-booking-price-breakdown__row am-flex am-align-items-center am-justify-content-between am-gap-16"
      >
        <span class="amst-calendar-booking-price-breakdown__label regular-14">
          <span class="text-secondary">{{ line.rule_name }}</span>
          <span v-if="chargeFormula(line)" class="text-muted"> · {{ chargeFormula(line) }}</span>
        </span>
        <span class="medium-14">{{ formatAmount(line.charge_amount_cents) }}</span>
      </div>
    </div>
    <!-- /Added Taxes and Fees -->

    <!-- Added Charges -->
    <div
      class="amst-calendar-booking-price-breakdown__row is-added-total am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="medium-14">{{ t('calendar.bookingPricing.addedTaxesAndFees') }}</span>
      <span class="medium-14">{{ formatAmount(props.addedTaxesAndFeesCents) }}</span>
    </div>
    <!-- /Added Charges -->

    <!-- Extras -->
    <div
      v-for="line in props.extras"
      :key="line.id"
      class="amst-calendar-booking-price-breakdown__row am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="regular-14 text-secondary"
        >{{ line.name }} · {{ caption(line, props.currency) }}</span
      >
      <span class="medium-14">{{ formatAmount(line.amount_cents) }}</span>
    </div>
    <!-- /Extras -->
    <!-- Total -->
    <div
      class="amst-calendar-booking-price-breakdown__grand-total am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <span class="medium-14">{{ t('calendar.bookingPricing.total') }}</span>
      <span class="medium-14">{{ formatAmount(props.totalAmountCents) }}</span>
    </div>
    <!-- /Total -->
  </div>
  <!-- /Price Breakdown -->
</template>

<script setup lang="ts">
import { useExtraCaption } from '../calendarExtraCaption'
import type {
  BookingExtraLine,
  CalendarBookingChargeLine,
  CalendarBookingCoupon,
  CalendarBookingNightlyRate,
  CalendarBookingPricePreview,
} from '@ameliastay/shared'
import { calendarBookingGrossRoomChargesCents } from '../calendarBookingCoupon'

const props = withDefaults(
  defineProps<{
    addedTaxesAndFeesCents: number
    accommodationSubtotalBeforeDiscountCents?: number
    extras?: BookingExtraLine[]
    adults: number
    chargeLines: CalendarBookingChargeLine[]
    children: number
    /** The booking drawer and the Edit booking dialog pass the booking's coupon; the Add dialog never does. */
    coupon?: CalendarBookingCoupon | null
    currency: string
    locale: string
    losDiscount?: CalendarBookingPricePreview['los_discount']
    nightlyRates: CalendarBookingNightlyRate[]
    ratePlanName?: string | null
    roomChargesMode?: 'nightly' | 'aggregated'
    roomSubtotalCents: number
    timezone: string
    totalAmountCents: number
  }>(),
  {
    coupon: null,
    ratePlanName: null,
    roomChargesMode: 'nightly',
  },
)

const { t } = useI18n()
const caption = useExtraCaption()
const { formatPrice } = utilPrice()

const hasRoomDiscount = computed(() => Boolean(props.losDiscount || props.coupon))
const grossRoomChargesCents = computed(() =>
  calendarBookingGrossRoomChargesCents(
    props.roomSubtotalCents,
    props.losDiscount,
    props.coupon,
    props.accommodationSubtotalBeforeDiscountCents,
  ),
)

const exclusiveChargeLines = computed(() => props.chargeLines.filter((line) => !line.is_inclusive))
const includedChargeLines = computed(() => props.chargeLines.filter((line) => line.is_inclusive))

const occupancyLabel = computed(() => {
  const labels = [
    t('calendar.bookingPricing.adults', { count: props.adults }),
    props.children > 0 ? t('calendar.bookingPricing.children', { count: props.children }) : '',
  ].filter(Boolean)

  return labels.join(` ${t('calendar.bookingPricing.formulas.plus')} `)
})

const formatAmount = (amountCents: number): string => formatPrice(amountCents / 100, props.currency)

const guestFormula = (line: CalendarBookingChargeLine, includeNights: boolean): string => {
  const parts: string[] = []

  if (line.applies_to_adults && props.adults > 0 && line.adult_unit_amount_cents !== null) {
    parts.push(
      t(
        includeNights
          ? 'calendar.bookingPricing.formulas.guestPerNight'
          : 'calendar.bookingPricing.formulas.guest',
        {
          count: props.adults,
          guest: t(
            props.adults === 1
              ? 'calendar.bookingPricing.formulas.adult'
              : 'calendar.bookingPricing.formulas.adults',
          ),
          night: t(
            line.charged_nights === 1
              ? 'calendar.bookingPricing.formulas.night'
              : 'calendar.bookingPricing.formulas.nights',
          ),
          nights: line.charged_nights,
          rate: formatAmount(line.adult_unit_amount_cents),
        },
      ),
    )
  }

  if (line.applies_to_children && props.children > 0 && line.child_unit_amount_cents !== null) {
    parts.push(
      t(
        includeNights
          ? 'calendar.bookingPricing.formulas.guestPerNight'
          : 'calendar.bookingPricing.formulas.guest',
        {
          count: props.children,
          guest: t(
            props.children === 1
              ? 'calendar.bookingPricing.formulas.child'
              : 'calendar.bookingPricing.formulas.children',
          ),
          night: t(
            line.charged_nights === 1
              ? 'calendar.bookingPricing.formulas.night'
              : 'calendar.bookingPricing.formulas.nights',
          ),
          nights: line.charged_nights,
          rate: formatAmount(line.child_unit_amount_cents),
        },
      ),
    )
  }

  return parts.join(` ${t('calendar.bookingPricing.formulas.plus')} `)
}

const chargeFormula = (line: CalendarBookingChargeLine): string => {
  if (line.charge_type === 'percentage_of_accommodation') {
    if (line.is_inclusive) {
      return t('calendar.bookingPricing.formulas.ratePercent', {
        rate: Number(line.rate_percent ?? 0),
      })
    }

    const base =
      line.percentage_base === 'net_accommodation'
        ? t('calendar.bookingPricing.formulas.netAccommodation')
        : t('calendar.bookingPricing.formulas.grossAccommodation')

    return t('calendar.bookingPricing.formulas.percentage', {
      base: `${base}${
        line.is_compound ? ` ${t('calendar.bookingPricing.formulas.plusPriorExclusiveTaxes')}` : ''
      }`,
      rate: Number(line.rate_percent ?? 0),
    })
  }

  if (line.charge_type === 'flat_per_person') {
    return guestFormula(line, false)
  }

  if (line.charge_type === 'flat_per_person_per_night') {
    return guestFormula(line, true)
  }

  const key = {
    flat_per_accommodation: 'accommodation',
    flat_per_accommodation_night: 'accommodationNights',
    flat_per_booking: 'booking',
  }[line.charge_type]

  return key
    ? t(`calendar.bookingPricing.formulas.${key}`, {
        nights: line.charged_nights,
        rate: formatAmount(line.unit_amount_cents ?? 0),
      })
    : ''
}

const chargeLabel = (line: CalendarBookingChargeLine): string => {
  const formula = chargeFormula(line)

  return formula ? `${line.rule_name} · ${formula}` : line.rule_name
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-price-breakdown {
  // Sections
  &__section {
    margin-top: 12px;
  }

  &__section:first-child {
    margin-top: 0;
  }

  // Rows
  &__row {
    min-width: 0;
  }

  &__label {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
  }

  &__row > :last-child {
    flex-shrink: 0;
    white-space: nowrap;
  }

  &__row.is-added-total {
    padding-top: 12px;
    border-top: 1px solid var(--theme-divider);
  }

  &__section.is-included {
    color: var(--theme-main-text--1);
  }

  // Total
  &__grand-total {
    padding-top: 12px;
    margin-top: 4px;
    border-top: 1px solid var(--theme-divider);
  }
}
</style>
