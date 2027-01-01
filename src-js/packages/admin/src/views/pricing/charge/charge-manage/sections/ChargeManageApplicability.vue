<template>
  <!-- Tax Applicability Form -->
  <AmForm class="amst-tax-manage-form" :model="form" @submit.prevent>
    <!-- Accommodation Types -->
    <div class="amst-tax-manage-form__option-row">
      <!-- Accommodation Types Select -->
      <AmFormItem :label="t('pricing.tax.form.accommodationTypes')">
        <AmMultipleSelect
          v-model="selectedAccommodationTypeIds"
          :options="accommodationTypeOptions"
          :disabled="form.appliesToAllAccommodationTypes"
          :loading="isLoadingAccommodationTypes"
          :clearable="!form.appliesToAllAccommodationTypes"
          :closable-tags="!form.appliesToAllAccommodationTypes"
          collapse-tags
          collapse-tags-tooltip
          filterable
        />
      </AmFormItem>
      <!-- /Accommodation Types Select -->

      <!-- All Accommodation Types Toggle -->
      <div class="amst-tax-manage-form__option-row__toggle">
        <AmCheckbox
          :model-value="form.appliesToAllAccommodationTypes"
          @update:model-value="setAllAccommodationTypes(Boolean($event))"
        >
          <span class="medium-16">{{ t('pricing.tax.form.allAccommodationTypes') }}</span>
        </AmCheckbox>
      </div>
      <!-- /All Accommodation Types Toggle -->
    </div>
    <!-- /Accommodation Types -->

    <!-- Max Nights -->
    <div class="amst-tax-manage-form__option-row">
      <!-- Max Nights Input -->
      <AmFormItem
        :label="t('pricing.tax.form.maxNightsCharged')"
        :error="errors.maxNightsCharged"
        force-has-value
      >
        <AmInputNumber
          :model-value="optionalNumberValue(form.maxNightsCharged)"
          :disabled="!form.maxNightsEnabled"
          :min="1"
          :step="1"
          step-strictly
          full-width
          @update:model-value="setOptionalNumberField('maxNightsCharged', $event)"
          @change="touchField('maxNightsCharged')"
          @blur="touchField('maxNightsCharged')"
        />
      </AmFormItem>
      <!-- /Max Nights Input -->

      <!-- Max Nights Toggle -->
      <div class="amst-tax-manage-form__option-row__toggle">
        <AmCheckbox
          :model-value="form.maxNightsEnabled"
          @update:model-value="setMaxNightsEnabled(Boolean($event))"
        >
          <span class="medium-16">{{ t('pricing.tax.form.maxNightsEnabled') }}</span>
        </AmCheckbox>
      </div>
      <!-- /Max Nights Toggle -->
    </div>
    <!-- /Max Nights -->

    <!-- Exemption -->
    <div class="amst-tax-manage-form__option-row">
      <!-- Exemption Input -->
      <AmFormItem
        :label="t('pricing.tax.form.exemptionMinNights')"
        :error="errors.exemptionMinNights"
        force-has-value
      >
        <AmInputNumber
          :model-value="optionalNumberValue(form.exemptionMinNights)"
          :disabled="!form.exemptionEnabled"
          :min="1"
          :step="1"
          step-strictly
          full-width
          @update:model-value="setOptionalNumberField('exemptionMinNights', $event)"
          @change="touchField('exemptionMinNights')"
          @blur="touchField('exemptionMinNights')"
        />
      </AmFormItem>
      <!-- /Exemption Input -->

      <!-- Exemption Toggle -->
      <div class="amst-tax-manage-form__option-row__toggle">
        <AmCheckbox
          :model-value="form.exemptionEnabled"
          @update:model-value="setExemptionEnabled(Boolean($event))"
        >
          <span class="medium-16">{{ t('pricing.tax.form.exemptionEnabled') }}</span>
        </AmCheckbox>
      </div>
      <!-- /Exemption Toggle -->
    </div>
    <!-- /Exemption -->

    <!-- Dates -->
    <AmFormItem :label="t('pricing.tax.form.startsAt')" :error="errors.startsAt">
      <AmDatePicker
        :model-value="form.startsAt"
        value-format="YYYY-MM-DD"
        :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
        clearable
        :week-start="windowSettings.wordpress.startOfWeek"
        :disabled-date="disabledStartsAtDate"
        @update:model-value="setDateField('startsAt', $event)"
      />
    </AmFormItem>
    <AmFormItem :label="t('pricing.tax.form.endsAt')" :error="errors.endsAt">
      <AmDatePicker
        :model-value="form.endsAt"
        value-format="YYYY-MM-DD"
        :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
        clearable
        :week-start="windowSettings.wordpress.startOfWeek"
        :disabled-date="disabledEndsAtDate"
        @update:model-value="setDateField('endsAt', $event)"
      />
    </AmFormItem>
    <!-- /Dates -->
  </AmForm>
  <!-- /Tax Applicability Form -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, listAllAccommodationTypes } from '@ameliastay/shared'
import type { AccommodationTypeListItem } from '@ameliastay/shared'
import type { MultiSelectOption } from 'amelia-booking-ui'
import { useChargeManageStore } from '@admin/stores/pages/pricing/chargeManageStore'

type AccommodationTypeSelectValue = string | number | object

const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const chargeManageStore = useChargeManageStore()
const { errors, form } = storeToRefs(chargeManageStore)
const { holdField, setFieldValue, touchField } = chargeManageStore

const accommodationTypes = ref<AccommodationTypeListItem[]>([])
const isLoadingAccommodationTypes = shallowRef(false)
let lastAccommodationTypesRequestId = 0

const currentPropertyId = computed(() => windowSettings.value.currentProperty?.id ?? null)

const accommodationTypeOptions = computed<MultiSelectOption[]>(() =>
  accommodationTypes.value.map((accommodationType) => ({
    label: accommodationType.name,
    value: accommodationType.id,
  })),
)

const normalizeSelectedAccommodationTypeIds = (
  values: AccommodationTypeSelectValue[],
): number[] => {
  const ids = values
    .map((value) => {
      if (typeof value === 'number') {
        return value
      }

      if (typeof value === 'string') {
        return Number(value)
      }

      return Number.NaN
    })
    .filter((value) => Number.isInteger(value) && value > 0)

  return [...new Set(ids)]
}

const selectedAccommodationTypeIds = computed<AccommodationTypeSelectValue[]>({
  get: () => form.value.accommodationTypeIds,
  set: (values) => {
    setFieldValue('accommodationTypeIds', normalizeSelectedAccommodationTypeIds(values))
  },
})

const optionalNumberValue = (value: string) => {
  const numberValue = Number(value)

  return Number.isFinite(numberValue) && numberValue > 0 ? numberValue : 1
}

const setOptionalNumberField = (
  field: 'exemptionMinNights' | 'maxNightsCharged',
  value: string | number | null | undefined,
) => {
  const numberValue = Number(value)

  setFieldValue(field, Number.isFinite(numberValue) && numberValue > 0 ? String(numberValue) : '')
  holdField(field)
}

// A picked date has no typing phase: both bounds show their rules at once.
const setDateField = (field: 'startsAt' | 'endsAt', value: unknown) => {
  setFieldValue(field, String(value || ''))
  touchField(field)
}

// A switched-on limit starts from the value its input shows, so the shown and the saved value
// agree; the limit's rule is shown at once.
const setLimitEnabled = (
  toggle: 'exemptionEnabled' | 'maxNightsEnabled',
  field: 'exemptionMinNights' | 'maxNightsCharged',
  value: boolean,
) => {
  setFieldValue(toggle, value)
  setFieldValue(field, value ? String(optionalNumberValue(form.value[field])) : '')
  touchField(field)
}

const setExemptionEnabled = (value: boolean) => {
  setLimitEnabled('exemptionEnabled', 'exemptionMinNights', value)
}

const setMaxNightsEnabled = (value: boolean) => {
  setLimitEnabled('maxNightsEnabled', 'maxNightsCharged', value)
}

const setAllAccommodationTypes = (value: boolean) => {
  setFieldValue('appliesToAllAccommodationTypes', value)

  if (value) {
    setFieldValue('accommodationTypeIds', [])
  }
}

const chargeApplicability = utilChargeApplicability()

const disabledStartsAtDate = (date: Date) =>
  chargeApplicability.isStartsAtDateDisabled(date, form.value.endsAt)

const disabledEndsAtDate = (date: Date) =>
  chargeApplicability.isEndsAtDateDisabled(date, form.value.startsAt)

const fetchAccommodationTypes = async () => {
  if (!currentPropertyId.value) {
    accommodationTypes.value = []
    return
  }

  lastAccommodationTypesRequestId += 1
  const requestId = lastAccommodationTypesRequestId

  isLoadingAccommodationTypes.value = true

  try {
    const fetchedAccommodationTypes = await listAllAccommodationTypes(
      createApiClient(),
      currentPropertyId.value,
      { order: 'asc' },
    )

    if (requestId === lastAccommodationTypesRequestId) {
      accommodationTypes.value = fetchedAccommodationTypes
    }
  } catch (caught) {
    if (requestId === lastAccommodationTypesRequestId) {
      accommodationTypes.value = []
      AmMessage({
        message: t('pricing.tax.messages.accommodationTypesLoadFailed'),
        type: 'error',
      })
    }

    console.error(caught)
  } finally {
    if (requestId === lastAccommodationTypesRequestId) {
      isLoadingAccommodationTypes.value = false
    }
  }
}

watch(
  currentPropertyId,
  () => {
    void fetchAccommodationTypes()
  },
  { immediate: true },
)
</script>

<style scoped lang="scss">
// Tax Manage Form
.amst-tax-manage-form {
  // Option Row
  &__option-row {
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
      min-height: 24px;

      // Tablet & Up
      @include tablet-and-up {
        min-height: 40px;
      }
    }
  }
}
</style>
