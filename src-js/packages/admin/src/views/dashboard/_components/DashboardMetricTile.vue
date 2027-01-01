<template>
  <!-- Metric -->
  <component
    :is="props.href ? 'a' : 'button'"
    class="amst-dashboard-metrics__item"
    :type="props.href ? undefined : 'button'"
    :href="props.href"
    @click="emit('select')"
  >
    <span class="amst-dashboard-metrics__label medium-14">
      <span class="amst-dashboard-metrics__icon" :class="`is-${props.metricKey}`">
        <AmIcon
          aria-hidden="true"
          :name="props.icon"
          size="s"
          outer-size="20px"
          :color="props.color"
        />
      </span>
      <span class="amst-dashboard-metrics__name">{{ props.label }}</span>
      <AmIcon
        aria-hidden="true"
        name="arrow-right"
        category="arrows"
        type="outline"
        size="s"
        outer-size="20px"
        color="var(--map-base-danube-symbol-2)"
      />
    </span>

    <span class="amst-dashboard-metrics__value medium-32">{{ props.value }}</span>
    <AmProgress
      :color="props.color"
      :percentage="props.progress"
      :show-text="false"
      :stroke-width="6"
    />
    <span class="amst-dashboard-metrics__detail regular-12 text-secondary">
      {{ props.detail }}
      <slot />
    </span>
  </component>
  <!-- /Metric -->
</template>

<script setup lang="ts">
// One metric tile of the dashboard row: a link when it has an href, otherwise a button.
const props = defineProps<{
  metricKey: string
  icon: string
  color: string
  label: string
  value: string
  progress: number
  detail: string
  href?: string
}>()

const emit = defineEmits<{
  select: []
}>()
</script>

<style scoped lang="scss">
// Metric tile
.amst-dashboard-metrics__item {
  display: flex;
  min-width: 0;
  box-sizing: border-box;
  flex-direction: column;
  align-items: stretch;
  gap: 8px;
  padding: 20px 24px;
  color: var(--map-base-yankees-text-0);
  text-align: left;
  text-decoration: none;
  cursor: pointer;
  background: var(--theme-ground-level-1-foreground);
  border: 0;
  border-radius: 12px;
  box-shadow: var(--shadow-sheet);

  // Dark
  @include dark {
    box-shadow: none;
  }

  // One hover and focus target for each complete metric.
  &:hover .amst-dashboard-metrics__label,
  &:focus-visible .amst-dashboard-metrics__label {
    color: var(--map-brand-primary-fill-0);
  }
  &:focus-visible {
    outline: 2px solid var(--map-brand-primary-fill-0);
    outline-offset: 2px;
  }

  :deep(.am-progress) {
    height: 6px;
  }
}

.amst-dashboard-metrics {
  &__label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--theme-main-text--1);
  }

  &__name {
    flex: 1;
    min-width: 0;
  }

  // Icon medallion
  &__icon {
    display: inline-flex;
    flex: none;
    padding: 6px;
    background: color-mix(in srgb, var(--map-brand-primary-fill-0) 10%, transparent);
    border-radius: 8px;

    &.is-inHouse {
      background: color-mix(in srgb, var(--map-status-success-symbol-0) 12%, transparent);
    }
  }

  // A word longer than the tile breaks instead of running past its edge.
  &__value {
    margin-top: 4px;
    overflow-wrap: break-word;
  }
}

// Mobile: the tile selector outranks WordPress admin's `body.wp-admin .medium-32`.
@container dashboard (max-width: 767px) {
  .amst-dashboard-metrics__item {
    padding: 16px;
  }
  .amst-dashboard-metrics__item .amst-dashboard-metrics__value {
    font-size: 24px;
    line-height: 32px;
  }
}
</style>
