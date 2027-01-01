<template>
  <!-- Detail Row -->
  <div class="amst-plan-detail-row regular-14">
    <dt class="text-secondary">{{ label }}</dt>
    <dd class="am-m-0 medium-14 amst-plan-detail-row__value">
      <slot>{{ value }}</slot>
    </dd>
    <dd
      v-if="description"
      class="am-m-0 regular-12 text-secondary amst-plan-detail-row__description"
    >
      {{ description }}
    </dd>
    <dd v-if="$slots.details" class="am-m-0 amst-plan-detail-row__details">
      <slot name="details" />
    </dd>
  </div>
  <!-- /Detail Row -->
</template>
<script setup lang="ts">
defineProps<{ label: string; value?: string; description?: string }>()
</script>
<style scoped lang="scss">
// Detail row
.amst-plan-detail-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) fit-content(58%);
  gap: 4px 12px;
  align-items: center;
  overflow-wrap: anywhere;

  &:not(:last-child) {
    padding-bottom: 16px;
    border-bottom: 1px solid var(--theme-divider);
  }

  // Value and supporting text
  &__value {
    text-align: end;
  }
  &__description,
  &__details {
    grid-column: 1 / -1;
  }
  &__details {
    margin-top: 4px;
  }
}
</style>
