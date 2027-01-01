<template>
  <!-- Linked Rate Plans -->
  <DrawerSection>
    <div class="am-flex am-align-items-center am-gap-8">
      <AmIcon name="link-related" type="line" size="l" color="var(--map-base-danube-symbol-2)" />
      <h3 class="medium-14 am-m-0">{{ t('bookingPolicies.ratePlans') }}</h3>
      <AmBadge
        v-if="!loading && !error && linked.length"
        class="am-ml-auto"
        size="s"
        color="skyBlue"
        >{{ linked.length }}</AmBadge
      >
    </div>
    <!-- Loading and Error -->
    <AmSkeleton v-if="loading" animated :rows="3" />
    <div v-else-if="error" class="am-flex am-flex-direction-column am-gap-8" role="alert">
      <p class="regular-12 text-secondary am-m-0">{{ t('bookingPolicies.drawerPlansFailed') }}</p>
      <AmButtonAction type="border" priority="secondary" @click="load">{{
        t('bookingPolicies.retry')
      }}</AmButtonAction>
    </div>
    <!-- /Loading and Error -->
    <!-- Plan List -->
    <template v-else-if="linked.length">
      <div class="am-flex am-flex-direction-column">
        <button
          v-for="plan in linked"
          :key="plan.id"
          type="button"
          class="amst-policy-linked-plan am-flex am-align-items-center am-gap-12 am-py-10 am-px-8"
          :data-policy-plan="plan.id"
          @click="emit('view', plan, plans)"
        >
          <span
            class="amst-policy-linked-plan__text am-flex am-flex-direction-column am-gap-2 am-min-width-0"
          >
            <span class="medium-14">{{ plan.name }}</span>
            <span class="regular-12 text-secondary">{{
              policyPlanMeta(plan, plans, property.baseCurrency, locale, t, formatPrice)
            }}</span>
          </span>
          <AmBadge :color="plan.status === 'active' ? 'leaf' : 'purple'" size="s">{{
            t(`bookingPolicies.${plan.status}`)
          }}</AmBadge>
          <AmIcon
            name="arrow-right"
            category="arrows"
            type="outline"
            size="l"
            color="var(--map-base-danube-symbol-2)"
          />
        </button>
      </div>
      <p class="regular-12 text-secondary am-m-0">
        {{
          t(
            policy.is_default
              ? 'bookingPolicies.drawerDefaultPlansNote'
              : 'bookingPolicies.drawerPlansNote',
          )
        }}
      </p>
    </template>
    <p v-else class="regular-12 text-secondary am-m-0">{{ t('bookingPolicies.drawerNoPlans') }}</p>
    <!-- /Plan List -->
  </DrawerSection>
  <!-- /Linked Rate Plans -->
</template>
<script setup lang="ts">
import { createApiClient, listRatePlans } from '@ameliastay/shared'
import type { BookingPolicy, RatePlan } from '@ameliastay/shared'
import type { CurrentPropertySettings } from '@admin/types/window-settings'
import { policyRatePlans, policyPlanMeta } from './bookingPolicyDetails'
const { t, locale } = useI18n()
const { formatPrice } = utilPrice()
const props = defineProps<{ policy: BookingPolicy; property: CurrentPropertySettings }>()
const emit = defineEmits<{ view: [RatePlan, RatePlan[]] }>()
const plans = ref<RatePlan[]>([])
const loading = ref(true)
const error = ref(false)
const linked = computed(() => policyRatePlans(props.policy, plans.value))
onUnmounted(() => {
  generation++
})
let generation = 0
const load = async () => {
  const current = ++generation
  loading.value = true
  error.value = false
  plans.value = []
  try {
    const result = await listRatePlans(createApiClient(), props.property.id)
    if (current === generation) plans.value = result
  } catch {
    if (current === generation) error.value = true
  } finally {
    if (current === generation) loading.value = false
  }
}
watch(() => props.property.id, load, { immediate: true })
</script>
<style scoped lang="scss">
.amst-policy-linked-plan {
  width: 100%;
  border: 0;
  border-top: 1px solid var(--map-base-danube-stroke--2);
  background: none;
  color: var(--theme-main-text-0);
  text-align: start;
  cursor: pointer;
  // Plan text
  &__text {
    flex: 1;
    overflow-wrap: anywhere;
  }
  &:hover {
    background: var(--map-base-danube-fill--3);
  }
  &:focus-visible {
    outline: 2px solid var(--map-brand-primary-symbol-0);
  }
}
</style>
