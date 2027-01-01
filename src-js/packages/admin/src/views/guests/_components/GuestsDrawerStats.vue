<template>
  <!-- Guest Stats -->
  <section class="amst-guests-drawer-stats">
    <div v-for="stat in statItems" :key="stat.label" class="amst-guests-drawer-stats__item">
      <span class="regular-12 text-secondary">{{ stat.label }}</span>
      <span class="medium-16">{{ stat.value }}</span>
    </div>
  </section>
  <!-- /Guest Stats -->
</template>

<script setup lang="ts">
import type { GuestStats } from '@ameliastay/shared'

interface Props {
  stats: GuestStats | undefined
}

const props = defineProps<Props>()

const { formatDate } = utilDateFormatter()
const { formatPrice } = utilPrice()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { t } = useI18n()

const statItems = computed(() => [
  {
    label: t('guests.drawer.totalStays'),
    value: String(props.stats?.total_stays ?? 0),
  },
  {
    label: t('guests.drawer.totalNights'),
    value: String(props.stats?.total_nights ?? 0),
  },
  {
    label: t('guests.drawer.totalSpend'),
    value:
      props.stats?.total_revenue == null
        ? t('common.emptyValue')
        : formatPrice(
            props.stats.total_revenue,
            windowSettings.value.currentProperty?.baseCurrency,
          ),
  },
  {
    label: t('guests.drawer.lastStay'),
    value: formatDate(props.stats?.last_stay_date),
  },
])
</script>

<style scoped lang="scss">
// Guests Drawer Stats
.amst-guests-drawer-stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;

  // Item
  &__item {
    min-height: 66px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    justify-content: center;
    background: var(--map-base-danube-fill--4);
    border-radius: 12px;
    padding: 12px;
    box-sizing: border-box;
    overflow: hidden;
  }

  // Mobile
  @include mobile-only {
    grid-template-columns: 1fr;
    gap: 16px;

    &__item {
      min-height: 48px;
      flex-direction: row;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
    }
  }
}
</style>
