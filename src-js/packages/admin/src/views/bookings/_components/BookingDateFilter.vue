<template>
  <DateRangeFilter
    :filter="filter"
    :presets="bookingDatePresets[view]"
    :date-from="dateFrom"
    :date-to="dateTo"
    :label="baseLabel"
    :preset-label="(value) => t(`bookings.presets.${value}`)"
  >
    <template #fields="{ container }">
      <!-- Date Field -->
      <div v-if="view === 'all'" class="am-px-16 am-pb-8">
        <AmFormItem :label="t('bookings.date')">
          <AmSelect v-model="field" full-width :append-to="container">
            <AmOption
              v-for="value in fields"
              :key="value"
              :value="value"
              :label="t(`bookings.dateFields.${value}`)"
            />
          </AmSelect>
        </AmFormItem>
      </div>
      <!-- /Date Field -->
    </template>
  </DateRangeFilter>
</template>
<script setup lang="ts">
import type { BookingDateType } from '@ameliastay/shared'
import DateRangeFilter from '@admin/components/filter/DateRangeFilter.vue'
import { bookingDatePresets, bookingDateField } from '../bookingListPresentation'
import { useBookingDateFilter, type BookingDateFilterProps } from '../useBookingDateFilter'
const props = defineProps<BookingDateFilterProps>()
const emit = defineEmits<{ apply: [field: BookingDateType, from: string, to: string] }>()
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const fields: BookingDateType[] = ['check_in', 'check_out', 'stay', 'created_at']
const filter = useBookingDateFilter(
  props,
  () => windowSettings.value.wordpress.startOfWeek,
  (dateField, dateFrom, dateTo) => emit('apply', dateField, dateFrom, dateTo),
)
const { field, active } = filter
const baseLabel = computed(() =>
  props.view === 'all' && !active.value
    ? t('bookings.date')
    : t(`bookings.dateFields.${bookingDateField(props.view, props.dateField)}`),
)
</script>
