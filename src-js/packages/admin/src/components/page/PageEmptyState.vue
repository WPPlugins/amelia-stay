<template>
  <div class="amst-page-empty-state">
    <div>
      <EmptyState />
    </div>
    <div class="amst-page-empty-state__text">
      <span class="medium-18">{{ props.title }}</span>
      <span v-if="props.subtitle" class="amst-page-empty-state__text__subtitle regular-14">
        {{ props.subtitle }}
      </span>
    </div>
    <slot name="actionButton" />
  </div>
</template>

<script setup lang="ts">
import EmptyState from '@admin/assets/images/empty-state/empty-state.svg?component'

interface Props {
  title: string
  subtitle?: string
}

const props = withDefaults(defineProps<Props>(), {
  subtitle: '',
})
</script>

<style scoped lang="scss">
// Page Empty State
.amst-page-empty-state {
  display: flex;
  padding: 24px 0;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 24px;
  align-self: stretch;

  // Tablet & Up
  @include tablet-and-up {
    padding: 24px;
  }

  // Text
  &__text {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    text-align: center;

    // Subtitle
    &__subtitle {
      color: var(--theme-main-text--1);
    }
  }
}
</style>

<style lang="scss">
// Page Empty State
.amst-page-empty-state {
  // Icon
  svg {
    // Color 1
    path[class*='fill-color-1'],
    rect[class*='fill-color-1'] {
      fill: var(--theme-main-danube--1);
    }

    // Color 2
    path[class*='fill-color-2'],
    rect[class*='fill-color-2'] {
      fill: var(--theme-main-danube-2);
    }

    // Color 3
    path[class*='fill-color-3'],
    rect[class*='fill-color-3'] {
      fill: var(--theme-main-danube-0);
    }

    // Color 4
    path[class*='fill-color-4'],
    rect[class*='fill-color-4'] {
      fill: var(--theme-main-danube-5);
    }

    // Primary
    path[class*='fill-color-primary'],
    rect[class*='fill-color-primary'] {
      fill: var(--map-brand-primary-fill-0);
    }
  }
}
</style>
