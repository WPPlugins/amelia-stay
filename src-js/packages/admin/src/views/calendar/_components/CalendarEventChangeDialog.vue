<template>
  <AmDialog
    class="amst-calendar-change-modal"
    v-model="visible"
    :title="t('calendar.changeDialog.title')"
    width="600"
    show-close
    destroy-on-close
  >
    <CalendarChangeReviewContent
      :event-label="eventLabel"
      :context-label="contextLabel"
      :status="props.event.calendar_status"
      :issues="props.preview.issues"
    >
      <!-- Room Change -->
      <CalendarChangeComparison
        v-if="roomChanged"
        :label="t('calendar.changeDialog.roomAndType')"
        :before="fromRoomLabel"
        :after="toRoomLabel"
        :before-detail="props.fromAccommodationTypeName"
        :after-detail="props.toAccommodationTypeName"
      />
      <!-- /Room Change -->

      <!-- Date Change -->
      <CalendarChangeComparison
        v-if="datesChanged"
        :class="{ 'amst-calendar-change-modal__section': roomChanged }"
        :label="datesLabel"
        :before="formatDateRange(originalTarget)"
        :after="formatDateRange(props.preview.target)"
      />
      <!-- /Date Change -->

      <template v-if="props.event.kind === 'booking'" #pricing>
        <CalendarChangePricing
          v-if="props.event.kind === 'booking'"
          :event="props.event"
          :preview="props.preview"
          :rate-explanation="rateExplanation"
        />
      </template>
    </CalendarChangeReviewContent>

    <!-- Footer -->
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction :loading="props.loading" @click="emit('confirm')">{{
        confirmLabel
      }}</AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
</template>

<script setup lang="ts">
import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import type { CalendarChangePreview } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { getCalendarEventLabel } from '../calendarTimeline'

const props = defineProps<{
  event: CalendarRenderedEvent
  fromAccommodationTypeName: string
  fromRoomName: string
  locale: string
  loading: boolean
  modelValue: boolean
  preview: CalendarChangePreview
  timezone: string
  toAccommodationTypeName: string
  toRoomName: string
}>()
const emit = defineEmits<{
  confirm: []
  'update:modelValue': [value: boolean]
}>()
const { t } = useI18n()
const visible = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})
const eventLabel = computed(() => getCalendarEventLabel(props.event))
const roomChanged = computed(
  () => props.event.accommodation_id !== props.preview.target.accommodation_id,
)
const typeChanged = computed(
  () =>
    props.event.kind === 'booking' &&
    props.preview.target.accommodation_type_id != null &&
    props.event.accommodation_type_id !== props.preview.target.accommodation_type_id,
)
const datesChanged = computed(
  () =>
    props.event.start_date !== props.preview.target.start_date ||
    props.event.end_date !== props.preview.target.end_date,
)
const fromRoomLabel = computed(() =>
  props.event.accommodation_id
    ? t('calendar.changeDialog.roomName', { room: props.fromRoomName })
    : t('calendar.changeDialog.unassigned'),
)
const toRoomLabel = computed(() => t('calendar.changeDialog.roomName', { room: props.toRoomName }))
const contextLabel = computed(() => {
  const booking =
    props.event.kind === 'booking'
      ? t('calendar.changeDialog.bookingReference', {
          reference: props.event.booking_number.startsWith('#')
            ? props.event.booking_number
            : `#${props.event.booking_number}`,
        })
      : ''
  return [
    booking,
    ...(!roomChanged.value ? [fromRoomLabel.value, props.fromAccommodationTypeName] : []),
  ]
    .filter(Boolean)
    .join(' · ')
})
const originalTarget = computed<CalendarChangePreview['target']>(() => ({
  accommodation_id: props.event.accommodation_id ?? 0,
  start_date: props.event.start_date,
  end_date: props.event.end_date,
}))
const datesLabel = computed(() => {
  if (!props.preview.target.end_date) return t('calendar.changeDialog.stayDates')
  const nights = DateTime.fromISO(props.preview.target.end_date).diff(
    DateTime.fromISO(props.preview.target.start_date),
    'days',
  ).days
  return t('calendar.changeDialog.stayDatesNights', {
    nights: t('calendar.preview.nights', { count: nights }, nights),
  })
})
const confirmLabel = computed(() =>
  t(
    props.event.kind === 'booking'
      ? 'calendar.changeDialog.moveBooking'
      : 'calendar.changeDialog.moveServicePeriod',
  ),
)
const rateExplanation = computed(() => {
  if (!props.preview.price_change?.nightly_rates_changed) return ''
  return t(
    datesChanged.value && typeChanged.value
      ? 'calendar.changeDialog.ratesDatesAndType'
      : typeChanged.value
        ? 'calendar.changeDialog.ratesType'
        : 'calendar.changeDialog.ratesDates',
  )
})

const formatDateRange = (target: CalendarChangePreview['target']): string => {
  const start = DateTime.fromISO(target.start_date, { zone: props.timezone }).setLocale(
    props.locale,
  )

  if (!start.isValid) {
    return target.start_date
  }

  if (!target.end_date) {
    return `${start.toFormat('LLL d, yyyy')} → ${t('calendar.preview.untilCleared')}`
  }

  const end = DateTime.fromISO(target.end_date, { zone: props.timezone }).setLocale(props.locale)
  if (!end.isValid) {
    return `${target.start_date} → ${target.end_date}`
  }

  if (start.year === end.year && start.month === end.month) {
    return `${start.toFormat('LLL d')} → ${end.toFormat('d, yyyy')}`
  }

  if (start.year === end.year) {
    return `${start.toFormat('LLL d')} → ${end.toFormat('LLL d, yyyy')}`
  }

  return `${start.toFormat('LLL d, yyyy')} → ${end.toFormat('LLL d, yyyy')}`
}
</script>

<style scoped lang="scss">
.amst-calendar-change-modal {
  // Sections
  &__section {
    border-top: 1px solid var(--theme-divider);
    padding-top: 16px;
  }
}
</style>
