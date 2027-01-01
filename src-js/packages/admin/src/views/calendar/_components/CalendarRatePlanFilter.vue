<template>
  <!-- Nightly Prices -->
  <div
    v-if="props.plans.length"
    class="amst-calendar-rate-plan-filter am-flex am-align-items-center"
  >
    <!-- Plan Selection -->
    <AmFilter
      v-if="props.plans.length > 1"
      :model-value="props.modelValue"
      type="fill"
      size="d"
      :searchable="false"
      :clearable="false"
      :disabled="props.disabled"
      :placeholder="t('calendar.filters.chooseRatePlan')"
      :options="options"
      @update:model-value="handleUpdate"
    />
    <!-- /Plan Selection -->
    <!-- Single Plan -->
    <span
      v-else
      class="amst-calendar-rate-plan-filter__name regular-14"
      :title="props.plans[0]?.name"
    >
      {{ props.plans[0]?.name }}
    </span>
    <!-- /Single Plan -->
  </div>
  <!-- /Nightly Prices -->
</template>

<script setup lang="ts">
import type { CalendarTimelineResponse } from '@ameliastay/shared'

const { t } = useI18n()

const props = defineProps<{
  plans: CalendarTimelineResponse['rate_plans']
  modelValue: number | null
  disabled?: boolean
}>()

const emit = defineEmits<{
  updateModelValue: [value: number]
}>()

const options = computed(() => props.plans.map((plan) => ({ value: plan.id, label: plan.name })))

const handleUpdate = (value: string | number | Array<string | number> | null) => {
  if (props.disabled || typeof value !== 'number' || value === props.modelValue) return
  if (props.plans.some((plan) => plan.id === value)) emit('updateModelValue', value)
}
</script>

<style scoped lang="scss">
.amst-calendar-rate-plan-filter {
  min-width: 0;
  max-width: 100%;

  // Plan Name
  &__name {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  // Filter Button
  :deep(.am-filter),
  :deep(.am-filter__button) {
    min-width: 0;
    max-width: 100%;
  }

  :deep(.am-filter__button__tag--with-label),
  :deep(.am-filter__button__placeholder) {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}
</style>
