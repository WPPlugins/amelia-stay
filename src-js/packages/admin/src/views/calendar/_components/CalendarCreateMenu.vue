<template>
  <!-- Mobile Create Menu -->
  <AmButtonAction
    v-if="isMobile"
    ref="trigger"
    icon-start="plus"
    :aria-label="t('calendar.actions.addToCalendar')"
    aria-haspopup="dialog"
    @click="openCreateMenu"
  />
  <!-- /Mobile Create Menu -->

  <!-- Desktop Create Menu -->
  <AmDropdown
    v-else
    trigger="click"
    placement="bottom-end"
    hide-on-click
    popper-class="amst-calendar-create-menu"
    @command="handleCommand"
  >
    <!-- Trigger -->
    <AmButtonAction icon-start="plus" :aria-label="t('calendar.actions.addToCalendar')" />
    <!-- /Trigger -->

    <template #dropdown>
      <!-- Options -->
      <AmDropdownMenu>
        <AmDropdownItem command="new-booking">
          <CalendarCreateMenuItem
            :title="t('calendar.quickActions.newBooking')"
            :description="t('calendar.quickActions.newBookingDescription')"
          />
        </AmDropdownItem>
        <AmDropdownItem command="set-room-status">
          <CalendarCreateMenuItem
            :title="t('calendar.quickActions.setRoomStatus')"
            :description="t('calendar.quickActions.setRoomStatusDescription')"
          />
        </AmDropdownItem>
        <AmDropdownItem command="block-dates">
          <CalendarCreateMenuItem
            :title="t('calendar.block.createAction')"
            :description="t('calendar.block.createDescription')"
          />
        </AmDropdownItem>
      </AmDropdownMenu>
      <!-- /Options -->
    </template>
  </AmDropdown>
  <!-- /Desktop Create Menu -->
</template>

<script setup lang="ts">
import type { ContextMenuAction } from '@admin/types'
import { AmButtonAction } from 'amelia-booking-ui'
import CalendarCreateMenuItem from './CalendarCreateMenuItem.vue'

type CalendarCreateCommand = 'new-booking' | 'set-room-status' | 'block-dates'

const emit = defineEmits<{
  blockDates: []
  newBooking: []
  setRoomStatus: []
}>()

const { t } = useI18n()
const { isMobile } = utilResponsive()
const { openContextMenu } = useContextMenuStore()
const trigger = useTemplateRef<InstanceType<typeof AmButtonAction>>('trigger')

const actions: ContextMenuAction[] = [
  {
    label: t('calendar.quickActions.newBooking'),
    icon: 'calendar-add',
    iconType: 'line',
    handler: () => emit('newBooking'),
  },
  {
    label: t('calendar.quickActions.setRoomStatus'),
    icon: 'calendar-minimalistic',
    iconType: 'line',
    handler: () => emit('setRoomStatus'),
  },
  {
    label: t('calendar.block.createAction'),
    icon: 'calendar-mark',
    iconType: 'line',
    handler: () => emit('blockDates'),
  },
]

const openCreateMenu = () => {
  openContextMenu({ actions, contextMenuButtonRef: trigger })
}

const handleCommand = (command: CalendarCreateCommand) => {
  if (command === 'new-booking') {
    emit('newBooking')
    return
  }

  if (command === 'set-room-status') {
    emit('setRoomStatus')
    return
  }

  if (command === 'block-dates') {
    emit('blockDates')
  }
}
</script>

<style lang="scss">
// Create Menu
.amst-calendar-create-menu {
  .am-dropdown-item-wrapper .am-dropdown-item {
    min-width: 342px;
    height: 54px;
  }
}
</style>
