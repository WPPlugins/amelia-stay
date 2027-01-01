import { createApiClient, getCalendarTimeline } from '@ameliastay/shared'
import type { CalendarTimelineEvent } from '@ameliastay/shared'
import { shallowRef, watch } from 'vue'
import { DateTime } from 'luxon'

interface RoomOccupancyRequest {
  propertyId: number
  bookingId: number
  checkIn: string
  checkOut: string
}

export type CalendarRoomOccupancy = Record<number, 'occupied' | 'out_of_order'>

export const calendarRoomOccupancy = (
  events: CalendarTimelineEvent[],
  request: RoomOccupancyRequest,
): CalendarRoomOccupancy => {
  const result: CalendarRoomOccupancy = {}
  for (const event of events) {
    if (
      event.accommodation_id === null ||
      event.start_date >= request.checkOut ||
      (event.end_date !== null && event.end_date <= request.checkIn)
    )
      continue

    if (
      event.kind === 'booking' &&
      event.id !== request.bookingId &&
      ['tentative', 'confirmed', 'checked_in'].includes(event.booking_status)
    )
      result[event.accommodation_id] = 'occupied'

    if (event.kind === 'service_period' && event.service_status === 'out_of_order') {
      result[event.accommodation_id] = 'out_of_order'
    }
  }
  return result
}

// Fetch the edited stay, independently of the calendar's visible range/status filters.
export const useCalendarRoomOccupancy = (request: () => RoomOccupancyRequest | null) => {
  const occupancy = shallowRef<CalendarRoomOccupancy>({})
  watch(
    request,
    async (value, _previous, onCleanup) => {
      let current = true
      onCleanup(() => {
        current = false
      })
      occupancy.value = {}
      if (
        !value ||
        !DateTime.fromISO(value.checkIn).isValid ||
        !DateTime.fromISO(value.checkOut).isValid ||
        value.checkOut <= value.checkIn
      )
        return

      try {
        const timeline = await getCalendarTimeline(createApiClient(), {
          property_id: value.propertyId,
          from: value.checkIn,
          to: value.checkOut,
        })
        if (current) occupancy.value = calendarRoomOccupancy(timeline.events, value)
      } catch {
        // The server's edit preview still validates assignment if this advisory read fails.
        if (current) occupancy.value = {}
      }
    },
    { immediate: true },
  )
  return occupancy
}
