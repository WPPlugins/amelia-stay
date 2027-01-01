<template>
  <!-- Booking Conditions -->
  <div class="am-flex am-flex-direction-column am-gap-24">
    <RatePlanPolicySelect
      v-model="draft.policy"
      :policies="policies"
      :disabled="disabled"
      :can-open-policies="canOpenPolicies"
      :ready="policiesReady"
      @manage-policies="emit('managePolicies')"
    />
    <!-- Advance notice -->
    <div class="amst-plan-form-grid">
      <AmFormItem
        :label="t('ratePlans.advance')"
        :tooltip="t('ratePlans.advanceHint')"
        :error="errors.notice"
        ><AmInputNumber
          :model-value="draft.notice"
          :min="0"
          :precision="0"
          :disabled="disabled"
          full-width
          @update:model-value="setNotice"
          @change="emit('touch', 'notice')"
          @blur="emit('touch', 'notice')"
      /></AmFormItem>
      <AmSegmented
        v-model="draft.noticeUnit"
        :options="[
          { value: 'days', label: t('ratePlans.days') },
          { value: 'hours', label: t('ratePlans.hours') },
        ]"
        variant="d"
        full-width
        :disabled="disabled"
        :aria-label="t('ratePlans.advanceUnit')"
      />
    </div>
    <!-- /Advance notice -->
    <AmSwitch
      v-model="draft.active"
      :disabled="disabled"
      :title="t('ratePlans.active')"
      :description="t('ratePlans.activeHint')"
    />
    <AmSwitch
      v-model="draft.public"
      :disabled="disabled"
      :title="t('ratePlans.publicBooking')"
      :description="t('ratePlans.publicHint')"
    />
  </div>
  <!-- /Booking Conditions -->
</template>
<script setup lang="ts">
import { AmSwitch } from 'amelia-booking-ui'
import type { BookingPolicy } from '@ameliastay/shared'
import type { PlanDraft } from './ratePlans'
import RatePlanPolicySelect from './RatePlanPolicySelect.vue'
const { t } = useI18n()
withDefaults(
  defineProps<{
    policies: BookingPolicy[]
    errors: Record<string, string>
    disabled: boolean
    canOpenPolicies?: boolean
    policiesReady?: boolean
  }>(),
  { canOpenPolicies: false, policiesReady: true },
)
const emit = defineEmits<{
  managePolicies: []
  touch: [field: string]
  hold: [field: string]
}>()
const draft = defineModel<PlanDraft>({ required: true })
// A typed notice is held back until the field is left.
const setNotice = (value: number) => {
  draft.value.notice = value
  emit('hold', 'notice')
}
</script>
