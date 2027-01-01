<template>
  <div class="amst-calendar-change-comparison am-flex am-flex-direction-column am-gap-8">
    <span class="regular-12 text-secondary">{{ props.label }}</span>
    <div class="amst-calendar-change-comparison__values am-flex am-align-items-center am-gap-12">
      <!-- Before -->
      <div
        class="amst-calendar-change-comparison__value am-flex am-flex-direction-column am-gap-4 am-px-12 am-py-6 text-secondary"
        :aria-label="t('calendar.changeDialog.before')"
        role="group"
      >
        <span
          :class="props.beforeDetail ? 'medium-16 text-secondary' : 'regular-14 text-secondary'"
          >{{ props.before }}</span
        >
        <span v-if="props.beforeDetail" class="regular-14 text-secondary">{{
          props.beforeDetail
        }}</span>
      </div>
      <!-- /Before -->
      <span class="medium-16 text-secondary" aria-hidden="true">→</span>
      <!-- After -->
      <div
        class="amst-calendar-change-comparison__value amst-calendar-change-comparison__value--after am-flex am-flex-direction-column am-gap-4 am-px-12 am-py-6"
        :aria-label="t('calendar.changeDialog.after')"
        role="group"
      >
        <span :class="props.afterDetail ? 'medium-16' : 'medium-14'">{{ props.after }}</span>
        <span v-if="props.afterDetail" class="regular-14">{{ props.afterDetail }}</span>
      </div>
      <!-- /After -->
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  label: string
  before: string
  after: string
  beforeDetail?: string
  afterDetail?: string
}>()
const { t } = useI18n()
</script>

<style scoped lang="scss">
.amst-calendar-change-comparison {
  // Change Values
  &__value {
    min-width: 0;
    overflow-wrap: anywhere;
    border-radius: 8px;
  }
  &__value--after {
    background: var(--map-accent-purple-fill--4);
  }
  &__values > span {
    flex-shrink: 0;
  }

  // Mobile
  @media (max-width: 480px) {
    &__values {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 16px minmax(0, 1fr);
      gap: 4px;
    }
  }
}
</style>
