<template>
  <!-- Pricing Page -->
  <ViewPageLayout
    class="amst-pricing-page"
    :active-tab="activeTab"
    @tab-change="activeTab = $event"
  >
    <!-- Tabs -->
    <template #tabs>
      <AmTabPane v-for="tab in tabs" :key="tab" :name="tab" :label="t(`pricing.${tab}`)" />
    </template>
    <!-- /Tabs -->

    <!-- Pricing Configuration -->
    <RatePlansTab v-if="activeTab === 'plans'" />
    <BookingPoliciesTab v-else-if="activeTab === 'policies'" />
    <PricingChargeTab v-else-if="activeTab === 'taxes'" />
    <!-- /Pricing Configuration -->

    <!-- Calendar -->
    <div v-else class="amst-pricing-calendar-content">
      <RateCalendarTab />
    </div>
    <!-- /Calendar -->
  </ViewPageLayout>
  <!-- /Pricing Page -->
</template>

<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core'
import RateCalendarTab from './RateCalendarTab.vue'
import RatePlansTab from './plans/RatePlansTab.vue'
import BookingPoliciesTab from './policies/BookingPoliciesTab.vue'
import PricingChargeTab from './charge/PricingChargeTab.vue'

const tabs = computed(() => [
  'calendar',
  'plans',
  ...(window.ameliaStayAdmin?.bookingPolicyPermissions?.canRead ? ['policies'] : []),
  'taxes',
])
const { t } = useI18n()
const mobile = useMediaQuery('(max-width: 767px)')
const route = useRoute()
const router = useRouter()

const activeTab = computed({
  get: () => {
    if (route.path === '/policies') return 'policies'
    if (route.path === '/plans') return 'plans'
    if (route.path === '/taxes') return 'taxes'

    return 'calendar'
  },
  set: (value: string) => {
    void router.push(value !== 'calendar' && tabs.value.includes(value) ? `/${value}` : '/')
  },
})

provide(
  'pageTitle',
  computed(() => t(mobile.value ? `pricing.${activeTab.value}` : 'pricing.title')),
)
</script>

<style scoped lang="scss">
// Calendar
.amst-pricing-calendar-content {
  min-width: 0;

  // Mobile
  @include mobile-only {
    margin-inline: -16px;
  }
}
</style>
