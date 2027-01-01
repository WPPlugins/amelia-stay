<template>
  <!-- Tax Preview -->
  <div class="amst-tax-preview am-flex am-flex-direction-column am-gap-16">
    <!-- Preview Header -->
    <span v-if="showTitle" class="medium-16">{{ t('pricing.tax.form.preview') }}</span>
    <!-- /Preview Header -->

    <!-- Preview Inputs -->
    <div v-if="editable" class="amst-tax-preview__inputs">
      <!-- Accommodation Subtotal -->
      <AmFormItem
        class="amst-tax-preview__inputs__full"
        :label="t('pricing.tax.form.accommodationSubtotal')"
        force-has-value
      >
        <AmInput
          v-model="accommodationSubtotalMoneyModel"
          type="money"
          :money-options="getCurrencyInputOptions(currentProperty?.baseCurrency)"
        />
      </AmFormItem>
      <!-- /Accommodation Subtotal -->

      <!-- Nights -->
      <AmFormItem :label="t('pricing.tax.form.nights')" force-has-value>
        <AmInputNumber
          :model-value="previewForm?.nights ?? 1"
          :min="1"
          :step="1"
          step-strictly
          full-width
          @update:model-value="emitPreviewField('nights', positiveInteger($event, 1))"
        />
      </AmFormItem>
      <!-- /Nights -->

      <!-- Accommodation Type -->
      <AmFormItem :label="t('pricing.tax.form.accommodationType')">
        <AmSelect
          :model-value="previewForm?.accommodationTypeId ?? null"
          clearable
          full-width
          :loading="isLoadingAccommodationTypes"
          @update:model-value="
            emitPreviewField('accommodationTypeId', optionalPositiveInteger($event))
          "
          @clear="emitPreviewField('accommodationTypeId', null)"
        >
          <AmOption
            v-for="accommodationType in accommodationTypes"
            :key="accommodationType.id"
            :value="accommodationType.id"
            :label="accommodationType.name"
          />
        </AmSelect>
      </AmFormItem>
      <!-- /Accommodation Type -->

      <!-- Adults -->
      <AmFormItem :label="t('pricing.tax.form.adults')" force-has-value>
        <AmInputNumber
          :model-value="previewForm?.adultCount ?? 1"
          :min="1"
          :step="1"
          step-strictly
          full-width
          @update:model-value="emitPreviewField('adultCount', positiveInteger($event, 1))"
        />
      </AmFormItem>
      <!-- /Adults -->

      <!-- Children -->
      <AmFormItem :label="t('pricing.tax.form.children')" force-has-value>
        <AmInputNumber
          :model-value="previewForm?.childCount ?? 0"
          :min="0"
          :step="1"
          step-strictly
          full-width
          @update:model-value="emitPreviewField('childCount', positiveInteger($event, 0))"
        />
      </AmFormItem>
      <!-- /Children -->

      <!-- Starts At -->
      <AmFormItem :label="t('pricing.tax.form.startsAt')">
        <AmDatePicker
          :model-value="previewForm?.startsAt ?? ''"
          value-format="YYYY-MM-DD"
          :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
          clearable
          :week-start="windowSettings.wordpress.startOfWeek"
          :disabled-date="disabledStartsAtDate"
          @update:model-value="emitPreviewField('startsAt', String($event || ''))"
        />
      </AmFormItem>
      <!-- /Starts At -->

      <!-- Ends At -->
      <AmFormItem :label="t('pricing.tax.form.endsAt')">
        <AmDatePicker
          :model-value="previewForm?.endsAt ?? ''"
          value-format="YYYY-MM-DD"
          :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
          clearable
          :week-start="windowSettings.wordpress.startOfWeek"
          :disabled-date="disabledEndsAtDate"
          @update:model-value="emitPreviewField('endsAt', String($event || ''))"
        />
      </AmFormItem>
      <!-- /Ends At -->
    </div>
    <!-- /Preview Inputs -->

    <!-- Preview Action -->
    <AmButtonAction
      v-if="editable && showApplyButton"
      type="border"
      :loading="loading"
      @click="emit('refresh')"
    >
      {{ t('common.apply') }}
    </AmButtonAction>
    <!-- /Preview Action -->

    <!-- Preview Skeleton -->
    <AmSkeleton v-if="loading">
      <template #template>
        <div class="amst-tax-preview__result am-flex am-flex-direction-column am-px-8">
          <!-- Skeleton Lines -->
          <div v-for="item in 3" :key="`line-${item}`" class="amst-tax-preview__row">
            <AmSkeletonItem class="amst-tax-preview__skeleton-row" />
          </div>
          <!-- /Skeleton Lines -->

          <!-- Skeleton Divider -->
          <div class="amst-tax-preview__divider" />
          <!-- /Skeleton Divider -->

          <!-- Skeleton Totals -->
          <div v-for="item in 4" :key="`total-${item}`" class="amst-tax-preview__row">
            <AmSkeletonItem class="amst-tax-preview__skeleton-row" />
          </div>
          <!-- /Skeleton Totals -->
        </div>
      </template>
    </AmSkeleton>
    <!-- /Preview Skeleton -->

    <!-- Preview Result -->
    <div
      v-else-if="result"
      class="amst-tax-preview__result am-flex am-flex-direction-column am-px-8"
    >
      <!-- Lines -->
      <template v-if="result.lines.length">
        <div v-for="line in result.lines" :key="line.rule_id" class="amst-tax-preview__row">
          <span class="regular-14 text-secondary">{{ line.rule_name }}</span>
          <span class="regular-14">{{ formatPreviewAmount(line.charge_amount) }}</span>
        </div>
      </template>
      <!-- /Lines -->

      <!-- No Lines -->
      <span v-else class="regular-14 text-secondary">
        {{ t('pricing.tax.form.noPreviewLines') }}
      </span>
      <!-- /No Lines -->

      <div class="amst-tax-preview__divider" />

      <!-- Totals -->
      <div class="amst-tax-preview__row">
        <span class="regular-14 text-secondary">{{
          t('pricing.tax.form.exclusiveTaxesTotal')
        }}</span>
        <span class="regular-14">{{ formatPreviewAmount(result.exclusive_taxes_total) }}</span>
      </div>
      <div class="amst-tax-preview__row">
        <span class="regular-14 text-secondary">{{
          t('pricing.tax.form.inclusiveTaxesTotal')
        }}</span>
        <span class="regular-14">{{ formatPreviewAmount(result.inclusive_taxes_total) }}</span>
      </div>
      <div class="amst-tax-preview__row">
        <span class="regular-14 text-secondary">{{ t('pricing.tax.form.feesTotal') }}</span>
        <span class="regular-14">{{ formatPreviewAmount(result.fees_total) }}</span>
      </div>
      <div class="amst-tax-preview__row">
        <span class="medium-14">{{ t('pricing.tax.form.grandTotal') }}</span>
        <span class="medium-14">{{ formatPreviewAmount(result.grand_total) }}</span>
      </div>
      <!-- /Totals -->
    </div>
    <!-- /Preview Result -->
  </div>
  <!-- /Tax Preview -->
</template>

<script setup lang="ts">
import type { ChargePreviewResult } from '@ameliastay/shared'
import type { AccommodationTypeListItem } from '@ameliastay/shared'

interface ChargeManagePreviewState {
  accommodationSubtotal: string
  nights: number
  accommodationTypeId: number | null
  adultCount: number
  childCount: number
  startsAt: string
  endsAt: string
}

type PreviewFieldValue = string | number | null

interface Props {
  editable?: boolean
  loading: boolean
  previewForm?: ChargeManagePreviewState
  result: ChargePreviewResult | null
  isLoadingAccommodationTypes?: boolean
  accommodationTypes?: AccommodationTypeListItem[]
  showApplyButton?: boolean
  showTitle?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  editable: false,
  isLoadingAccommodationTypes: false,
  previewForm: undefined,
  accommodationTypes: () => [],
  showApplyButton: true,
  showTitle: true,
})

const emit = defineEmits<{
  previewField: [field: keyof ChargeManagePreviewState, value: PreviewFieldValue]
  refresh: []
}>()

const { formatPrice, getCurrencyInputOptions } = utilPrice()
const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const currentProperty = computed(() => windowSettings.value.currentProperty)

const accommodationSubtotalMoneyModel = computed({
  get: () => {
    const accommodationSubtotal = Number(props.previewForm?.accommodationSubtotal ?? 0)

    return Number.isFinite(accommodationSubtotal) ? accommodationSubtotal : 0
  },
  set: (value: string | number | null | undefined) => {
    emitPreviewField('accommodationSubtotal', String(value ?? ''))
  },
})

const positiveInteger = (value: string | number | null | undefined, fallback: number): number => {
  const numberValue = Number(value)

  return Number.isInteger(numberValue) && numberValue >= fallback ? numberValue : fallback
}

const optionalPositiveInteger = (
  value: string | number | boolean | object | null | undefined,
): number | null => {
  const numberValue = Number(value)

  return Number.isInteger(numberValue) && numberValue > 0 ? numberValue : null
}

const emitPreviewField = (field: keyof ChargeManagePreviewState, value: PreviewFieldValue) => {
  emit('previewField', field, value)
}

const formatPreviewAmount = (value: string): string =>
  formatPrice(Number(value), currentProperty.value?.baseCurrency)

const chargeApplicability = utilChargeApplicability()

const disabledStartsAtDate = (date: Date) =>
  chargeApplicability.isStartsAtDateDisabled(date, props.previewForm?.endsAt)

const disabledEndsAtDate = (date: Date) =>
  chargeApplicability.isEndsAtDateDisabled(date, props.previewForm?.startsAt)
</script>

<style scoped lang="scss">
// Tax Preview
.amst-tax-preview {
  align-self: stretch;

  // Inputs
  &__inputs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;

    // Full
    &__full {
      grid-column: 1 / -1;
    }
  }

  // Result
  &__result {
    gap: 8px;
  }

  // Row
  &__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 20px;
  }

  // Divider
  &__divider {
    height: 1px;
    background: var(--map-base-danube-stroke--2);
  }

  // Skeleton
  &__skeleton-row {
    width: 100%;
    height: 20px;
  }
}
</style>
