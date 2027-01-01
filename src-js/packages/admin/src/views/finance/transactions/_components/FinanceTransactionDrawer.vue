<template>
  <!-- Transaction Drawer -->
  <AmDrawer
    v-model="visible"
    :title="t('finance.transactions.drawer.title')"
    class="amst-transaction-drawer"
    @closed="emit('closed')"
  >
    <div class="amst-transaction-drawer__content am-flex am-flex-direction-column">
      <!-- Loading -->
      <template v-if="props.isLoading && !props.detail">
        <DrawerSectionSkeleton heading="title" :rows="4" :buttons="2" />
        <DrawerSectionSkeleton :rows="6" :buttons="1" />
        <DrawerSectionSkeleton :note="1" />
        <DrawerSectionSkeleton :entries="2" />
      </template>
      <!-- /Loading -->

      <!-- Error -->
      <DrawerSection v-else-if="props.error && !props.detail">
        <span class="regular-14" role="alert">{{ props.error }}</span>
        <AmButtonAction
          class="amst-transaction-drawer__button"
          type="border"
          @click="emit('retry')"
        >
          {{ t('finance.transactions.error.retry') }}
        </AmButtonAction>
      </DrawerSection>
      <!-- /Error -->

      <template v-else-if="detail">
        <!-- Overview -->
        <DrawerSection>
          <div class="am-flex am-align-items-center am-justify-content-between am-gap-12">
            <span
              class="amst-transaction-drawer__amount medium-18"
              :class="{ 'is-voided': detail.status === 'voided' }"
            >
              {{ formatAmount(detail) }}
            </span>
            <AmBadge
              class="amst-transaction-drawer__badge"
              :color="transactionStatusColor(detail.status)"
            >
              {{ itemStatusLabel(detail) }}
            </AmBadge>
          </div>

          <div class="am-flex am-flex-direction-column am-gap-4">
            <div
              v-for="item in overviewItems"
              :key="item.label"
              class="amst-transaction-drawer__property"
            >
              <span class="regular-14 text-secondary">{{ item.label }}</span>
              <span class="amst-transaction-drawer__value regular-14">{{ item.value }}</span>
            </div>
          </div>

          <!-- Actions -->
          <template v-if="actions.length">
            <div class="amst-transaction-drawer__divider" />
            <div class="amst-transaction-drawer__actions am-flex am-gap-8">
              <AmButtonAction
                v-for="action in actions"
                :key="action.key"
                type="border"
                :priority="action.priority"
                :loading="props.pendingAction === action.key"
                :disabled="Boolean(props.pendingAction) && props.pendingAction !== action.key"
                @click="emit('action', action.key)"
              >
                {{ action.label }}
              </AmButtonAction>
            </div>
          </template>
          <!-- /Actions -->
        </DrawerSection>
        <!-- /Overview -->

        <!-- Booking -->
        <DrawerSection>
          <div class="am-flex am-align-items-center am-gap-4">
            <AmIcon name="calendar-mark" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">{{ t('finance.transactions.drawer.booking') }}</span>
          </div>
          <div class="am-flex am-flex-direction-column am-gap-4">
            <div
              v-for="item in bookingItems"
              :key="item.label"
              class="amst-transaction-drawer__property"
            >
              <span class="regular-14 text-secondary">{{ item.label }}</span>
              <span class="amst-transaction-drawer__value regular-14">{{ item.value }}</span>
            </div>
          </div>
          <!-- Open Booking (a payment that could not be verified may belong to a discarded booking) -->
          <template v-if="!isUnverifiedTransaction(detail)">
            <div class="amst-transaction-drawer__divider" />
            <AmButtonAction
              class="amst-transaction-drawer__button"
              type="border"
              @click="emit('openBooking', detail.booking.id)"
            >
              {{ t('finance.transactions.actions.openBooking') }}
            </AmButtonAction>
          </template>
          <!-- /Open Booking -->
        </DrawerSection>
        <!-- /Booking -->

        <!-- Gateway -->
        <DrawerSection v-if="detail.gateway">
          <div class="am-flex am-align-items-center am-gap-4">
            <AmIcon name="wallet" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">{{ t('finance.transactions.drawer.gateway') }}</span>
          </div>
          <div class="am-flex am-flex-direction-column am-gap-4">
            <div class="amst-transaction-drawer__property">
              <span class="regular-14 text-secondary">{{
                t('finance.transactions.drawer.provider')
              }}</span>
              <span class="regular-14">{{ gatewayLabel }}</span>
            </div>
            <div class="amst-transaction-drawer__property">
              <span class="regular-14 text-secondary">{{
                t('finance.transactions.drawer.reference')
              }}</span>
              <span
                class="amst-transaction-drawer__value amst-transaction-drawer__reference regular-14"
              >
                {{ detail.gateway_reference ?? t('common.emptyValue') }}
              </span>
            </div>
          </div>
          <a
            v-if="detail.gateway_reference_url"
            class="amst-transaction-drawer__link am-button-action am-button-action__priority__primary am-button-action__type__ghost am-button-action__size__d is-icon-end"
            :href="detail.gateway_reference_url"
            target="_blank"
            rel="noopener noreferrer"
          >
            <span>{{
              t('finance.transactions.actions.openGateway', { gateway: gatewayLabel })
            }}</span>
            <AmIcon
              name="arrow-link-right-up"
              category="arrows"
              type="line"
              size="d"
              class="am-button-action__icon-end"
            />
            <svg
              class="am-button-action__transition"
              width="100%"
              height="100%"
              fill="none"
              aria-hidden="true"
              focusable="false"
            >
              <rect width="100%" height="100%" />
            </svg>
          </a>
        </DrawerSection>
        <!-- /Gateway -->

        <!-- Note (where the Gateway block sits for manual entries, per the Figma drawers) -->
        <DrawerSection v-if="detail.note">
          <div class="am-flex am-align-items-center am-gap-4">
            <AmIcon name="notes-tips" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">{{ t('finance.transactions.drawer.note') }}</span>
          </div>
          <span class="amst-transaction-drawer__note regular-14">{{ detail.note }}</span>
        </DrawerSection>
        <!-- /Note -->

        <!-- Related Transactions -->
        <DrawerSection>
          <div class="am-flex am-align-items-center am-gap-4">
            <AmIcon name="link-related" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">{{ t('finance.transactions.drawer.related') }}</span>
          </div>
          <span v-if="!detail.related.length" class="regular-14 text-secondary">
            {{ t('finance.transactions.drawer.relatedEmpty') }}
          </span>
          <template v-for="(item, index) in detail.related" :key="item.id">
            <button
              type="button"
              class="amst-transaction-drawer__related"
              @click="emit('openTransaction', item.id)"
            >
              <span class="amst-transaction-drawer__related-info">
                <span class="medium-14 am-text-cut">
                  {{ typeLabel(item.type) }} · {{ formatDate(item.transaction_date) }}
                </span>
                <span class="regular-12 text-secondary am-text-cut">
                  {{ methodLabel(item.method) }}
                  <template v-if="item.gateway_reference ?? item.reference">
                    · {{ item.gateway_reference ?? item.reference }}
                  </template>
                </span>
              </span>
              <span class="amst-transaction-drawer__related-amount">
                <span class="medium-14">{{ formatAmount(item) }}</span>
                <AmBadge :color="transactionStatusColor(item.status)">
                  {{ itemStatusLabel(item) }}
                </AmBadge>
              </span>
            </button>
            <div
              v-if="index < detail.related.length - 1"
              class="amst-transaction-drawer__divider"
            />
          </template>
        </DrawerSection>
        <!-- /Related Transactions -->

        <!-- Activity -->
        <DrawerSection>
          <div class="am-flex am-align-items-center am-gap-4">
            <AmIcon name="time-history" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">{{ t('finance.transactions.drawer.activity') }}</span>
          </div>
          <div class="am-flex am-flex-direction-column am-gap-12">
            <div
              v-for="entry in detail.activity"
              :key="entry.id"
              class="am-flex am-flex-direction-column am-gap-2"
            >
              <span class="medium-14">{{ activityLabel(entry) }}</span>
              <span class="regular-12 text-secondary">
                {{
                  t('finance.transactions.activity.by', {
                    date: formatDateTime(entry.occurred_at),
                    name: entry.actor?.name ?? t('finance.transactions.drawer.system'),
                  })
                }}
              </span>
              <span
                v-if="entry.note && !entry.action.startsWith('balance_adjust')"
                class="amst-transaction-drawer__note regular-12 text-secondary"
              >
                {{ entry.note }}
              </span>
            </div>
          </div>
        </DrawerSection>
        <!-- /Activity -->
      </template>
    </div>
  </AmDrawer>
  <!-- /Transaction Drawer -->
</template>

<script setup lang="ts">
import { DateTime } from 'luxon'
import type {
  TransactionActionKey,
  TransactionActivityItem,
  TransactionDetail,
} from '@ameliastay/shared'
import { bookingStatusLabelKey } from '@admin/views/bookingStatusPresentation'
import { isUnverifiedTransaction, transactionStatusColor } from '../transactionPresentation'
import { useTransactionFormat } from '../useTransactionFormat'

const props = defineProps<{
  detail: TransactionDetail | null
  isLoading: boolean
  error: string | null
  pendingAction: string | null
}>()

const emit = defineEmits<{
  action: [action: TransactionActionKey]
  closed: []
  openBooking: [bookingId: number]
  openTransaction: [transactionId: number]
  retry: []
}>()

const visible = defineModel<boolean>({ required: true })

const { t } = useI18n()
const { formatDate: formatSettingsDate } = utilDateFormatter()
const {
  formatAmount,
  formatDate,
  formatDateTime,
  formatMoney,
  itemStatusLabel,
  methodLabel,
  methodText,
  typeLabel,
  unverifiedHint,
} = useTransactionFormat()

const detail = computed(() => props.detail)

/**
 * "Refund recorded · €100.00 cash" and "Balance adjusted · −€415.70 · reason" carry an amount
 * (and the adjustment its reason inline, per the Figma drawers); other entries are plain labels.
 */
const activityLabel = (entry: TransactionActivityItem) =>
  t(`finance.transactions.activity.${entry.action}`, {
    amount:
      entry.amount_cents !== null && detail.value
        ? formatMoney(
            entry.action.startsWith('balance_adjust') ? -entry.amount_cents : entry.amount_cents,
            detail.value.currency,
          )
        : '',
    method: entry.method ? methodLabel(entry.method).toLocaleLowerCase() : '',
    reason: entry.note ?? '',
  })

const gatewayLabel = computed(() =>
  detail.value?.gateway ? t(`finance.transactions.gateways.${detail.value.gateway}`) : '',
)

const overviewItems = computed(() => {
  const current = detail.value
  if (!current) return []

  const items = [
    { label: t('finance.transactions.drawer.type'), value: typeLabel(current.type) },
    { label: t('finance.transactions.drawer.method'), value: methodText(current) },
    {
      label: t('finance.transactions.drawer.date'),
      value: formatDateTime(current.transaction_date),
    },
    {
      label: t('finance.transactions.drawer.recordedBy'),
      // Without a staff member, a payment came from guest checkout; a refund from the system (e.g. a cancellation).
      value:
        current.recorded_by?.name ??
        t(
          current.type === 'refund'
            ? 'finance.transactions.drawer.system'
            : 'finance.transactions.drawer.onlineCheckout',
        ),
    },
  ]

  if (current.is_manual && current.type !== 'refund') {
    items.push({
      label: t('finance.transactions.drawer.received'),
      value: current.received_at
        ? formatDateTime(current.received_at)
        : t('finance.transactions.drawer.notReceived'),
    })
  }
  if (current.reference) {
    items.push({ label: t('finance.transactions.drawer.reference'), value: current.reference })
  }
  if (current.refunded_cents > 0) {
    items.push({
      label: t('finance.transactions.drawer.refunded'),
      value: formatMoney(-current.refunded_cents, current.currency),
    })
  }
  if (current.failure_reason) {
    items.push({
      label: t('finance.transactions.drawer.failureReason'),
      value: isUnverifiedTransaction(current) ? unverifiedHint(current) : current.failure_reason,
    })
  }
  if (current.voided_at) {
    items.push({
      label: t('finance.transactions.drawer.voided'),
      value: t('finance.transactions.drawer.voidedBy', {
        date: formatDateTime(current.voided_at),
        name: current.voided_by?.name ?? t('finance.transactions.drawer.system'),
      }),
    })
  }
  if (current.void_reason) {
    items.push({ label: t('finance.transactions.drawer.voidReason'), value: current.void_reason })
  }

  return items
})

const bookingItems = computed(() => {
  const current = detail.value
  if (!current) return []

  const { booking } = current
  const nights = Math.max(
    0,
    Math.round(
      DateTime.fromISO(booking.check_out).diff(DateTime.fromISO(booking.check_in), 'days').days,
    ),
  )
  const statusKey = bookingStatusLabelKey(booking.status)

  return [
    { label: t('finance.transactions.drawer.bookingNumber'), value: booking.booking_number },
    {
      label: t('finance.transactions.drawer.guest'),
      value: current.guest?.name ?? t('finance.transactions.unknownGuest'),
    },
    {
      label: t('finance.transactions.drawer.stay'),
      value: `${formatSettingsDate(booking.check_in)} – ${formatSettingsDate(booking.check_out)} · ${t(
        'finance.transactions.drawer.nights',
        { count: nights },
        nights,
      )}`,
    },
    {
      label: t('finance.transactions.drawer.bookingStatus'),
      value: statusKey ? t(`calendar.statuses.${statusKey}`) : booking.status,
    },
    {
      label: t('finance.transactions.drawer.bookingTotal'),
      value: formatMoney(booking.total_amount_cents, booking.currency),
    },
    ...(booking.refund_due_cents > 0
      ? [
          {
            label: t('finance.transactions.drawer.refundDue'),
            value: formatMoney(booking.refund_due_cents, booking.currency),
          },
        ]
      : []),
    // Write-offs lower what the booking owes (AMST-159); they read as negative amounts.
    ...(booking.adjustments_cents > 0
      ? [
          {
            label: t('finance.transactions.drawer.adjustments'),
            value: formatMoney(-booking.adjustments_cents, booking.currency),
          },
        ]
      : []),
    {
      label: t('finance.transactions.drawer.balanceDue'),
      value: formatMoney(booking.balance_due_cents, booking.currency),
    },
  ]
})

const actions = computed(() => {
  const allowed = detail.value?.allowed_actions
  if (!allowed) return []

  return [
    {
      key: 'mark_received' as const,
      label: t('finance.transactions.actions.markReceived'),
      priority: 'primary' as const,
    },
    {
      key: 'refund' as const,
      label: t('finance.transactions.actions.refund'),
      priority: 'primary' as const,
    },
    {
      key: 'record_refund' as const,
      label: t('finance.transactions.actions.recordRefund'),
      priority: 'primary' as const,
    },
    {
      key: 'adjust_balance' as const,
      label: t('finance.transactions.actions.adjustBalance'),
      priority: 'secondary' as const,
    },
    {
      key: 'void' as const,
      label: t('finance.transactions.actions.void'),
      priority: 'danger' as const,
    },
  ].filter((action) => allowed[action.key].available)
})
</script>

<style scoped lang="scss">
// Transaction Drawer
.amst-transaction-drawer {
  // Content
  &__content {
    align-items: stretch;
  }

  // Amount
  &__amount {
    // Voided
    &.is-voided {
      text-decoration: line-through;
      color: var(--theme-main-text--1);
    }
  }

  // Badge
  &__badge {
    width: fit-content;
  }

  // Property
  &__property {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-width: 0;
  }

  // Value
  &__value {
    min-width: 0;
    text-align: right;
    overflow-wrap: anywhere;
  }

  // Reference
  &__reference {
    font-family: monospace;
  }

  // Divider
  &__divider {
    height: 1px;
    align-self: stretch;
    background: var(--map-base-danube-stroke--2);
  }

  // Actions
  &__actions {
    flex-wrap: wrap;
  }

  // Button
  &__button {
    align-self: flex-start;
  }

  // Link
  &__link {
    align-self: flex-start;
    text-decoration: none;
  }

  // Related
  &__related {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    width: 100%;
    min-width: 0;
    padding: 0;
    border: 0;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: left;
    cursor: pointer;
  }

  // Related Info
  &__related-info {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }

  // Related Amount
  &__related-amount {
    display: flex;
    flex: 0 0 auto;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
    white-space: nowrap;
  }

  // Note
  &__note {
    white-space: pre-line;
    overflow-wrap: anywhere;
  }
}
</style>
