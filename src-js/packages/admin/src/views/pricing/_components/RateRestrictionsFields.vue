<template>
  <!-- Restrictions -->
  <div class="amst-rate-restrictions am-flex am-flex-direction-column am-gap-16">
    <RateStayRuleFields v-model="model" :derived="props.derived" :inherited="props.inherited" />
    <div class="amst-rate-los am-flex am-gap-12">
      <AmFormItem
        v-for="key in losKeys"
        :key="key"
        :label="t(`pricing.${key}`)"
        :tooltip="t('pricing.restrictionHint')"
        :show-info="props.inherited?.[key]"
        info-type="warning"
        :info-text="t('pricing.inheritedLosHint')"
        :error="props.errors?.[key]"
        @focusout="emit('touch', key)"
      >
        <AmSelect
          :model-value="value(key)"
          full-width
          @update:model-value="setLosAction(key, $event)"
        >
          <AmOption
            v-for="action in actions"
            :key="action"
            :value="action"
            :label="t(`pricing.${action}`)"
          />
        </AmSelect>
        <AmInputNumber
          v-if="model[key]?.action === 'set'"
          :step="1"
          step-strictly
          full-width
          :min="1"
          :max="STAY_LIMITS[key]"
          :model-value="losNumber(key)"
          :aria-label="t(`pricing.${key}`)"
          @update:model-value="setLos(key, $event)"
        />
      </AmFormItem>
    </div>
  </div>
  <!-- /Restrictions -->
</template>
<script setup lang="ts">
import type { PricingRestrictionEdits } from '@ameliastay/shared'
import { STAY_LIMITS } from '../rateEditorValidation'
import RateStayRuleFields from './RateStayRuleFields.vue'
const { t } = useI18n()
const props = defineProps<{
  derived: boolean
  inherited?: Record<keyof PricingRestrictionEdits, boolean>
  errors?: Partial<Record<'min_los' | 'max_los', string>>
}>()
const emit = defineEmits<{ touch: [field: 'min_los' | 'max_los'] }>()
const model = defineModel<PricingRestrictionEdits>({ required: true })
const losKeys = ['min_los', 'max_los'] as const
const actions = ['keep', 'set', 'clear'] as const
const value = (key: keyof typeof model.value) => model.value[key]?.action ?? 'keep'
const setLosAction = (key: 'min_los' | 'max_los', action: string) => {
  model.value = { ...model.value, [key]: action === 'set' ? { action, value: 1 } : { action } }
}
const losNumber = (key: 'min_los' | 'max_los') => {
  const rule = model.value[key]
  return rule?.action === 'set' ? rule.value : 1
}
const setLos = (key: 'min_los' | 'max_los', number: string | number) => {
  model.value = { ...model.value, [key]: { action: 'set', value: Number(number) } }
}
</script>
<style scoped lang="scss">
.amst-rate-restrictions {
  // Space for floating labels and the preview below the fields.
  > * {
    margin-top: 10px;
  }
  padding-bottom: 8px;
}

.amst-rate-los {
  // Space the action select and number input without additive margins.
  :deep(.el-form-item__content) {
    gap: 8px;
  }

  // Keep the complete floating label and its help icon visible.
  :deep(.has-value .el-form-item__label) {
    max-width: calc(100% - 32px);
  }
  > * {
    flex: 1;
    min-width: 0;
  }
}
</style>
