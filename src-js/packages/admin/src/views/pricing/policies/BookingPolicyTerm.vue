<template>
  <!-- Policy Term -->
  <span class="amst-policy-term regular-14" :class="`is-${term.tone}`" :title="term.text"
    ><span
      v-if="['success', 'warning', 'error'].includes(term.tone)"
      class="amst-policy-term__dot"
      aria-hidden="true"
    /><span class="am-text-cut">{{ term.text }}</span></span
  >
  <!-- /Policy Term -->
</template>
<script setup lang="ts">
import type { PolicyTerm } from './bookingPolicies'
defineProps<{ term: PolicyTerm }>()
</script>
<style scoped lang="scss">
.amst-policy-term {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  white-space: nowrap;
  // Fee status
  &.is-muted {
    color: var(--theme-main-text--1);
  }
  &__dot {
    width: 6px;
    height: 6px;
    flex: 0 0 6px;
    border-radius: 50%;
  }
  &.is-success &__dot {
    background: var(--map-status-success-symbol-0);
  }
  &.is-warning &__dot {
    background: var(--map-status-warning-symbol-0);
  }
  &.is-error &__dot {
    background: var(--map-status-error-symbol-0);
  }
}
</style>
