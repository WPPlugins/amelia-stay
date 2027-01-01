<template>
  <!-- Policy Terms -->
  <dl class="amst-policy-terms regular-12 am-m-0">
    <dt class="text-secondary">{{ t('bookingPolicies.payment') }}</dt>
    <dd class="am-m-0">{{ payment }}</dd>
    <dt class="text-secondary">{{ t('bookingPolicies.cancellation') }}</dt>
    <dd class="am-m-0">{{ cancellation }}</dd>
  </dl>
  <!-- /Policy Terms -->
</template>
<script setup lang="ts">
import type { BookingPolicy } from '@ameliastay/shared'
import { policyCancellationSummary, policyPaymentSummary } from '../policies/bookingPolicySummary'
const { t } = useI18n()
const props = defineProps<{ policy: BookingPolicy }>()
const payment = computed(() => policyPaymentSummary(props.policy, t))
const cancellation = computed(() => policyCancellationSummary(props.policy, t))
</script>
<style scoped lang="scss">
// Two labelled lines with a fixed label column
.amst-policy-terms {
  display: grid;
  grid-template-columns: 80px minmax(0, 1fr);
  gap: 4px 8px;
  min-width: 0;
  dd {
    overflow-wrap: anywhere;
  }
}
</style>
