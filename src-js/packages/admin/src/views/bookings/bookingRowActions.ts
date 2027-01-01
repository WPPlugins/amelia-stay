import type { BookingListItem } from '@ameliastay/shared'
import { isBookingMenuActionVisible } from '@admin/components/booking/bookingMenuVisibility'
export type BookingRowAction =
  | 'confirm'
  | 'check-in'
  | 'check-out'
  | 'no-show'
  | 'cancel'
  | 'edit'
  | 'assign'
  | 'payment'
  | 'copy-reference'
  | 'copy-link'
type BookingMenuRow = Pick<
  BookingListItem,
  'status' | 'accommodation_id' | 'available_actions' | 'edit_policy'
> & { payment_summary?: { balance_due_cents: number } }

const statusActions = (row: BookingMenuRow): BookingRowAction[] => {
  const copy: BookingRowAction[] = ['copy-reference', 'copy-link']
  // A cancelled booking only collects an unpaid cancellation fee.
  if (row.status === 'cancelled')
    return (row.payment_summary?.balance_due_cents ?? 0) > 0 ? ['payment', ...copy] : copy
  if (['checked_out', 'no_show'].includes(row.status)) return ['payment', ...copy]
  if (row.status === 'checked_in') return ['check-out', 'edit', 'payment', ...copy]
  if (['pending', 'tentative'].includes(row.status))
    return ['confirm', 'edit', 'payment', ...copy, 'cancel']
  return [
    ...(row.accommodation_id === null ? ['assign' as const] : []),
    'check-in',
    'edit',
    'payment',
    ...copy,
    'no-show',
    'cancel',
  ]
}
export const bookingRowActionCapability = (row: BookingMenuRow, action: BookingRowAction) => {
  if (action === 'edit' || action === 'assign') return row.edit_policy
  if (action === 'payment' || action === 'copy-reference' || action === 'copy-link')
    return undefined
  return row.available_actions[action.replaceAll('-', '_') as keyof typeof row.available_actions]
}

export const bookingRowActions = (row: BookingMenuRow): BookingRowAction[] =>
  statusActions(row).filter((action) => {
    if (action === 'payment' || action === 'copy-reference' || action === 'copy-link') return true
    const canAssignRoom =
      action === 'check-in' &&
      row.accommodation_id === null &&
      row.edit_policy.available &&
      row.edit_policy.editable_fields.includes('accommodation_id')
    if (action === 'assign' && !row.edit_policy.editable_fields.includes('accommodation_id'))
      return false
    return isBookingMenuActionVisible(bookingRowActionCapability(row, action), canAssignRoom)
  })

export const skeletonVariant = (key: string) => {
  if (key === 'guest') return 'identity'
  if (key === 'total') return 'total'
  if (key === 'stay') return 'stay'
  if (key === 'status' || key === 'accommodation') return key
  return 'optional'
}
