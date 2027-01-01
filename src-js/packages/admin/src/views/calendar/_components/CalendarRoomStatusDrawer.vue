<template>
  <!-- Room Status Drawer -->
  <AmDrawer
    v-if="props.event"
    v-model="localModelValue"
    :title="t('calendar.roomStatusDrawer.title')"
    class="amst-calendar-room-status-drawer"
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
        :disabled="!roomStatusDrawerDetail || isUpdatingRoomStatusDrawer"
        :aria-label="t('calendar.roomStatusDrawer.actions.moreActions')"
        @click="handleOpenContextMenu"
      />
    </template>
    <!-- /Header Actions -->

    <!-- Content -->
    <div class="amst-calendar-room-status-drawer__content am-flex am-flex-direction-column">
      <!-- Loading -->
      <template v-if="isLoadingRoomStatusDrawer && !roomStatusDrawerDetail">
        <!-- Overview Loading -->
        <DrawerSection>
          <AmSkeleton animated>
            <template #template>
              <div class="am-flex am-flex-direction-column am-gap-12">
                <!-- Header -->
                <div class="am-flex am-align-items-start am-justify-content-between am-gap-12">
                  <div class="am-flex am-flex-1 am-flex-direction-column am-gap-2">
                    <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-title" />
                    <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-meta" />
                  </div>
                  <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-badge" />
                </div>
                <!-- /Header -->

                <!-- Availability -->
                <div
                  class="amst-calendar-room-status-drawer__skeleton-availability am-flex am-align-items-center am-gap-12"
                >
                  <div class="am-flex am-flex-1 am-flex-direction-column am-gap-2">
                    <AmSkeletonItem
                      class="amst-calendar-room-status-drawer__skeleton-availability-label"
                    />
                    <AmSkeletonItem
                      class="amst-calendar-room-status-drawer__skeleton-availability-value"
                    />
                  </div>
                  <AmSkeletonItem
                    class="amst-calendar-room-status-drawer__skeleton-availability-bookings"
                  />
                </div>
                <!-- /Availability -->

                <!-- Period -->
                <div class="amst-calendar-room-status-drawer__skeleton-period">
                  <div
                    v-for="item in 3"
                    :key="item"
                    class="amst-calendar-room-status-drawer__skeleton-date am-flex am-flex-direction-column am-gap-2"
                  >
                    <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-date-label" />
                    <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-date-value" />
                  </div>
                </div>
                <!-- /Period -->

                <!-- Metadata -->
                <div class="am-flex am-flex-direction-column am-gap-8">
                  <div v-for="item in 2" :key="item" class="am-flex am-align-items-center am-gap-8">
                    <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-icon" />
                    <AmSkeletonItem
                      class="amst-calendar-room-status-drawer__skeleton-metadata-label"
                    />
                    <AmSkeletonItem
                      class="amst-calendar-room-status-drawer__skeleton-metadata-value"
                    />
                  </div>
                </div>
                <!-- /Metadata -->

                <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-created" />

                <!-- Actions -->
                <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
                  <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-button" />
                  <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-button" />
                </div>
                <!-- /Actions -->
              </div>
            </template>
          </AmSkeleton>
        </DrawerSection>
        <!-- /Overview Loading -->

        <!-- Note Loading -->
        <DrawerSection>
          <AmSkeleton animated>
            <template #template>
              <div
                class="amst-calendar-room-status-drawer__skeleton-note am-flex am-flex-direction-column am-gap-8"
              >
                <div class="am-flex am-align-items-center am-gap-6">
                  <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-note-icon" />
                  <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-note-title" />
                  <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-note-action" />
                </div>
                <AmSkeletonItem class="amst-calendar-room-status-drawer__skeleton-note-line" />
                <AmSkeletonItem
                  class="amst-calendar-room-status-drawer__skeleton-note-line-short"
                />
              </div>
            </template>
          </AmSkeleton>
        </DrawerSection>
        <!-- /Note Loading -->
      </template>
      <!-- /Loading -->

      <!-- Error -->
      <DrawerSection v-else-if="roomStatusDrawerError && !roomStatusDrawerDetail">
        <div class="am-flex am-flex-direction-column am-align-items-start am-gap-12">
          <span class="regular-14 text-secondary">{{ roomStatusDrawerError }}</span>
          <AmButtonAction priority="secondary" type="ghost" @click="retry">
            {{ t('calendar.roomStatusDrawer.actions.retry') }}
          </AmButtonAction>
        </div>
      </DrawerSection>
      <!-- /Error -->

      <template v-else-if="roomStatusDrawerDetail">
        <!-- Overview -->
        <DrawerSection>
          <CalendarRoomStatusDrawerOverview
            :accommodation-type-name="accommodationTypeName"
            :detail="roomStatusDrawerDetail"
            :is-updating="isUpdatingRoomStatusDrawer"
            :locale="props.locale"
            :room-name="roomName"
            :timezone="props.timezone"
            @change-to-out-of-service="changeToOutOfService"
            @edit="isEditDialogOpen = true"
          />
          <span
            v-if="roomStatusDrawerError"
            class="regular-12 amst-calendar-room-status-drawer__action-error"
          >
            {{ roomStatusDrawerError }}
          </span>
        </DrawerSection>
        <!-- /Overview -->

        <!-- Notes -->
        <DrawerSection>
          <CalendarRoomStatusDrawerNotes
            :detail="roomStatusDrawerDetail"
            :is-saving="isUpdatingRoomStatusDrawer"
            @save="saveNote"
          />
        </DrawerSection>
        <!-- /Notes -->

        <!-- Conflict -->
        <DrawerSection v-if="roomStatusDrawerDetail.conflicts.length > 0">
          <CalendarRoomStatusDrawerConflict
            :detail="roomStatusDrawerDetail"
            :is-updating="isUpdatingRoomStatusDrawer"
            :locale="props.locale"
            :timezone="props.timezone"
            @change-to-out-of-service="changeToOutOfService"
            @edit="isEditDialogOpen = true"
            @open-booking="emit('openBooking', $event)"
          />
        </DrawerSection>
        <!-- /Conflict -->
      </template>
    </div>
    <!-- /Content -->
  </AmDrawer>
  <!-- /Room Status Drawer -->

  <CalendarRoomStatusEditDialog
    v-if="roomStatusDrawerDetail && props.event"
    v-model="isEditDialogOpen"
    :accommodation-type-name="accommodationTypeName"
    :detail="roomStatusDrawerDetail"
    :is-saving="isUpdatingRoomStatusDrawer"
    :property-id="props.propertyId"
    :room-name="roomName"
    :server-error="roomStatusDrawerError ?? ''"
    :timezone="props.timezone"
    @save="saveEdit"
  />

  <CalendarRoomStatusOverflowActionDialog
    v-if="pendingOverflowAction"
    v-model="isOverflowActionDialogOpen"
    :action="pendingOverflowAction"
    :loading="isUpdatingRoomStatusDrawer"
    @confirm="confirmOverflowAction"
  />
</template>

<script setup lang="ts">
import type {
  CalendarAccommodationType,
  CalendarServicePeriodEvent,
  CalendarServicePeriodUpdatePayload,
} from '@ameliastay/shared'
import { useDrawerContextMenu } from '@admin/composables/useDrawerContextMenu'
import { useCalendarStore } from '@admin/stores/pages/calendar/calendarStore'
import type { ContextMenuAction } from '@admin/types'
import { AmMessage } from 'amelia-booking-ui'
import { DateTime } from 'luxon'
import {
  buildCalendarRoomStatusNotePayload,
  canEndCalendarRoomStatusPeriod,
  getCalendarRoomStatusLifecycle,
  type CalendarRoomStatusOverflowAction,
} from '../calendarRoomStatusDrawer'

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  event: CalendarServicePeriodEvent | null
  locale: string
  modelValue: boolean
  propertyId: number
  timezone: string
}>()

const emit = defineEmits<{
  openBooking: [bookingId: number]
  refreshPauseChange: [paused: boolean]
  updated: []
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { isMobile } = utilResponsive()
const calendarStore = useCalendarStore()
const {
  isLoadingRoomStatusDrawer,
  isUpdatingRoomStatusDrawer,
  roomStatusDrawerDetail,
  roomStatusDrawerError,
} = storeToRefs(calendarStore)
const isEditDialogOpen = shallowRef(false)
const isOverflowActionDialogOpen = shallowRef(false)
const pendingOverflowAction = shallowRef<CalendarRoomStatusOverflowAction | null>(null)
const headerActionsButtonRef = ref()

const localModelValue = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
const isRefreshPaused = computed(() => isEditDialogOpen.value || isOverflowActionDialogOpen.value)
const accommodationType = computed(() =>
  props.accommodationTypes.find((type) =>
    type.accommodations.some((room) => room.id === props.event?.accommodation_id),
  ),
)
const accommodationTypeName = computed(() => accommodationType.value?.name ?? '')
const roomName = computed(
  () =>
    accommodationType.value?.accommodations.find(
      (room) => room.id === props.event?.accommodation_id,
    )?.accommodation_number ?? String(props.event?.accommodation_id ?? ''),
)
const today = computed(() => DateTime.now().setZone(props.timezone).toISODate() ?? '')
const roomStatusLifecycle = computed(() => {
  const period = roomStatusDrawerDetail.value?.period
  return period
    ? getCalendarRoomStatusLifecycle(period.start_date, period.end_date, today.value)
    : null
})
const canEndPeriod = computed(() => {
  const period = roomStatusDrawerDetail.value?.period
  return Boolean(
    period && canEndCalendarRoomStatusPeriod(period.start_date, period.end_date, today.value),
  )
})
const endActionLabel = computed(() =>
  roomStatusDrawerDetail.value?.period.end_date
    ? t('calendar.roomStatusDrawer.actions.endEarly')
    : t('calendar.roomStatusDrawer.actions.endPeriod'),
)
const overflowActions = computed<ContextMenuAction[]>(() => [
  {
    label: endActionLabel.value,
    icon: 'clock-circle',
    isHidden: () => !canEndPeriod.value || roomStatusLifecycle.value !== 'active',
    handler: () => openOverflowAction('end'),
  },
  {
    label: t('calendar.roomStatusDrawer.actions.deletePeriod'),
    icon: 'trash-bin',
    danger: true,
    divided: canEndPeriod.value,
    handler: () => openOverflowAction('delete'),
  },
])

watch(isOverflowActionDialogOpen, (isOpen) => {
  if (!isOpen) {
    pendingOverflowAction.value = null
  }
})

watch(isRefreshPaused, (paused) => emit('refreshPauseChange', paused), { immediate: true })

const { handleOpenContextMenu } = useDrawerContextMenu({
  actions: () => overflowActions.value,
  buttonRef: headerActionsButtonRef,
  entityId: () => props.event?.id,
})

const retry = () => {
  if (props.event) {
    void calendarStore.fetchRoomStatusDrawer(props.propertyId, props.event.id)
  }
}

const updatePeriod = async (
  payload: CalendarServicePeriodUpdatePayload,
  successMessage = t('calendar.roomStatusDrawer.messages.updated'),
  failureMessage = t('calendar.roomStatusDrawer.messages.updateFailed'),
) => {
  if (!props.event) {
    return false
  }

  try {
    await calendarStore.updateRoomStatusDrawerPeriod(props.event.id, payload)
    AmMessage({ message: successMessage, type: 'success' })
    emit('updated')
    return true
  } catch {
    AmMessage({
      message: roomStatusDrawerError.value || failureMessage,
      type: 'error',
    })
    return false
  }
}

const saveNote = async (value: string, onDone: () => void) => {
  const period = roomStatusDrawerDetail.value?.period
  if (!period) {
    return
  }

  if (
    await updatePeriod(
      buildCalendarRoomStatusNotePayload(period, props.propertyId, value),
      t('calendar.roomStatusDrawer.messages.noteSaved'),
      t('calendar.roomStatusDrawer.messages.noteSaveFailed'),
    )
  ) {
    onDone()
  }
}

const changeToOutOfService = async () => {
  const period = roomStatusDrawerDetail.value?.period
  if (!period || period.reason === 'owner_block') {
    return
  }

  await updatePeriod({
    property_id: props.propertyId,
    service_status: 'out_of_service',
    reason: period.reason,
    notes: period.notes,
    start_date: period.start_date,
    end_date: period.end_date,
  })
}

const openOverflowAction = (action: CalendarRoomStatusOverflowAction) => {
  pendingOverflowAction.value = action
  isOverflowActionDialogOpen.value = true
}

const endPeriod = async () => {
  const period = roomStatusDrawerDetail.value?.period
  if (!period || !canEndPeriod.value) {
    return
  }

  if (
    await updatePeriod(
      {
        property_id: props.propertyId,
        service_status: period.service_status,
        reason: period.reason,
        notes: period.notes,
        start_date: period.start_date,
        end_date: today.value,
      },
      t('calendar.roomStatusDrawer.messages.ended'),
    )
  ) {
    isOverflowActionDialogOpen.value = false
  }
}

const deletePeriod = async () => {
  if (!props.event) {
    return
  }

  try {
    await calendarStore.deleteRoomStatusDrawerPeriod(props.propertyId, props.event.id)
    AmMessage({ message: t('calendar.roomStatusDrawer.messages.deleted'), type: 'success' })
    isOverflowActionDialogOpen.value = false
    localModelValue.value = false
    emit('updated')
  } catch {
    AmMessage({
      message: roomStatusDrawerError.value || t('calendar.roomStatusDrawer.messages.deleteFailed'),
      type: 'error',
    })
  }
}

const confirmOverflowAction = async () => {
  if (pendingOverflowAction.value === 'end') {
    await endPeriod()
    return
  }

  await deletePeriod()
}

const saveEdit = async (payload: CalendarServicePeriodUpdatePayload) => {
  if (await updatePeriod(payload)) {
    isEditDialogOpen.value = false
  }
}

const handleClosed = () => {
  isEditDialogOpen.value = false
  isOverflowActionDialogOpen.value = false
  pendingOverflowAction.value = null
  calendarStore.clearRoomStatusDrawer()
}
</script>

<style scoped lang="scss">
.amst-calendar-room-status-drawer {
  &__content {
    align-items: stretch;
  }

  // Skeleton
  // Overview Header
  &__skeleton-title {
    width: 180px;
    max-width: 100%;
    height: 22px;
  }

  &__skeleton-meta {
    width: 250px;
    max-width: 100%;
    height: 16px;
  }

  &__skeleton-badge {
    flex: 0 0 auto;
    width: 104px;
    height: 20px;
    border-radius: 16px;
  }

  // Availability
  &__skeleton-availability {
    min-height: 48px;
    padding: 8px 12px;
    border-radius: 8px;
    box-sizing: border-box;
    background: var(--map-base-danube-fill--4);
  }

  &__skeleton-availability-label {
    width: 72px;
    height: 16px;
  }

  &__skeleton-availability-value {
    width: 96px;
    height: 20px;
  }

  &__skeleton-availability-bookings {
    width: 112px;
    max-width: 40%;
    height: 16px;
  }

  // Period
  &__skeleton-period {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
  }

  &__skeleton-date {
    min-width: 0;
    min-height: 48px;
    padding: 8px 12px;
    border-radius: 8px;
    box-sizing: border-box;
    background: var(--map-base-danube-fill--4);
  }

  &__skeleton-date-label {
    width: 44px;
    max-width: 100%;
    height: 16px;
  }

  &__skeleton-date-value {
    width: 72px;
    max-width: 100%;
    height: 20px;
  }

  // Metadata
  &__skeleton-icon,
  &__skeleton-note-icon {
    flex: 0 0 auto;
    width: 16px;
    height: 16px;
  }

  &__skeleton-metadata-label {
    width: 96px;
    height: 16px;
  }

  &__skeleton-metadata-value {
    width: 112px;
    max-width: 40%;
    height: 16px;
    margin-left: auto;
  }

  &__skeleton-created {
    width: 160px;
    max-width: 100%;
    height: 16px;
  }

  // Actions
  &__skeleton-button {
    width: 144px;
    max-width: 48%;
    height: 40px;
    border-radius: 8px;
  }

  // Note
  &__skeleton-note {
    padding: 12px;
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: 8px;
    box-sizing: border-box;
  }

  &__skeleton-note-title {
    width: 88px;
    height: 16px;
  }

  &__skeleton-note-action {
    width: 24px;
    height: 24px;
    margin-left: auto;
    border-radius: 6px;
  }

  &__skeleton-note-line {
    width: 100%;
    height: 20px;
  }

  &__skeleton-note-line-short {
    width: 72%;
    height: 20px;
  }

  // Error
  &__action-error {
    color: var(--theme-accent-error-2);
  }
}
</style>
