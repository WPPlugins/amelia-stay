<template>
  <!-- Stay Rules -->
  <SettingsCard
    :title="t('property.general.stayRules')"
    :description="t('property.general.stayRulesDescription')"
  >
    <div class="amst-property-general__grid">
      <AmFormItem
        v-for="field in timeFields"
        :key="field"
        :label="t('property.general.' + field)"
        required
        :error="errors[field]"
      >
        <AmSelect
          :model-value="draft[field]"
          full-width
          :clearable="false"
          @update:model-value="update(field, $event ?? '')"
          @blur="blur(field)"
        >
          <AmOption v-for="time in times[field]" :key="time" :value="time" :label="time" />
        </AmSelect>
      </AmFormItem>
    </div>
    <AmSwitch
      :model-value="draft.auto_assign_room_on_confirmation"
      :title="t('property.general.autoAssign')"
      :description="t('property.general.autoAssignDescription')"
      :aria-label="t('property.general.autoAssign')"
      @update:model-value="update('auto_assign_room_on_confirmation', $event)"
    />
  </SettingsCard>
  <!-- /Stay Rules -->
</template>
<script setup lang="ts">
import { generalTimeOptions } from '../propertyGeneralForm'
import type { GeneralSectionProps } from '../propertyGeneralForm'
import SettingsCard from '@admin/views/settings/_components/SettingsCard.vue'
const timeFields = ['check_in_time', 'check_out_time'] as const
const props = defineProps<
  GeneralSectionProps & {
    savedTimes: Pick<GeneralSectionProps['draft'], (typeof timeFields)[number]>
  }
>()
const times = computed(() => ({
  check_in_time: generalTimeOptions(props.savedTimes.check_in_time),
  check_out_time: generalTimeOptions(props.savedTimes.check_out_time),
}))
const { t } = useI18n()
</script>
