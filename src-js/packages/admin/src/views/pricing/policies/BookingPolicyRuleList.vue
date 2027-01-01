<template>
  <!-- Rule List -->
  <div class="am-flex am-flex-direction-column am-gap-8">
    <div
      v-for="rule in rules"
      :key="rule.days"
      class="amst-policy-details-rule am-flex am-align-items-center am-gap-8"
    >
      <span class="amst-policy-details-rule__dot" :class="`is-${rule.tone}`" aria-hidden="true" />
      <span class="amst-policy-details-rule__window regular-12">{{ rule.window }}</span>
      <span class="amst-policy-details-rule__fee medium-14">{{ rule.fee }}</span>
    </div>
  </div>
  <!-- /Rule List -->
</template>
<script setup lang="ts">
import type { PolicyDetailRule } from './bookingPolicyDetails'
defineProps<{ rules: PolicyDetailRule[] }>()
</script>
<style scoped lang="scss">
.amst-policy-details-rule {
  min-height: 20px;
  // Fee indicator
  &__dot {
    flex: 0 0 8px;
    height: 8px;
    border-radius: 50%;
    &.is-success {
      background: var(--map-status-success-symbol-1);
    }
    &.is-warning {
      background: var(--map-status-warning-symbol-0);
    }
    &.is-error {
      background: var(--map-status-error-symbol-0);
    }
  }
  &__window {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
  }
  &__fee {
    max-width: 55%;
    text-align: end;
    overflow-wrap: anywhere;
  }
}
</style>
