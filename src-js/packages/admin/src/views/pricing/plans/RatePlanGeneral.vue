<template>
  <!-- General -->
  <div class="am-flex am-flex-direction-column am-gap-24">
    <!-- Plan type -->
    <AmFormItem
      :label="t('ratePlans.type')"
      force-has-value
      :tooltip="typeLocked ? t('ratePlans.typeLocked') : t(`ratePlans.${draft.kind}Hint`)"
    >
      <AmSelect v-model="draft.kind" full-width :disabled="disabled || typeLocked">
        <AmOption
          v-for="kind in ['base', 'derived'] as const"
          :key="kind"
          :value="kind"
          :label="t(`ratePlans.${kind}`)"
        />
      </AmSelect>
    </AmFormItem>
    <!-- /Plan type -->
    <AmFormItem :label="t('ratePlans.planName')" :error="errors.name" required>
      <AmInput
        v-model="draft.name"
        maxlength="255"
        :disabled="disabled"
        @blur="emit('touch', 'name')"
      />
    </AmFormItem>
    <!-- Meal plan -->
    <AmFormItem
      :label="t('ratePlans.mealPlan')"
      force-has-value
      :tooltip="t('ratePlans.mealPlanHint')"
    >
      <AmSelect
        v-model="draft.mealPlan"
        full-width
        :disabled="disabled"
        @change="emit('chooseMealPlan')"
      >
        <AmOption
          v-for="choice in MEAL_PLAN_CHOICES"
          :key="choice"
          :value="choice"
          :label="t(MEAL_PLAN_LABEL_KEYS[choice])"
        />
      </AmSelect>
    </AmFormItem>
    <!-- /Meal plan -->
    <AmFormItem :label="t('ratePlans.description')">
      <AmInput v-model="draft.description" type="textarea" :rows="4" :disabled="disabled" />
    </AmFormItem>
  </div>
  <!-- /General -->
</template>
<script setup lang="ts">
import { MEAL_PLAN_CHOICES, MEAL_PLAN_LABEL_KEYS } from './ratePlans'
import type { PlanDraft } from './ratePlans'
const { t } = useI18n()
defineProps<{
  typeLocked: boolean
  errors: Record<string, string>
  disabled: boolean
}>()
const draft = defineModel<PlanDraft>({ required: true })
const emit = defineEmits<{ touch: [field: string]; hold: [field: string]; chooseMealPlan: [] }>()
</script>
