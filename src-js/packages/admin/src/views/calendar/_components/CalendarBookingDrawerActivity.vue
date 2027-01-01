<template>
  <section
    class="amst-calendar-booking-activity am-flex am-flex-direction-column"
    :class="props.audit.length ? 'am-gap-12' : 'am-gap-8 is-empty'"
  >
    <!-- Header -->
    <div
      class="amst-calendar-booking-activity__header am-flex am-align-items-center am-justify-content-between am-gap-12"
    >
      <div class="am-flex am-align-items-center am-gap-8">
        <AmIcon name="time-history" type="line" color="var(--map-base-danube-symbol-2)" />
        <span class="medium-14">{{ t('calendar.bookingDrawer.activity.title') }}</span>
      </div>

      <div v-if="props.audit.length" class="am-flex am-align-items-center am-gap-8">
        <AmBadge color="dusk" size="s">
          {{ t('calendar.bookingDrawer.activity.events', { count: props.audit.length }) }}
        </AmBadge>
        <AmButtonAction
          class="amst-calendar-booking-activity__toggle"
          :class="{ 'is-expanded': isExpanded }"
          priority="secondary"
          type="ghost"
          size="xs"
          icon-start="arrow-down"
          icon-start-category="arrows"
          icon-start-type="line"
          :aria-expanded="isExpanded"
          :title="toggleLabel"
          @click="isExpanded = !isExpanded"
        />
      </div>
    </div>
    <!-- /Header -->

    <!-- Activity -->
    <template v-if="props.audit.length && isExpanded">
      <AmTimeline>
        <AmTimelineItem
          v-for="item in visibleItems"
          :key="item.id"
          :color="item.markerColor"
          :timestamp="item.meta"
        >
          <span class="amst-calendar-booking-activity__event regular-14">
            {{ item.title }}
          </span>
        </AmTimelineItem>
      </AmTimeline>

      <AmButtonAction
        v-if="hasOlderItems"
        class="amst-calendar-booking-activity__load"
        priority="secondary"
        type="fill"
        size="xs"
        full-width
        @click="loadOlder"
      >
        {{ t('calendar.bookingDrawer.activity.loadOlder') }}
      </AmButtonAction>
    </template>
    <!-- /Activity -->

    <!-- Empty -->
    <span v-else-if="!props.audit.length" class="regular-14 text-secondary">
      {{ t('calendar.bookingDrawer.activity.empty') }}
    </span>
    <!-- /Empty -->
  </section>
</template>

<script setup lang="ts">
import type {
  CalendarBookingAuditItem,
  CalendarBookingDrawerDetail,
  TransactionGateway,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import {
  calendarBookingAdminActorName,
  calendarBookingActivityMarkerColor,
  calendarBookingRoomChange,
  normalizeCalendarBookingActivityEvent,
} from '../calendarBookingActivity'

type ActivityItem = {
  id: number
  markerColor: string
  meta: string
  title: string
}

const INITIAL_VISIBLE_COUNT = 3
const PAGE_SIZE = 20
// Gateways with a translated name; any other gateway key is shown capitalised.
const NAMED_GATEWAYS: readonly string[] = [
  'stripe',
  'paypal',
  'square',
  'woocommerce',
] satisfies TransactionGateway[]

const props = defineProps<{
  audit: CalendarBookingAuditItem[]
  details: CalendarBookingDrawerDetail
  locale: string
  timezone: string
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()

const isExpanded = shallowRef(false)
const visibleCount = shallowRef(INITIAL_VISIBLE_COUNT)
const terminalStatuses = new Set(['cancelled', 'checked_out', 'no_show'])

const normalizedItems = computed<ActivityItem[]>(() =>
  [...props.audit]
    .sort((left, right) => right.created_at.localeCompare(left.created_at) || right.id - left.id)
    .map((item) => ({
      id: item.id,
      markerColor: calendarBookingActivityMarkerColor(item.event),
      meta: `${formatTimestamp(item.created_at)} · ${actorLabel(item)}`,
      title: eventLabel(item),
    })),
)
const visibleItems = computed(() => normalizedItems.value.slice(0, visibleCount.value))
const hasOlderItems = computed(() => visibleCount.value < normalizedItems.value.length)
const toggleLabel = computed(() =>
  t(
    isExpanded.value
      ? 'calendar.bookingDrawer.activity.hide'
      : 'calendar.bookingDrawer.activity.show',
  ),
)

watch(
  () => props.details.id,
  () => {
    isExpanded.value = terminalStatuses.has(props.details.status)
    visibleCount.value = INITIAL_VISIBLE_COUNT
  },
  { immediate: true },
)

const payloadNumber = (item: CalendarBookingAuditItem, key: string): number | null => {
  const value = item.payload?.[key]

  return typeof value === 'number' && Number.isFinite(value) ? value : null
}

/** Refunds staff paid out by hand (AMST-184) carry a cash, terminal or bank transfer method. */
const manualRefundMethod = (item: CalendarBookingAuditItem): string | null => {
  const method = item.payload?.method

  return typeof method === 'string' &&
    ['cash', 'external_terminal', 'bank_transfer'].includes(method)
    ? method
    : null
}

/** Recorded, waiting for a gateway refund, or dropped balance adjustments (AMST-159). */
const balanceAdjustmentLabelKey = (event: string): string | null => {
  if ('booking.balance.adjusted' === event) return 'balanceAdjusted'
  if ('booking.balance.adjustment.pending' === event) return 'balanceAdjustmentPending'
  if ('booking.balance.adjustment.dropped' === event) return 'balanceAdjustmentDropped'
  return null
}

const eventLabel = (item: CalendarBookingAuditItem): string => {
  const event = normalizeCalendarBookingActivityEvent(item.event)
  const amount = payloadNumber(item, 'amount_cents') ?? payloadNumber(item, 'refunded_amount_cents')
  const amountLabel = formatPrice((amount ?? 0) / 100, props.details.currency)

  const refundMethod = manualRefundMethod(item)
  if (refundMethod && event.includes('refunded')) {
    return t('calendar.bookingDrawer.activity.refundRecorded', {
      amount: amountLabel,
      method: t(`calendar.settlementPreview.methodsInline.${refundMethod}`),
    })
  }
  if (event === 'payment.captured.after.cancellation') {
    return t('calendar.bookingDrawer.activity.paymentAfterCancellation', { amount: amountLabel })
  }
  if (event === 'payment.captured.after.hold.expired') {
    return t('calendar.bookingDrawer.activity.paymentAfterHoldExpired', { amount: amountLabel })
  }
  if (event.includes('payment.partially.refunded')) {
    return t('calendar.bookingDrawer.activity.partialRefund', { amount: amountLabel })
  }
  if (event.includes('payment.refunded')) {
    return t('calendar.bookingDrawer.activity.refunded', { amount: amountLabel })
  }
  if (event.includes('payment.succeeded') || event.includes('payment.received')) {
    return t('calendar.bookingDrawer.activity.payment', { amount: amountLabel })
  }
  if (event.includes('payment.failed')) {
    return t('calendar.bookingDrawer.activity.paymentFailed', { amount: amountLabel })
  }
  if (event.includes('payment.voided')) {
    return t('calendar.bookingDrawer.activity.paymentVoided', { amount: amountLabel })
  }
  if (event.includes('payment.refund.requested')) {
    return t('calendar.bookingDrawer.activity.refundRequested', { amount: amountLabel })
  }
  if (event.includes('payment.refund.failed')) {
    return t('calendar.bookingDrawer.activity.refundFailed', { amount: amountLabel })
  }
  if (event.includes('payment.transfer.expected')) {
    return t('calendar.bookingDrawer.activity.transferExpected', { amount: amountLabel })
  }
  const adjustmentKey = balanceAdjustmentLabelKey(event)
  if (adjustmentKey) {
    const reason = item.payload?.reason
    return t(`calendar.bookingDrawer.activity.${adjustmentKey}`, {
      amount: formatPrice(-(amount ?? 0) / 100, props.details.currency),
      reason: typeof reason === 'string' && reason.trim() ? reason : t('common.emptyValue'),
    })
  }
  if ('booking.fee.charged' === event) {
    const key = 'no_show_fee' === item.payload?.kind ? 'noShowFee' : 'cancellationFee'
    return t(`calendar.bookingDrawer.activity.${key}`, { amount: amountLabel })
  }
  if ('booking.accommodation.changed' === event) {
    const change = calendarBookingRoomChange(item.payload)
    if ('moved' === change?.kind) {
      return t('calendar.bookingDrawer.activity.roomMoved', {
        from: change.from,
        to: change.to,
      })
    }
    if ('assigned' === change?.kind) {
      return t('calendar.bookingDrawer.activity.roomAssigned', { room: change.room })
    }
    if ('unassigned' === change?.kind) {
      return t('calendar.bookingDrawer.activity.roomUnassigned', { room: change.room })
    }
  }

  const eventKeys: Record<string, string> = {
    'booking.created': 'created',
    'booking.confirmed': 'confirmed',
    'booking.checked.in': 'checkedIn',
    'booking.checked.out': 'checkedOut',
    'booking.cancelled': 'cancelled',
    'booking.hold.expired': 'holdExpired',
    'booking.marked.no.show': 'noShow',
    'booking.no.show': 'noShow',
    'booking.dates.modified': 'datesChanged',
    'booking.accommodation.changed': 'roomChanged',
    'booking.accommodation.type.changed': 'roomTypeChanged',
    'booking.occupancy.changed': 'occupancyChanged',
    'booking.pricing.method.changed': 'pricingChanged',
    'booking.price.recalculated': 'priceUpdated',
    'booking.hold.expiry.changed': 'holdChanged',
    'booking.special.requests.updated': 'requestsUpdated',
    'booking.admin.note.updated': 'noteUpdated',
  }
  const key = eventKeys[event] ?? 'unknown'

  return t(`calendar.bookingDrawer.activity.${key}`)
}

const actorLabel = (item: CalendarBookingAuditItem): string => {
  const event = normalizeCalendarBookingActivityEvent(item.event)
  const gateway = item.payload?.gateway
  const actorName = calendarBookingAdminActorName(item)

  // Staff who recorded a payment or started a refund come before the gateway that processed it.
  if (actorName) {
    return actorName
  }
  if (typeof gateway === 'string' && NAMED_GATEWAYS.includes(gateway)) {
    return t(`calendar.bookingDrawer.gateways.${gateway}`)
  }
  if (typeof gateway === 'string' && gateway.trim()) {
    return gateway.charAt(0).toUpperCase() + gateway.slice(1)
  }

  return t(`calendar.bookingDrawer.actors.${item.actor_type}`)
}

const formatTimestamp = (value: string): string => {
  const dateTime = DateTime.fromSQL(value, { zone: 'utc' }).setZone(props.timezone)
  const parsed = dateTime.isValid
    ? dateTime
    : DateTime.fromISO(value, { zone: 'utc' }).setZone(props.timezone)

  if (!parsed.isValid) {
    return value
  }

  const localized = parsed.setLocale(props.locale)
  const today = DateTime.now().setZone(props.timezone)
  const date = localized.hasSame(today, 'day')
    ? t('calendar.bookingDrawer.activity.today')
    : localized.toFormat('LLL d')

  return `${date} · ${localized.toFormat('HH:mm')}`
}

const loadOlder = () => {
  visibleCount.value = Math.min(visibleCount.value + PAGE_SIZE, normalizedItems.value.length)
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-activity {
  // Empty
  &.is-empty &__header {
    min-height: 40px;
  }

  // Toggle
  &__toggle {
    :deep(.am-button-action__icon-start) {
      transition: transform 0.2s ease;
    }

    &.is-expanded :deep(.am-button-action__icon-start) {
      transform: rotate(180deg);
    }
  }

  // Event
  &__event {
    display: -webkit-box;
    min-width: 0;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
  }

  // Load Older
  &__load {
    width: 100%;
  }

  // Mobile
  @include mobile-only {
    &__event {
      white-space: normal;
      overflow-wrap: anywhere;
    }

    :deep(.el-timeline-item__wrapper) {
      min-width: 0;
    }

    :deep(.el-timeline-item__timestamp) {
      display: block;
      white-space: normal;
      overflow-wrap: anywhere;
    }
  }
}
</style>
