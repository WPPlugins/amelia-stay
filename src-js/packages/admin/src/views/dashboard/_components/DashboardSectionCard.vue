<template>
  <section class="amst-dashboard-card">
    <!-- Header -->
    <header v-if="props.title" class="amst-dashboard-card__header">
      <div class="amst-dashboard-card__title-wrap">
        <h2 class="amst-dashboard-card__title medium-18">{{ props.title }}</h2>
        <AmBadge v-if="props.count !== undefined" color="dusk" size="s">
          {{ props.count }}
        </AmBadge>
      </div>
      <slot name="action" />
    </header>
    <!-- /Header -->

    <slot />
  </section>
</template>

<script setup lang="ts">
const props = defineProps<{
  count?: number
  title?: string
}>()
</script>

<style scoped lang="scss">
// Card
.amst-dashboard-card {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 24px;
  background: var(--theme-ground-level-1-foreground);
  border: 0;
  border-radius: 12px;
  box-shadow: var(--shadow-sheet);

  // Dark
  @include dark {
    box-shadow: none;
  }

  // Header
  &__header,
  &__title-wrap {
    display: flex;
    align-items: center;
  }

  &__header {
    min-width: 0;
    gap: 12px;
    justify-content: space-between;
  }

  &__title-wrap {
    min-width: 0;
    gap: 8px;
  }

  &__title {
    margin: 0;
    color: var(--map-base-yankees-text-0);
  }

  // Mobile
  @container dashboard (max-width: 767px) {
    gap: 16px;
    padding: 16px;
  }
}
</style>
