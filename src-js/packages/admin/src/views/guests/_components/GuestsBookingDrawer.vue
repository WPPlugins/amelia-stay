<template>
  <!-- Booking Details -->
  <Teleport to="body">
    <BookingDrawer
      v-model="visible"
      :booking-id="bookingId"
      :property-id="props.booking.property_id"
      :accommodation-types="context?.accommodation_types ?? []"
      :timezone="props.booking.property_timezone ?? propertyTimezone"
      :locale="locale.replaceAll('_', '-')"
      @open-booking="bookingId = $event"
      @open-service-period="openCalendar"
      @updated="emit('updated')"
    />
  </Teleport>
  <!-- /Booking Details -->
</template>

<script setup lang="ts">
import { defineAsyncOverlay } from '@admin/components/async-overlay/defineAsyncOverlay'
import { DateTime } from 'luxon'
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, getCalendarTimeline } from '@ameliastay/shared'
import type { GuestBookingHistoryItem, CalendarTimelineResponse } from '@ameliastay/shared'

const BookingDrawer = defineAsyncOverlay(
  () => import('@admin/components/booking/BookingDrawer.vue'),
)

const { t, locale } = useI18n()
const { getRedirectLink } = utilRedirect()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const props = defineProps<{ booking: GuestBookingHistoryItem }>()
const emit = defineEmits<{ close: []; updated: [] }>()
const visible = shallowRef(true)
const bookingId = shallowRef(props.booking.id)
const context = shallowRef<CalendarTimelineResponse | null>(null)
const propertyTimezone = computed(() => windowSettings.value.currentProperty?.timezone ?? 'UTC')

watch(visible, (value) => {
  if (!value) emit('close')
})

const openCalendar = () => {
  window.location.href = getRedirectLink(WP_AMELIA_STAY_CALENDAR_PAGE, undefined, {
    property_id: String(props.booking.property_id),
  })
}

void getCalendarTimeline(createApiClient(), {
  property_id: props.booking.property_id,
  from: props.booking.check_in,
  to: DateTime.fromISO(props.booking.check_in).plus({ days: 1 }).toISODate()!,
})
  .then((result) => {
    context.value = result
  })
  .catch(() => {
    AmMessage({ message: t('calendar.messages.loadFailed'), type: 'error' })
  })
</script>
