<template>
  <div class="amst-dashboard-booking-date am-flex am-align-items-center am-gap-8">
    <!-- Date -->
    <CalendarDateNavigation
      class="amst-dashboard-booking-date__navigator"
      :anchor-date="selectedDate"
      :range-label="selectedDateLabel"
      @previous="changeDay(-1)"
      @next="changeDay(1)"
      @update-anchor-date="selectedDate = $event"
    />
    <AmButtonAction
      v-if="!isToday"
      class="amst-dashboard-booking-date__today"
      priority="secondary"
      type="fill"
      @click="selectedDate = props.today"
    >
      {{ t('dashboard.actions.today') }}
    </AmButtonAction>
    <!-- /Date -->
  </div>
</template>

<script setup lang="ts">
import { DateTime } from 'luxon'

const props = defineProps<{
  today: string
}>()

const selectedDate = defineModel<string>('selectedDate', { required: true })
const { locale, t } = useI18n()

const dateLocale = computed(() => locale.value.replaceAll('_', '-'))
const isToday = computed(() => selectedDate.value === props.today)
const selectedDateLabel = computed(() =>
  formatDate(selectedDate.value, {
    weekday: 'short',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  }),
)

const formatDate = (value: string, format: Intl.DateTimeFormatOptions) => {
  const date = DateTime.fromISO(value).setLocale(dateLocale.value)
  return date.isValid ? date.toLocaleString(format) : value
}

const changeDay = (amount: number) => {
  const nextDate = DateTime.fromISO(selectedDate.value).plus({ days: amount }).toISODate()
  if (nextDate) {
    selectedDate.value = nextDate
  }
}
</script>

<style scoped lang="scss">
// Booking Date
.amst-dashboard-booking-date {
  flex-wrap: wrap;
  min-width: 0;

  // Controls
  &__navigator {
    flex: 0 1 296px;
    width: 296px;
    max-width: 100%;
  }

  &__today {
    flex: 0 0 80px;
    padding-inline: 8px;
  }
}
</style>
