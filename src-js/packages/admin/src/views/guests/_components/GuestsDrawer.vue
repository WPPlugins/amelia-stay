<template>
  <!-- Guests Drawer -->
  <AmDrawer
    v-if="drawerGuest"
    v-model="localModelValue"
    :title="t('guests.drawer.title')"
    class="amst-guests-drawer"
    @closed="handleClosed"
  >
    <!-- Header Actions -->
    <template #headerActions>
      <AmButtonAction
        ref="headerActionsButtonRef"
        icon-start="dots"
        type="ghost"
        priority="secondary"
        :size="isMobile ? 'l' : 's'"
        @click="handleOpenContextMenu"
      />
    </template>
    <!-- /Header Actions -->

    <!-- Drawer Content -->
    <div class="amst-guests-drawer__content am-flex am-flex-direction-column">
      <!-- Guest Info -->
      <DrawerSection>
        <GuestsDrawerInfo
          :guest="drawerGuest"
          :loading-note="isLoadingNote"
          @save-note="saveNote"
        />
      </DrawerSection>
      <!-- /Guest Info -->

      <!-- Stats -->
      <DrawerSection>
        <GuestsDrawerStats :stats="drawerGuest.stats" />
      </DrawerSection>
      <!-- /Stats -->

      <!-- Booking History -->
      <DrawerSection>
        <GuestsDrawerBookingHistory
          :bookings="drawerBookingHistory"
          :pagination="drawerBookingPagination"
          :loading="isLoadingDrawerBookings"
          :show-amount-labels="!isMobile"
          @open-booking="emit('openBooking', $event)"
          @page-change="
            (page, pageSize) => guestsStore.fetchGuestBookings(drawerGuest!.id, page, pageSize)
          "
        />
      </DrawerSection>
      <!-- /Booking History -->
    </div>
    <!-- /Drawer Content -->
  </AmDrawer>
  <!-- /Guests Drawer -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type { GuestBookingHistoryItem } from '@ameliastay/shared'
import { useDrawerContextMenu } from '@admin/composables/useDrawerContextMenu'
import type { ContextMenuAction } from '@admin/types'

interface Props {
  modelValue: boolean
  actions: ContextMenuAction[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  openBooking: [booking: GuestBookingHistoryItem]
}>()

const { isMobile } = utilResponsive()
const { t } = useI18n()

const guestsStore = useGuestStore()
const {
  drawerBookingHistory,
  drawerBookingPagination,
  drawerGuest,
  isLoadingDrawerBookings,
  isLoadingNote,
} = storeToRefs(guestsStore)

const headerActionsButtonRef = ref()
const { handleOpenContextMenu } = useDrawerContextMenu({
  actions: () => props.actions,
  buttonRef: headerActionsButtonRef,
  entityId: () => drawerGuest.value?.id,
})

const localModelValue = computed({
  get: () => props.modelValue,
  set: (value: boolean) => {
    emit('update:modelValue', value)
  },
})

const saveNote = async (note: string, onDone: () => void) => {
  try {
    await guestsStore.saveDrawerNote(note)
    AmMessage({ message: t('guests.messages.noteSaved'), type: 'success' })
    onDone()
  } catch {
    AmMessage({ message: t('guests.messages.noteSaveFailed'), type: 'error' })
  }
}

const handleClosed = () => {
  guestsStore.closeGuestDrawer()
}
</script>

<style scoped lang="scss">
// Guests Drawer
.amst-guests-drawer {
  // Content
  &__content {
    align-items: stretch;
  }
}
</style>
