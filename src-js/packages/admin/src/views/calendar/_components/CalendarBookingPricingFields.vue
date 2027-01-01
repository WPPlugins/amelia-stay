<template>
  <!-- Pricing Fields -->
  <div class="am-flex am-flex-direction-column am-gap-16">
    <div class="amst-calendar-booking-pricing-fields__grid">
      <!-- Rate Plan Loading -->
      <AmSkeleton v-if="props.isLoadingRatePlans" animated>
        <template #template>
          <AmSkeletonItem class="amst-calendar-booking-pricing-fields__skeleton-select" />
        </template>
      </AmSkeleton>
      <!-- /Rate Plan Loading -->

      <AmFormItem
        v-else
        :label="t('calendar.bookingForm.ratePlan')"
        :error="props.ratePlanError"
        :required="props.ratePlanRequired"
      >
        <AmSelect
          v-model="ratePlanId"
          :disabled="!isEditable('rate_plan_id')"
          filterable
          @update:model-value="handleRatePlanChange"
        >
          <AmOption
            v-if="props.showFlatOverrideOption"
            :label="t('calendar.bookingEdit.flatOverride')"
            :value="0"
          />
          <AmOption
            v-for="ratePlan in props.ratePlans"
            :key="ratePlan.id"
            :label="ratePlan.name"
            :value="ratePlan.id"
          />
        </AmSelect>
      </AmFormItem>
      <AmFormItem
        :label="t('calendar.bookingForm.rateForAllNights')"
        :error="props.nightlyOverrideError"
        :tooltip="t('calendar.bookingForm.rateForAllNightsTooltip')"
      >
        <AmInput
          v-model="nightlyOverride"
          :disabled="!isEditable('nightly_rate_override_cents')"
          type="money"
          allow-empty
          :money-options="getCurrencyInputOptions(props.currency)"
          @update:model-value="handleOverrideChange"
        />
      </AmFormItem>
    </div>

    <!-- Price Summary -->
    <CalendarBookingPriceSummary
      v-if="props.summaryState !== 'incomplete'"
      :adults="props.adults"
      :can-change-dates="props.canChangeDates"
      :children="props.children"
      :coupon="props.coupon"
      :error-code="props.errorCode"
      :error-message="props.errorMessage"
      :is-network-error="props.isNetworkError"
      :locale="props.locale"
      :result="props.result"
      :state="props.summaryState"
      :timezone="props.timezone"
      :violations="props.violations"
      @change-dates="emit('changeDates')"
      @retry="emit('retry')"
    />
    <!-- /Price Summary -->
  </div>
  <!-- /Pricing Fields -->
</template>

<script setup lang="ts">
import type {
  BookingPreviewViolation,
  CalendarBookingCoupon,
  CalendarBookingEditableField,
  CalendarBookingPricePreview,
  CalendarRatePlanOption,
} from '@ameliastay/shared'

const props = withDefaults(
  defineProps<{
    adults: number
    canChangeDates?: boolean
    children: number
    /** Coupon the edited booking keeps (AMST-432); the Add booking dialog passes none. */
    coupon?: CalendarBookingCoupon | null
    currency: string
    editableFields?: CalendarBookingEditableField[] | null
    errorCode?: string
    errorMessage?: string
    isLoadingRatePlans: boolean
    isNetworkError?: boolean
    locale: string
    nightlyOverrideError?: string
    ratePlanError?: string
    ratePlanRequired?: boolean
    ratePlans: CalendarRatePlanOption[]
    result: CalendarBookingPricePreview | null
    showFlatOverrideOption?: boolean
    summaryState: 'incomplete' | 'loading' | 'ready' | 'error'
    timezone: string
    violations?: BookingPreviewViolation[]
  }>(),
  {
    canChangeDates: false,
    coupon: null,
    editableFields: null,
    errorCode: '',
    errorMessage: '',
    isNetworkError: false,
    nightlyOverrideError: '',
    ratePlanError: '',
    ratePlanRequired: true,
    showFlatOverrideOption: false,
    violations: () => [],
  },
)

const emit = defineEmits<{
  changeDates: []
  nightlyOverrideChange: []
  ratePlanChange: []
  retry: []
}>()

const ratePlanId = defineModel<number | null>('ratePlanId', { required: true })
const nightlyOverride = defineModel<number | null>('nightlyOverride', { required: true })
const { t } = useI18n()
const { getCurrencyInputOptions } = utilPrice()

const isEditable = (field: CalendarBookingEditableField) =>
  props.editableFields === null || props.editableFields.includes(field)

const handleRatePlanChange = () => {
  if (props.showFlatOverrideOption && (ratePlanId.value ?? 0) > 0) {
    nightlyOverride.value = null
  }
  emit('ratePlanChange')
}

const handleOverrideChange = () => {
  if (props.showFlatOverrideOption && nightlyOverride.value && nightlyOverride.value > 0) {
    ratePlanId.value = 0
  }
  emit('nightlyOverrideChange')
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-pricing-fields {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  &__skeleton-select {
    display: block;
    width: 100%;
    height: 40px;
    border-radius: 8px;
  }

  // Mobile
  @media (max-width: 640px) {
    &__grid {
      grid-template-columns: 1fr;
    }
  }
}
</style>
