<template>
  <div class="amst-filter-button">
    <AmBadge
      v-if="activeFiltersNumber"
      class="amst-filter-button__badge"
      :style="{
        backgroundColor: 'var(--map-brand-primary-fill-0)',
        color: 'var(--primitive-white)',
      }"
      size="s"
    >
      {{ activeFiltersNumber }}
    </AmBadge>
    <AmButtonAction
      native-type="button"
      priority="secondary"
      icon-start="filter"
      :class="{ 'is-active': props.active }"
      :aria-label="props.label"
      :aria-expanded="props.expanded"
      @click="emit('click')"
    />
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  activeFiltersNumber: number
  active: boolean
  label?: string
  expanded?: boolean
}>()

const emit = defineEmits(['click'])
</script>

<style scoped lang="scss">
// Filter Button
.amst-filter-button {
  position: relative;

  // Preserve the option-button selected appearance with a non-submitting button.
  :deep(.am-button-action.is-active .am-button-action__icon-start) {
    fill: var(--map-brand-primary-symbol-1);
    stroke: var(--map-brand-primary-symbol-1);
  }
  :deep(.am-button-action.is-active .am-button-action__transition) {
    opacity: 0.16;
    fill: var(--theme-ground-level-2-background);
  }

  // Badge
  &__badge {
    position: absolute;
    top: -8px;
    right: -8px;
    z-index: 2;
  }
}
</style>
