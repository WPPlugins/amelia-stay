<template>
  <!-- Service Chip -->
  <AmTooltip v-if="props.period" :content="details" placement="top">
    <AmBadge :color="serviceStatusBadgeColors[props.period.service_status]" size="s">
      {{ label }}
    </AmBadge>
  </AmTooltip>
  <!-- /Service Chip -->
</template>

<script setup lang="ts">
import type { AccommodationServicePeriod } from '@ameliastay/shared'
import { serviceStatusBadgeColors } from '../accommodationPresentation'
import { DateTime } from 'luxon'

const reasonKeys: Record<AccommodationServicePeriod['reason'], string> = {
  owner_block: 'ownerBlock',
  maintenance: 'maintenance',
  damage: 'damage',
  renovation: 'renovation',
  other: 'other',
}

const props = defineProps<{ period: AccommodationServicePeriod | null }>()

const { t, locale } = useI18n()

const formatDay = (date: string, withYear: boolean) =>
  DateTime.fromISO(date)
    .setLocale(String(locale.value).replace('_', '-'))
    .toLocaleString(
      withYear
        ? { month: 'short', day: 'numeric', year: 'numeric' }
        : { month: 'short', day: 'numeric' },
    )

const label = computed(() => {
  if (!props.period) return ''

  const status = t(`property.accommodations.service.${props.period.service_status}`)
  if (props.period.end_date === null) return status

  return t('property.accommodations.service.until', {
    status,
    date: formatDay(props.period.end_date, false),
  })
})

// The tooltip keeps the reason and full date range that used to live in the drawer.
const details = computed(() => {
  if (!props.period) return ''

  const range = props.period.end_date
    ? t('calendar.dateRange', {
        start: formatDay(props.period.start_date, false),
        end: formatDay(props.period.end_date, true),
      })
    : t('property.accommodations.service.since', {
        date: formatDay(props.period.start_date, true),
      })

  return [
    t(`calendar.serviceReasons.${reasonKeys[props.period.reason]}`),
    range,
    t(`property.accommodations.service.impact.${props.period.service_status}`),
  ].join(' · ')
})
</script>
