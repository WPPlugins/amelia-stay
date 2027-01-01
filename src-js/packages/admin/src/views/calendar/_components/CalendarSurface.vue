<template>
  <section
    class="amst-calendar-surface"
    :class="{ 'is-change-pending': isInteractionLocked }"
    :aria-busy="isMutationBusy"
  >
    <CalendarToolbar
      :anchor-date="anchorDate"
      :conflict-count="conflictCount"
      :disabled="isPlacementActive"
      :rate-plans="timeline?.rate_plans ?? []"
      :selected-rate-plan-id="selectedPriceRatePlanId"
      :show-prices="personalSettings.base_room_rate"
      :rate-plan-disabled="isLoading || isSavingPersonalSettings"
      @update-rate-plan="selectPriceRatePlan"
      :range-label="rangeLabel"
      :scale="scale"
      :search="search"
      :search-match-count="matchCount"
      :statuses="selectedStatuses"
      :keyboard-shortcuts-enabled="personalSettings.keyboard_shortcuts"
      :overdue-count="overdueDepartures.length"
      :unassigned-count="propertySummary.total"
      @create-booking="openGlobalBookingDialog"
      @create-room-status="openGlobalServicePeriodDialog"
      @create-block="openGlobalBlockDialog"
      @open-personal-settings="emit('openPersonalSettings')"
      @open-unassigned="openUnassignedDialog"
      @open-overdue="isOverdueDialogOpen = true"
      @navigate-conflict="isConflictsDialogOpen = true"
      @navigate-search="navigateSearch"
      @next="goNext"
      @previous="goPrevious"
      @today="goToday"
      @update-anchor-date="setAnchorDate"
      @update-scale="setScale"
      @update-search="search = $event"
      @update-statuses="selectedStatuses = $event"
    />

    <!-- Overdue Attention -->
    <Teleport to="body">
      <BookingOverdueDialog
        v-if="currentProperty && shouldMountOverdueDialog"
        v-model="isOverdueDialogOpen"
        :departures="overdueDepartures"
        :accommodation-types="accommodationTypes"
        :check-out-time="currentProperty.checkOutTime ?? '11:00'"
        :locale="locale"
        @open-booking="openBookingById"
      />
    </Teleport>
    <!-- /Overdue Attention -->

    <!-- Conflict Availability -->
    <CalendarConflictStatus
      v-if="propertyConflictsError && !isLoadingPropertyConflicts"
      class="amst-calendar-surface__notice"
      :loading="isLoadingPropertyConflicts"
      :error="propertyConflictsError"
      @retry="retryConflicts"
    />
    <!-- /Conflict Availability -->

    <CalendarTimelineSkeleton
      v-if="isLoading"
      :days="days"
      :rows="rows"
      :events-by-accommodation="eventsByAccommodation"
      :from="anchorDate"
      :to="toDate"
      :timezone="timezone"
    />

    <div v-else-if="error" class="amst-calendar-surface__state text-secondary">
      <p>{{ error }}</p>
      <AmButtonAction priority="secondary" type="ghost" @click="retry">
        {{ t('calendar.actions.retry') }}
      </AmButtonAction>
    </div>

    <div v-else-if="!currentProperty" class="amst-calendar-surface__state text-secondary">
      {{ t('calendar.messages.selectProperty') }}
    </div>

    <div
      v-else-if="timeline && timeline.accommodation_types.length === 0"
      class="amst-calendar-surface__state text-secondary"
    >
      {{ t('calendar.messages.noInventory') }}
    </div>

    <template v-else-if="timeline">
      <!-- Empty Search -->
      <div
        v-if="search.trim() && !hasSearchMatches"
        class="amst-calendar-surface__notice text-secondary"
      >
        {{ t('calendar.messages.noSearchResults') }}
      </div>
      <!-- /Empty Search -->

      <CalendarRoomTimeline
        :external-blocks-by-accommodation="externalBlocksByAccommodation"
        :pooled-blocks-by-type="pooledBlocksByType"
        :unassigned-bookings-by-type="unassignedBookingsByType"
        :external-block-states="externalBlockStates"
        :external-block-summaries="externalBlockSummaries"
        :show-source-icon="personalSettings.booking_source_icon"
        @open-external-block="openExternalBlockDrawer"
        :accommodation-types="accommodationTypes"
        :base-rate-plan="timeline.base_rate_plan"
        :collapsed-type-ids="collapsedTypeIds"
        :availability-conflict-targets="availabilityConflictTargets"
        :conflict-navigation-request="conflictNavigationRequest"
        :conflict-navigation-target="activeConflictTarget"
        :days="days"
        :events-by-accommodation="eventsByAccommodation"
        :selection-events-by-accommodation="selectionEventsByAccommodation"
        :from="anchorDate"
        :highlight-today="personalSettings.highlight_today"
        :highlight-weekends="personalSettings.highlight_weekends"
        :locale="locale"
        :occupancy-by-date="occupancyByDate"
        :rows="rows"
        :search="search"
        :search-match-key="activeMatchKey"
        :search-navigation-request="navigationRequest"
        :selection="selection"
        :show-base-room-rate="personalSettings.base_room_rate"
        :show-occupancy-percentage="!isMobile && personalSettings.occupancy_percentage"
        :show-room-type-availability="personalSettings.room_type_availability"
        :show-stay-length="personalSettings.stay_length"
        :timezone="timezone"
        :to="toDate"
        :interaction-event-id="interactionEventId"
        :interaction-locked="isInteractionLocked"
        :interaction-phase="interactionPhase"
        :pending-drag-state="pendingDragState"
        :placement-booking="placementBooking"
        :placement-hovered-accommodation-id="placementHoveredAccommodationId"
        :placement-navigation-accommodation-id="placementNavigationAccommodationId"
        :placement-navigation-request="placementNavigationRequest"
        :placement-options="placementOptions"
        @blocked-event-interaction="handleBlockedEventInteraction"
        @change-event="handleEventChange"
        @open-booking="openBookingDrawer"
        @open-service-period="openRoomStatusDrawer"
        @place-booking="handlePlacementSelection"
        @placement-hover="placementHoveredAccommodationId = $event"
        @selection-drag-start="clearSelection"
        @select-dates="selectDates"
        @toggle-type="toggleType"
      />

      <!-- Date Range Actions -->
      <Teleport to="body">
        <Transition name="amst-calendar-date-range-actions">
          <CalendarDateRangeActionBar
            v-if="isDateRangeActionBarVisible && selection"
            :locale="locale"
            :selection="selection"
            :timezone="timezone"
            @close="clearSelection"
            @new-booking="openBookingDialog"
            @set-room-status="openServicePeriodDialog"
            @block-dates="openBlockDialog"
          />
        </Transition>
      </Teleport>
      <!-- /Date Range Actions -->

      <!-- Unassigned Placement Actions -->
      <Teleport to="body">
        <Transition name="amst-calendar-date-range-actions">
          <CalendarUnassignedPlacementBar
            v-if="isPlacementActive && placementBooking"
            :assigning="isAssigning"
            :booking="placementBooking"
            :hovered-option="placementHoveredOption"
            :locale="locale"
            :selectable-count="placementSelectableCount"
            :warning-option="placementWarningOption"
            @back="backToUnassignedList"
            @cancel="cancelPlacement"
            @confirm-warning="confirmWarningPlacement"
          />
        </Transition>
      </Teleport>
      <!-- /Unassigned Placement Actions -->

      <!-- Undo Notice -->
      <Teleport to="body">
        <CalendarUndoMessage
          v-if="isUndoMessageActive"
          :action-label="t('calendar.messages.undoAction')"
          :state="undoMessageState"
          @undo="undoEventChange"
        />
      </Teleport>
      <!-- /Undo Notice -->

      <!-- Calendar Dialogs -->
      <Teleport to="body">
        <!-- Conflicts -->
        <CalendarConflictsDialog
          v-if="shouldMountConflictsDialog"
          v-model="isConflictsDialogOpen"
          :loading="isLoadingPropertyConflicts"
          :error="propertyConflictsError"
          :targets="conflictTargets"
          :accommodation-types="accommodationTypes"
          :events="propertyConflicts?.events ?? []"
          :locale="locale"
          :timezone="timezone"
          @navigate="navigateConflict"
          @open-external-block="openConflictExternalBlock"
          @open-booking="openConflictBooking"
          @open-unassigned="openConflictUnassigned"
          @retry="retryConflicts"
        />
        <!-- /Conflicts -->
        <BookingCreateDialog
          v-if="currentProperty && shouldMountBookingDialog"
          v-model="isBookingDialogOpen"
          v-model:mode="bookingMode"
          :accommodation-types="accommodationTypes"
          :default-start-date="anchorDate"
          :entry="dialogEntry"
          :is-loading-rate-plans="isLoadingRatePlans"
          :is-saving="isSavingAction"
          :property-id="currentProperty.id"
          :currency="currentProperty.baseCurrency"
          :rate-plans="ratePlans"
          :selection="selection"
          :server-error="actionError ?? ''"
          :external-blocks="calendarStore.externalBlockError?.blocks ?? null"
          :timezone="timezone"
          @save="saveBooking"
        />

        <CalendarServicePeriodCreateDialog
          v-if="currentProperty && shouldMountServicePeriodDialog"
          v-model="isServicePeriodDialogOpen"
          v-model:status="servicePeriodStatus"
          :accommodation-types="accommodationTypes"
          :default-start-date="anchorDate"
          :entry="dialogEntry"
          :is-saving="isSavingAction"
          :property-id="currentProperty.id"
          :selection="selection"
          :server-error="actionError ?? ''"
          @save="saveServicePeriod"
        />

        <CalendarBlockDialog
          v-if="currentProperty && shouldMountBlockDialog"
          v-model="isBlockDialogOpen"
          :accommodation-types="accommodationTypes"
          :block="null"
          :default-start-date="anchorDate"
          :property-id="currentProperty.id"
          :selection="blockDialogSelection"
          @saved="handleBlockSaved"
        />

        <CalendarEventChangeDialog
          v-if="changePreview && pendingChangeState"
          v-model="isChangeDialogOpen"
          :event="pendingChangeState.event"
          :from-accommodation-type-name="fromAccommodationTypeName"
          :from-room-name="fromRoomName"
          :locale="locale"
          :loading="interactionPhase === 'committing'"
          :preview="changePreview"
          :timezone="timezone"
          :to-accommodation-type-name="toAccommodationTypeName"
          :to-room-name="toRoomName"
          @confirm="confirmEventChange"
        />
      </Teleport>
      <!-- /Calendar Dialogs -->

      <Teleport to="body">
        <!-- External Block Drawer -->
        <CalendarExternalBlockDrawer
          v-if="currentProperty && shouldMountExternalBlockDrawer"
          v-model="isExternalBlockDrawerOpen"
          :event="selectedExternalBlock"
          :accommodation-types="accommodationTypes"
          :type-conflicts="timeline?.overbooking_conflicts ?? []"
          :room-conflicts="propertyConflicts?.room_conflicts ?? []"
          :locale="locale"
          :property-id="currentProperty.id"
          :timezone="timezone"
          @show-on-calendar="showExternalBlockOnCalendar"
          @updated="refreshTimeline"
        />
        <!-- /External Block Drawer -->
        <!-- Booking Drawer -->
        <BookingDrawer
          v-if="currentProperty && shouldMountBookingDrawer"
          v-model="isBookingDrawerOpen"
          :accommodation-types="accommodationTypes"
          :booking-id="selectedBookingId"
          :locale="locale"
          :property-id="currentProperty.id"
          :timezone="timezone"
          @open-booking="openConflictBooking"
          @open-service-period="openConflictServicePeriod"
          @refresh-pause-change="isBookingDrawerDialogOpen = $event"
          @updated="refreshTimeline"
        />
        <!-- /Booking Drawer -->

        <!-- Room Status Drawer -->
        <CalendarRoomStatusDrawer
          v-if="currentProperty && shouldMountRoomStatusDrawer"
          v-model="isRoomStatusDrawerOpen"
          :accommodation-types="accommodationTypes"
          :event="selectedServicePeriodEvent"
          :locale="locale"
          :property-id="currentProperty.id"
          :timezone="timezone"
          @open-booking="openConflictBooking"
          @refresh-pause-change="isRoomStatusDrawerDialogOpen = $event"
          @updated="refreshTimeline"
        />
        <!-- /Room Status Drawer -->
      </Teleport>
    </template>

    <!-- Unassigned Bookings -->
    <Teleport to="body">
      <CalendarUnassignedDialog
        v-if="currentProperty && shouldMountUnassignedDialog"
        v-model="isUnassignedDialogOpen"
        :locale="locale"
        :property-id="currentProperty.id"
        :timezone="timezone"
        @changed="handleUnassignedChanged"
        @place="startPlacement"
      />
    </Teleport>
    <!-- /Unassigned Bookings -->
  </section>
  <!-- External Block -->
  <BookingExternalBlockDialog
    v-if="shouldMountBlockedDialog"
    v-model="externalBlock.isOpen.value"
    :room-number="externalBlock.roomNumber.value"
    :blocks="externalBlock.blocks.value"
    :change-room="externalBlock.changeRoom.value"
    @close="closeExternalBlock"
    @change-room="changeBlockedPlacementRoom"
  />
  <!-- /External Block -->
</template>

<script setup lang="ts">
import { useExternalBlockDialog } from '@admin/composables/useExternalBlockDialog'
import type { CalendarRenderedEvent } from '@admin/views/calendar/calendarRenderedEvent'
import {
  isCalendarRenderedEvent,
  isCalendarIcalBlockEvent,
} from '@admin/views/calendar/calendarRenderedEvent'
import {
  getExternalBlockConflictRanges,
  getExternalBlockState,
  formatExternalBlockConflict,
} from '../calendarExternalBlock'
import { defineAsyncOverlay } from '@admin/components/async-overlay/defineAsyncOverlay'
import { CALENDAR_UNDO_DURATION_MS, createCalendarNoticeLifetime } from '../calendarNoticeLifetime'
import type {
  CalendarChangePreview,
  CalendarIcalBlockEvent,
  CalendarBookingCreatePayload,
  CalendarBookingEvent,
  CalendarServicePeriodCreatePayload,
  CalendarServicePeriodEvent,
  BookingAssignmentOption,
  UnassignedBooking,
} from '@ameliastay/shared'
import type { CalendarEventDragState } from '@admin/composables/useCalendarEventInteraction'
import { getOverdueDepartures } from '@admin/components/booking/bookingOverdue'
import { usePropertyClock } from '@admin/composables/usePropertyClock'
import { useCalendarAutoRefresh } from '@admin/composables/useCalendarAutoRefresh'
import { useCalendarDateRange } from '@admin/composables/useCalendarDateRange'
import { useCalendarDateSelection } from '@admin/composables/useCalendarDateSelection'
import type { CalendarDateSelection } from '../calendarSelection'
import { useCalendarFilters } from '@admin/composables/useCalendarFilters'
import { useCalendarSearchNavigation } from '@admin/composables/useCalendarSearchNavigation'
import { useCalendarTimelineRows } from '@admin/composables/useCalendarTimelineRows'
import { useCalendarStore } from '@admin/stores/pages/calendar/calendarStore'
import { useCalendarUnassignedStore } from '@admin/stores/pages/calendar/calendarUnassignedStore'
import type {
  CalendarConcurrentChangeError,
  CalendarStalePreviewError,
} from '@admin/stores/pages/calendar/calendarStore'
import { useEventListener } from '@vueuse/core'
import { getCalendarSelectionEventsByAccommodation } from '../calendarSelection'
import {
  CALENDAR_EVENT_DRAG_END_EVENT,
  CALENDAR_EVENT_DRAG_START_EVENT,
  formatCalendarChangeDate,
  isCalendarChangeTargetUnchanged,
  shouldConfirmCalendarEventChange,
  type CalendarEventInteractionPhase,
} from '../calendarEventInteraction'
import {
  type CalendarConflictNavigationTarget,
  getCalendarPropertyConflictTargets,
  getCalendarAvailabilityConflictTargets,
  getCalendarEventLabel,
  getCalendarOccupancyByDate,
  getCalendarSearchMatchKeys,
  isCalendarConflictTargetOutsideRange,
} from '../calendarTimeline'
import { AmMessage } from 'amelia-booking-ui'
import CalendarUndoMessage from './CalendarUndoMessage.vue'

const CalendarExternalBlockDrawer = defineAsyncOverlay(
  () => import('./CalendarExternalBlockDrawer.vue'),
)
const BookingDrawer = defineAsyncOverlay(
  () => import('@admin/components/booking/BookingDrawer.vue'),
)
const BookingExternalBlockDialog = defineAsyncOverlay(
  () => import('@admin/components/booking/BookingExternalBlockDialog.vue'),
)
const BookingCreateDialog = defineAsyncOverlay(
  () => import('@admin/components/booking/BookingCreateDialog.vue'),
)
const BookingOverdueDialog = defineAsyncOverlay(
  () => import('@admin/components/booking/BookingOverdueDialog.vue'),
)
const CalendarUnassignedDialog = defineAsyncOverlay(
  () => import('@admin/components/booking/unassigned/CalendarUnassignedDialog.vue'),
)
const CalendarConflictsDialog = defineAsyncOverlay(() => import('./CalendarConflictsDialog.vue'))
const CalendarServicePeriodCreateDialog = defineAsyncOverlay(
  () => import('./CalendarServicePeriodCreateDialog.vue'),
)
const CalendarBlockDialog = defineAsyncOverlay(() => import('./CalendarBlockDialog.vue'))
const CalendarRoomStatusDrawer = defineAsyncOverlay(() => import('./CalendarRoomStatusDrawer.vue'))
const CalendarEventChangeDialog = defineAsyncOverlay(
  () => import('./CalendarEventChangeDialog.vue'),
)

type CalendarDialogEntry = 'calendar_selection' | 'global_create'
type CalendarUndoMessageState = {
  disabled: boolean
  message: string
  showAction: boolean
  working: boolean
}

const props = withDefaults(
  defineProps<{
    refreshPaused?: boolean
  }>(),
  {
    refreshPaused: false,
  },
)

const emit = defineEmits<{
  openPersonalSettings: []
}>()

const { t } = useI18n()
const { isMobile } = utilResponsive()
const route = useRoute()
const router = useRouter()
const calendarStore = useCalendarStore()
const unassignedStore = useCalendarUnassignedStore()
const {
  actionError,
  error,
  isLoading,
  isLoadingPropertyConflicts,
  isLoadingRatePlans,
  isSavingAction,
  isSavingPersonalSettings,
  isUpdatingRoomStatusDrawer,
  arePersonalSettingsLoaded,
  personalSettings,
  propertyConflicts,
  propertyConflictsError,
  ratePlans,
  timeline,
  undoCommand,
} = storeToRefs(calendarStore)
const {
  actionError: unassignedActionError,
  isAssigning,
  placementBooking,
  placementOptions,
  propertySummary,
} = storeToRefs(unassignedStore)
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { getPropertyTimezone } = utilDateFormatter()
const isBookingDialogOpen = shallowRef(false)
const isBookingDrawerOpen = shallowRef(false)
const isBookingDrawerDialogOpen = shallowRef(false)
const isCalendarEventGestureActive = shallowRef(false)
const isRoomStatusDrawerOpen = shallowRef(false)
const isRoomStatusDrawerDialogOpen = shallowRef(false)
const isServicePeriodDialogOpen = shallowRef(false)
const isBlockDialogOpen = shallowRef(false)
const blockDialogSelection = shallowRef<CalendarDateSelection | null>(null)
const isUnassignedDialogOpen = shallowRef(false)
const isOverdueDialogOpen = shallowRef(false)
const bookingMode = shallowRef<'confirmed' | 'tentative'>('confirmed')
const servicePeriodStatus = shallowRef<'out_of_order' | 'out_of_service'>('out_of_order')
const dialogEntry = shallowRef<CalendarDialogEntry>('calendar_selection')
const pendingChangeState = shallowRef<CalendarEventDragState | null>(null)
const pendingDragState = shallowRef<CalendarEventDragState | null>(null)
const changePreview = shallowRef<CalendarChangePreview | null>(null)
const isChangeDialogOpen = shallowRef(false)
const interactionPhase = shallowRef<CalendarEventInteractionPhase>('idle')
const isUndoMessageActive = shallowRef(false)
const undoMessageState = reactive<CalendarUndoMessageState>({
  disabled: false,
  message: '',
  showAction: false,
  working: false,
})
const activeConflictTarget = shallowRef<CalendarConflictNavigationTarget | null>(null)
const isConflictsDialogOpen = shallowRef(false)
const conflictNavigationRequest = shallowRef(0)
const selectedExternalBlockId = shallowRef<number | null>(null)
const isExternalBlockDrawerOpen = shallowRef(false)
const shouldMountExternalBlockDrawer = useDeferredMount(isExternalBlockDrawerOpen)
const selectedBookingId = shallowRef<number | null>(null)
const selectedServicePeriodId = shallowRef<number | null>(null)
const placementHoveredAccommodationId = shallowRef<number | null>(null)
const placementNavigationAccommodationId = shallowRef<number | null>(null)
const placementNavigationRequest = shallowRef(0)
const placementWarningAccommodationId = shallowRef<number | null>(null)
const externalBlock = useExternalBlockDialog()
const shouldMountBlockedDialog = useDeferredMount(externalBlock.isOpen)
const shouldMountBookingDialog = useDeferredMount(isBookingDialogOpen)
const shouldMountBookingDrawer = useDeferredMount(isBookingDrawerOpen)
const shouldMountServicePeriodDialog = useDeferredMount(isServicePeriodDialogOpen)
const shouldMountBlockDialog = useDeferredMount(isBlockDialogOpen)
const shouldMountRoomStatusDrawer = useDeferredMount(isRoomStatusDrawerOpen)
const shouldMountUnassignedDialog = useDeferredMount(isUnassignedDialogOpen)
const shouldMountOverdueDialog = useDeferredMount(isOverdueDialogOpen)
const shouldMountConflictsDialog = useDeferredMount(isConflictsDialogOpen)

const selectedPriceRatePlanId = computed(() =>
  timeline.value?.base_rate_plan.status === 'resolved'
    ? timeline.value.base_rate_plan.rate_plan_id
    : null,
)
const currentProperty = computed(() => windowSettings.value.currentProperty)
const timezone = computed(() => getPropertyTimezone())
const { now: attentionNow } = usePropertyClock(timezone, () => {
  void refreshTimeline()
})
const overdueDepartures = computed(() =>
  getOverdueDepartures(
    propertyConflicts.value?.events ?? [],
    attentionNow.value,
    currentProperty.value?.checkOutTime ?? '11:00',
  ),
)
const locale = computed(() => windowSettings.value.wordpress.locale.replaceAll('_', '-'))
const isPlacementActive = computed(() => Boolean(placementBooking.value && placementOptions.value))
const isInteractionLocked = computed(
  () => interactionPhase.value !== 'idle' || isPlacementActive.value,
)
const isAutoRefreshPaused = computed(
  () =>
    props.refreshPaused ||
    !currentProperty.value ||
    !timeline.value ||
    isLoading.value ||
    isLoadingPropertyConflicts.value ||
    isCalendarEventGestureActive.value ||
    isInteractionLocked.value ||
    isSavingAction.value ||
    isUpdatingRoomStatusDrawer.value ||
    isBookingDialogOpen.value ||
    isServicePeriodDialogOpen.value ||
    isBlockDialogOpen.value ||
    isBookingDrawerDialogOpen.value ||
    isRoomStatusDrawerDialogOpen.value ||
    isUnassignedDialogOpen.value ||
    isConflictsDialogOpen.value ||
    isOverdueDialogOpen.value,
)
const isMutationBusy = computed(
  () =>
    isAssigning.value ||
    ['previewing', 'committing', 'refreshing', 'undoing'].includes(interactionPhase.value),
)
const interactionEventId = computed(() => pendingChangeState.value?.event.id ?? null)
const placementOptionsById = computed(
  () =>
    new Map(
      (placementOptions.value?.options ?? []).map(
        (option) => [option.accommodation_id, option] as const,
      ),
    ),
)
const placementHoveredOption = computed(
  () => placementOptionsById.value.get(placementHoveredAccommodationId.value ?? 0) ?? null,
)
const placementWarningOption = computed(
  () => placementOptionsById.value.get(placementWarningAccommodationId.value ?? 0) ?? null,
)
const placementSelectableCount = computed(
  () =>
    placementOptions.value?.options.filter(({ eligibility }) => eligibility !== 'blocked').length ??
    0,
)
const fromRoomName = computed(() =>
  pendingChangeState.value?.event.accommodation_id
    ? roomName(pendingChangeState.value.event.accommodation_id)
    : t('calendar.changeDialog.unassigned'),
)
const toRoomName = computed(() =>
  changePreview.value ? roomName(changePreview.value.target.accommodation_id) : '',
)
const fromAccommodationTypeName = computed(() =>
  pendingChangeState.value ? accommodationTypeNameForEvent(pendingChangeState.value.event) : '',
)
const toAccommodationTypeName = computed(() =>
  changePreview.value?.target.accommodation_type_id
    ? accommodationTypeName(changePreview.value.target.accommodation_type_id)
    : fromAccommodationTypeName.value,
)

const {
  anchorDate,
  days,
  goNext,
  goPrevious,
  goToday,
  rangeLabel,
  scale,
  setAnchorDate,
  setScale,
  toDate,
} = useCalendarDateRange({
  defaultRange: computed(() => personalSettings.value.default_range),
  timezone,
  locale,
})

const linkedBookingId = computed(() => {
  const value = Array.isArray(route.query.booking) ? route.query.booking[0] : route.query.booking
  const id = Number(value)

  return Number.isInteger(id) && id > 0 ? id : null
})
const linkedBookingDate = computed(() => {
  const value = Array.isArray(route.query.date) ? route.query.date[0] : route.query.date

  return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value) ? value : null
})

const externalBlocks = computed(() =>
  (timeline.value?.events ?? []).filter(isCalendarIcalBlockEvent),
)
const selectedExternalBlock = computed(
  () => externalBlocks.value.find((block) => block.id === selectedExternalBlockId.value) ?? null,
)
const externalBlockRanges = computed(
  () =>
    new Map(
      externalBlocks.value.map((block) => [
        block.id,
        getExternalBlockConflictRanges(
          block,
          timeline.value?.overbooking_conflicts ?? [],
          propertyConflicts.value?.room_conflicts ?? [],
        ),
      ]),
    ),
)
const externalBlockStates = computed(
  () =>
    new Map(
      externalBlocks.value.map((block) => [
        block.id,
        getExternalBlockState(block, externalBlockRanges.value.get(block.id) ?? []),
      ]),
    ),
)
const externalBlockSummaries = computed(
  () =>
    new Map(
      externalBlocks.value.map((block) => {
        const type = timeline.value?.accommodation_types.find(
          (candidate) => candidate.id === block.accommodation_type_id,
        )
        const room = type?.accommodations.find(
          (candidate) => candidate.id === block.accommodation_id,
        )
        const target =
          block.accommodation_id === null
            ? (type?.name ?? '')
            : t('calendar.overdue.room', { number: room?.accommodation_number ?? '' })
        return [
          block.id,
          formatExternalBlockConflict(
            externalBlockRanges.value.get(block.id) ?? [],
            target,
            locale.value,
            timezone.value,
            t,
          ),
        ]
      }),
    ),
)
watch(selectedExternalBlock, (block) => {
  if (!block) {
    isExternalBlockDrawerOpen.value = false
    selectedExternalBlockId.value = null
  }
})
const allEvents = computed(() => (timeline.value?.events ?? []).filter(isCalendarRenderedEvent))
const selectedServicePeriodEvent = computed<CalendarServicePeriodEvent | null>(() => {
  const event = allEvents.value.find(
    (candidate) =>
      candidate.kind === 'service_period' && candidate.id === selectedServicePeriodId.value,
  )

  return event?.kind === 'service_period' ? event : null
})
const { search, selectedStatuses, visibleEvents } = useCalendarFilters({
  events: allEvents,
  preferencesLoaded: arePersonalSettingsLoaded,
  rememberStatuses: computed(() => personalSettings.value.remember_status_filters),
  persistStatuses: computed(() => route.query.status !== 'tentative'),
})
// A Dashboard hold link opens Calendar with only tentative bookings visible.
watch(
  [() => route.query.status, arePersonalSettingsLoaded],
  ([status, loaded]) => {
    if (loaded && status === 'tentative') selectedStatuses.value = ['tentative']
  },
  { immediate: true },
)
const { clearSelection, selection, selectDates } = useCalendarDateSelection(
  computed(() => !isMobile.value),
  {
    preserveSelection: () =>
      isBookingDialogOpen.value || isServicePeriodDialogOpen.value || isBlockDialogOpen.value,
  },
)
const isDateRangeActionBarVisible = computed(
  () =>
    !isMobile.value &&
    Boolean(selection.value) &&
    !props.refreshPaused &&
    !isExternalBlockDrawerOpen.value &&
    !isBookingDrawerOpen.value &&
    !isRoomStatusDrawerOpen.value &&
    !isBookingDrawerDialogOpen.value &&
    !isRoomStatusDrawerDialogOpen.value &&
    !isBookingDialogOpen.value &&
    !isServicePeriodDialogOpen.value &&
    !isBlockDialogOpen.value &&
    !isChangeDialogOpen.value &&
    !isUnassignedDialogOpen.value &&
    !isPlacementActive.value,
)
const accommodationTypes = computed(() => timeline.value?.accommodation_types ?? [])

const selectionEventsByAccommodation = computed(() =>
  getCalendarSelectionEventsByAccommodation(allEvents.value),
)
const {
  collapsedTypeIds,
  eventsByAccommodation,
  externalBlocksByAccommodation,
  pooledBlocksByType,
  rows,
  toggleType,
  unassignedBookingsByType,
} = useCalendarTimelineRows({
  accommodationTypes,
  events: visibleEvents,
  externalBlocks,
  now: attentionNow,
  preferencesLoaded: arePersonalSettingsLoaded,
  propertyId: computed(() => currentProperty.value?.id ?? null),
  rememberExpandedRoomTypes: computed(() => personalSettings.value.remember_expanded_room_types),
})

const searchMatchKeys = computed(() =>
  getCalendarSearchMatchKeys(
    rows.value,
    eventsByAccommodation.value,
    search.value,
    externalBlocksByAccommodation.value,
    pooledBlocksByType.value,
    unassignedBookingsByType.value,
  ),
)
const {
  activeMatchKey,
  matchCount,
  navigate: navigateSearch,
  navigationRequest,
} = useCalendarSearchNavigation({
  matchKeys: searchMatchKeys,
  search,
})
const hasSearchMatches = computed(() => !search.value.trim() || matchCount.value > 0)

const accommodationTypeIdByRoomId = computed(
  () =>
    new Map(
      accommodationTypes.value.flatMap((type) =>
        type.accommodations.map((room) => [room.id, type.id] as const),
      ),
    ),
)
const availabilityConflictTargets = computed(() =>
  getCalendarAvailabilityConflictTargets(timeline.value?.overbooking_conflicts ?? []),
)
const conflictTargets = computed(() => getCalendarPropertyConflictTargets(propertyConflicts.value))
const conflictCount = computed(() => conflictTargets.value.length)
const occupancyByDate = computed<Record<string, number | null>>(() =>
  getCalendarOccupancyByDate(
    accommodationTypes.value,
    days.value.map((day) => day.date),
  ),
)

const retry = () => {
  const propertyId = currentProperty.value?.id
  if (propertyId) {
    calendarStore.fetchTimeline(propertyId, anchorDate.value, toDate.value)
  }
}

const retryConflicts = () => {
  const propertyId = currentProperty.value?.id
  if (propertyId) void calendarStore.fetchPropertyConflicts(propertyId)
}

let rangeLoadPromise: Promise<boolean> | null = null
let conflictEmphasisTimer: ReturnType<typeof setTimeout> | null = null

const clearConflictEmphasis = () => {
  if (conflictEmphasisTimer) {
    clearTimeout(conflictEmphasisTimer)
    conflictEmphasisTimer = null
  }
  activeConflictTarget.value = null
}

const navigateConflict = async (target: CalendarConflictNavigationTarget) => {
  isConflictsDialogOpen.value = false

  const propertyId = currentProperty.value?.id
  if (isCalendarConflictTargetOutsideRange(target, anchorDate.value, toDate.value)) {
    setAnchorDate(target.date)
    await nextTick()
    const loaded = await rangeLoadPromise
    if (!loaded || currentProperty.value?.id !== propertyId) return
  }
  selectedStatuses.value = []
  search.value = ''

  const typeId =
    target.kind === 'room'
      ? accommodationTypeIdByRoomId.value.get(target.accommodationId)
      : target.accommodationTypeId
  if (typeId && collapsedTypeIds.value.includes(typeId)) {
    toggleType(typeId)
    await nextTick()
  }

  if (conflictEmphasisTimer) {
    clearTimeout(conflictEmphasisTimer)
  }
  activeConflictTarget.value = target
  conflictNavigationRequest.value += 1
  conflictEmphasisTimer = setTimeout(clearConflictEmphasis, 2200)
}

const refreshTimeline = async () => {
  const propertyId = currentProperty.value?.id
  if (propertyId) {
    await Promise.all([
      calendarStore.fetchTimeline(propertyId, anchorDate.value, toDate.value, { silent: true }),
      unassignedStore.refresh(propertyId),
    ])
  }
}

const openUnassignedDialog = () => {
  if (!currentProperty.value || isPlacementActive.value) {
    return
  }

  isBookingDrawerOpen.value = false
  isRoomStatusDrawerOpen.value = false
  unassignedStore.setSearch('')
  unassignedStore.setAccommodationTypeId(null)
  unassignedStore.setCheckInDate(null)
  isUnassignedDialogOpen.value = true
}

const openConflictUnassigned = (target: CalendarConflictNavigationTarget) => {
  isConflictsDialogOpen.value = false
  openUnassignedDialog()
  unassignedStore.setAccommodationTypeId(
    target.kind === 'availability' ? target.accommodationTypeId : null,
  )
}

const handleUnassignedChanged = async (
  feedback: { guest: string; room: string; warning: boolean } | null,
) => {
  await refreshTimeline()
  if (!feedback) {
    return
  }

  AmMessage({
    message: t('calendar.unassigned.messages.assigned', {
      guest: feedback.guest,
      room: feedback.room,
    }),
    type: feedback.warning ? 'warning' : 'success',
  })
}

const startPlacement = async (booking: UnassignedBooking, accommodationId: number | null) => {
  clearSelection()
  placementHoveredAccommodationId.value = null
  placementWarningAccommodationId.value = null
  isBookingDrawerOpen.value = false
  isRoomStatusDrawerOpen.value = false
  if (collapsedTypeIds.value.includes(booking.accommodation_type.id)) {
    toggleType(booking.accommodation_type.id)
  }
  if (anchorDate.value !== booking.check_in) {
    setAnchorDate(booking.check_in)
  }
  await nextTick()
  placementNavigationAccommodationId.value = accommodationId
  placementNavigationRequest.value += 1
}

const cancelPlacement = () => {
  placementHoveredAccommodationId.value = null
  placementNavigationAccommodationId.value = null
  placementWarningAccommodationId.value = null
  unassignedStore.clearPlacement()
}

const closeExternalBlock = () => {
  externalBlock.close()
  unassignedStore.externalBlockError = null
}
const changeBlockedPlacementRoom = () => {
  closeExternalBlock()
  backToUnassignedList()
}
const backToUnassignedList = () => {
  cancelPlacement()
  isUnassignedDialogOpen.value = true
}

const commitPlacement = async (option: BookingAssignmentOption) => {
  const propertyId = currentProperty.value?.id
  const booking = placementBooking.value
  const expectedVersion = placementOptions.value?.booking.version
  if (!propertyId || !booking || !expectedVersion) {
    cancelPlacement()
    return
  }

  const response = await unassignedStore.assignAccommodation(
    propertyId,
    booking,
    option.accommodation_id,
    expectedVersion,
  )
  if (!response) {
    const blocked = unassignedStore.externalBlockError
    if (blocked) {
      externalBlock.open(blocked.blocks, option.accommodation_number, { changeRoom: true })
      return
    }
    AmMessage({
      message: unassignedActionError.value ?? t('calendar.unassigned.messages.assignmentFailed'),
      type: 'error',
    })
    return
  }

  cancelPlacement()
  await refreshTimeline()
  AmMessage({
    message: t('calendar.unassigned.messages.assigned', {
      guest: booking.guest.name,
      room: option.accommodation_number,
    }),
    type: response.warnings.length > 0 ? 'warning' : 'success',
  })
}

const handlePlacementSelection = (option: BookingAssignmentOption) => {
  placementHoveredAccommodationId.value = null
  if (option.eligibility === 'warning') {
    placementWarningAccommodationId.value = option.accommodation_id
    return
  }

  void commitPlacement(option)
}

const confirmWarningPlacement = () => {
  if (placementWarningOption.value) {
    void commitPlacement(placementWarningOption.value)
  }
}

const backgroundRefreshTimeline = async (): Promise<boolean> => {
  const propertyId = currentProperty.value?.id
  if (!propertyId) {
    return false
  }

  const refreshed = await calendarStore.fetchTimeline(propertyId, anchorDate.value, toDate.value, {
    background: true,
    silent: true,
  })
  if (refreshed) {
    void unassignedStore.fetchPropertySummary(propertyId)
  }

  return refreshed
}

const { markRefreshed: markAutoRefreshComplete } = useCalendarAutoRefresh({
  paused: isAutoRefreshPaused,
  refresh: backgroundRefreshTimeline,
  refreshKey: computed(
    () => `${currentProperty.value?.id ?? 0}:${anchorDate.value}:${toDate.value}`,
  ),
})

const openExternalBlockDrawer = (event: CalendarIcalBlockEvent) => {
  if (isInteractionLocked.value) return
  isBookingDrawerOpen.value = false
  selectedBookingId.value = null
  isRoomStatusDrawerOpen.value = false
  selectedServicePeriodId.value = null
  calendarStore.clearRoomStatusDrawer()
  selectedExternalBlockId.value = event.id
  isExternalBlockDrawerOpen.value = true
}
const showExternalBlockOnCalendar = async (target: CalendarConflictNavigationTarget) => {
  isExternalBlockDrawerOpen.value = false
  await navigateConflict(target)
}
const openConflictExternalBlock = async (block: CalendarIcalBlockEvent) => {
  isConflictsDialogOpen.value = false
  const propertyId = currentProperty.value?.id
  const target = conflictTargets.value.find((candidate) =>
    candidate.eventKeys.includes(`ical_block-${block.id}`),
  )
  if (target) await navigateConflict(target)
  if (currentProperty.value?.id !== propertyId) return
  const current = externalBlocks.value.find((candidate) => candidate.id === block.id)
  if (current) openExternalBlockDrawer(current)
}
const openBookingById = (bookingId: number) => {
  if (!currentProperty.value?.id || isInteractionLocked.value) return

  isExternalBlockDrawerOpen.value = false
  selectedBookingId.value = bookingId
  isRoomStatusDrawerOpen.value = false
  selectedServicePeriodId.value = null
  calendarStore.clearRoomStatusDrawer()
  isBookingDrawerOpen.value = true
  void router.replace({ query: { ...route.query, booking: String(bookingId) } })
}

const openBookingDrawer = (event: CalendarBookingEvent) => openBookingById(event.id)

const openRoomStatusDrawer = (event: CalendarServicePeriodEvent) => {
  const propertyId = currentProperty.value?.id
  if (!propertyId || isInteractionLocked.value) {
    return
  }

  isBookingDrawerOpen.value = false
  selectedBookingId.value = null
  isExternalBlockDrawerOpen.value = false
  selectedServicePeriodId.value = event.id
  isRoomStatusDrawerOpen.value = true
  void calendarStore.fetchRoomStatusDrawer(propertyId, event.id)
}

const openConflictBooking = (bookingId: number) => {
  isConflictsDialogOpen.value = false
  openBookingById(bookingId)
}

const openConflictServicePeriod = async (servicePeriodId: number) => {
  const period = allEvents.value.find(
    (event) => event.kind === 'service_period' && event.id === servicePeriodId,
  )
  if (period?.kind === 'service_period') {
    openRoomStatusDrawer(period)
    return
  }

  const eventKey = `service_period-${servicePeriodId}`
  const target = conflictTargets.value.find((candidate) => candidate.eventKeys.includes(eventKey))
  if (!target) {
    return
  }

  const typeId =
    target.kind === 'room'
      ? accommodationTypeIdByRoomId.value.get(target.accommodationId)
      : target.accommodationTypeId
  if (typeId && collapsedTypeIds.value.includes(typeId)) {
    toggleType(typeId)
    await nextTick()
  }

  isBookingDrawerOpen.value = false
  selectedBookingId.value = null
  activeConflictTarget.value = target
  conflictNavigationRequest.value += 1
  if (conflictEmphasisTimer) {
    clearTimeout(conflictEmphasisTimer)
  }
  conflictEmphasisTimer = setTimeout(clearConflictEmphasis, 2200)
}

const openBookingDialog = () => {
  const propertyId = currentProperty.value?.id
  if (!propertyId) {
    return
  }

  calendarStore.clearActionError()
  dialogEntry.value = 'calendar_selection'
  bookingMode.value = 'confirmed'
  isBookingDialogOpen.value = true
  void calendarStore.fetchRatePlans(propertyId)
}

const openServicePeriodDialog = () => {
  calendarStore.clearActionError()
  dialogEntry.value = 'calendar_selection'
  servicePeriodStatus.value = 'out_of_order'
  isServicePeriodDialogOpen.value = true
}

const openBlockDialog = () => {
  blockDialogSelection.value = selection.value ?? null
  isBlockDialogOpen.value = true
}

const openGlobalBlockDialog = () => {
  if (!currentProperty.value) return
  blockDialogSelection.value = null
  isBlockDialogOpen.value = true
}

const handleBlockSaved = async () => {
  clearSelection()
  await refreshTimeline()
  AmMessage({ message: t('calendar.block.messages.saved'), type: 'success' })
}

const openGlobalBookingDialog = () => {
  const propertyId = currentProperty.value?.id
  if (!propertyId) {
    return
  }

  calendarStore.clearActionError()
  dialogEntry.value = 'global_create'
  bookingMode.value = 'confirmed'
  isBookingDialogOpen.value = true
  void calendarStore.fetchRatePlans(propertyId)
}

const openGlobalServicePeriodDialog = () => {
  if (!currentProperty.value) {
    return
  }

  calendarStore.clearActionError()
  dialogEntry.value = 'global_create'
  servicePeriodStatus.value = 'out_of_order'
  isServicePeriodDialogOpen.value = true
}

const saveBooking = async (payload: CalendarBookingCreatePayload) => {
  try {
    const result = await calendarStore.saveBooking(payload)
    isBookingDialogOpen.value = false
    clearSelection()
    await refreshTimeline()

    AmMessage({
      message:
        payload.status === 'tentative'
          ? t('calendar.messages.tentativeSaved')
          : t('calendar.messages.bookingSaved'),
      type: result.warnings.length > 0 ? 'warning' : 'success',
    })
  } catch {
    // The store exposes a translated error inside the dialog.
  }
}

const saveServicePeriod = async (payload: CalendarServicePeriodCreatePayload) => {
  try {
    const result = await calendarStore.saveServicePeriod(payload)
    isServicePeriodDialogOpen.value = false
    clearSelection()
    await refreshTimeline()

    AmMessage({
      message:
        result.conflicts.length > 0
          ? t('calendar.messages.servicePeriodSavedWithConflicts', {
              count: result.conflicts.length,
            })
          : t('calendar.messages.servicePeriodSaved'),
      type: result.conflicts.length > 0 ? 'warning' : 'success',
    })
  } catch {
    // The store exposes a translated error inside the dialog.
  }
}

const clearEventChange = () => {
  pendingChangeState.value = null
  pendingDragState.value = null
  changePreview.value = null
  isChangeDialogOpen.value = false
  interactionPhase.value = 'idle'
  calendarStore.clearChangePreview()
}

const roomName = (accommodationId: number) =>
  accommodationTypes.value
    .flatMap((type) => type.accommodations)
    .find((room) => room.id === accommodationId)?.accommodation_number ?? String(accommodationId)

const accommodationTypeName = (accommodationTypeId: number) =>
  accommodationTypes.value.find((type) => type.id === accommodationTypeId)?.name ??
  String(accommodationTypeId)

const accommodationTypeNameForEvent = (event: CalendarRenderedEvent) => {
  if (event.kind === 'booking') {
    return accommodationTypeName(event.accommodation_type_id)
  }

  const typeId = accommodationTypeIdByRoomId.value.get(event.accommodation_id)
  return typeId ? accommodationTypeName(typeId) : ''
}

const serviceReasonLabel = (
  reason: Extract<CalendarRenderedEvent, { kind: 'service_period' }>['reason'],
) => {
  const labels = {
    owner_block: 'calendar.serviceReasons.ownerBlock',
    maintenance: 'calendar.serviceReasons.maintenance',
    damage: 'calendar.serviceReasons.damage',
    renovation: 'calendar.serviceReasons.renovation',
    other: 'calendar.serviceReasons.other',
  } as const
  return t(labels[reason])
}

const targetOverlapsEvent = (state: CalendarEventDragState, event: CalendarRenderedEvent) =>
  state.target.start_date < (event.end_date ?? '9999-12-31') &&
  event.start_date < (state.target.end_date ?? '9999-12-31')

const contextualizeChangePreview = (
  preview: CalendarChangePreview,
  state: CalendarEventDragState,
): CalendarChangePreview => {
  const oos = allEvents.value.find(
    (event) =>
      event.kind === 'service_period' &&
      event.service_status === 'out_of_service' &&
      event.accommodation_id === preview.target.accommodation_id &&
      targetOverlapsEvent(state, event),
  )

  return {
    ...preview,
    issues: preview.issues.map((issue) => {
      if (
        issue.code === 'ameliastay_accommodation_out_of_service' &&
        oos?.kind === 'service_period'
      ) {
        const reason =
          oos.notes?.trim() || serviceReasonLabel(oos.reason).toLocaleLowerCase(locale.value)
        return {
          ...issue,
          message: oos.end_date
            ? t('calendar.changeDialog.outOfService', {
                room: roomName(oos.accommodation_id),
                reason,
                date: formatCalendarChangeDate(oos.end_date, locale.value, timezone.value),
              })
            : t('calendar.changeDialog.outOfServiceOpen', {
                room: roomName(oos.accommodation_id),
                reason,
              }),
        }
      }

      const affectedNames = (issue.affected_booking_ids ?? []).flatMap((id) => {
        const booking = allEvents.value.find((event) => event.kind === 'booking' && event.id === id)
        return booking?.kind === 'booking' ? [booking.guest_name] : []
      })
      return affectedNames.length > 0
        ? {
            ...issue,
            message: t('calendar.changeDialog.bookingConflict', {
              name: affectedNames.join(', '),
            }),
          }
        : issue
    }),
  }
}

const canOfferUndo = (state: CalendarEventDragState, preview: CalendarChangePreview) =>
  state.event.kind === 'booking' &&
  ['tentative', 'confirmed'].includes(state.event.booking_status) &&
  state.event.accommodation_id !== null &&
  state.event.accommodation_type_id === preview.target.accommodation_type_id &&
  state.event.start_date === preview.target.start_date &&
  state.event.end_date === preview.target.end_date &&
  preview.outcome === 'valid' &&
  preview.issues.length === 0

const undoNotice = createCalendarNoticeLifetime()

const clearUndoMessage = (clearCommand = true) => {
  undoNotice.close()
  isUndoMessageActive.value = false
  undoMessageState.disabled = true
  undoMessageState.showAction = false
  if (clearCommand) {
    calendarStore.clearUndo()
  }
}

const showUndoMessage = (message: string) => {
  Object.assign(undoMessageState, {
    disabled: false,
    message,
    showAction: true,
    working: false,
  })
  isUndoMessageActive.value = true
  undoNotice.start(CALENDAR_UNDO_DURATION_MS, clearUndoMessage)
}

const replaceUndoMessage = (message: string) => {
  if (!isUndoMessageActive.value) {
    AmMessage({ duration: 4_000, message, type: 'success' })
    return
  }

  Object.assign(undoMessageState, {
    disabled: true,
    message,
    showAction: false,
    working: false,
  })
  undoNotice.start(4_000, () => clearUndoMessage(false))
}

const changeSuccessMessage = (state: CalendarEventDragState, preview: CalendarChangePreview) => {
  const eventName = getCalendarEventLabel(state.event)
  const roomChanged = state.event.accommodation_id !== preview.target.accommodation_id
  const datesChanged =
    state.event.start_date !== preview.target.start_date ||
    state.event.end_date !== preview.target.end_date
  const room = roomName(preview.target.accommodation_id)
  const checkin = formatCalendarChangeDate(
    preview.target.start_date,
    locale.value,
    timezone.value,
    false,
  )
  const checkout = preview.target.end_date
    ? formatCalendarChangeDate(preview.target.end_date, locale.value, timezone.value, false)
    : t('calendar.preview.untilCleared')
  const dates = `${checkin} → ${checkout}`

  if (state.event.kind === 'service_period') {
    return t('calendar.messages.servicePeriodChanged', { room })
  }
  if (roomChanged && datesChanged) {
    return t('calendar.messages.bookingMovedAndDatesChanged', { dates, name: eventName, room })
  }
  if (roomChanged) {
    return t('calendar.messages.bookingMoved', { dates, name: eventName, room })
  }

  return t('calendar.messages.bookingDatesChanged', { dates, name: eventName })
}

const handleBlockedEventInteraction = (event: CalendarRenderedEvent) => {
  if (event.kind !== 'booking') {
    return
  }

  const labels = {
    checked_out: 'calendar.messages.checkedOutLocked',
    cancelled: 'calendar.messages.cancelledLocked',
    no_show: 'calendar.messages.noShowLocked',
  } as const
  const label = labels[event.booking_status as keyof typeof labels]
  if (label) {
    AmMessage({ duration: 2_500, message: t(label), type: 'info' })
  }
}

const undoEventChange = async () => {
  const command = undoCommand.value
  const propertyId = currentProperty.value?.id
  if (isInteractionLocked.value || undoMessageState.working) {
    return
  }
  if (!command || !propertyId || command.expiresAt < Date.now()) {
    clearUndoMessage()
    return
  }

  undoNotice.pause()
  calendarStore.clearUndo()
  undoMessageState.disabled = true
  undoMessageState.working = true
  interactionPhase.value = 'undoing'
  try {
    const preview = await calendarStore.previewChange('booking', command.bookingId, {
      property_id: propertyId,
      target: command.originalTarget,
    })
    if (preview.outcome !== 'valid' || !preview.version_token) {
      throw new Error('Undo requires review')
    }
    await calendarStore.commitChange('booking', command.bookingId, {
      property_id: propertyId,
      target: preview.target,
      version_token: preview.version_token,
    })
    interactionPhase.value = 'refreshing'
    await refreshTimeline()
    interactionPhase.value = 'idle'
    replaceUndoMessage(
      t('calendar.messages.undoSaved', {
        name: command.eventLabel,
        room: roomName(command.originalTarget.accommodation_id),
      }),
    )
  } catch {
    clearUndoMessage(false)
    interactionPhase.value = 'idle'
    AmMessage({
      message: t('calendar.messages.undoUnavailable', {
        former: roomName(command.originalTarget.accommodation_id),
        current: roomName(command.currentTarget.accommodation_id),
      }),
      type: 'error',
    })
  }
}

const commitEventChange = async (allowRepreview = true) => {
  const state = pendingChangeState.value
  const preview = changePreview.value
  const propertyId = currentProperty.value?.id
  if (!state || !preview?.version_token || !propertyId) {
    clearEventChange()
    return
  }

  interactionPhase.value = 'committing'
  isChangeDialogOpen.value = false
  try {
    await calendarStore.commitChange(state.event.kind, state.event.id, {
      property_id: propertyId,
      target: preview.target,
      version_token: preview.version_token,
    })
  } catch (caught) {
    if (
      externalBlock.handle(caught, roomName(state.target.accommodation_id), { changeRoom: false })
    ) {
      clearEventChange()
      return
    }
    if (caught instanceof Error && 'concurrentChange' in caught) {
      const concurrentError = caught as CalendarConcurrentChangeError
      if (concurrentError.concurrentChange) {
        AmMessage({ message: t('calendar.messages.concurrentChange'), type: 'warning' })
        interactionPhase.value = 'refreshing'
        await refreshTimeline()
        clearEventChange()
        return
      }
    }
    const refreshedPreview =
      caught instanceof Error && 'refreshedPreview' in caught
        ? (caught as CalendarStalePreviewError).refreshedPreview
        : null
    if (refreshedPreview && allowRepreview) {
      const contextualPreview = contextualizeChangePreview(refreshedPreview, state)
      changePreview.value = contextualPreview
      if (
        contextualPreview.outcome !== 'invalid' &&
        contextualPreview.version_token &&
        shouldConfirmCalendarEventChange(state.event, contextualPreview.outcome)
      ) {
        interactionPhase.value = 'awaiting_confirmation'
        isChangeDialogOpen.value = true
        return
      }
      if (contextualPreview.outcome === 'valid' && contextualPreview.version_token) {
        await commitEventChange(false)
        return
      }
      AmMessage({
        message: contextualPreview.issues[0]?.message ?? t('calendar.messages.changeInvalid'),
        type: 'error',
      })
      clearEventChange()
      return
    }
    AmMessage({
      message: actionError.value ?? t('calendar.messages.changeCommitFailed'),
      type: 'error',
    })
    clearEventChange()
    return
  }

  const shouldOfferUndo = canOfferUndo(state, preview)
  const originalTarget =
    state.event.kind === 'booking' && state.event.accommodation_id !== null
      ? {
          accommodation_id: state.event.accommodation_id,
          accommodation_type_id: state.event.accommodation_type_id,
          start_date: state.event.start_date,
          end_date: state.event.end_date,
        }
      : null
  interactionPhase.value = 'refreshing'
  await refreshTimeline()
  const message = changeSuccessMessage(state, preview)
  clearEventChange()
  if (shouldOfferUndo && originalTarget) {
    calendarStore.offerUndo(
      state.event.id,
      getCalendarEventLabel(state.event),
      originalTarget,
      preview.target,
    )
    showUndoMessage(message)
  } else if (isUndoMessageActive.value) {
    calendarStore.clearUndo()
    replaceUndoMessage(message)
  } else {
    AmMessage({ duration: 4_000, message, type: 'success' })
  }
}

const handleEventChange = async (state: CalendarEventDragState) => {
  if (isCalendarChangeTargetUnchanged(state.event, state.target)) {
    return
  }

  const propertyId = currentProperty.value?.id
  if (!propertyId || isInteractionLocked.value) {
    return
  }

  pendingChangeState.value = state
  pendingDragState.value = state
  interactionPhase.value = 'previewing'

  let preview: CalendarChangePreview
  try {
    preview = await calendarStore.previewChange(state.event.kind, state.event.id, {
      property_id: propertyId,
      target: state.target,
    })
  } catch (caught) {
    if (
      externalBlock.handle(caught, roomName(state.target.accommodation_id), { changeRoom: false })
    ) {
      clearEventChange()
      return
    }
    AmMessage({
      message: actionError.value ?? t('calendar.messages.changePreviewFailed'),
      type: 'error',
    })
    clearEventChange()
    return
  }

  preview = contextualizeChangePreview(preview, state)
  changePreview.value = preview

  if (preview.outcome === 'invalid' || !preview.version_token) {
    AmMessage({
      message: preview.issues[0]?.message ?? t('calendar.messages.changeInvalid'),
      type: 'error',
    })
    clearEventChange()
    return
  }

  if (shouldConfirmCalendarEventChange(state.event, preview.outcome)) {
    interactionPhase.value = 'awaiting_confirmation'
    isChangeDialogOpen.value = true
    return
  }

  await commitEventChange()
}

const confirmEventChange = () => {
  void commitEventChange()
}

const selectPriceRatePlan = async (ratePlanId: number) => {
  const propertyId = currentProperty.value?.id
  if (!propertyId || isLoading.value || isSavingPersonalSettings.value) return

  if (
    !(await calendarStore.selectDisplayRatePlan(propertyId, ratePlanId)) &&
    currentProperty.value?.id === propertyId
  ) {
    AmMessage({ message: t('calendar.personalSettings.messages.saveFailed'), type: 'error' })
  }
}

const handleSelectionEscape = (event: KeyboardEvent) => {
  const target = event.target
  const isEditableTarget =
    target instanceof HTMLElement &&
    (target.matches('input, textarea, select') || target.isContentEditable)

  if (
    !personalSettings.value.keyboard_shortcuts ||
    event.key !== 'Escape' ||
    event.defaultPrevented ||
    isEditableTarget ||
    (!isDateRangeActionBarVisible.value && !isPlacementActive.value)
  ) {
    return
  }

  event.preventDefault()
  if (isPlacementActive.value) {
    cancelPlacement()
  } else {
    clearSelection()
  }
}

useEventListener(globalThis.document, 'keydown', handleSelectionEscape)
useEventListener(globalThis.window, CALENDAR_EVENT_DRAG_START_EVENT, () => {
  isCalendarEventGestureActive.value = true
})
useEventListener(globalThis.window, CALENDAR_EVENT_DRAG_END_EVENT, () => {
  isCalendarEventGestureActive.value = false
})

watch(isChangeDialogOpen, (visible) => {
  if (!visible && changePreview.value && interactionPhase.value === 'awaiting_confirmation') {
    clearEventChange()
  }
})

watch(isInteractionLocked, (locked) => {
  if (undoMessageState.showAction && !undoMessageState.working) {
    undoMessageState.disabled = locked
  }
})

watch(
  () => currentProperty.value?.id ?? null,
  (propertyId) => {
    cancelPlacement()
    isUnassignedDialogOpen.value = false
    isConflictsDialogOpen.value = false
    isOverdueDialogOpen.value = false
    unassignedStore.resetForProperty(propertyId)
    if (propertyId) {
      void unassignedStore.fetchPropertySummary(propertyId)
    }
  },
  { immediate: true },
)

watch(timeline, () => markAutoRefreshComplete())

watch(
  linkedBookingDate,
  (date) => {
    if (date && date !== anchorDate.value) {
      setAnchorDate(date)
    }
  },
  { immediate: true },
)

watch(
  [linkedBookingId, timeline],
  ([bookingId, loadedTimeline]) => {
    if (bookingId && loadedTimeline && !isBookingDrawerOpen.value) openBookingById(bookingId)
  },
  { immediate: true },
)

watch(isBookingDrawerOpen, (visible) => {
  if (visible || !route.query.booking) {
    return
  }

  const query = { ...route.query }
  delete query.booking
  delete query.date
  void router.replace({ query })
})

onBeforeUnmount(() => {
  clearUndoMessage()
  if (conflictEmphasisTimer) {
    clearTimeout(conflictEmphasisTimer)
  }
})

watch(
  () => conflictTargets.value.map((target) => target.key).join('|'),
  () => {
    clearConflictEmphasis()
  },
)

watch(
  [() => currentProperty.value?.id, anchorDate, toDate],
  ([propertyId]) => {
    clearSelection()
    isBookingDialogOpen.value = false
    isBookingDrawerOpen.value = false
    isBookingDrawerDialogOpen.value = false
    isRoomStatusDrawerOpen.value = false
    isRoomStatusDrawerDialogOpen.value = false
    isServicePeriodDialogOpen.value = false
    isBlockDialogOpen.value = false
    selectedBookingId.value = null
    selectedServicePeriodId.value = null
    isExternalBlockDrawerOpen.value = false
    selectedExternalBlockId.value = null
    calendarStore.clearRoomStatusDrawer()

    if (!propertyId) {
      calendarStore.clear()
      return
    }

    rangeLoadPromise = calendarStore.fetchTimeline(propertyId, anchorDate.value, toDate.value)
  },
  { immediate: true },
)

watch(
  [
    () => currentProperty.value?.id,
    () => personalSettings.value.base_rate_plan_ids?.[String(currentProperty.value?.id)],
  ],
  ([propertyId], [previousPropertyId]) => {
    if (propertyId && propertyId === previousPropertyId) {
      rangeLoadPromise = calendarStore.fetchTimeline(propertyId, anchorDate.value, toDate.value)
    }
  },
)

// A Dashboard deep link opens the existing global booking form after Calendar data is ready.
watch(
  [() => route.query.create, currentProperty, timeline, isLoading],
  ([create, property, loadedTimeline, loading]) => {
    if (create !== 'booking' || !property || !loadedTimeline || loading) return
    openGlobalBookingDialog()
    const query = { ...route.query }
    delete query.create
    void router.replace({ query })
  },
  { immediate: true, flush: 'post' },
)
</script>

<style scoped lang="scss">
.amst-calendar-surface {
  container: calendar-surface / inline-size;
  min-width: 0;
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 16px;

  // Mobile
  @include mobile-only {
    margin-right: -16px;
    margin-bottom: -24px;
    margin-left: -16px;
    flex: 1;
    min-height: 0;
  }

  &__state {
    min-height: 360px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    text-align: center;
  }

  &__notice {
    padding: 8px 12px;
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
    font-size: 14px;
    line-height: 20px;
  }

  &.is-change-pending :deep(.amst-calendar-toolbar) {
    opacity: 0.65;
    pointer-events: none;
  }
}
</style>
