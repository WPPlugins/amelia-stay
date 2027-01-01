<template>
  <!-- Drawer Section -->
  <div class="amst-drawer-section" :class="{ 'is-without-background': props.withoutBackground }">
    <slot />
  </div>
  <!-- /Drawer Section -->
</template>

<script setup lang="ts">
interface Props {
  withoutBackground?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  withoutBackground: false,
})
</script>

<style scoped lang="scss">
// Drawer Section
.amst-drawer-section {
  display: flex;
  flex-direction: column;
  gap: 16px;
  align-self: stretch;
  padding: 16px;
  margin-bottom: 16px;
  background: var(--theme-ground-level-2-foreground);

  // Tablet & Up
  @include tablet-and-up {
    border-radius: 16px;
    padding: 16px;
  }

  // Last Of Type
  &:last-of-type {
    @include tablet-and-up {
      margin-bottom: 0;
    }
  }

  // Not First Of Type
  &:not(:first-of-type) {
    // Mobile Only
    @include mobile-only {
      border-radius: 16px;
      margin: 0 16px 16px;
    }
  }

  // Without Background
  &.is-without-background {
    padding: 0;
    background: transparent;
  }
}
</style>
