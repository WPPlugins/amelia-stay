<template>
  <!-- Booking Price Summary -->
  <section
    class="amst-calendar-booking-price-summary am-flex am-flex-direction-column"
    :class="{ 'is-error': props.state === 'error', 'is-expanded': isExpanded }"
  >
    <!-- Loading -->
    <AmSkeleton v-if="props.state === 'loading'">
      <template #template>
        <div class="amst-calendar-booking-price-summary__header">
          <div class="am-flex am-flex-direction-column am-gap-2">
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-title" />
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-caption" />
          </div>
          <div class="am-flex am-align-items-center am-gap-8">
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-total" />
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-action" />
          </div>
        </div>

        <!-- Expanded Loading Breakdown -->
        <div v-if="isExpanded" class="amst-calendar-booking-price-summary__breakdown is-skeleton">
          <div class="amst-calendar-booking-price-summary__section">
            <div class="amst-calendar-booking-price-summary__section-heading">
              <AmSkeletonItem
                class="amst-calendar-booking-price-summary__skeleton-section-heading"
              />
              <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-occupancy" />
            </div>
            <div
              v-for="row in loadingNightlyRowCount"
              :key="`loading-night-${row}`"
              class="amst-calendar-booking-price-summary__row"
              :class="skeletonRowPatternClass(row)"
            >
              <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-row-label" />
              <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-row-amount" />
            </div>
            <AmSkeletonItem
              v-if="loadingHasHiddenNightlyRows"
              class="amst-calendar-booking-price-summary__skeleton-nightly-action"
            />
            <div class="amst-calendar-booking-price-summary__row is-subtotal">
              <AmSkeletonItem
                class="amst-calendar-booking-price-summary__skeleton-subtotal-label"
              />
              <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-row-amount" />
            </div>
          </div>

          <div
            v-if="loadingChargeLineCount > 0"
            class="amst-calendar-booking-price-summary__section is-separated"
          >
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-section-heading" />
            <div
              v-for="row in loadingChargeLineCount"
              :key="`loading-charge-${row}`"
              class="amst-calendar-booking-price-summary__row"
              :class="skeletonRowPatternClass(row)"
            >
              <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-row-label" />
              <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-row-amount" />
            </div>
          </div>

          <div class="amst-calendar-booking-price-summary__row is-added-total">
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-subtotal-label" />
            <AmSkeletonItem class="amst-calendar-booking-price-summary__skeleton-row-amount" />
          </div>

          <div class="amst-calendar-booking-price-summary__grand-total">
            <AmSkeletonItem
              class="amst-calendar-booking-price-summary__skeleton-grand-total-label"
            />
            <AmSkeletonItem
              class="amst-calendar-booking-price-summary__skeleton-grand-total-amount"
            />
          </div>
        </div>
        <!-- /Expanded Loading Breakdown -->
      </template>
    </AmSkeleton>
    <!-- /Loading -->

    <!-- Error -->
    <AmAlert
      v-else-if="props.state === 'error'"
      type="error"
      full-width
      :title="displayErrorTitle"
      :description="displayErrorDescription"
      :action="errorAction"
      :action-text="errorActionText"
    />
    <!-- /Error -->

    <!-- Result -->
    <template v-else-if="props.result">
      <div class="amst-calendar-booking-price-summary__header">
        <div class="am-flex am-flex-direction-column am-gap-2">
          <span class="medium-14">
            {{ t('calendar.bookingPricing.totalForNights', { count: nightlyCount }) }}
          </span>
          <span class="regular-12 text-secondary">
            {{ priceComposition }}
          </span>
        </div>

        <div class="am-flex am-align-items-center am-gap-8">
          <span class="bold-18 amst-calendar-booking-price-summary__total">
            {{ formatAmount(props.result.total_amount_cents) }}
          </span>
          <AmButtonAction
            priority="secondary"
            type="ghost"
            size="xxs"
            icon-start="arrow-down"
            icon-start-category="arrows"
            :class="{ 'is-expanded': isExpanded }"
            :aria-label="
              isExpanded
                ? t('calendar.bookingPricing.collapse')
                : t('calendar.bookingPricing.expand')
            "
            @click="isExpanded = !isExpanded"
          />
        </div>
      </div>

      <!-- Expanded Breakdown -->
      <div v-if="isExpanded" class="amst-calendar-booking-price-summary__breakdown">
        <CalendarBookingPriceBreakdown
          :accommodation-subtotal-before-discount-cents="
            props.result.accommodation_subtotal_before_discount_cents
          "
          :los-discount="props.result.los_discount"
          :added-taxes-and-fees-cents="addedTaxesAndFees"
          :adults="props.adults"
          :extras="props.result.extras"
          :charge-lines="props.result.charge_lines"
          :children="props.children"
          :coupon="props.coupon"
          :currency="props.result.currency"
          :locale="props.locale"
          :nightly-rates="props.result.nightly_breakdown"
          :room-subtotal-cents="props.result.accommodation_subtotal_cents"
          :timezone="props.timezone"
          :total-amount-cents="props.result.total_amount_cents"
        />
      </div>
      <!-- /Expanded Breakdown -->
    </template>
    <!-- /Result -->
  </section>
  <!-- /Booking Price Summary -->
</template>

<script setup lang="ts">
import type {
  BookingPreviewViolation,
  CalendarBookingCoupon,
  CalendarBookingPricePreview,
} from '@ameliastay/shared'
import { calendarBookingDiscountCaption } from '../calendarBookingCoupon'
import { groupCalendarBookingNightlyRates } from '../calendarBookingPricing'
import { DateTime } from 'luxon'

const MAX_VISIBLE_NIGHTLY_GROUPS = 5
const MAX_BOOKING_NIGHTS = 90
const GENERIC_UNAVAILABLE_CODE = 'ameliastay_booking_unavailable'

interface CalendarBookingPricingAlertCopy {
  description: string
  title: string
}

const props = defineProps<{
  adults: number
  canChangeDates: boolean
  children: number
  /** Coupon of the edited booking (AMST-432); the Add booking dialog passes none. */
  coupon?: CalendarBookingCoupon | null
  errorCode: string
  errorMessage: string
  isNetworkError: boolean
  locale: string
  result: CalendarBookingPricePreview | null
  state: 'loading' | 'ready' | 'error'
  timezone: string
  violations: BookingPreviewViolation[]
}>()

const emit = defineEmits<{
  changeDates: []
  retry: []
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const isExpanded = shallowRef(false)
const lastNightlyGroupCount = shallowRef(1)
const lastChargeLineCount = shallowRef(2)

const nightlyCount = computed(() => props.result?.nightly_breakdown.length ?? 0)
const loadingNightlyRowCount = computed(() =>
  Math.min(lastNightlyGroupCount.value, MAX_VISIBLE_NIGHTLY_GROUPS),
)
const loadingHasHiddenNightlyRows = computed(
  () => lastNightlyGroupCount.value > MAX_VISIBLE_NIGHTLY_GROUPS,
)
const loadingChargeLineCount = computed(() => lastChargeLineCount.value)
const errorAction = computed<(() => void) | undefined>(() => {
  if (props.isNetworkError) {
    return () => emit('retry')
  }

  return props.canChangeDates ? () => emit('changeDates') : undefined
})
const errorActionText = computed(() => {
  if (props.isNetworkError) {
    return t('calendar.bookingPricing.retry')
  }

  return props.canChangeDates ? t('calendar.bookingPricing.changeDates') : undefined
})
const addedTaxesAndFees = computed(
  () => (props.result?.exclusive_tax_amount_cents ?? 0) + (props.result?.fee_amount_cents ?? 0),
)
const priceComposition = computed(() => {
  if (!props.result) {
    return ''
  }

  const params = {
    added: formatAmount(addedTaxesAndFees.value),
    included: formatAmount(props.result.inclusive_tax_amount_cents),
    room: formatAmount(props.result.accommodation_subtotal_cents),
  }

  // The room amount is after the long-stay discount and the coupon, so the line names both.
  const discount = calendarBookingDiscountCaption(
    props.result.los_discount,
    props.coupon,
    t,
    formatAmount,
  )
  if (discount) {
    return t(
      props.result.inclusive_tax_amount_cents > 0
        ? 'calendar.bookingPricing.los.priceCompositionWithIncluded'
        : 'calendar.bookingPricing.los.priceComposition',
      { ...params, discount },
    )
  }

  return props.result.inclusive_tax_amount_cents > 0
    ? t('calendar.bookingPricing.priceCompositionWithIncluded', params)
    : t('calendar.bookingPricing.priceComposition', params)
})
const primaryViolation = computed(() => props.violations[0] ?? null)
// Engine violation codes (ameliastay_availability_*) are not alert keys; only the generic
// top-level code defers to the violation for a more specific explanation.
const primaryErrorCode = computed(() => {
  if (props.errorCode && props.errorCode !== GENERIC_UNAVAILABLE_CODE) {
    return props.errorCode
  }

  return primaryViolation.value?.code || GENERIC_UNAVAILABLE_CODE
})
const violationDate = computed(() => {
  if (!primaryViolation.value?.stay_date) {
    return ''
  }

  return DateTime.fromISO(primaryViolation.value.stay_date, {
    zone: props.timezone,
  }).toLocaleString(DateTime.DATE_MED)
})
const errorCopy = computed<CalendarBookingPricingAlertCopy>(() => {
  if (props.isNetworkError) {
    return {
      description: t('calendar.bookingPricing.errorDescription'),
      title: t('calendar.bookingPricing.errorTitle'),
    }
  }

  const code = primaryErrorCode.value
  const date = violationDate.value
  const detail = primaryViolation.value?.detail ?? {}

  if (code === 'ameliastay_restriction_min_los') {
    const minimum = readDetailNumber(detail, 'min_los')
    const requested = readDetailNumber(detail, 'requested_nights')

    return {
      description: t('calendar.bookingPricing.alerts.minimumStayDescription', {
        count: requested,
      }),
      title: t('calendar.bookingPricing.alerts.minimumStayTitle', { count: minimum }),
    }
  }

  if (code === 'ameliastay_restriction_max_los') {
    const maximum = readDetailNumber(detail, 'max_los')
    const requested = readDetailNumber(detail, 'requested_nights')

    return {
      description: t('calendar.bookingPricing.alerts.maximumStayDescription', {
        count: requested,
      }),
      title: t('calendar.bookingPricing.alerts.maximumStayTitle', { count: maximum }),
    }
  }

  if (code === 'ameliastay_restriction_min_advance') {
    return {
      description: t('calendar.bookingPricing.alerts.advanceNoticeDescription', {
        hours: readDetailNumber(detail, 'min_advance_hours'),
      }),
      title: t('calendar.bookingPricing.alerts.advanceNoticeTitle'),
    }
  }

  if (
    code === 'ameliastay_booking_max_nights_exceeded' ||
    code === 'ameliastay_booking_range_too_large'
  ) {
    return {
      description: t('calendar.bookingPricing.alerts.stayTooLongDescription', {
        count: readDetailNumber(detail, 'max_nights') || MAX_BOOKING_NIGHTS,
      }),
      title: t('calendar.bookingPricing.alerts.stayTooLongTitle'),
    }
  }

  const mappedCopy = mappedErrorCopy(code, date)
  if (mappedCopy) {
    return mappedCopy
  }

  return {
    description:
      props.errorMessage || t('calendar.bookingPricing.alerts.stayUnavailableDescription'),
    title: t('calendar.bookingPricing.alerts.stayUnavailableTitle'),
  }
})
const displayErrorTitle = computed(() => errorCopy.value.title)
const displayErrorDescription = computed(() => errorCopy.value.description)

watch(
  () => props.result,
  (result) => {
    if (!result) {
      return
    }

    lastNightlyGroupCount.value = Math.max(
      groupCalendarBookingNightlyRates(result.nightly_breakdown).length,
      1,
    )
    lastChargeLineCount.value = result.charge_lines.length
  },
  { immediate: true },
)

const formatAmount = (amountCents: number) => formatPrice(amountCents / 100, props.result?.currency)

const skeletonRowPatternClass = (row: number) => `is-skeleton-pattern-${((row - 1) % 4) + 1}`

const readDetailNumber = (detail: Record<string, unknown>, key: string) => {
  const value = detail[key]

  return typeof value === 'number' && Number.isFinite(value) ? value : 0
}

const mappedErrorCopy = (code: string, date: string): CalendarBookingPricingAlertCopy | null => {
  const copy = {
    ameliastay_booking_accommodation_external_block: {
      description: t('calendar.bookingPricing.alerts.externalBlockDescription'),
      title: t('calendar.bookingPricing.alerts.roomUnavailableTitle'),
    },
    ameliastay_booking_accommodation_out_of_order: {
      description: t(
        `calendar.bookingPricing.alerts.outOfOrder${date ? 'Description' : 'StayDescription'}`,
        { date },
      ),
      title: t('calendar.bookingPricing.alerts.outOfOrderTitle'),
    },
    ameliastay_booking_assignment_conflict: {
      description: t(
        `calendar.bookingPricing.alerts.roomUnavailable${date ? 'Description' : 'StayDescription'}`,
        { date },
      ),
      title: t('calendar.bookingPricing.alerts.roomUnavailableTitle'),
    },
    ameliastay_booking_buffer_night_conflict: {
      description: t(
        `calendar.bookingPricing.alerts.bufferConflict${date ? 'Description' : 'StayDescription'}`,
        { date },
      ),
      title: t('calendar.bookingPricing.alerts.bufferConflictTitle'),
    },
    ameliastay_booking_invalid_accommodation_type: {
      description: t('calendar.bookingPricing.alerts.accommodationTypeDescription'),
      title: t('calendar.bookingPricing.alerts.accommodationTypeTitle'),
    },
    ameliastay_booking_invalid_dates: {
      description: t('calendar.bookingPricing.alerts.invalidDatesDescription'),
      title: t('calendar.bookingPricing.alerts.invalidDatesTitle'),
    },
    ameliastay_booking_invalid_occupancy: {
      description: t('calendar.bookingPricing.alerts.occupancyDescription'),
      title: t('calendar.bookingPricing.alerts.occupancyTitle'),
    },
    ameliastay_booking_inventory_unavailable: {
      description: t('calendar.bookingPricing.alerts.inventoryUnavailableDescription', { date }),
      title: t('calendar.bookingPricing.alerts.inventoryUnavailableTitle'),
    },
    ameliastay_booking_missing_rates: {
      description: t('calendar.bookingPricing.alerts.missingRateDescription', { date }),
      title: t('calendar.bookingPricing.alerts.missingRateTitle'),
    },
    ameliastay_booking_past_check_in: {
      description: t('calendar.bookingPricing.alerts.pastCheckInDescription'),
      title: t('calendar.bookingPricing.alerts.pastCheckInTitle'),
    },
    ameliastay_booking_rate_plan_not_found: {
      description: t('calendar.bookingPricing.alerts.ratePlanInvalidDescription'),
      title: t('calendar.bookingPricing.alerts.ratePlanUnavailableTitle'),
    },
    ameliastay_restriction_cta: {
      description: t('calendar.bookingPricing.alerts.checkInUnavailableDescription', { date }),
      title: t('calendar.bookingPricing.alerts.checkInUnavailableTitle'),
    },
    ameliastay_restriction_ctd: {
      description: t('calendar.bookingPricing.alerts.checkOutUnavailableDescription', { date }),
      title: t('calendar.bookingPricing.alerts.checkOutUnavailableTitle'),
    },
    ameliastay_restriction_stop_sell: {
      description: t('calendar.bookingPricing.alerts.ratePlanClosedDescription', { date }),
      title: t('calendar.bookingPricing.alerts.ratePlanUnavailableTitle'),
    },
  } satisfies Record<string, CalendarBookingPricingAlertCopy>

  return copy[code as keyof typeof copy] ?? null
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-price-summary {
  padding: 16px;
  box-sizing: border-box;
  gap: 0;
  box-shadow: inset 0 0 0 1px var(--theme-divider);
  border-radius: 8px;

  &.is-error {
    padding: 0;
    box-shadow: none;
    border-radius: 0;
  }

  &__header,
  &__row,
  &__grand-total,
  &__section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }

  &__total {
    color: var(--map-brand-primary-symbol-0);
  }

  &__section {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  &__breakdown {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 24px;
  }

  &__section.is-separated {
    margin-top: 12px;
  }

  &__row.is-added-total {
    padding-top: 12px;
    border-top: 1px solid var(--theme-divider);
  }

  &__grand-total {
    padding-top: 16px;
    margin-top: 4px;
    border-top: 1px solid var(--theme-divider);
  }

  &__skeleton-title {
    width: 124px;
    height: 20px;
  }

  &__skeleton-caption {
    width: 178px;
    height: 16px;
  }

  &__skeleton-total {
    width: 84px;
    height: 22px;
  }

  &__skeleton-action {
    width: 28px;
    height: 28px;
    border-radius: 8px;
  }

  &__skeleton-section-heading,
  &__skeleton-occupancy,
  &__skeleton-row-label,
  &__skeleton-row-amount,
  &__skeleton-nightly-action,
  &__skeleton-subtotal-label,
  &__skeleton-grand-total-label,
  &__skeleton-grand-total-amount {
    height: 16px;
  }

  &__skeleton-section-heading {
    width: 92px;
  }

  &__skeleton-occupancy {
    width: 48px;
  }

  &__skeleton-row-label {
    width: min(42%, 280px);
    height: 20px;
  }

  &__skeleton-row-amount {
    width: 72px;
    height: 20px;
  }

  &__row.is-skeleton-pattern-2 &__skeleton-row-label {
    width: min(34%, 224px);
  }

  &__row.is-skeleton-pattern-2 &__skeleton-row-amount {
    width: 56px;
  }

  &__row.is-skeleton-pattern-3 &__skeleton-row-label {
    width: min(48%, 320px);
  }

  &__row.is-skeleton-pattern-3 &__skeleton-row-amount {
    width: 80px;
  }

  &__row.is-skeleton-pattern-4 &__skeleton-row-label {
    width: min(28%, 184px);
  }

  &__row.is-skeleton-pattern-4 &__skeleton-row-amount {
    width: 64px;
  }

  &__skeleton-nightly-action {
    width: 108px;
    height: 20px;
  }

  &__skeleton-subtotal-label {
    width: 112px;
    height: 20px;
  }

  &__skeleton-grand-total-label {
    width: 92px;
    height: 20px;
  }

  &__skeleton-grand-total-amount {
    width: 84px;
    height: 20px;
  }

  :deep(.is-expanded .am-button-action__icon-start) {
    transform: rotate(180deg);
  }

  :deep(.am-alert__content) {
    flex: 1 1 0;
  }

  :deep(.am-alert__desc) {
    white-space: normal;
  }
}
</style>
