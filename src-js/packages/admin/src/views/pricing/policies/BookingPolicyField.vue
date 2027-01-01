<template>
  <!-- Policy Field -->
  <div class="amst-policy-field">
    <AmFormItem :label="label" :error="error" :required="required" :force-has-value="value !== ''">
      <!-- Counter -->
      <div v-if="counter" class="amst-policy-counter" :style="{ '--unit-width': `${unitWidth}px` }">
        <AmInputNumber
          :model-value="value === '' ? Number.NaN : Number(value)"
          :min="0"
          :max="counterMax"
          :precision="0"
          :step="1"
          :disabled="disabled"
          :aria-label="inputLabel ?? label"
          :aria-invalid="!!error"
          :class="{ 'has-unit': unit }"
          full-width
          @update:model-value="value = $event == null ? '' : String($event)"
          @blur="emit('blur')"
        />
        <span
          v-if="unit"
          ref="counterUnit"
          class="amst-policy-counter__unit regular-12 text-secondary"
          aria-hidden="true"
          >{{ unit }}</span
        >
      </div>
      <!-- /Counter -->
      <AmInput
        v-else
        v-model="value"
        :disabled="disabled"
        :maxlength="maxlength"
        :inputmode="numeric ? 'decimal' : 'text'"
        :aria-label="inputLabel ?? label"
        :aria-labelledby="labelledBy ? `${labelledBy} ${unitId}` : undefined"
        :aria-required="required || undefined"
        :aria-invalid="!!error"
        :aria-describedby="error ? errorId : undefined"
        @blur="emit('blur')"
      >
        <template v-if="prefix" #prefix>
          <span class="regular-16" aria-hidden="true">{{ prefix }}</span>
        </template>
        <template v-if="unit" #suffix>
          <span :id="unitId" class="regular-12 text-secondary">{{ unit }}</span>
        </template> </AmInput
      ><span v-if="error" :id="errorId" class="amst-policy-field-error" role="alert">{{
        error
      }}</span></AmFormItem
    >
    <span v-if="hint && !error" class="amst-policy-field-hint regular-12">{{ hint }}</span>
  </div>
  <!-- /Policy Field -->
</template>
<script setup lang="ts">
import { AmInput } from '@admin/components/form/slottedDsComponents'
import { useElementSize } from '@vueuse/core'

const errorId = useId()
const unitId = useId()
defineProps<{
  label: string
  inputLabel?: string
  prefix?: string
  labelledBy?: string
  unit?: string
  error?: string
  required?: boolean
  disabled?: boolean
  numeric?: boolean
  counter?: boolean
  counterMax?: number
  maxlength?: number
  hint?: string
}>()
const emit = defineEmits<{ blur: [] }>()
const value = defineModel<string>({ required: true })
const counterUnit = useTemplateRef('counterUnit')
const { width: unitWidth } = useElementSize(counterUnit)
</script>

<style scoped>
.amst-policy-field {
  min-width: 0;
}
.amst-policy-counter {
  position: relative;
  width: 100%;
}
.amst-policy-counter__unit {
  position: absolute;
  inset-inline-end: 48px;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
}
.amst-policy-counter :deep(.has-unit .el-input__inner) {
  padding-inline-end: calc(var(--unit-width) + 12px);
}
.amst-policy-field-hint {
  box-sizing: border-box;
  margin-top: 2px;
  display: block;
  width: 100%;
  padding: 6px 8px;
  border-radius: 8px;
  background: var(--theme-main-danube-o10);
}
.amst-policy-field-error {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip-path: inset(50%);
}
</style>
