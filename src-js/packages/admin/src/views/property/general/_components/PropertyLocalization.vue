<template>
  <!-- Localization -->
  <SettingsCard
    :title="t('property.general.localization')"
    :description="t('property.general.localizationDescription')"
  >
    <div class="amst-property-general__grid">
      <AmFormItem :label="t('property.general.timezone')" required :error="errors.timezone">
        <AmSelect
          :model-value="draft.timezone"
          filterable
          full-width
          @update:model-value="update('timezone', $event ?? '')"
          @blur="blur('timezone')"
        >
          <AmOption
            v-for="zone in zones"
            :key="zone.value"
            :value="zone.value"
            :label="zone.label"
          />
        </AmSelect>
      </AmFormItem>
      <AmFormItem
        :label="t('property.general.base_currency')"
        required
        :error="errors.base_currency"
      >
        <AmSelect
          :model-value="draft.base_currency"
          filterable
          full-width
          @update:model-value="update('base_currency', $event ?? '')"
          @blur="blur('base_currency')"
        >
          <AmOption
            v-for="currency in currencies"
            :key="currency.value"
            :value="currency.value"
            :label="currency.label"
            :icon="currency.icon"
            :icon-category="currency.icon ? 'flags' : undefined"
          >
            <div class="am-flex am-flex-grow am-justify-content-between am-gap-8">
              <span>{{ currency.label }}</span>
              <!-- Symbol: only where prices show one; otherwise it would repeat the code -->
              <span v-if="currency.symbol" class="amst-property-general__muted">{{
                currency.symbol
              }}</span>
              <!-- /Symbol -->
            </div>
          </AmOption>
        </AmSelect>
      </AmFormItem>
    </div>
    <!-- Warnings -->
    <AmAlert
      v-if="currencyChanged"
      type="warning"
      full-width
      :title="t('property.general.currencyWarningTitle')"
      :description="currencyDescription"
    />
    <AmAlert
      v-if="timezoneChanged"
      type="warning"
      full-width
      :title="t('property.general.timezoneWarningTitle')"
      :description="t('property.general.timezoneWarningBody')"
    />
    <!-- /Warnings -->
  </SettingsCard>
  <!-- /Localization -->
</template>
<script setup lang="ts">
import { currencyLabel } from '@ameliastay/shared'
import { currencyOptions, timeZoneOptions } from '@admin/utils/pages/welcome/utilWelcomeForm'
import type { GeneralSectionProps } from '../propertyGeneralForm'
import SettingsCard from '@admin/views/settings/_components/SettingsCard.vue'
const currencyCountries: Record<string, string> = {
  EUR: 'EU',
  XAF: 'CM',
  XCD: 'AG',
  XOF: 'SN',
  XPF: 'PF',
  ANG: 'CW',
}
const props = defineProps<
  GeneralSectionProps & {
    savedTimezone: string
    hasBookings: boolean
    currencyChanged: boolean
    timezoneChanged: boolean
  }
>()
const { t, locale } = useI18n()
const { getCountryFlagIcon } = utilCountry()
// The saved zone stays in the list after another one is picked, so the edit can be undone.
const zones = computed(() => {
  const values = new Set(timeZoneOptions(props.draft.timezone).map((choice) => choice.value))
  for (const zone of ['UTC', props.savedTimezone]) if (zone) values.add(zone)
  return [...values].map((value) => ({ value, label: value }))
})
const currencies = computed(() =>
  currencyOptions(locale.value).map((option) => ({
    ...option,
    icon:
      getCountryFlagIcon(currencyCountries[option.value] ?? option.value.slice(0, 2)) ?? undefined,
    // The symbol prices are shown with; most currencies have none and are shown by their code.
    symbol: currencyLabel(option.value) === option.value ? '' : currencyLabel(option.value),
  })),
)
const currencyDescription = computed(
  () =>
    t('property.general.currencyWarningBody') +
    (props.hasBookings ? ' ' + t('property.general.existingBookingCurrency') : ''),
)
</script>
