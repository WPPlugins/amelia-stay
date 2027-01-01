<template>
  <!-- Tax Calculation Form -->
  <AmForm class="amst-tax-manage-form" :model="form" @submit.prevent>
    <!-- Calculation Basis -->
    <AmFormItem :label="t('pricing.tax.form.type')">
      <AmSelect :model-value="form.chargeType" @update:model-value="setChargeType(String($event))">
        <AmOption
          value="percentage_of_accommodation"
          :label="t('pricing.tax.types.percentageOfAccommodation')"
        />
        <AmOption value="flat_per_booking" :label="t('pricing.tax.types.flatPerBooking')" />
        <AmOption value="flat_per_person" :label="t('pricing.tax.types.flatPerPerson')" />
        <AmOption
          value="flat_per_person_per_night"
          :label="t('pricing.tax.types.flatPerPersonPerNight')"
        />
        <AmOption
          value="flat_per_accommodation_night"
          :label="t('pricing.tax.types.flatPerAccommodationNight')"
        />
        <AmOption
          value="flat_per_accommodation"
          :label="t('pricing.tax.types.flatPerAccommodation')"
        />
      </AmSelect>
    </AmFormItem>
    <!-- /Calculation Basis -->

    <!-- Amount -->
    <AmFormItem
      v-if="!isPerPerson"
      :label="amountLabel"
      :error="errors.amount"
      required
      force-has-value
    >
      <!-- Percentage Amount -->
      <AmInputNumber
        v-if="form.chargeType === 'percentage_of_accommodation'"
        :model-value="percentageAmount"
        :min="0.01"
        :max="100"
        :step="0.1"
        full-width
        @update:model-value="setAmountValue"
        @change="touchField('amount')"
        @blur="touchField('amount')"
      />
      <!-- /Percentage Amount -->

      <!-- Flat Amount -->
      <AmInput
        v-else
        v-model="amountMoneyModel"
        type="money"
        :money-options="getCurrencyInputOptions(currentCurrency)"
        @blur="touchField('amount')"
      />
      <!-- /Flat Amount -->
    </AmFormItem>
    <!-- /Amount -->

    <!-- Per Person Amounts -->
    <template v-if="isPerPerson">
      <!-- Adult Amount -->
      <div class="amst-tax-manage-form__per-person-row">
        <AmFormItem
          :label="t('pricing.tax.form.adultAmount')"
          :error="errors.adultAmount"
          :required="form.appliesToAdults"
        >
          <AmInput
            v-model="adultAmountMoneyModel"
            type="money"
            :money-options="getCurrencyInputOptions(currentCurrency)"
            :disabled="!form.appliesToAdults"
            @blur="touchField('adultAmount')"
          />
        </AmFormItem>

        <!-- Adults Toggle -->
        <div class="amst-tax-manage-form__per-person-row__toggle">
          <AmCheckbox
            :model-value="form.appliesToAdults"
            :disabled="isAdultsToggleDisabled"
            @update:model-value="setAppliesToAdults(Boolean($event))"
          >
            <span class="medium-16">{{ t('pricing.tax.form.applyToAdults') }}</span>
          </AmCheckbox>
        </div>
        <!-- /Adults Toggle -->
      </div>
      <!-- /Adult Amount -->

      <!-- Child Amount -->
      <div class="amst-tax-manage-form__per-person-row">
        <AmFormItem
          :label="t('pricing.tax.form.childAmount')"
          :error="errors.childAmount"
          :required="form.appliesToChildren"
        >
          <AmInput
            v-model="childAmountMoneyModel"
            type="money"
            :money-options="getCurrencyInputOptions(currentCurrency)"
            :disabled="!form.appliesToChildren"
            @blur="touchField('childAmount')"
          />
        </AmFormItem>

        <!-- Children Toggle -->
        <div class="amst-tax-manage-form__per-person-row__toggle">
          <AmCheckbox
            :model-value="form.appliesToChildren"
            :disabled="isChildrenToggleDisabled"
            @update:model-value="setAppliesToChildren(Boolean($event))"
          >
            <span class="medium-16">{{ t('pricing.tax.form.applyToChildren') }}</span>
          </AmCheckbox>
        </div>
        <!-- /Children Toggle -->
      </div>
      <!-- /Child Amount -->
    </template>
    <!-- /Per Person Amounts -->

    <!-- Percentage Base -->
    <AmFormItem
      v-if="
        form.kind === 'tax' &&
        form.chargeType === 'percentage_of_accommodation' &&
        !form.isInclusive
      "
      :label="t('pricing.tax.form.percentageBase')"
    >
      <AmSelect v-model="form.percentageBase">
        <AmOption
          value="gross_accommodation"
          :label="t('pricing.tax.form.percentageBases.gross')"
        />
        <AmOption value="net_accommodation" :label="t('pricing.tax.form.percentageBases.net')" />
      </AmSelect>
    </AmFormItem>
    <!-- /Percentage Base -->

    <!-- Advanced Percentage -->
    <FormSection
      v-if="form.kind === 'tax' && form.chargeType === 'percentage_of_accommodation'"
      mobile-padding="16px"
      tablet-and-up-padding="16px"
      class="amst-tax-manage-form__switch-section"
    >
      <!-- Inclusive -->
      <AmSwitch
        :model-value="form.isInclusive"
        :title="t('pricing.tax.form.inclusive')"
        :tooltip="t('pricing.tax.form.inclusiveTooltip')"
        @update:model-value="setInclusive(Boolean($event))"
      />
      <!-- /Inclusive -->
    </FormSection>
    <!-- /Advanced Percentage -->

    <!-- Compound -->
    <FormSection
      v-if="
        form.kind === 'tax' &&
        form.chargeType === 'percentage_of_accommodation' &&
        !form.isInclusive
      "
      mobile-padding="16px"
      tablet-and-up-padding="16px"
      class="amst-tax-manage-form__switch-section"
    >
      <!-- Compound -->
      <AmSwitch
        :model-value="form.isCompound"
        :title="t('pricing.tax.form.compound')"
        :tooltip="t('pricing.tax.form.compoundTooltip')"
        @update:model-value="setFieldValue('isCompound', Boolean($event))"
      />
      <!-- /Compound -->
    </FormSection>
    <!-- /Compound -->
  </AmForm>
  <!-- /Tax Calculation Form -->
</template>

<script setup lang="ts">
import { AmSwitch } from 'amelia-booking-ui'
import type { ChargeType } from '@ameliastay/shared'
import FormSection from '@admin/components/form/FormSection.vue'
import { useChargeManageStore } from '@admin/stores/pages/pricing/chargeManageStore'

const { getCurrencyInputOptions } = utilPrice()
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const chargeManageStore = useChargeManageStore()
const { errors, form } = storeToRefs(chargeManageStore)
const { holdField, setFieldValue, touchField } = chargeManageStore

const currentCurrency = computed(() => windowSettings.value.currentProperty?.baseCurrency)

const amountLabel = computed(() =>
  form.value.chargeType === 'percentage_of_accommodation'
    ? t('pricing.tax.form.percentage')
    : t('pricing.tax.form.amount'),
)
const isPerPerson = computed(() =>
  ['flat_per_person', 'flat_per_person_per_night'].includes(form.value.chargeType),
)

const percentageAmount = computed(() => {
  const amount = Number(form.value.amount)

  return Number.isFinite(amount) && amount > 0 ? amount : 10
})

const toMoneyModelValue = (value: string): number => {
  const amount = Number(value)

  return Number.isFinite(amount) ? amount : 0
}

const amountMoneyModel = computed({
  get: () => toMoneyModelValue(form.value.amount),
  set: (value: string | number | null | undefined) => {
    setFieldValue('amount', String(value ?? ''))
    holdField('amount')
  },
})

const adultAmountMoneyModel = computed({
  get: () => toMoneyModelValue(form.value.adultAmount),
  set: (value: string | number | null | undefined) => {
    setFieldValue('adultAmount', String(value ?? ''))
    holdField('adultAmount')
  },
})

const childAmountMoneyModel = computed({
  get: () => toMoneyModelValue(form.value.childAmount),
  set: (value: string | number | null | undefined) => {
    setFieldValue('childAmount', String(value ?? ''))
    holdField('childAmount')
  },
})

const isAdultsToggleDisabled = computed(
  () => form.value.appliesToAdults && !form.value.appliesToChildren,
)

const isChildrenToggleDisabled = computed(
  () => form.value.appliesToChildren && !form.value.appliesToAdults,
)

const setChargeType = (value: string) => {
  const advancedTypes: ChargeType[] = [
    'flat_per_person',
    'flat_per_person_per_night',
    'flat_per_accommodation_night',
    'flat_per_accommodation',
  ]
  const nextType = advancedTypes.includes(value as ChargeType)
    ? (value as ChargeType)
    : value === 'flat_per_booking'
      ? 'flat_per_booking'
      : 'percentage_of_accommodation'

  setFieldValue('chargeType', nextType)
  setFieldValue('amount', nextType === 'percentage_of_accommodation' ? '10' : '')
  setFieldValue('isInclusive', false)
  setFieldValue('isCompound', false)
  setFieldValue('percentageBase', 'gross_accommodation')
}

const setAmountValue = (value: number | undefined) => {
  const amount = Number(value)

  setFieldValue('amount', Number.isFinite(amount) && amount > 0 ? String(amount) : '10')
  holdField('amount')
}

const setInclusive = (value: boolean) => {
  setFieldValue('isInclusive', value)

  if (value) {
    setFieldValue('isCompound', false)
    setFieldValue('percentageBase', 'gross_accommodation')
  }
}

const setAppliesToAdults = (value: boolean) => {
  if (!value && !form.value.appliesToChildren) {
    return
  }

  setFieldValue('appliesToAdults', value)
  // The switch turns the amount's rule on or off; show its result at once.
  touchField('adultAmount')
}

const setAppliesToChildren = (value: boolean) => {
  if (!value && !form.value.appliesToAdults) {
    return
  }

  setFieldValue('appliesToChildren', value)
  touchField('childAmount')
}
</script>

<style scoped lang="scss">
// Tax Manage Form
.amst-tax-manage-form {
  // Switch Section
  &__switch-section {
    grid-column: 1 / -1;
  }

  // Per Person Row
  &__per-person-row {
    display: flex;
    flex-direction: column;
    gap: 12px;

    // Tablet & Up
    @include tablet-and-up {
      grid-column: span 2;
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      align-items: center;
      column-gap: 16px;
    }

    // Toggle
    &__toggle {
      display: flex;
      align-items: center;
      min-height: 40px;
    }
  }
}
</style>
