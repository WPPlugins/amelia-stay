<template>
  <article class="amst-calendar-booking-overview">
    <!-- Header -->
    <header class="amst-calendar-booking-overview__header am-flex am-gap-12">
      <div
        class="amst-calendar-booking-overview__identity am-flex am-flex-direction-column am-gap-2"
      >
        <h3 class="amst-calendar-booking-overview__guest medium-18">
          {{ props.details.guest?.name ?? '' }}
        </h3>
        <span class="regular-12 text-secondary">
          {{ bookingMeta }}
        </span>
        <span class="regular-12 text-secondary">
          {{ staySummary }}
        </span>
      </div>

      <CalendarStatusBadge
        class="amst-calendar-booking-overview__status"
        :status="props.details.status"
      >
        {{ statusLabel }}
      </CalendarStatusBadge>
    </header>
    <!-- /Header -->

    <!-- Conditions -->
    <AmAlert
      v-for="condition in allConditions"
      :key="condition.title"
      :class="{
        'amst-calendar-booking-overview__payment-alert':
          condition.recordPayment || condition.recordRefund,
      }"
      :data-action-key="condition.recordRefund ? 'record-refund' : undefined"
      full-width
      :type="condition.type"
      :title="condition.title"
      :description="condition.description"
      :action="conditionAction(condition)"
      :action-text="
        condition.recordRefund
          ? t('calendar.recordRefund.title')
          : t('calendar.recordPayment.title')
      "
    />
    <!-- /Conditions -->

    <!-- Lifecycle Receipt -->
    <AmAlert
      v-if="receiptSummary && props.details.status === 'checked_in'"
      type="neutral"
      icon-name="check-circle"
      full-width
      :title="receiptSummary.title"
      :description="receiptSummary.description"
    />
    <div
      v-else-if="receiptSummary"
      class="amst-calendar-booking-overview__receipt am-flex am-flex-direction-column am-gap-2"
    >
      <span class="medium-14">{{ receiptSummary.title }}</span>
      <span class="regular-12 text-secondary">{{ receiptSummary.description }}</span>
    </div>
    <!-- /Lifecycle Receipt -->

    <!-- Actions -->
    <div
      v-if="props.details.edit_policy.available || lifecycleAction"
      class="amst-calendar-booking-overview__actions am-flex am-align-items-center am-justify-content-between am-gap-8"
    >
      <AmButtonAction
        native-type="button"
        v-if="props.details.edit_policy.available"
        :disabled="props.isUpdating"
        priority="primary"
        type="border"
        :title="t('calendar.bookingDrawer.actions.edit')"
        @click="emit('edit')"
      >
        {{ t('calendar.bookingDrawer.actions.edit') }}
      </AmButtonAction>
      <AmButtonAction
        native-type="button"
        v-if="canAssignRoom"
        class="amst-calendar-booking-overview__primary-action"
        :disabled="props.isUpdating"
        @click="emit('assignRoom')"
      >
        {{ t('calendar.bookingDrawer.actions.assignRoom') }}
      </AmButtonAction>
      <AmButtonAction
        native-type="button"
        v-else-if="lifecycleAction"
        class="amst-calendar-booking-overview__primary-action"
        :loading="props.isUpdating"
        :disabled="!lifecycleCapability?.available"
        priority="primary"
        type="fill"
        :title="lifecycleUnavailableLabel"
        @click="emit('lifecycleAction', lifecycleAction)"
      >
        {{ lifecycleActionLabel }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </article>
</template>

<script setup lang="ts">
import { bookingActionReasonKeys } from '@admin/components/booking/bookingActionReason'
import type {
  CalendarAccommodationType,
  CalendarBookingAuditItem,
  CalendarBookingActionCapability,
  CalendarBookingActionUnavailableReason,
  CalendarBookingDrawerDetail,
  CalendarBookingDrawerStatus,
  CalendarBookingLifecycleAction,
  CalendarBookingSource,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { useNow } from '@vueuse/core'
import { settlementMethodNames } from '@admin/components/booking/settlement/bookingSettlementPresentation'
import { bookingStatusLabelKeys } from '../../bookingStatusPresentation'
import { calendarBookingAdminActorName } from '../calendarBookingActivity'

type OverviewSummary = {
  description: string
  title: string
}
type ConditionSummary = OverviewSummary & {
  type: 'info' | 'warning'
  recordPayment?: boolean
  recordRefund?: boolean
}

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  audit: CalendarBookingAuditItem[]
  details: CalendarBookingDrawerDetail
  isUpdating: boolean
  locale: string
  timezone: string
}>()

const emit = defineEmits<{
  assignRoom: []
  edit: []
  recordPayment: []
  recordRefund: []
  lifecycleAction: [action: CalendarBookingLifecycleAction]
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const now = useNow({ interval: 1000 })

const statusTranslationKeys: Record<CalendarBookingDrawerStatus, string> = {
  pending: `calendar.statuses.${bookingStatusLabelKeys.pending}`,
  tentative: `calendar.statuses.${bookingStatusLabelKeys.tentative}`,
  confirmed: `calendar.statuses.${bookingStatusLabelKeys.confirmed}`,
  checked_in: `calendar.statuses.${bookingStatusLabelKeys.checked_in}`,
  checked_out: `calendar.statuses.${bookingStatusLabelKeys.checked_out}`,
  cancelled: `calendar.statuses.${bookingStatusLabelKeys.cancelled}`,
  no_show: `calendar.statuses.${bookingStatusLabelKeys.no_show}`,
}
const sourceTranslationKeys: Record<CalendarBookingSource, string> = {
  online: 'calendar.preview.sources.direct',
  manual: 'calendar.preview.sources.manual',
  phone: 'calendar.preview.sources.phone',
  ical: 'calendar.preview.sources.ical',
}

const bookingMeta = computed(() => {
  const key =
    props.details.show_property_name && props.details.property_name
      ? 'calendar.bookingDrawer.bookingMetaWithProperty'
      : 'calendar.bookingDrawer.bookingMeta'

  return t(key, {
    number: props.details.booking_number,
    property: props.details.property_name ?? '',
    source: t(sourceTranslationKeys[props.details.source]),
  })
})
const staySummary = computed(() => {
  const nights = Math.max(
    1,
    Math.round(
      DateTime.fromISO(props.details.check_out).diff(
        DateTime.fromISO(props.details.check_in),
        'days',
      ).days,
    ),
  )

  return t('calendar.preview.dateRange', {
    start: formatDate(props.details.check_in),
    end: formatDate(props.details.check_out),
    nights: t('calendar.preview.nights', { count: nights }),
  })
})
const holdExpired = computed(() => {
  if (!props.details.hold_expires_at) return false
  const expiry = parseUtcDateTime(props.details.hold_expires_at)
  return !expiry.isValid || expiry.toMillis() <= now.value.getTime()
})
const statusLabel = computed(() =>
  props.details.status === 'tentative' && holdExpired.value
    ? t('calendar.bookingDrawer.overview.holdExpired')
    : t(statusTranslationKeys[props.details.status]),
)
const room = computed(() =>
  props.accommodationTypes
    .flatMap((type) => type.accommodations)
    .find((accommodation) => accommodation.id === props.details.accommodation_id),
)
const roomName = computed(
  () => room.value?.accommodation_number ?? t('calendar.bookingDrawer.overview.unassigned'),
)
const lifecycleAction = computed<CalendarBookingLifecycleAction | null>(() => {
  if (props.details.status === 'tentative') {
    return 'confirm'
  }
  if (props.details.status === 'confirmed') {
    return 'check-in'
  }
  if (props.details.status === 'checked_in') {
    return 'check-out'
  }

  return null
})
const canAssignRoom = computed(
  () =>
    props.details.status === 'confirmed' &&
    props.details.accommodation_id === null &&
    props.details.edit_policy.available &&
    props.details.edit_policy.editable_fields.includes('accommodation_id'),
)
const lifecycleActionLabel = computed(() => {
  const labels: Record<CalendarBookingLifecycleAction, string> = {
    confirm: 'calendar.bookingDrawer.actions.confirm',
    'check-in': 'calendar.bookingDrawer.actions.checkIn',
    'check-out': 'calendar.bookingDrawer.actions.checkOut',
  }

  return lifecycleAction.value ? t(labels[lifecycleAction.value]) : ''
})
const lifecycleCapability = computed<CalendarBookingActionCapability | null>(() => {
  if (lifecycleAction.value === 'confirm') {
    const capability = props.details.available_actions.confirm
    return holdExpired.value
      ? { ...capability, available: false, unavailable_reason: 'hold_expired' }
      : capability
  }
  if (lifecycleAction.value === 'check-in') {
    return props.details.available_actions.check_in
  }
  if (lifecycleAction.value === 'check-out') {
    return props.details.available_actions.check_out
  }

  return null
})
const lifecycleUnavailableLabel = computed(() => {
  const reason = lifecycleCapability.value?.unavailable_reason
  if (!reason) {
    return lifecycleActionLabel.value
  }

  return t(bookingActionReasonKeys[reason], {
    date: lifecycleCapability.value?.available_from
      ? formatDate(lifecycleCapability.value.available_from)
      : '',
  })
})
const conditions = computed<ConditionSummary[]>(() => {
  if (props.details.status === 'tentative') {
    const holdExpiresAt = props.details.hold_expires_at
    return [
      {
        type: 'warning',
        title: holdExpiresAt
          ? holdExpiryTitle(holdExpiresAt)
          : t('calendar.bookingDrawer.overview.holdUntilReleased'),
        description: holdExpiresAt
          ? t(
              holdExpired.value
                ? 'calendar.bookingDrawer.overview.holdExpiredDetails'
                : 'calendar.bookingDrawer.overview.holdExpiryDetails',
              { date: formatExactDateTime(holdExpiresAt) },
            )
          : t('calendar.bookingDrawer.overview.holdReservesInventory'),
      },
    ]
  }

  if (!['confirmed', 'checked_in'].includes(props.details.status)) {
    return []
  }

  const capability =
    props.details.status === 'checked_in'
      ? props.details.available_actions.check_out
      : props.details.available_actions.check_in
  const unavailableCondition =
    props.details.status === 'confirmed' ? checkInUnavailableCondition(capability) : null
  const warningConditions = capability.warnings.flatMap<ConditionSummary>((warning) => {
    if (warning === 'room_dirty') {
      return [
        {
          type: 'warning',
          title: t('calendar.bookingDrawer.confirmation.roomDirty', { room: roomName.value }),
          description: '',
        },
      ]
    }
    if (warning === 'room_out_of_service') {
      return [
        {
          type: 'warning',
          title: t('calendar.bookingDrawer.overview.roomOutOfService'),
          description: t('calendar.bookingDrawer.overview.roomOutOfServiceDetails'),
        },
      ]
    }
    if (warning === 'outstanding_balance') {
      return [
        {
          type: 'warning',
          recordPayment: true,
          title: t(
            props.details.status === 'confirmed'
              ? 'calendar.bookingDrawer.overview.checkInNeedsConfirmation'
              : 'calendar.recordPayment.outstanding',
          ),
          description: t('calendar.bookingDrawer.overview.outstanding', {
            amount: formatPrice(capability.balance_due_cents / 100, props.details.currency),
          }),
        },
      ]
    }

    return []
  })

  if (
    props.details.payment_summary.balance_due_cents > 0 &&
    !warningConditions.some((condition) => condition.recordPayment)
  ) {
    // While the policy deposit is unpaid, that deposit is what is outstanding now (AMST-396).
    const depositDueCents = props.details.payment_summary.deposit_due_cents
    warningConditions.push({
      type: 'warning',
      recordPayment: true,
      title: t('calendar.recordPayment.outstanding'),
      description:
        depositDueCents > 0
          ? t('calendar.bookingDrawer.payment.depositOutstanding', {
              amount: formatPrice(depositDueCents / 100, props.details.currency),
            })
          : t('calendar.bookingDrawer.overview.outstanding', {
              amount: formatPrice(
                props.details.payment_summary.balance_due_cents / 100,
                props.details.currency,
              ),
            }),
    })
  }
  return unavailableCondition ? [unavailableCondition, ...warningConditions] : warningConditions
})
/**
 * Money owed back to the guest that only staff can hand back (AMST-184), ahead of the status
 * conditions. Booking staff see the warning; the action needs the finance capability.
 */
const refundCondition = computed<ConditionSummary | null>(() => {
  const summary = props.details.payment_summary
  if (summary.refund_due_cents <= 0 || props.details.manual_refund_methods.length === 0) return null

  return {
    type: 'warning',
    recordRefund: props.details.can_record_refund,
    title: t('calendar.bookingDrawer.overview.refundDue', {
      amount: formatPrice(summary.refund_due_cents / 100, props.details.currency),
    }),
    description: t('calendar.bookingDrawer.overview.refundDueDetails', {
      method: settlementMethodNames(props.details.manual_refund_methods, 'manual', true, {
        t,
        locale: props.locale,
        money: (cents, currency) => formatPrice(cents / 100, currency),
      }),
    }),
  }
})
const allConditions = computed<ConditionSummary[]>(() =>
  refundCondition.value ? [refundCondition.value, ...conditions.value] : conditions.value,
)
const conditionAction = (condition: ConditionSummary) => {
  if (props.isUpdating) return undefined
  if (condition.recordRefund) return () => emit('recordRefund')
  if (condition.recordPayment) return () => emit('recordPayment')
  return undefined
}
const receiptSummary = computed<OverviewSummary | null>(() => {
  if (props.details.status === 'checked_in') {
    const audit = latestAudit('booking.checked_in', 'booking_checked_in')
    return {
      title: t('calendar.bookingDrawer.overview.checkedIn', {
        date: formatDateTime(
          auditTimestamp(audit, 'actual_checkin_time') ?? props.details.check_in,
        ),
      }),
      description: t('calendar.bookingDrawer.overview.checkedInDetails', {
        room: roomName.value,
        actor: actorLabel(audit),
      }),
    }
  }
  if (props.details.status === 'checked_out') {
    const audit = latestAudit('booking.checked_out', 'booking_checked_out')
    return {
      title: t('calendar.bookingDrawer.overview.checkedOut', {
        date: formatDateTime(
          auditTimestamp(audit, 'actual_checkout_time') ?? props.details.check_out,
        ),
      }),
      description: t('calendar.bookingDrawer.overview.completedBy', {
        actor: actorLabel(audit),
      }),
    }
  }

  if (props.details.status === 'cancelled') {
    const audit = latestAudit('booking.cancelled', 'booking_cancelled', 'booking.hold_expired')
    const reason = props.details.cancellation_reason?.trim() || readPayloadString(audit, 'reason')
    return {
      title: t('calendar.bookingDrawer.overview.cancelled', {
        date: formatDateTime(props.details.cancelled_at ?? audit?.created_at),
      }),
      description: t(
        reason
          ? 'calendar.bookingDrawer.overview.cancelledDetails'
          : 'calendar.bookingDrawer.overview.cancelledBy',
        {
          reason:
            reason === 'hold_expired'
              ? t('calendar.bookingDrawer.overview.holdExpired')
              : reason === 'travel_dates_changed'
                ? t('calendar.bookingDrawer.overview.travelDatesChanged')
                : reason === 'medical_exception'
                  ? t('calendar.bookingDrawer.overview.medicalException')
                  : reason,
          actor: actorLabel(audit),
        },
      ),
    }
  }

  if (props.details.status === 'no_show') {
    const audit = latestAudit('booking.no_show', 'booking_marked_no_show')
    return {
      title: t('calendar.bookingDrawer.overview.noShow', {
        date: formatDateTime(auditTimestamp(audit, 'night_audit_date') ?? props.details.check_in),
      }),
      description: t('calendar.bookingDrawer.overview.noShowDetails', {
        arrival: formatDate(props.details.check_in),
        actor: actorLabel(audit),
      }),
    }
  }

  return null
})

const checkInUnavailableCondition = (
  capability: CalendarBookingActionCapability,
): ConditionSummary | null => {
  if (capability.available || !capability.unavailable_reason) {
    return null
  }

  if (capability.unavailable_reason === 'before_arrival') {
    return {
      type: 'info',
      title: t('calendar.bookingDrawer.overview.checkInUnavailable'),
      description: t('calendar.bookingDrawer.capabilities.beforeArrival', {
        date: capability.available_from ? formatDate(capability.available_from) : '',
      }),
    }
  }

  const descriptionKeys: Partial<Record<CalendarBookingActionUnavailableReason, string>> = {
    unassigned_room: 'calendar.bookingDrawer.capabilities.unassignedRoom',
    invalid_room: 'calendar.bookingDrawer.capabilities.invalidRoom',
    room_out_of_order: 'calendar.bookingDrawer.capabilities.roomOutOfOrder',
  }
  const descriptionKey = descriptionKeys[capability.unavailable_reason]
  if (!descriptionKey) {
    return null
  }

  return {
    type: 'warning',
    title: t('calendar.bookingDrawer.overview.checkInUnavailable'),
    description: t(descriptionKey),
  }
}

const latestAudit = (...events: string[]): CalendarBookingAuditItem | undefined => {
  return props.audit
    .slice()
    .reverse()
    .find((item) => events.includes(item.event))
}

const readPayloadString = (
  audit: CalendarBookingAuditItem | undefined,
  key: string,
): string | null => {
  const value = audit?.payload?.[key]

  return typeof value === 'string' && value.trim() ? value : null
}

const auditTimestamp = (
  audit: CalendarBookingAuditItem | undefined,
  payloadKey: string,
): string | null => readPayloadString(audit, payloadKey) ?? audit?.created_at ?? null

const actorLabel = (audit: CalendarBookingAuditItem | undefined): string => {
  return (
    (audit ? calendarBookingAdminActorName(audit) : null) ??
    t(`calendar.bookingDrawer.actors.${audit?.actor_type ?? 'system'}`)
  )
}

const formatDate = (value: string): string => {
  const date = DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale)

  return date.isValid ? date.toFormat('ccc, LLL d') : value
}

const formatDateTime = (value: string | null | undefined): string => {
  if (!value) {
    return t('common.emptyValue')
  }

  if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return formatDate(value)
  }

  let date = DateTime.fromISO(value, { zone: 'utc' })
  if (!date.isValid) {
    date = DateTime.fromSQL(value, { zone: 'utc' })
  }

  return date.isValid
    ? date.setZone(props.timezone).setLocale(props.locale).toFormat('LLL d · HH:mm')
    : value
}

const holdExpiryTitle = (value: string): string => {
  const remaining = parseUtcDateTime(value).toMillis() - now.value.getTime()
  if (!Number.isFinite(remaining) || remaining <= 0) {
    return t('calendar.bookingDrawer.overview.holdExpired')
  }
  const minutes = Math.floor(remaining / 60_000)
  if (minutes < 1) {
    return t('calendar.bookingDrawer.overview.holdExpiresInLessThanMinute')
  }
  if (minutes < 60) {
    return t('calendar.bookingDrawer.overview.holdExpiresInMinutes', { count: minutes })
  }
  const hours = Math.floor(minutes / 60)
  if (hours < 24) {
    return t('calendar.bookingDrawer.overview.holdExpiresInHours', { count: hours })
  }
  return t('calendar.bookingDrawer.overview.holdExpiresInDays', {
    count: Math.floor(hours / 24),
  })
}

const parseUtcDateTime = (value: string): DateTime => {
  const iso = DateTime.fromISO(value, { zone: 'utc' })
  return iso.isValid ? iso : DateTime.fromSQL(value, { zone: 'utc' })
}

const formatExactDateTime = (value: string): string => {
  const date = parseUtcDateTime(value).setZone(props.timezone).setLocale(props.locale)
  if (!date.isValid) {
    return value
  }

  const zoneLabel = date.offsetNameShort?.replace(/^GMT/, 'UTC') || `UTC${date.toFormat('ZZ')}`
  return t('calendar.bookingDrawer.overview.holdExpiryExact', {
    date: date.toFormat('LLL d, HH:mm'),
    timezone: zoneLabel,
  })
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-overview {
  // Outstanding payment action
  &__payment-alert {
    row-gap: 16px;
    :deep(.am-alert__icon) {
      height: 22px;
      margin-top: 0;
      align-items: center;
    }
  }

  display: flex;
  flex-direction: column;
  gap: 16px;

  // Header
  &__header {
    min-width: 0;
    align-items: flex-start;
  }

  &__identity {
    flex: 1 1 auto;
    min-width: 0;
  }

  &__guest {
    margin: 0;
    overflow-wrap: anywhere;
  }

  :deep(.am-badge) {
    flex: 0 0 auto;
  }

  :deep(.am-alert) {
    min-height: 68px;
  }

  // Actions
  &__actions {
    flex-wrap: wrap;
  }

  &__primary-action {
    margin-left: auto;
  }

  // Mobile
  @include mobile-only {
    &__header {
      display: grid;
      grid-template-columns: minmax(0, 1fr) auto;
    }

    &__identity {
      min-width: 0;
    }

    &__status {
      align-self: start;
    }

    :deep(.am-alert) {
      height: auto;
      min-height: 68px;
    }

    &__actions {
      flex-direction: column;
      align-items: stretch;
    }

    &__actions :deep(.am-button-action) {
      width: 100%;
    }

    &__primary-action {
      margin-left: 0;
    }
  }
}
</style>
