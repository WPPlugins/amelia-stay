<template>
  <!-- Actions Menu -->
  <AmButtonAction
    ref="button"
    native-type="button"
    icon-start="dots"
    type="ghost"
    priority="secondary"
    size="xs"
    :aria-label="`${t('bookings.actions')}: ${row.booking_number}`"
    @click.stop="open"
  />
  <!-- /Actions Menu -->
</template>
<script setup lang="ts">
import type { BookingListItem } from '@ameliastay/shared'
import type { ContextMenuAction } from '@admin/types'
import {
  bookingRowActions,
  bookingRowActionCapability,
  type BookingRowAction,
} from '../bookingRowActions'
import { bookingActionReasonKeys } from '@admin/components/booking/bookingActionReason'
const props = defineProps<{ row: BookingListItem }>()
const emit = defineEmits<{ action: [action: BookingRowAction] }>()
const { t } = useI18n()
const { formatDate } = utilDateFormatter()
const { openContextMenu } = useContextMenuStore()
const button = useTemplateRef('button')
const labels: Record<BookingRowAction, string> = {
  confirm: 'confirm',
  'check-in': 'checkIn',
  'check-out': 'checkOut',
  'no-show': 'markNoShow',
  cancel: 'cancelBooking',
  edit: 'edit',
  assign: 'assignRoom',
  payment: 'recordPayment',
  'copy-reference': 'copyReference',
  'copy-link': 'copyLink',
}
const icons: Record<BookingRowAction, string> = {
  confirm: 'check-circle',
  'check-in': 'log-in',
  'check-out': 'log-out-r',
  'no-show': 'user-no-show-cross',
  cancel: 'calendar-off',
  edit: 'edit',
  assign: 'key',
  payment: 'wallet',
  'copy-reference': 'copy',
  'copy-link': 'link-closed',
}
const capability = (action: BookingRowAction) => bookingRowActionCapability(props.row, action)
const actions = computed<ContextMenuAction[]>(() =>
  bookingRowActions(props.row).map((action, index, allActions) => ({
    label: t(
      action === 'payment'
        ? 'calendar.recordPayment.title'
        : `calendar.bookingDrawer.actions.${labels[action]}`,
    ),
    icon: icons[action],
    iconType: 'line',
    divided:
      (action === 'copy-reference' && index > 0) ||
      action === 'no-show' ||
      (action === 'cancel' && allActions[index - 1] !== 'no-show'),
    danger: action === 'cancel' || action === 'no-show',
    isDisabled: () => capability(action)?.available === false,
    disabledReason: () => {
      const current = capability(action)
      const reason = current?.unavailable_reason
      const date =
        current && 'available_from' in current && current.available_from
          ? formatDate(current.available_from)
          : ''
      return reason && reason in bookingActionReasonKeys
        ? t(bookingActionReasonKeys[reason as keyof typeof bookingActionReasonKeys], { date })
        : ''
    },
    handler: () => {
      if (capability(action)?.available !== false) emit('action', action)
    },
  })),
)
const open = () =>
  openContextMenu({
    actions: actions.value,
    contextMenuButtonRef: button.value,
    entityId: props.row.id,
    width: 240,
  })
</script>
