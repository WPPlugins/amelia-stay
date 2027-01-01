<template>
  <!-- Address -->
  <SettingsCard
    :title="t('property.general.address')"
    :description="t('property.general.addressDescription')"
  >
    <div class="amst-property-general__grid">
      <AmFormItem
        v-for="field in fields"
        :key="field.key"
        :label="t('property.general.' + field.key)"
        :error="errors[field.key]"
      >
        <AmInput
          :model-value="draft[field.key]"
          :maxlength="field.max"
          @update:model-value="update(field.key, $event ?? '')"
          @blur="blur(field.key)"
        />
      </AmFormItem>
      <AmFormItem :label="t('property.general.country_code')" required :error="errors.country_code">
        <AmSelect
          :model-value="draft.country_code"
          filterable
          full-width
          @update:model-value="update('country_code', $event ?? '')"
          @blur="blur('country_code')"
        >
          <AmOption
            v-for="country in countries"
            :key="country.value"
            :label="country.label"
            :value="country.value"
            :icon="country.icon ?? undefined"
            icon-category="flags"
          >
            <!-- Country Name -->
            <span class="am-text-cut">{{ country.label }}</span>
            <!-- /Country Name -->
          </AmOption>
        </AmSelect>
      </AmFormItem>
    </div>
  </SettingsCard>
  <!-- /Address -->
</template>
<script setup lang="ts">
import type { GeneralSectionProps } from '../propertyGeneralForm'
import SettingsCard from '@admin/views/settings/_components/SettingsCard.vue'
const fields = [
  { key: 'address_line_1', max: 255 },
  { key: 'address_line_2', max: 255 },
  { key: 'city', max: 100 },
  { key: 'postal_code', max: 20 },
  { key: 'state_province', max: 100 },
] as const
const props = defineProps<GeneralSectionProps>()
const { t, locale } = useI18n()
const { getCountryOptions } = utilCountry()
const countries = computed(() =>
  getCountryOptions(locale.value.replace('_', '-'), [props.draft.country_code]),
)
</script>
