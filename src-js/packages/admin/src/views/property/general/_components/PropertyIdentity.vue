<template>
  <!-- Identity -->
  <SettingsCard
    :title="t('property.general.identity')"
    :description="t('property.general.identityDescription')"
  >
    <PropertyLogo
      :name="draft.name"
      :model-value="draft.logo_attachment_id"
      :error="errors.logo_attachment_id"
      @update:model-value="update('logo_attachment_id', $event)"
    />
    <div class="amst-property-general__grid">
      <AmFormItem
        class="amst-property-general__name"
        :label="t('property.general.name')"
        required
        :error="errors.name"
      >
        <AmInput
          :model-value="draft.name"
          :maxlength="200"
          @update:model-value="update('name', $event ?? '')"
          @blur="blur('name')"
        />
      </AmFormItem>
      <AmFormItem :label="t('property.general.type')" required :error="errors.type">
        <AmSelect
          :model-value="draft.type"
          full-width
          @update:model-value="update('type', $event)"
          @blur="blur('type')"
        >
          <AmOption
            v-for="type in PROPERTY_TYPES"
            :key="type"
            :value="type"
            :label="t('property.general.types.' + type)"
          />
        </AmSelect>
      </AmFormItem>
      <AmFormItem :label="t('property.general.star_rating')" :error="errors.star_rating">
        <AmSelect
          :model-value="draft.star_rating ?? 0"
          full-width
          @update:model-value="update('star_rating', $event || null)"
        >
          <AmOption :value="0" :label="t('property.general.noStars')" />
          <AmOption
            v-for="count in 5"
            :key="count"
            :value="count"
            :label="
              t(count === 1 ? 'property.general.oneStar' : 'property.general.stars', { count })
            "
          />
        </AmSelect>
      </AmFormItem>
      <AmFormItem
        class="amst-property-general__full"
        :label="t('property.general.description')"
        :error="errors.description"
      >
        <AmInput
          :model-value="draft.description"
          type="textarea"
          :rows="3"
          @update:model-value="update('description', $event ?? '')"
        />
      </AmFormItem>
    </div>
  </SettingsCard>
  <!-- /Identity -->
</template>
<script setup lang="ts">
import { PROPERTY_TYPES } from '@ameliastay/shared'
import type { GeneralSectionProps } from '../propertyGeneralForm'
import SettingsCard from '@admin/views/settings/_components/SettingsCard.vue'
import PropertyLogo from './PropertyLogo.vue'
defineProps<GeneralSectionProps>()
const { t } = useI18n()
</script>
