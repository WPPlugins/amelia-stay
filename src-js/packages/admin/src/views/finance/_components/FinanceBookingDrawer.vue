<template>
  <!-- Booking Details -->
  <Teleport to="body">
    <BookingDrawer
      v-model="visible"
      :booking-id="bookingId"
      :property-id="props.propertyId"
      :accommodation-types="context?.accommodation_types ?? []"
      :timezone="props.timezone"
      :locale="locale.replaceAll('_', '-')"
      @open-booking="bookingId = $event"
      @open-service-period="openCalendar"
      @updated="emit('updated')"
    />
  </Teleport>
  <!-- /Booking Details -->
</template>

<script setup lang="ts">
import { DateTime } from 'luxon'
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, getCalendarTimeline } from '@ameliastay/shared'
import type { CalendarTimelineResponse } from '@ameliastay/shared'
import BookingDrawer from '@admin/components/booking/BookingDrawer.vue'

const props = defineProps<{
  bookingId: number
  checkIn: string
  propertyId: number
  timezone: string
}>()

const emit = defineEmits<{ close: []; updated: [] }>()

const { t, locale } = useI18n()
const { getRedirectLink } = utilRedirect()

const visible = shallowRef(true)
const bookingId = shallowRef(props.bookingId)
const context = shallowRef<CalendarTimelineResponse | null>(null)

watch(visible, (value) => {
  if (!value) emit('close')
})

const openCalendar = () => {
  window.location.href = getRedirectLink(WP_AMELIA_STAY_CALENDAR_PAGE, undefined, {
    property_id: String(props.propertyId),
  })
}

void getCalendarTimeline(createApiClient(), {
  property_id: props.propertyId,
  from: props.checkIn,
  to: DateTime.fromISO(props.checkIn).plus({ days: 1 }).toISODate()!,
})
  .then((result) => {
    context.value = result
  })
  .catch(() => {
    AmMessage({ message: t('calendar.messages.loadFailed'), type: 'error' })
  })
</script>
