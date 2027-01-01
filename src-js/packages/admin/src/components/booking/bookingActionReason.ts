import type { CalendarBookingActionUnavailableReason } from '@ameliastay/shared'

export const bookingActionReasonKeys: Record<CalendarBookingActionUnavailableReason, string> = {
  invalid_status: 'calendar.bookingDrawer.capabilities.invalidStatus',
  hold_expired: 'calendar.bookingDrawer.capabilities.holdExpired',
  before_arrival: 'calendar.bookingDrawer.capabilities.beforeArrival',
  no_show_before_arrival: 'calendar.bookingDrawer.capabilities.noShowBeforeArrival',
  stay_ended: 'calendar.bookingDrawer.capabilities.stayEnded',
  unassigned_room: 'calendar.bookingDrawer.capabilities.unassignedRoom',
  invalid_room: 'calendar.bookingDrawer.capabilities.invalidRoom',
  room_out_of_order: 'calendar.bookingDrawer.capabilities.roomOutOfOrder',
}
