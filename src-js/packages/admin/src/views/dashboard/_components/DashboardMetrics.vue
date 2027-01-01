<template>
  <!-- Metrics -->
  <section class="amst-dashboard-metrics" :aria-label="t('dashboard.metrics.title')">
    <!-- Metric -->
    <DashboardMetricTile
      v-for="metric in props.metrics"
      :key="metric.key"
      :metric-key="metric.key"
      :icon="metricIcons[metric.key]"
      :color="metricColor(metric.key)"
      :label="metricLabel(metric.key)"
      :value="metricValue(metric)"
      :progress="progress(metric)"
      :detail="metricDetail(metric)"
      @select="emit('select', metric.key)"
    >
      <template v-if="isProgressMetric(metric) && metric.nextArrival">
        ·
        <span :class="{ 'amst-dashboard-metrics__overdue': metric.nextArrival.overdue }">{{
          t(
            metric.nextArrival.overdue
              ? 'dashboard.metrics.arrivalOverdue'
              : 'dashboard.metrics.nextArrival',
            { time: metric.nextArrival.time },
          )
        }}</span>
      </template>
    </DashboardMetricTile>
    <!-- /Metric -->
  </section>
  <!-- /Metrics -->
</template>

<script setup lang="ts">
import type { DashboardMetric, DashboardProgressMetric } from '../dashboardTypes'
import DashboardMetricTile from './DashboardMetricTile.vue'

const props = defineProps<{
  metrics: DashboardMetric[]
}>()

const emit = defineEmits<{
  select: [key: DashboardMetric['key']]
}>()

const { t } = useI18n()

const metricLabel = (key: DashboardMetric['key']) => t(`dashboard.metrics.${key}`)

const isProgressMetric = (metric: DashboardMetric): metric is DashboardProgressMetric =>
  metric.key === 'arrivals' || metric.key === 'departures'

const metricIcons: Record<DashboardMetric['key'], string> = {
  arrivals: 'key',
  departures: 'clock-circle',
  inHouse: 'user',
}

const metricColor = (key: DashboardMetric['key']) =>
  key === 'inHouse' ? 'var(--map-status-success-symbol-0)' : 'var(--map-brand-primary-fill-0)'

const metricValue = (metric: DashboardMetric) => {
  if (isProgressMetric(metric)) {
    return t('dashboard.metrics.remaining', {
      count: Math.max(metric.total - metric.completed, 0),
    })
  }

  return String(metric.total)
}

const progress = (metric: DashboardMetric) => {
  if (metric.key === 'inHouse') {
    return metric.total > 0 ? Math.round((metric.staying / metric.total) * 100) : 0
  }

  return metric.total > 0 ? Math.round((metric.completed / metric.total) * 100) : 0
}

const metricDetail = (metric: DashboardMetric) => {
  if (metric.key === 'inHouse') {
    return t('dashboard.metrics.staying', { count: metric.staying })
  }
  if (metric.total === 0) {
    return t(`dashboard.metrics.no${metric.key === 'arrivals' ? 'Arrivals' : 'Departures'}`)
  }

  return t('dashboard.metrics.completed', { completed: metric.completed, total: metric.total })
}
</script>

<style scoped lang="scss">
// Metrics
.amst-dashboard-metrics {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;

  &__overdue {
    color: var(--map-status-error-symbol-0);
  }

  // Two columns: an odd last tile takes the whole row, so no slot stays empty.
  > :last-child:nth-child(odd) {
    grid-column: 1 / -1;
  }

  // Mobile: one tile per row, as the mobile Dashboard design stacks them, so a label such as
  // "Departures" keeps the whole tile width instead of running into its arrow.
  @container dashboard (max-width: 767px) {
    grid-template-columns: minmax(0, 1fr);
  }

  // Desktop: one row, every tile the same width.
  @container dashboard (min-width: 1040px) {
    grid-template-columns: none;
    grid-auto-columns: minmax(0, 1fr);
    grid-auto-flow: column;
    gap: 24px;

    > :last-child:nth-child(odd) {
      grid-column: auto;
    }
  }
}
</style>
