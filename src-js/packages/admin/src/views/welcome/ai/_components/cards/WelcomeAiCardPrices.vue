<template>
  <div class="amst-welcome-ai-prices">
    <!-- Price Per Room Type: an unknown price is an empty required field, never 0 -->
    <div class="am-flex am-flex-direction-column am-gap-16">
      <AmFormItem
        v-for="row in local.prices"
        :key="row.room_type_id"
        :label="t('welcome.ai.card.pricePerNight', { name: row.name, currency })"
        :show-info="isPriceWrong(row)"
        :info-text="priceInfo(row)"
        info-type="error"
      >
        <AmInput
          v-model="row.price"
          inputmode="decimal"
          @beforeinput="refuseNonAmountInput"
          :aria-invalid="isPriceWrong(row) || undefined"
          :aria-describedby="isPriceWrong(row) ? `${fieldId}-${row.room_type_id}` : undefined"
        />
        <WelcomeAiFieldError
          v-if="isPriceWrong(row)"
          :id="`${fieldId}-${row.room_type_id}`"
          :text="priceInfo(row)"
        />
      </AmFormItem>
    </div>
    <!-- /Price Per Room Type -->

    <!-- Rate Plan Name -->
    <AmFormItem
      :label="t('welcome.fields.ratePlanName')"
      :show-info="!local.name.trim()"
      :info-text="t('welcome.validation.required')"
      info-type="error"
    >
      <AmInput
        v-model="local.name"
        :maxlength="RATE_PLAN_NAME_MAX"
        :aria-invalid="!local.name.trim() || undefined"
        :aria-describedby="local.name.trim() ? undefined : `${fieldId}-name`"
      />
      <WelcomeAiFieldError
        v-if="!local.name.trim()"
        :id="`${fieldId}-name`"
        :text="t('welcome.validation.required')"
      />
    </AmFormItem>
    <!-- /Rate Plan Name -->

    <!-- Weekend Uplift -->
    <AmSwitch
      v-model="local.weekend_uplift_enabled"
      :title="t('welcome.ai.card.weekendUplift')"
      :aria-label="t('welcome.ai.card.weekendUplift')"
      text-size="small"
    />
    <AmFormItem
      v-if="local.weekend_uplift_enabled"
      :label="t('welcome.fields.weekendUpliftPercent')"
      :show-info="!isWeekendUpliftValid(local)"
      :info-text="
        t('welcome.validation.range', { min: WEEKEND_UPLIFT_MIN, max: WEEKEND_UPLIFT_MAX })
      "
      info-type="error"
      force-has-value
    >
      <AmInputNumber
        :model-value="local.weekend_uplift_percent"
        :min="WELCOME_AI_STEPPERS.weekendUplift.min"
        :max="WELCOME_AI_STEPPERS.weekendUplift.max"
        full-width
        @update:model-value="local.weekend_uplift_percent = fromNumberField($event)"
      />
    </AmFormItem>
    <!-- /Weekend Uplift -->

    <!-- Minimum Nights -->
    <AmFormItem
      :label="t('welcome.fields.minNights')"
      :show-info="!isMinNightsValid(local)"
      :info-text="t('welcome.validation.range', { min: MIN_NIGHTS_MIN, max: MIN_NIGHTS_MAX })"
      info-type="error"
      force-has-value
    >
      <AmInputNumber
        :model-value="local.min_nights"
        :min="WELCOME_AI_STEPPERS.minNights.min"
        :max="WELCOME_AI_STEPPERS.minNights.max"
        full-width
        @update:model-value="local.min_nights = fromNumberField($event)"
      />
    </AmFormItem>
    <!-- /Minimum Nights -->

    <!-- Non-refundable Rate -->
    <AmSwitch
      v-model="local.non_refundable.enabled"
      :title="t('welcome.ai.card.nonRefundable')"
      :aria-label="t('welcome.ai.card.nonRefundable')"
      :description="t('welcome.ai.card.nonRefundableHint')"
      text-size="small"
    />
    <AmFormItem
      v-if="local.non_refundable.enabled"
      :label="t('welcome.fields.discountPercent')"
      :show-info="!isDiscountValid(local)"
      :info-text="
        t('welcome.validation.range', {
          min: NON_REFUNDABLE_DISCOUNT_MIN,
          max: NON_REFUNDABLE_DISCOUNT_MAX,
        })
      "
      info-type="error"
      force-has-value
    >
      <AmInputNumber
        :model-value="local.non_refundable.discount_percent"
        :min="WELCOME_AI_STEPPERS.discount.min"
        :max="WELCOME_AI_STEPPERS.discount.max"
        full-width
        @update:model-value="local.non_refundable.discount_percent = fromNumberField($event)"
      />
    </AmFormItem>
    <!-- /Non-refundable Rate -->
  </div>
</template>

<script setup lang="ts">
import type { WelcomeAiCardEmits, WelcomeAiCardProps } from '@admin/types/welcome'
import { useWelcomeAiCard } from '@admin/composables/useWelcomeAiCard'
import {
  fromNumberField,
  hasTooManyDecimals,
  isAmountText,
  isMoneyText,
  refuseNonAmountInput,
} from '@admin/utils/pages/welcome/utilWelcomeForm'
import {
  MIN_NIGHTS_MAX,
  MIN_NIGHTS_MIN,
  NON_REFUNDABLE_DISCOUNT_MAX,
  NON_REFUNDABLE_DISCOUNT_MIN,
  RATE_PLAN_NAME_MAX,
  WEEKEND_UPLIFT_MAX,
  WEEKEND_UPLIFT_MIN,
  arePricesComplete,
  isDiscountValid,
  isMinNightsValid,
  isPriceSet,
  isWeekendUpliftValid,
  toPricesForm,
  toPricesPatch,
  type WelcomeAiPriceRow,
} from './welcomeAiCardPrices'
import { WELCOME_AI_STEPPERS } from './welcomeAiStepper'
import WelcomeAiFieldError from './WelcomeAiFieldError.vue'

const props = defineProps<WelcomeAiCardProps>()
const emit = defineEmits<WelcomeAiCardEmits>()

/** Prefix of the ids that tie each field to its error message. */
const fieldId = useId()

const { t } = useI18n()

const { local } = useWelcomeAiCard({
  stepId: () => props.stepId,
  source: () => toPricesForm(props.draft),
  toPatch: toPricesPatch,
  validate: arePricesComplete,
  onChange: (patch) => emit('change', patch),
  onValidity: (valid) => emit('validity', valid),
})

const currency = computed(() => props.draft.currency)

const isPriceWrong = (row: WelcomeAiPriceRow) => !isMoneyText(row.price) || !isPriceSet(row)

const priceInfo = (row: WelcomeAiPriceRow) => {
  if (!row.price.trim()) {
    return t('welcome.validation.required')
  }

  if (!isAmountText(row.price)) {
    return t('welcome.validation.priceInvalid')
  }

  return hasTooManyDecimals(row.price)
    ? t('welcome.validation.amountDecimals')
    : t('welcome.validation.priceAboveZero')
}
</script>

<style scoped lang="scss">
// Prices Card
.amst-welcome-ai-prices {
  display: flex;
  flex-direction: column;
  gap: 18px;
}
</style>
