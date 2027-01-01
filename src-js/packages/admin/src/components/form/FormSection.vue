<template>
  <!-- Form Section -->
  <div class="amst-form-section">
    <slot />
  </div>
  <!-- /Form Section -->
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    mobilePadding?: string
    tabletAndUpPadding?: string
  }>(),
  {
    mobilePadding: '24px 16px',
    tabletAndUpPadding: '24px',
  },
)
</script>

<style scoped lang="scss">
// Form Section
.amst-form-section {
  border-radius: 8px;
  border: 1px solid var(--map-base-danube-stroke--2);
  padding: v-bind('props.mobilePadding');

  // Tablet & Up
  @include tablet-and-up {
    padding: v-bind('props.tabletAndUpPadding');
  }
}
</style>
