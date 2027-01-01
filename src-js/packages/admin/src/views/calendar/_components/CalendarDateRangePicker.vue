<template>
  <div class="amst-calendar-date-range-picker" :title="props.label">
    <span class="amst-calendar-date-range-picker__label">{{ props.label }}</span>
    <AmDatePicker
      class="amst-calendar-date-range-picker__control"
      :aria-label="props.label"
      :model-value="props.modelValue"
      value-format="YYYY-MM-DD"
      prefix-icon=""
      :clearable="false"
      @update:model-value="handleChange"
    />
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  label: string
  modelValue: string
}>()

const emit = defineEmits<{
  updateModelValue: [value: string]
}>()

const handleChange = (value: string | number | Date | null) => {
  if (typeof value === 'string' && value) {
    emit('updateModelValue', value)
  }
}
</script>

<style scoped lang="scss">
.amst-calendar-date-range-picker {
  position: relative;
  flex: 1;
  min-width: 0;
  height: 40px;
  box-sizing: border-box;

  &__label {
    position: absolute;
    inset: 1px;
    z-index: 1;
    display: flex;
    align-items: center;
    padding: 0 12px;
    white-space: nowrap;
    overflow: hidden;
    color: var(--map-base-yankees-text-0);
    font-size: 16px;
    line-height: 22px;
    pointer-events: none;
  }

  &__control {
    position: absolute;
    inset: 0;
    width: 100%;
    z-index: 2;
    cursor: pointer;

    :deep(input) {
      opacity: 0;
      cursor: pointer;
    }
  }
}
</style>
