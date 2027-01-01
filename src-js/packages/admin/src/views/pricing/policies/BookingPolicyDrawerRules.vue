<template>
  <!-- Cancellation Details -->
  <DrawerSection>
    <div class="am-flex am-align-items-center am-gap-8">
      <AmIcon name="details" type="line" size="l" color="var(--map-base-danube-symbol-2)" />
      <h3 class="medium-14 am-m-0">{{ t('bookingPolicies.cancellation') }}</h3>
    </div>
    <BookingPolicyRuleList :rules="rules" />
    <p class="regular-12 text-secondary am-m-0">
      {{ t('bookingPolicies.drawerCancellationNote') }}
    </p>
  </DrawerSection>
  <!-- /Cancellation Details -->
</template>
<script setup lang="ts">
import type { BookingPolicy } from '@ameliastay/shared'
import { policyDetailRules } from './bookingPolicyDetails'
import BookingPolicyRuleList from './BookingPolicyRuleList.vue'
const { t } = useI18n()
const props = defineProps<{ policy: BookingPolicy }>()
const rules = computed(() => policyDetailRules(props.policy, t))
</script>
