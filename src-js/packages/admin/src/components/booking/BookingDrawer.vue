<template>
  <!-- Booking Drawer -->
  <AmDrawer
    v-if="props.bookingId && !props.initialAction"
    v-model="localModelValue"
    :title="t('calendar.bookingDrawer.title')"
    class="amst-calendar-booking-drawer"
    @closed="handleClosed"
  >
    <!-- Header Actions -->
    <template #headerActions>
      <AmButtonAction
        native-type="button"
        ref="headerActionsButtonRef"
        icon-start="dots"
        type="ghost"
        priority="secondary"
        :size="isMobile ? 'l' : 's'"
        :disabled="!drawerBookingDetails"
        @click="handleOpenContextMenu"
      />
    </template>
    <!-- /Header Actions -->

    <!-- Content -->
    <div class="amst-calendar-booking-drawer__content am-flex am-flex-direction-column">
      <DrawerSection>
        <!-- Loading -->
        <AmSkeleton v-if="isLoadingDrawerBooking && !drawerBookingDetails" animated>
          <template #template>
            <div
              class="amst-calendar-booking-drawer__skeleton am-flex am-flex-direction-column am-gap-16"
            >
              <!-- Header -->
              <div class="am-flex am-align-items-start am-justify-content-between am-gap-12">
                <div class="am-flex am-flex-direction-column am-gap-2 am-flex-1">
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-name" />
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-meta" />
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-range" />
                </div>
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-badge" />
              </div>
              <!-- /Header -->

              <!-- Condition -->
              <div class="amst-calendar-booking-drawer__skeleton-alert am-flex am-gap-12">
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-alert-icon" />
                <div class="am-flex am-flex-1 am-flex-direction-column am-gap-4">
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-alert-title" />
                  <AmSkeletonItem
                    class="amst-calendar-booking-drawer__skeleton-alert-description"
                  />
                </div>
              </div>
              <!-- /Condition -->

              <!-- Actions -->
              <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-button" />
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-button" />
              </div>
              <!-- /Actions -->
            </div>
          </template>
        </AmSkeleton>
        <!-- /Loading -->

        <!-- Error -->
        <div
          v-else-if="drawerError"
          class="amst-calendar-booking-drawer__error am-flex am-flex-direction-column am-align-items-start am-gap-12"
        >
          <span class="regular-14 text-secondary">{{ drawerError }}</span>
          <AmButtonAction native-type="button" priority="secondary" type="ghost" @click="retry">
            {{ t('calendar.bookingDrawer.actions.retry') }}
          </AmButtonAction>
        </div>
        <!-- /Error -->

        <!-- Overview -->
        <CalendarBookingDrawerOverview
          v-else-if="drawerBookingDetails"
          :accommodation-types="props.accommodationTypes"
          :audit="drawerBookingAudit"
          :details="drawerBookingDetails"
          :is-updating="isUpdatingDrawerBooking"
          :locale="props.locale"
          :timezone="props.timezone"
          @assign-room="isAssignmentDialogOpen = true"
          @edit="openEditDialog"
          @record-payment="openRecordPayment"
          @record-refund="openRecordRefund"
          @lifecycle-action="handleLifecycleAction"
        />
        <!-- /Overview -->
      </DrawerSection>

      <!-- Stay Loading -->
      <DrawerSection v-if="isLoadingDrawerBooking && !drawerBookingDetails">
        <AmSkeleton animated>
          <template #template>
            <div class="am-flex am-flex-direction-column am-gap-12">
              <!-- Header -->
              <div class="am-flex am-align-items-center am-gap-8">
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-section-icon" />
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-section-title" />
              </div>
              <!-- /Header -->

              <!-- Journey -->
              <div class="am-flex am-gap-8">
                <div
                  v-for="item in 3"
                  :key="item"
                  class="amst-calendar-booking-drawer__skeleton-journey am-flex am-flex-1 am-flex-direction-column am-gap-4"
                >
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-journey-value" />
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-journey-label" />
                </div>
              </div>
              <!-- /Journey -->

              <!-- Assigned Room -->
              <div
                class="amst-calendar-booking-drawer__skeleton-room am-flex am-flex-direction-column am-gap-2"
              >
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-room-title" />
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-room-meta" />
              </div>
              <!-- /Assigned Room -->
            </div>
          </template>
        </AmSkeleton>
      </DrawerSection>
      <!-- /Stay Loading -->

      <!-- Stay -->
      <DrawerSection v-else-if="drawerBookingDetails">
        <CalendarBookingDrawerStay
          :accommodation-types="props.accommodationTypes"
          :details="drawerBookingDetails"
          :locale="props.locale"
          :timezone="props.timezone"
        />
      </DrawerSection>
      <!-- /Stay -->
      <!-- Extras -->
      <DrawerSection v-if="drawerBookingDetails && drawerBookingDetails.extras?.length">
        <CalendarBookingDrawerExtras :details="drawerBookingDetails" />
      </DrawerSection>
      <!-- /Extras -->

      <!-- Payment Loading -->
      <DrawerSection v-if="isLoadingDrawerBooking && !drawerBookingDetails">
        <AmSkeleton animated>
          <template #template>
            <div class="am-flex am-flex-direction-column am-gap-12">
              <!-- Header -->
              <div class="am-flex am-align-items-center am-gap-8">
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-section-icon" />
                <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-section-title" />
              </div>
              <!-- /Header -->

              <!-- Payment State -->
              <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-payment-summary" />
              <!-- /Payment State -->

              <!-- Collection Progress -->
              <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-payment-progress" />
              <!-- /Collection Progress -->

              <!-- Totals -->
              <div class="am-flex am-flex-direction-column am-gap-8">
                <div
                  v-for="item in 5"
                  :key="item"
                  class="amst-calendar-booking-drawer__skeleton-payment-row am-flex am-align-items-start am-justify-content-between am-gap-16"
                  :class="{ 'is-divided': item === 3 || item === 5 }"
                >
                  <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-payment-label" />
                  <div class="am-flex am-align-items-end am-flex-direction-column am-gap-2">
                    <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-payment-amount" />
                    <AmSkeletonItem
                      v-if="item === 5"
                      class="amst-calendar-booking-drawer__skeleton-payment-due"
                    />
                  </div>
                </div>
              </div>
              <!-- /Totals -->

              <!-- Pricing Breakdown Disclosure -->
              <AmSkeletonItem class="amst-calendar-booking-drawer__skeleton-payment-button" />
              <!-- /Pricing Breakdown Disclosure -->
            </div>
          </template>
        </AmSkeleton>
      </DrawerSection>
      <!-- /Payment Loading -->

      <!-- Payment -->
      <DrawerSection v-else-if="drawerBookingDetails">
        <CalendarBookingDrawerPayment
          :details="drawerBookingDetails"
          :locale="props.locale"
          :timezone="props.timezone"
        />
      </DrawerSection>
      <!-- /Payment -->

      <!-- Guest -->
      <DrawerSection v-if="drawerBookingDetails">
        <CalendarBookingDrawerGuest :details="drawerBookingDetails" />
      </DrawerSection>
      <!-- /Guest -->

      <!-- Requests and Notes -->
      <DrawerSection v-if="drawerBookingDetails">
        <CalendarBookingDrawerNotes
          :details="drawerBookingDetails"
          :is-saving="isUpdatingDrawerBooking"
          @save="saveInternalNote"
        />
      </DrawerSection>
      <!-- /Requests and Notes -->

      <!-- Conflicts -->
      <template v-if="drawerBookingDetails">
        <DrawerSection
          v-for="conflict in drawerBookingDetails.conflicts"
          :key="
            conflict.kind === 'booking'
              ? `booking-${conflict.booking.id}`
              : `service-period-${conflict.service_period.id}`
          "
        >
          <CalendarBookingDrawerConflict
            :conflict="conflict"
            :current-check-in="drawerBookingDetails.check_in"
            :current-check-out="drawerBookingDetails.check_out"
            :current-guest-name="drawerGuestName"
            :is-updating="isUpdatingDrawerBooking"
            :locale="props.locale"
            :room-name="drawerRoomName"
            :timezone="props.timezone"
            @change-to-out-of-service="changeConflictPeriodToOutOfService"
            @edit-booking="openEditDialog"
            @open-booking="emit('openBooking', $event)"
            @open-service-period="emit('openServicePeriod', $event)"
          />
        </DrawerSection>
      </template>
      <!-- /Conflicts -->

      <!-- Recent Activity -->
      <DrawerSection v-if="drawerBookingDetails">
        <CalendarBookingDrawerActivity
          :audit="drawerBookingAudit"
          :details="drawerBookingDetails"
          :locale="props.locale"
          :timezone="props.timezone"
        />
      </DrawerSection>
      <!-- /Recent Activity -->
    </div>
    <!-- /Content -->
  </AmDrawer>
  <!-- /Booking Drawer -->

  <!-- Transition Confirmation -->
  <CalendarBookingTransitionDialog
    v-if="pendingCapability && pendingLifecycleAction && drawerBookingDetails"
    v-model="isTransitionDialogOpen"
    :action="pendingLifecycleAction"
    :capability="pendingCapability"
    :id-document-missing="needsIdDocument"
    :error="drawerActionError"
    :currency="drawerBookingDetails.currency"
    :guest-name="drawerGuestName"
    :room-name="drawerRoomName"
    :loading="isUpdatingDrawerBooking"
    @confirm="confirmLifecycleAction"
  />
  <!-- /Transition Confirmation -->

  <!-- Record Payment -->
  <CalendarBookingRecordPaymentDialog
    v-if="isRecordPaymentOpen && drawerBookingDetails"
    :key="drawerBookingDetails.id"
    v-model="isRecordPaymentOpen"
    :details="drawerBookingDetails"
    :guest-name="drawerGuestName"
    :property-id="props.propertyId"
    :loading="isUpdatingDrawerBooking"
    :error="drawerActionError"
    @save="savePayment"
  />
  <!-- /Record Payment -->

  <!-- Record Refund -->
  <CalendarBookingRecordRefundDialog
    v-if="isRecordRefundOpen && drawerBookingDetails"
    :key="drawerBookingDetails.id"
    v-model="isRecordRefundOpen"
    :booking="refundBooking"
    :payments="refundablePayments"
    :guest-name="drawerGuestName"
    :property-id="props.propertyId"
    :stay-finished="drawerBookingDetails.stay_finished"
    :loading="isUpdatingDrawerBooking"
    :error="drawerActionError"
    @save="saveRefund"
  />
  <!-- /Record Refund -->

  <!-- Adjust Balance (AMST-159) -->
  <CalendarBookingAdjustBalanceDialog
    v-if="isAdjustBalanceOpen && drawerBookingDetails"
    :key="drawerBookingDetails.id"
    v-model="isAdjustBalanceOpen"
    :booking="adjustBalanceBooking"
    :guest-name="drawerGuestName"
    :property-id="props.propertyId"
    :loading="isUpdatingDrawerBooking"
    :error="drawerActionError"
    @save="saveAdjustment"
  />
  <!-- /Adjust Balance -->

  <!-- Edit Booking -->
  <CalendarBookingEditDialog
    v-if="drawerBookingDetails && bookingEvent"
    ref="editDialog"
    v-model="isEditDialogOpen"
    :accommodation-types="props.accommodationTypes"
    :details="drawerBookingDetails"
    :event="bookingEvent"
    :is-loading-rate-plans="isLoadingRatePlans"
    :is-previewing="isPreviewingBookingEdit"
    :is-saving="isUpdatingDrawerBooking"
    :locale="props.locale"
    :rate-plans="ratePlans"
    :server-error="drawerActionError ?? ''"
    :timezone="props.timezone"
    @preview="previewEdit"
    @save="saveEdit"
  />
  <!-- /Edit Booking -->
  <!-- External Block -->
  <BookingExternalBlockDialog
    v-model="externalBlock.isOpen.value"
    :room-number="externalBlock.roomNumber.value"
    :blocks="externalBlock.blocks.value"
    :change-room="true"
    @close="closeExternalBlock"
    @change-room="changeBlockedRoom"
  />
  <!-- /External Block -->

  <!-- Assign Room -->
  <CalendarUnassignedDialog
    v-if="drawerBookingDetails && isAssignmentDialogOpen"
    v-model="isAssignmentDialogOpen"
    :initial-booking="{
      id: drawerBookingDetails.id,
      number: drawerBookingDetails.booking_number,
    }"
    :allow-placement="false"
    :locale="props.locale"
    :property-id="props.propertyId"
    :timezone="props.timezone"
    @changed="handleRoomAssigned"
  />
  <!-- /Assign Room -->

  <!-- Overflow Action -->
  <CalendarBookingOverflowActionDialog
    v-if="pendingOverflowAction"
    ref="overflowActionDialog"
    v-model="isOverflowActionDialogOpen"
    :action="pendingOverflowAction"
    :booking-id="props.bookingId"
    :loading="isUpdatingDrawerBooking"
    :property-id="props.propertyId"
    @confirm="confirmOverflowAction"
  />
  <!-- /Overflow Action -->
</template>

<script setup lang="ts">
import type { GuestIdDocumentInput } from '@ameliastay/shared'
import BookingExternalBlockDialog from './BookingExternalBlockDialog.vue'
import { useExternalBlockDialog } from '@admin/composables/useExternalBlockDialog'
import { isBookingMenuActionVisible } from './bookingMenuVisibility'
import { useBookingEntryAction } from './useBookingEntryAction'
import type {
  CalendarAccommodationType,
  AdjustBalanceRequest,
  RecordPaymentRequest,
  RecordRefundRequest,
  RefundablePayment,
  CalendarBookingActionCapability,
  CalendarBookingLifecycleAction,
  CalendarBookingLifecycleResponse,
  CalendarBookingEditPreview,
  CalendarBookingEditTarget,
  CalendarBookingServicePeriodConflict,
} from '@ameliastay/shared'
import { useBookingDrawer } from '@admin/composables/useBookingDrawer'
import { useBookingClipboard } from '@admin/composables/useBookingClipboard'
import { useDrawerContextMenu } from '@admin/composables/useDrawerContextMenu'
import type { ContextMenuAction } from '@admin/types'
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, getBookingRefundablePayments } from '@ameliastay/shared'
import { settlementMethodNames } from './settlement/bookingSettlementPresentation'
import { bookingEditTargetFromDetail } from '../../views/calendar/calendarBookingEdit'
import { bookingDrawerEvent } from './bookingDrawerEvent'
import type { SettlementCommitPayload } from './settlement/useBookingSettlementPreview'

type OverflowAction = 'cancel' | 'no-show'
type EntryAction =
  | 'confirm'
  | 'check-in'
  | 'check-out'
  | 'cancel'
  | 'no-show'
  | 'edit'
  | 'assign'
  | 'payment'
  | 'copy-reference'
  | 'copy-link'

const props = defineProps<{
  /** Run a table-menu action with its existing dialog, without the details panel. */
  initialAction?: EntryAction | null
  accommodationTypes: CalendarAccommodationType[]
  bookingId: number | null
  locale: string
  modelValue: boolean
  propertyId: number
  timezone: string
}>()

const emit = defineEmits<{
  updated: [bookingId: number]
  openBooking: [bookingId: number]
  openServicePeriod: [servicePeriodId: number]
  refreshPauseChange: [paused: boolean]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const { isMobile } = utilResponsive()
const drawer = useBookingDrawer()
const externalBlock = useExternalBlockDialog()
const {
  actionError: drawerActionError,
  audit: drawerBookingAudit,
  details: drawerBookingDetails,
  error: drawerError,
  loading: isLoadingDrawerBooking,
  updating: isUpdatingDrawerBooking,
  loadingRatePlans: isLoadingRatePlans,
  previewing: isPreviewingBookingEdit,
  ratePlans,
} = drawer
const { copyReference, copyLink } = useBookingClipboard()

const isRecordPaymentOpen = shallowRef(false)
const isRecordRefundOpen = shallowRef(false)
const isAdjustBalanceOpen = shallowRef(false)
const refundablePayments = shallowRef<RefundablePayment[]>([])
/** The booking fields the Adjust balance dialog reads (AMST-159). */
const adjustBalanceBooking = computed(() => {
  const details = drawerBookingDetails.value!

  return {
    id: details.id,
    booking_number: details.booking_number,
    currency: details.currency,
    total_amount_cents: details.total_amount_cents,
    net_collected_cents: details.payment_summary.net_collected_cents,
    adjustments_cents: details.payment_summary.adjustments_cents,
    balance_due_cents: details.payment_summary.balance_due_cents,
  }
})
/** The booking fields the Record refund dialog reads. */
const refundBooking = computed(() => {
  const details = drawerBookingDetails.value!

  return {
    id: details.id,
    booking_number: details.booking_number,
    currency: details.currency,
    balance_due_cents: details.payment_summary.balance_due_cents,
    refund_due_cents: details.payment_summary.refund_due_cents,
  }
})
const isTransitionDialogOpen = shallowRef(false)
const isEditDialogOpen = shallowRef(false)
const isAssignmentDialogOpen = shallowRef(false)
const isOverflowActionDialogOpen = shallowRef(false)
const pendingOverflowAction = shallowRef<OverflowAction | null>(null)
const overflowActionDialog = shallowRef<{
  handleCommitError: (caught: unknown) => boolean
} | null>(null)
const headerActionsButtonRef = ref()
const editDialog = shallowRef<{
  setPreview: (preview: CalendarBookingEditPreview | null) => void
  focusRoom: () => void
} | null>(null)
const pendingLifecycleAction = shallowRef<CalendarBookingLifecycleAction | null>(null)
const localModelValue = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
const isRefreshPaused = computed(
  () =>
    isUpdatingDrawerBooking.value ||
    isPreviewingBookingEdit.value ||
    isRecordPaymentOpen.value ||
    isRecordRefundOpen.value ||
    isAdjustBalanceOpen.value ||
    isEditDialogOpen.value ||
    isAssignmentDialogOpen.value ||
    isTransitionDialogOpen.value ||
    isOverflowActionDialogOpen.value,
)
const pendingCapability = computed<CalendarBookingActionCapability | null>(() => {
  if (!drawerBookingDetails.value || !pendingLifecycleAction.value) {
    return null
  }
  if (pendingLifecycleAction.value === 'confirm') {
    return drawerBookingDetails.value.available_actions.confirm
  }
  if (pendingLifecycleAction.value === 'check-in') {
    return drawerBookingDetails.value.available_actions.check_in
  }

  return drawerBookingDetails.value.available_actions.check_out
})
const needsIdDocument = computed(() => {
  const registration = drawerBookingDetails.value?.guest_id_document
  return (
    pendingLifecycleAction.value === 'check-in' &&
    registration?.collect === true &&
    registration.document === null
  )
})
const drawerGuestName = computed(() => drawerBookingDetails.value?.guest?.name ?? '')
const drawerRoomName = computed(() => {
  const accommodationId = drawerBookingDetails.value?.accommodation_id
  if (!accommodationId) {
    return t('calendar.bookingDrawer.overview.unassigned')
  }

  return (
    props.accommodationTypes
      .flatMap((type) => type.accommodations)
      .find((accommodation) => accommodation.id === accommodationId)?.accommodation_number ??
    String(accommodationId)
  )
})
const bookingEvent = computed(() =>
  drawerBookingDetails.value ? bookingDrawerEvent(drawerBookingDetails.value) : null,
)
const overflowActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('calendar.bookingDrawer.actions.copyReference'),
    icon: 'copy',
    handler: copyBookingReference,
  },
  {
    label: t('calendar.bookingDrawer.actions.copyLink'),
    icon: 'link-closed',
    handler: copyBookingLink,
  },
  {
    label: t('calendar.bookingDrawer.actions.adjustBalance'),
    icon: 'wallet',
    isDisabled: () => isUpdatingDrawerBooking.value,
    isHidden: () => !drawerBookingDetails.value?.can_adjust_balance,
    handler: () => openAdjustBalance(),
  },
  {
    label: t('calendar.bookingDrawer.actions.markNoShow'),
    icon: 'user-no-show-cross',
    isDisabled: () =>
      isUpdatingDrawerBooking.value ||
      !drawerBookingDetails.value?.available_actions.no_show.available,
    isHidden: () =>
      !isBookingMenuActionVisible(drawerBookingDetails.value?.available_actions.no_show),
    handler: () => openOverflowAction('no-show'),
  },
  {
    label: t('calendar.bookingDrawer.actions.cancelBooking'),
    icon: 'calendar-off',
    danger: true,
    divided: true,
    isDisabled: () =>
      isUpdatingDrawerBooking.value ||
      !drawerBookingDetails.value?.available_actions.cancel.available,
    isHidden: () =>
      !isBookingMenuActionVisible(drawerBookingDetails.value?.available_actions.cancel),
    handler: () => openOverflowAction('cancel'),
  },
])
const { handleOpenContextMenu } = useDrawerContextMenu({
  actions: () => overflowActions.value,
  buttonRef: headerActionsButtonRef,
  entityId: () => props.bookingId,
})

const runEntryAction = async (action: EntryAction) => {
  const details = drawerBookingDetails.value
  if (!details || isUpdatingDrawerBooking.value) return
  const key = action.replaceAll('-', '_') as keyof typeof details.available_actions
  if (key in details.available_actions && !details.available_actions[key].available) {
    AmMessage({ message: t('calendar.bookingDrawer.messages.actionFailed'), type: 'error' })
    return
  }
  if (action === 'confirm' || action === 'check-in' || action === 'check-out')
    await handleLifecycleAction(action)
  else if (action === 'cancel' || action === 'no-show') openOverflowAction(action)
  else if (action === 'edit' && details.edit_policy.available) openEditDialog()
  else if (action === 'assign' && details.edit_policy.editable_fields.includes('accommodation_id'))
    isAssignmentDialogOpen.value = true
  else if (action === 'payment' && details.can_record_payment) openRecordPayment()
  else if (action === 'copy-reference') copyBookingReference()
  else if (action === 'copy-link') copyBookingLink()
  else AmMessage({ message: t('calendar.bookingDrawer.messages.actionFailed'), type: 'error' })
}

const retry = () => {
  if (props.bookingId) {
    void drawer.load(props.propertyId, props.bookingId)
  }
}

const copyBookingReference = () => {
  const reference = drawerBookingDetails.value?.booking_number
  if (reference) void copyReference(reference)
}

const copyBookingLink = () => {
  const details = drawerBookingDetails.value
  if (details && props.bookingId) void copyLink(props.bookingId, details.check_in)
}

const openOverflowAction = (action: OverflowAction) => {
  pendingOverflowAction.value = action
  isOverflowActionDialogOpen.value = true
}

const confirmOverflowAction = async (payload: SettlementCommitPayload) => {
  if (!props.bookingId || !pendingOverflowAction.value) {
    return
  }

  try {
    const response =
      pendingOverflowAction.value === 'cancel'
        ? await drawer.cancel(
            props.propertyId,
            props.bookingId,
            payload.reason,
            payload.waiveFee,
            payload.expected,
          )
        : await drawer.markNoShow(
            props.propertyId,
            props.bookingId,
            payload.waiveFee,
            payload.expected,
          )
    AmMessage({
      message: [
        t(
          pendingOverflowAction.value === 'cancel'
            ? 'calendar.bookingDrawer.messages.cancelled'
            : 'calendar.bookingDrawer.messages.noShow',
        ),
        manualRefundNotice(response.settlement),
      ]
        .filter(Boolean)
        .join(' '),
      type: 'success',
    })

    isOverflowActionDialogOpen.value = false
    pendingOverflowAction.value = null
    emit('updated', props.bookingId)
  } catch (caught) {
    // Amounts changed since the preview: the dialog shows the new ones and asks to confirm again.
    if (overflowActionDialog.value?.handleCommitError(caught)) {
      drawerActionError.value = null
      return
    }
    AmMessage({
      message: drawerActionError.value || t('calendar.bookingDrawer.messages.actionFailed'),
      type: 'error',
    })
  }
}

const performLifecycleAction = async (
  action: CalendarBookingLifecycleAction,
  confirmWarnings: boolean,
  extra?: { guestIdDocument?: GuestIdDocumentInput },
): Promise<boolean> => {
  if (!props.bookingId) {
    return false
  }

  try {
    await drawer.transition(
      props.propertyId,
      props.bookingId,
      action,
      confirmWarnings,
      ...(extra ? [extra] : []),
    )
    const messages: Record<CalendarBookingLifecycleAction, string> = {
      confirm: 'calendar.bookingDrawer.messages.confirmed',
      'check-in': 'calendar.bookingDrawer.messages.checkedIn',
      'check-out': 'calendar.bookingDrawer.messages.checkedOut',
    }
    AmMessage({ message: t(messages[action]), type: 'success' })
    emit('updated', props.bookingId)
    return true
  } catch {
    AmMessage({
      message: drawerActionError.value || t('calendar.bookingDrawer.messages.actionFailed'),
      type: 'error',
    })
    return false
  }
}

const handleLifecycleAction = (action: CalendarBookingLifecycleAction) => {
  pendingLifecycleAction.value = action
  if (pendingCapability.value?.requires_confirmation || needsIdDocument.value) {
    isTransitionDialogOpen.value = true
    return
  }

  return performLifecycleAction(action, false)
}

/** Cash, terminal and bank transfer money the gateway cannot return: staff hand it back and record it (AMST-184). */
const manualRefundNotice = (settlement: CalendarBookingLifecycleResponse['settlement']) => {
  const split = settlement?.refund_split
  if (!split || split.manual_cents <= 0) return ''

  return t('calendar.bookingDrawer.messages.manualRefundDue', {
    amount: formatPrice(split.manual_cents / 100, settlement.currency),
    method: settlementMethodNames(split.manual_methods, 'manual', true, {
      t,
      locale: props.locale,
      money: (cents, currency) => formatPrice(cents / 100, currency),
    }),
  })
}

const openRecordRefund = async () => {
  if (isUpdatingDrawerBooking.value || !props.bookingId) return
  const bookingId = props.bookingId
  drawerActionError.value = null
  let payments: RefundablePayment[]
  try {
    payments = await getBookingRefundablePayments(createApiClient(), bookingId, props.propertyId)
  } catch (caught) {
    console.error(caught)
    if (!props.modelValue || props.bookingId !== bookingId) return
    AmMessage({ message: t('calendar.recordRefund.paymentsFailed'), type: 'error' })
    return
  }
  // The drawer may have closed or moved to another booking while the request was in flight.
  if (!props.modelValue || props.bookingId !== bookingId) return
  refundablePayments.value = payments
  if (payments.length === 0) {
    AmMessage({ message: t('calendar.recordRefund.noPayments'), type: 'warning' })
    return
  }
  isRecordRefundOpen.value = true
}
const saveRefund = async (paymentId: number, request: RecordRefundRequest) => {
  if (!props.bookingId || isUpdatingDrawerBooking.value) return
  try {
    await drawer.recordRefund(props.bookingId, paymentId, request)
    isRecordRefundOpen.value = false
    AmMessage({ message: t('calendar.recordRefund.saved'), type: 'success' })
    emit('updated', props.bookingId)
  } catch {
    // Preserve the form and submission identifier for a safe retry.
  }
}

const openRecordPayment = () => {
  if (isUpdatingDrawerBooking.value) return
  drawerActionError.value = null
  isRecordPaymentOpen.value = true
}
const openAdjustBalance = () => {
  if (isUpdatingDrawerBooking.value || !drawerBookingDetails.value?.can_adjust_balance) return
  drawerActionError.value = null
  isAdjustBalanceOpen.value = true
}
const saveAdjustment = async (request: AdjustBalanceRequest) => {
  if (!props.bookingId || isUpdatingDrawerBooking.value) return
  try {
    await drawer.adjustBalance(props.bookingId, request)
    isAdjustBalanceOpen.value = false
    AmMessage({ message: t('calendar.adjustBalance.saved'), type: 'success' })
    emit('updated', props.bookingId)
  } catch {
    // Preserve the form and submission identifier for a safe retry.
  }
}
const savePayment = async (request: RecordPaymentRequest) => {
  if (!props.bookingId || isUpdatingDrawerBooking.value) return
  try {
    await drawer.recordPayment(props.bookingId, request)
    isRecordPaymentOpen.value = false
    AmMessage({ message: t('calendar.recordPayment.saved'), type: 'success' })
    emit('updated', props.bookingId)
  } catch {
    // Preserve the form and submission identifier for a safe retry.
  }
}

const openEditDialog = () => {
  isEditDialogOpen.value = true
  void drawer.fetchRatePlans(props.propertyId)
}

const handleRoomAssigned = async () => {
  isAssignmentDialogOpen.value = false
  if (!props.bookingId) return
  await drawer.load(props.propertyId, props.bookingId, true)
  emit('updated', props.bookingId)
}

const closeExternalBlock = () => {
  externalBlock.close()
  drawer.externalBlockError.value = null
}
const changeBlockedRoom = async () => {
  closeExternalBlock()
  editDialog.value?.setPreview(null)
  await nextTick()
  editDialog.value?.focusRoom()
}
const showExternalBlock = (target: CalendarBookingEditTarget) => {
  const error = drawer.externalBlockError.value
  if (!error) return false
  const room = props.accommodationTypes
    .flatMap((type) => type.accommodations)
    .find((item) => item.id === target.accommodation_id)
  externalBlock.open(error.blocks, room?.accommodation_number ?? '', { changeRoom: true })
  return true
}
const previewEdit = async (target: CalendarBookingEditTarget) => {
  if (!props.bookingId) {
    return
  }
  try {
    const preview = await drawer.previewEdit(props.bookingId, {
      property_id: props.propertyId,
      target,
    })
    editDialog.value?.setPreview(preview)
  } catch {
    showExternalBlock(target)
    // The translated action error remains visible in the dialog.
  }
}

const saveEdit = async (target: CalendarBookingEditTarget, versionToken: string) => {
  if (!props.bookingId) {
    return
  }
  try {
    await drawer.commitEdit(props.bookingId, {
      property_id: props.propertyId,
      target,
      version_token: versionToken,
    })
    isEditDialogOpen.value = false
    AmMessage({ message: t('calendar.bookingEdit.messages.saved'), type: 'success' })
    emit('updated', props.bookingId)
  } catch (caught) {
    if (showExternalBlock(target)) return
    if (
      caught instanceof Error &&
      'refreshedPreview' in caught &&
      typeof caught.refreshedPreview === 'object'
    ) {
      editDialog.value?.setPreview(caught.refreshedPreview as CalendarBookingEditPreview)
      AmMessage({ message: t('calendar.bookingEdit.messages.previewRefreshed'), type: 'warning' })
      return
    }
    AmMessage({
      message: drawerActionError.value || t('calendar.bookingEdit.messages.saveFailed'),
      type: 'error',
    })
  }
}

const saveInternalNote = async (value: string, onDone: () => void) => {
  if (!props.bookingId || !drawerBookingDetails.value) {
    return
  }

  const target = {
    ...bookingEditTargetFromDetail(drawerBookingDetails.value),
    admin_notes: value || null,
  }

  try {
    const preview = await drawer.previewEdit(props.bookingId, {
      property_id: props.propertyId,
      target,
    })
    if (!preview.version_token || preview.outcome === 'invalid') {
      throw new Error('Internal note edit could not be previewed')
    }

    await drawer.commitEdit(props.bookingId, {
      property_id: props.propertyId,
      target,
      version_token: preview.version_token,
    })
    onDone()
    AmMessage({ message: t('calendar.bookingDrawer.messages.noteSaved'), type: 'success' })
    emit('updated', props.bookingId)
  } catch {
    AmMessage({
      message: drawerActionError.value || t('calendar.bookingDrawer.messages.noteSaveFailed'),
      type: 'error',
    })
  }
}

const changeConflictPeriodToOutOfService = async (
  conflict: CalendarBookingServicePeriodConflict,
) => {
  if (!props.bookingId) {
    return
  }

  try {
    await drawer.changeServicePeriod(
      conflict.service_period.id,
      {
        property_id: props.propertyId,
        service_status: 'out_of_service',
        reason: conflict.service_period.reason,
        notes: conflict.service_period.notes,
        start_date: conflict.service_period.start_date,
        end_date: conflict.service_period.end_date,
      },
      props.bookingId,
    )
    AmMessage({ message: t('calendar.bookingDrawer.messages.periodUpdated'), type: 'success' })
    emit('updated', props.bookingId)
  } catch {
    AmMessage({
      message: drawerActionError.value || t('calendar.bookingDrawer.messages.periodFailed'),
      type: 'error',
    })
  }
}

const confirmLifecycleAction = async (extra?: { guestIdDocument?: GuestIdDocumentInput }) => {
  if (!pendingLifecycleAction.value) {
    return
  }

  const succeeded = await performLifecycleAction(
    pendingLifecycleAction.value,
    pendingCapability.value?.requires_confirmation ?? false,
    extra,
  )
  if (!succeeded) {
    return
  }

  isTransitionDialogOpen.value = false
  isOverflowActionDialogOpen.value = false
  pendingLifecycleAction.value = null
  pendingOverflowAction.value = null
}

const handleClosed = () => {
  isRecordPaymentOpen.value = false
  isRecordRefundOpen.value = false
  isAdjustBalanceOpen.value = false
  isEditDialogOpen.value = false
  isTransitionDialogOpen.value = false
  isAssignmentDialogOpen.value = false
  isOverflowActionDialogOpen.value = false
  pendingLifecycleAction.value = null
  pendingOverflowAction.value = null
  drawer.clear()
}

const { loading: isEntryActionLoading } = useBookingEntryAction({
  context: () => ({
    visible: props.modelValue,
    bookingId: props.bookingId,
    propertyId: props.propertyId,
    action: props.initialAction,
  }),
  busy: isRefreshPaused,
  load: drawer.load,
  run: async () => {
    if (props.initialAction) await runEntryAction(props.initialAction)
  },
  clear: handleClosed,
  close: () => {
    localModelValue.value = false
  },
  reportLoadError: () =>
    AmMessage({
      message: drawerError.value || t('calendar.bookingDrawer.messages.loadFailed'),
      type: 'error',
    }),
})
watch(
  [isRefreshPaused, isEntryActionLoading],
  ([busy, loading]) => emit('refreshPauseChange', busy || loading),
  { immediate: true },
)
</script>

<style scoped lang="scss">
.amst-calendar-booking-drawer {
  &__content {
    align-items: stretch;
  }

  // Skeleton
  // Overview
  &__skeleton-name {
    width: 180px;
    max-width: 100%;
    height: 22px;
  }

  &__skeleton-meta {
    width: 220px;
    max-width: 100%;
    height: 16px;
  }

  &__skeleton-range {
    width: 260px;
    max-width: 100%;
    height: 16px;
  }

  &__skeleton-badge {
    flex: 0 0 auto;
    width: 88px;
    height: 20px;
    border-radius: 16px;
  }

  &__skeleton-alert {
    width: 100%;
    min-height: 68px;
    padding: 12px;
    border-radius: 8px;
    box-sizing: border-box;
    background: var(--map-base-danube-fill--4);
  }

  &__skeleton-alert-icon {
    flex: 0 0 auto;
    width: 20px;
    height: 20px;
    border-radius: 50%;
  }

  &__skeleton-alert-title {
    width: 160px;
    max-width: 100%;
    height: 20px;
  }

  &__skeleton-alert-description {
    width: 280px;
    max-width: 100%;
    height: 16px;
  }

  &__skeleton-button {
    width: 104px;
    height: 40px;
    border-radius: 8px;
  }

  // Section Headers
  &__skeleton-section-icon {
    width: 24px;
    height: 24px;
  }

  &__skeleton-section-title {
    width: 44px;
    height: 20px;
  }

  // Stay
  &__skeleton-journey {
    min-width: 0;
    height: 66px;
    padding: 12px;
    border-radius: 12px;
    box-sizing: border-box;
    background: var(--map-base-danube-fill--4);
  }

  &__skeleton-journey-value {
    width: 72px;
    max-width: 100%;
    height: 20px;
  }

  &__skeleton-journey-label {
    width: 56px;
    max-width: 100%;
    height: 16px;
  }

  &__skeleton-room {
    height: 50px;
    padding-top: 11px;
    border-top: 1px solid var(--theme-divider);
    box-sizing: border-box;
  }

  &__skeleton-room-title {
    width: 180px;
    max-width: 100%;
    height: 20px;
  }

  &__skeleton-room-meta {
    width: 340px;
    max-width: 100%;
    height: 16px;
  }

  // Payment
  &__skeleton-payment-summary {
    width: 88px;
    height: 20px;
    align-self: flex-end;
    border-radius: 16px;
  }

  &__skeleton-payment-progress {
    width: 100%;
    height: 8px;
  }

  &__skeleton-payment-row {
    min-width: 0;
    width: 100%;
    min-height: 20px;

    &.is-divided {
      padding-top: 8px;
      border-top: 1px solid var(--theme-divider);
    }
  }

  &__skeleton-payment-label {
    width: 128px;
    max-width: 55%;
    height: 16px;
  }

  &__skeleton-payment-amount {
    width: 72px;
    height: 20px;
  }

  &__skeleton-payment-due {
    width: 96px;
    height: 16px;
  }

  &__skeleton-payment-button {
    width: 100%;
    height: 32px;
    border-radius: 8px;
  }
}
</style>
