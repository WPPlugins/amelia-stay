interface BookingMenuCapability {
  available: boolean
  unavailable_reason?: string | null
}

export const isBookingMenuActionVisible = (
  capability: BookingMenuCapability | null | undefined,
  canAssignRoom = false,
): boolean =>
  capability?.available === true ||
  (canAssignRoom && capability?.unavailable_reason === 'unassigned_room')
