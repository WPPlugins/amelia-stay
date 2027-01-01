<template>
  <!-- Housekeeping and Status -->
  <div class="amst-accommodation-status am-gap-row-20 am-gap-column-16">
    <AmFormItem
      :label="t('property.accommodations.fields.housekeeping')"
      :tooltip="t('property.accommodations.form.housekeepingHint')"
    >
      <AmSelect v-model="housekeeping">
        <AmOption
          v-for="option in housekeepingStatusLabelKeys"
          :key="option.value"
          :label="t(option.labelKey)"
          :value="option.value"
        />
      </AmSelect>
    </AmFormItem>
    <AmFormItem
      :label="t('property.accommodations.fields.status')"
      :tooltip="t('property.accommodations.form.statusHint')"
    >
      <AmSelect v-model="status">
        <AmOption
          v-for="option in lifecycleStatusLabelKeys"
          :key="option.value"
          :label="t(option.labelKey)"
          :value="option.value"
        />
      </AmSelect>
    </AmFormItem>
  </div>
  <!-- /Housekeeping and Status -->
</template>

<script setup lang="ts">
import type {
  AccommodationHousekeepingStatus,
  AccommodationLifecycleStatus,
} from '@ameliastay/shared'
import { housekeepingStatusLabelKeys, lifecycleStatusLabelKeys } from '../accommodationPresentation'

const housekeeping = defineModel<AccommodationHousekeepingStatus>('housekeeping', {
  required: true,
})
const status = defineModel<AccommodationLifecycleStatus>('status', { required: true })

const { t } = useI18n()
</script>

<style scoped lang="scss">
// Housekeeping and Status
.amst-accommodation-status {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));

  // Mobile
  @include mobile-only {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
