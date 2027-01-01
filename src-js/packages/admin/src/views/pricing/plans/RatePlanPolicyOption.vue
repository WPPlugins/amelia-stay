<template>
  <!-- Policy Option -->
  <div class="amst-policy-option am-flex am-flex-direction-column am-gap-4 am-min-width-0">
    <div class="am-flex am-align-items-center am-gap-8">
      <span class="regular-14 amst-policy-option__name">{{ policy.name }}</span>
      <AmBadge v-if="policy.is_default" color="purple" size="s">{{
        t('bookingPolicies.default')
      }}</AmBadge>
    </div>
    <RatePlanPolicyTerms :policy="policy" />
  </div>
  <!-- /Policy Option -->
</template>
<script setup lang="ts">
import type { BookingPolicy } from '@ameliastay/shared'
import RatePlanPolicyTerms from './RatePlanPolicyTerms.vue'
const { t } = useI18n()
defineProps<{ policy: BookingPolicy }>()
</script>
<style scoped lang="scss">
.amst-policy-option {
  text-align: start;
  white-space: normal;
  // Name
  &__name {
    min-width: 0;
    overflow-wrap: anywhere;
  }
}
</style>
