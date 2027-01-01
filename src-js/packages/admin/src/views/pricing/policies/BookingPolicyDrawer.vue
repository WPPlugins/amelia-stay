<template>
  <!-- Policy Drawer -->
  <AmDrawer
    v-model="visible"
    class="amst-policy-drawer"
    :title="t('bookingPolicies.singular')"
    @closed="emit('close')"
  >
    <template #headerActions>
      <BookingPolicyActions
        v-if="canManage"
        :policy="policy"
        context="drawer"
        @edit="emit('edit')"
        @default="emit('default')"
        @delete="emit('delete')"
      />
    </template>
    <div class="am-flex am-flex-direction-column">
      <!-- Payment Summary -->
      <DrawerSection>
        <div class="am-flex am-align-items-center am-justify-content-between am-gap-12">
          <h2 class="amst-policy-drawer__name medium-18 am-m-0">{{ policy.name }}</h2>
          <AmBadge v-if="policy.is_default" color="purple" size="d">{{
            t('bookingPolicies.default')
          }}</AmBadge>
        </div>
        <div class="amst-policy-drawer__divider" />
        <dl class="amst-policy-drawer__definition regular-14 am-m-0">
          <dt class="text-secondary">{{ t('bookingPolicies.deposit') }}</dt>
          <dd class="am-m-0">
            {{ terms.deposit.text
            }}<span v-if="depositHint" class="regular-12 text-secondary am-mt-2">{{
              depositHint
            }}</span>
          </dd>
          <dt class="text-secondary">{{ t('bookingPolicies.balance') }}</dt>
          <dd class="am-m-0">{{ balance }}</dd>
        </dl>
        <template v-if="canManage">
          <div class="amst-policy-drawer__divider" />
          <div>
            <AmButtonAction type="border" @click="emit('edit')">{{
              t('bookingPolicies.editTitle')
            }}</AmButtonAction>
          </div>
        </template>
      </DrawerSection>
      <!-- /Payment Summary -->
      <BookingPolicyDrawerRules :policy="policy" />
      <BookingPolicyRatePlans
        :key="plansVersion"
        :policy="policy"
        :property="property"
        @view="viewPlan"
      />
    </div>
  </AmDrawer>
  <!-- /Policy Drawer -->
  <!-- Linked Plan Drawer -->
  <BookingPolicyPlanDrawer
    v-if="linkedPlan"
    :plan="linkedPlan.plan"
    :plans="linkedPlan.plans"
    :policies="policies ?? [policy]"
    :property="property"
    :can-manage="canManage"
    @close="closePlan"
    @deleted="plansVersion++"
  />
  <!-- /Linked Plan Drawer -->
</template>
<script setup lang="ts">
import type { BookingPolicy, RatePlan } from '@ameliastay/shared'
import type { CurrentPropertySettings } from '@admin/types/window-settings'
import { policyTerms } from './bookingPolicies'
import BookingPolicyActions from './BookingPolicyActions.vue'
import BookingPolicyDrawerRules from './BookingPolicyDrawerRules.vue'
import BookingPolicyRatePlans from './BookingPolicyRatePlans.vue'
import BookingPolicyPlanDrawer from './BookingPolicyPlanDrawer.vue'
const { t } = useI18n()
const props = defineProps<{
  policy: BookingPolicy
  property: CurrentPropertySettings
  canManage: boolean
  policies?: BookingPolicy[]
}>()
const emit = defineEmits<{ close: []; edit: []; default: []; delete: [] }>()
const visible = ref(true)
const linkedPlan = ref<{ plan: RatePlan; plans: RatePlan[] } | null>(null)
const plansVersion = ref(0)
const terms = computed(() => policyTerms(props.policy, t))
const depositHint = computed(() =>
  props.policy.deposit_type === 'none'
    ? ''
    : t(
        props.policy.deposit_type === 'percentage'
          ? 'bookingPolicies.drawerDepositPercent'
          : 'bookingPolicies.drawerCollected',
      ),
)
const balance = computed(() =>
  props.policy.deposit_type !== 'full_prepayment' &&
  props.policy.balance_due_days_before !== null &&
  props.policy.balance_due_days_before > 0
    ? t('bookingPolicies.drawerBalanceDays', { days: props.policy.balance_due_days_before })
    : terms.value.balance.text,
)
const viewPlan = (plan: RatePlan, plans: RatePlan[]) => {
  linkedPlan.value = { plan, plans }
}
const closePlan = async () => {
  const id = linkedPlan.value?.plan.id
  linkedPlan.value = null
  await nextTick()
  document.querySelector<HTMLElement>(`.amst-policy-drawer [data-policy-plan="${id}"]`)?.focus()
}
</script>
<style scoped lang="scss">
.amst-policy-drawer {
  // Summary
  &__name {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  &__divider {
    height: 1px;
    background: var(--map-base-danube-stroke--2);
  }
  &__definition {
    display: grid;
    grid-template-columns: minmax(0, 38%) minmax(0, 1fr);
    gap: 4px 12px;
    dd {
      text-align: end;
      overflow-wrap: anywhere;
      span {
        display: block;
      }
    }
  }
}
</style>
