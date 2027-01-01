<template>
  <!-- Contact -->
  <SettingsCard
    :title="t('property.general.contact')"
    :description="t('property.general.contactDescription')"
  >
    <div class="amst-property-general__grid">
      <AmFormItem :label="t('property.general.contact_email')" :error="errors.contact_email">
        <AmInput
          :model-value="draft.contact_email"
          autocomplete="email"
          @update:model-value="update('contact_email', $event ?? '')"
          @blur="blur('contact_email')"
        />
      </AmFormItem>
      <AmFormItem :label="t('property.general.contact_phone')" :error="errors.contact_phone">
        <AmInput
          v-if="plainPhone"
          :model-value="draft.contact_phone"
          autocomplete="tel"
          @update:model-value="update('contact_phone', $event ?? '')"
          @blur="blur('contact_phone')"
        />
        <AmPhoneInput
          v-else
          :key="phoneKey"
          :model-value="draft.contact_phone"
          :default-country="draft.country_code"
          :auto-default-country="false"
          @input="emit('phoneText', ($event.target as HTMLInputElement).value)"
          @update="emit('phoneValid', $event.isValid)"
          @update:model-value="update('contact_phone', $event ?? '')"
          @focusout="blur('contact_phone')"
        />
      </AmFormItem>
      <AmFormItem :label="t('property.general.website_url')" :error="errors.website_url">
        <AmInput
          :model-value="draft.website_url"
          autocomplete="url"
          @update:model-value="update('website_url', $event ?? '')"
          @blur="blur('website_url')"
        />
      </AmFormItem>
    </div>
  </SettingsCard>
  <!-- /Contact -->
</template>
<script setup lang="ts">
import { canDisplayGuestPhone } from '@ameliastay/shared'
import type { GeneralSectionProps } from '../propertyGeneralForm'
import SettingsCard from '@admin/views/settings/_components/SettingsCard.vue'
const props = defineProps<GeneralSectionProps & { phoneKey: number; phoneSeed: string }>()
const emit = defineEmits<{ phoneText: [string]; phoneValid: [boolean] }>()
const { t } = useI18n()
const plainPhone = computed(() => !canDisplayGuestPhone(props.phoneSeed))
</script>
