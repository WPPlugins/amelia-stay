<template>
  <!-- Guest Registration -->
  <SettingsCard
    :title="t('property.general.registration')"
    :description="t('property.general.registrationDescription')"
  >
    <AmSwitch
      :model-value="draft.collect_guest_id_documents"
      :title="t('property.general.collectDocuments')"
      :description="t('property.general.collectDocumentsDescription')"
      :aria-label="t('property.general.collectDocuments')"
      @update:model-value="update('collect_guest_id_documents', $event)"
    />
    <!-- Booking Form -->
    <div v-if="draft.collect_guest_id_documents" class="amst-property-general__grid">
      <div class="am-flex am-flex-direction-column am-gap-6">
        <AmFormItem :label="t('property.general.bookingForm')">
          <AmSelect
            :model-value="draft.guest_id_document_booking_form"
            full-width
            :clearable="false"
            @update:model-value="update('guest_id_document_booking_form', $event)"
          >
            <AmOption
              v-for="mode in modes"
              :key="mode.value"
              :value="mode.value"
              :label="mode.label"
            />
          </AmSelect>
        </AmFormItem>
        <span class="regular-12 text-secondary">{{
          t('property.general.bookingFormDescription')
        }}</span>
      </div>
    </div>
    <!-- /Booking Form -->
  </SettingsCard>
  <!-- /Guest Registration -->
</template>
<script setup lang="ts">
import type { GeneralSectionProps } from '../propertyGeneralForm'
import SettingsCard from '@admin/views/settings/_components/SettingsCard.vue'
defineProps<GeneralSectionProps>()
const { t } = useI18n()
const modes = computed(() =>
  ['off', 'optional', 'required'].map((value) => ({
    value,
    label: t('property.general.documentMode' + value),
  })),
)
</script>
