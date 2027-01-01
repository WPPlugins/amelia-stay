<template>
  <!-- Filters for the Active View -->
  <BookingDateFilter
    v-if="visible.includes('date')"
    :view="view"
    :date-field="filters.date_type"
    :date-from="filters.date_from"
    :date-to="filters.date_to"
    :today="today"
    @apply="applyDate"
  />
  <AmFilter
    v-if="visible.includes('status')"
    v-model="filters.statuses"
    size="xs"
    icon="check-circle"
    icon-type="line"
    :placeholder="t('bookings.status')"
    clearable
    :searchable="false"
    :options="statuses"
  />
  <AmFilter
    v-if="visible.includes('payment')"
    v-model="filters.payment_state"
    size="xs"
    icon="wallet"
    icon-type="line"
    :placeholder="t('bookings.payment')"
    clearable
    :searchable="false"
    :options="payments"
  />
  <AmFilter
    v-if="visible.includes('issue')"
    v-model="filters.issue"
    size="xs"
    icon="warning"
    icon-type="line"
    :placeholder="t('bookings.issue')"
    clearable
    :searchable="false"
    :options="issues"
  />
  <AmFilter
    v-model="filters.accommodation_type_ids"
    size="xs"
    icon="key"
    icon-type="line"
    :placeholder="t('bookings.allTypes')"
    clearable
    searchable
    :options="typeOptions"
  />
  <AmFilter
    v-if="visible.includes('source')"
    v-model="filters.source"
    size="xs"
    icon="globe"
    icon-type="line"
    :placeholder="t('bookings.source')"
    clearable
    :searchable="false"
    :options="sources"
  />
  <!-- /Filters for the Active View -->
</template>
<script setup lang="ts">
import type {
  BookingListParams,
  BookingListPage,
  BookingView,
  BookingDateType,
  CalendarBookingPaymentState,
} from '@ameliastay/shared'
import { bookingFiltersByView, bookingStatusesByView } from '../bookingListPresentation'
import { bookingStatusLabelKey } from '../../bookingStatusPresentation'
import { calendarBookingPaymentStateTranslationKeys } from '../../calendar/calendarBookingDrawerPricing'
const props = defineProps<{
  today: string
  typeOptions: { value: number; label: string }[]
  facetCounts?: BookingListPage['facet_counts']
}>()
const filters = defineModel<Omit<BookingListParams, 'property_id'>>({ required: true })
const { t } = useI18n()
const view = computed<BookingView>(() => filters.value.view ?? 'upcoming')
const visible = computed<readonly string[]>(() => bookingFiltersByView[view.value])
const statuses = computed(() =>
  bookingStatusesByView[view.value].map((value) => ({
    value,
    label: optionLabel(
      t(`calendar.statuses.${bookingStatusLabelKey(value)}`),
      props.facetCounts?.status[value],
    ),
  })),
)
const payments = computed(() =>
  Object.entries(calendarBookingPaymentStateTranslationKeys)
    .filter(
      ([value]) =>
        ['past', 'all'].includes(view.value) ||
        !['refunded', 'refund_due'].includes(value) ||
        filters.value.payment_state?.includes(value as CalendarBookingPaymentState),
    )
    .map(([value, key]) => ({ value: value as CalendarBookingPaymentState, label: t(key) })),
)
const issues = computed(() =>
  ['unassigned', 'on_hold', 'calendar_conflict'].map((value) => ({
    value,
    label: optionLabel(t(`bookings.issues.${value}`), props.facetCounts?.issue[value]),
  })),
)
const bookingSources = ['online', 'manual', 'phone']
const sources = computed(() =>
  bookingSources.map((value) => ({ value, label: t(`bookings.sources.${value}`) })),
)
const optionLabel = (label: string, count?: number) =>
  count === undefined ? label : `${label} (${count})`
const applyDate = (field: BookingDateType, from: string, to: string) =>
  Object.assign(filters.value, { date_type: field, date_from: from, date_to: to })
</script>
