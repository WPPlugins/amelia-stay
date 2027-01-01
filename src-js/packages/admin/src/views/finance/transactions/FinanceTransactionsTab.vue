<template>
  <div>
    <!-- Transactions Tab -->
    <div class="amst-finance-transactions">
      <!-- Unverified Payments Notice -->
      <FinanceTransactionUnverifiedNotice
        :count="summary?.unverified_payments ?? 0"
        @view="showUnverified"
      />
      <!-- /Unverified Payments Notice -->

      <!-- Toolbar -->
      <PageToolbar
        v-if="isToolbarVisible"
        v-model:search="searchInput"
        :search-label="t('finance.transactions.search')"
        :actions="toolbarActions"
        :edit-table-page="editTablePage"
        :number-of-active-filters="activeFilterCount"
        :mobile-filter-spacing="0"
        :show-sort="false"
        :show-add-new="false"
        @clear-filters="transactionStore.clearFilters"
      >
        <template #custom-button>
          <AmButtonAction
            native-type="button"
            icon-start="plus"
            :icon-only="isMobile"
            :aria-label="t('finance.transactions.actions.recordPayment')"
            @click="openRecordPayment"
          >
            {{ t('finance.transactions.actions.recordPayment') }}
          </AmButtonAction>
        </template>

        <template #filters>
          <!-- Period Filter -->
          <AmFilter
            v-model="period"
            size="xs"
            icon="calendar-mark"
            icon-type="line"
            :placeholder="t('finance.transactions.filters.period')"
            clearable
            :searchable="false"
            :options="periodOptions"
            @change="transactionStore.resetPage"
          />
          <!-- /Period Filter -->

          <!-- Type Filter -->
          <AmFilter
            v-model="typeFilter"
            size="xs"
            icon="tag"
            icon-type="line"
            :placeholder="t('finance.transactions.filters.type')"
            clearable
            :searchable="false"
            :options="typeOptions"
            @change="transactionStore.resetPage"
          />
          <!-- /Type Filter -->

          <!-- Method Filter -->
          <AmFilter
            v-model="methodFilter"
            size="xs"
            icon="wallet"
            icon-type="line"
            :placeholder="t('finance.transactions.filters.method')"
            clearable
            :searchable="false"
            :options="methodOptions"
            @change="transactionStore.resetPage"
          />
          <!-- /Method Filter -->

          <!-- Status Filter -->
          <AmFilter
            v-model="statusFilter"
            size="xs"
            icon="check-circle"
            icon-type="line"
            :placeholder="t('finance.transactions.filters.status')"
            clearable
            :searchable="false"
            :options="statusOptions"
            @change="transactionStore.resetPage"
          />
          <!-- /Status Filter -->
        </template>
      </PageToolbar>
      <!-- /Toolbar -->

      <!-- Summary -->
      <FinanceTransactionSummary
        v-if="isToolbarVisible && !error"
        :summary="summary"
        :is-loading="isLoading"
      />
      <!-- /Summary -->

      <!-- Error -->
      <PageEmptyState
        v-if="error && !isLoading"
        :title="t('finance.transactions.error.title')"
        :subtitle="t('finance.transactions.error.subtitle')"
      >
        <template #actionButton>
          <AmButtonAction priority="secondary" type="border" @click="retry">
            {{ t('finance.transactions.error.retry') }}
          </AmButtonAction>
        </template>
      </PageEmptyState>
      <!-- /Error -->

      <!-- Empty State -->
      <PageEmptyState
        v-else-if="!isLoading && hasLoaded && items.length === 0"
        :title="
          isFiltered
            ? t('finance.transactions.empty.filteredTitle')
            : t('finance.transactions.empty.title')
        "
        :subtitle="
          isFiltered
            ? t('finance.transactions.empty.filteredSubtitle')
            : t('finance.transactions.empty.subtitle')
        "
      >
        <template v-if="!isFiltered && summary?.has_bookings" #actionButton>
          <AmButtonAction icon-start="plus" @click="openRecordPayment">
            {{ t('finance.transactions.actions.recordPayment') }}
          </AmButtonAction>
        </template>
      </PageEmptyState>
      <!-- /Empty State -->

      <!-- Transaction List -->
      <template v-else-if="items.length > 0 || isLoading">
        <!-- Transaction List Mobile -->
        <FinanceTransactionListMobile
          v-if="isMobile"
          :actions="rowActions"
          :items="items"
          :is-loading="isLoading"
          @row-click="transactionStore.openDrawer"
        />
        <!-- /Transaction List Mobile -->

        <!-- Transaction List Tablet & Up -->
        <FinanceTransactionListTabletAndUp
          v-else
          :actions="rowActions"
          :items="items"
          :is-loading="isLoading"
          @row-click="transactionStore.openDrawer"
          @sort="handleSort"
        />
        <!-- /Transaction List Tablet & Up -->

        <!-- Pagination -->
        <div v-show="total > 0">
          <AmPagination
            v-model:current-page="page"
            v-model:page-size="perPage"
            :total="total"
            @size-change="transactionStore.resetPage"
          />
        </div>
        <!-- /Pagination -->
      </template>
      <!-- /Transaction List -->
    </div>
    <!-- /Transactions Tab -->

    <!-- Transaction Drawer -->
    <FinanceTransactionDrawer
      v-model="drawerVisible"
      :detail="detail"
      :is-loading="isDetailLoading"
      :error="detailError"
      :pending-action="pendingAction"
      @action="openAction"
      @closed="transactionStore.closeDrawer"
      @open-booking="openBooking"
      @open-transaction="transactionStore.loadDetail"
      @retry="retryDetail"
    />
    <!-- /Transaction Drawer -->

    <!-- Action Dialog -->
    <FinanceTransactionActionDialog
      v-if="
        activeAction &&
        activeAction !== 'record_refund' &&
        activeAction !== 'adjust_balance' &&
        actionDetail
      "
      :key="actionRequestId"
      v-model="actionDialogVisible"
      :action="activeAction"
      :detail="actionDetail"
      :timezone="timezone"
      :loading="Boolean(pendingAction)"
      :error="actionError"
      @confirm="confirmAction"
    />
    <!-- /Action Dialog -->

    <!-- Record Refund Dialog -->
    <CalendarBookingRecordRefundDialog
      v-if="activeAction === 'record_refund' && actionDetail && refundablePayment"
      :key="actionRequestId"
      v-model="actionDialogVisible"
      :booking="actionDetail.booking"
      :payments="[refundablePayment]"
      :guest-name="actionDetail.guest?.name ?? t('finance.transactions.unknownGuest')"
      :property-id="propertyId"
      :stay-finished="actionDetail.booking.stay_finished"
      :loading="Boolean(pendingAction)"
      :error="actionError"
      @save="recordRefund"
    />
    <!-- /Record Refund Dialog -->

    <!-- Adjust Balance Dialog (AMST-159) -->
    <CalendarBookingAdjustBalanceDialog
      v-if="activeAction === 'adjust_balance' && actionDetail"
      :key="actionRequestId"
      v-model="actionDialogVisible"
      :booking="adjustBalanceBooking(actionDetail)"
      :guest-name="actionDetail.guest?.name ?? t('finance.transactions.unknownGuest')"
      :property-id="propertyId"
      :payment-id="actionDetail.id"
      :loading="Boolean(pendingAction)"
      :error="actionError"
      @save="adjustBalance"
    />
    <!-- /Adjust Balance Dialog -->

    <!-- Record Payment: Booking -->
    <FinanceTransactionBookingPicker
      v-if="bookingPickerVisible"
      v-model="bookingPickerVisible"
      :property-id="propertyId"
      @select="selectPaymentBooking"
    />
    <!-- /Record Payment: Booking -->

    <!-- Record Payment: Amount -->
    <CalendarBookingRecordPaymentDialog
      v-if="paymentBooking"
      v-model="recordPaymentVisible"
      :details="paymentBooking"
      :guest-name="paymentGuestName"
      :property-id="propertyId"
      :loading="pendingAction === 'record_payment'"
      :error="recordPaymentError"
      @save="recordPayment"
    />
    <!-- /Record Payment: Amount -->

    <!-- Booking Drawer -->
    <FinanceBookingDrawer
      v-if="openBookingId && detail"
      :booking-id="openBookingId"
      :check-in="detail.booking.check_in"
      :property-id="propertyId"
      :timezone="timezone"
      @close="openBookingId = null"
      @updated="refreshAfterBookingChange"
    />
    <!-- /Booking Drawer -->
  </div>
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type {
  AdjustBalanceRequest,
  RecordPaymentRequest,
  RecordRefundRequest,
  RefundablePayment,
  TransactionActionKey,
  TransactionBookingLookupItem,
  TransactionDetail,
} from '@ameliastay/shared'
import CalendarBookingRecordPaymentDialog from '@admin/views/calendar/_components/CalendarBookingRecordPaymentDialog.vue'
import CalendarBookingAdjustBalanceDialog from '@admin/views/calendar/_components/CalendarBookingAdjustBalanceDialog.vue'
import CalendarBookingRecordRefundDialog from '@admin/views/calendar/_components/CalendarBookingRecordRefundDialog.vue'
import FinanceBookingDrawer from '@admin/views/finance/_components/FinanceBookingDrawer.vue'
import {
  transactionErrorCode,
  transactionErrorMessage,
  useTransactionStore,
} from '@admin/stores/pages/finance/transactionStore'
import { useToolbarStore } from '@admin/stores/global/toolbarStore'
import type { ContextMenuAction, EditTablePageKeys } from '@admin/types'
import FinanceTransactionActionDialog from './_components/FinanceTransactionActionDialog.vue'
import FinanceTransactionBookingPicker from './_components/FinanceTransactionBookingPicker.vue'
import FinanceTransactionDrawer from './_components/FinanceTransactionDrawer.vue'
import FinanceTransactionListMobile from './_components/FinanceTransactionListMobile.vue'
import FinanceTransactionListTabletAndUp from './_components/FinanceTransactionListTabletAndUp.vue'
import FinanceTransactionSummary from './_components/FinanceTransactionSummary.vue'
import FinanceTransactionUnverifiedNotice from './_components/FinanceTransactionUnverifiedNotice.vue'
import {
  createRequestId,
  isUnverifiedTransaction,
  refundablePaymentFromDetail,
  transactionMethods,
  transactionPeriodLabelKeys,
  transactionPeriods,
  transactionStatuses,
  transactionTypes,
} from './transactionPresentation'
import type { TransactionActionPayload } from './transactionPresentation'
import { transactionsSource } from './transactionsSource'
import { useTransactionFormat } from './useTransactionFormat'

const { isMobile } = utilResponsive()
const { t } = useI18n()
const { methodLabel, statusLabel, typeLabel } = useTransactionFormat()
const { showEditTableDialog } = useToolbarStore()

const editTablePage: EditTablePageKeys = 'financeTransactionsPage'

const transactionStore = useTransactionStore()
const {
  activeFilterCount,
  detail,
  detailError,
  drawerVisible,
  error,
  isDetailLoading,
  isLoading,
  items,
  methodFilter,
  page,
  pendingAction,
  period,
  perPage,
  propertyId,
  requestParams,
  search,
  statusFilter,
  summary,
  timezone,
  total,
  typeFilter,
} = storeToRefs(transactionStore)

const searchInput = shallowRef(search.value)
const hasLoaded = shallowRef(false)
const activeAction = shallowRef<TransactionActionKey | null>(null)
/** The transaction the open dialog acts on, fixed when it opens so a later detail load cannot retarget it. */
const actionDetail = shallowRef<TransactionDetail | null>(null)
const actionDialogVisible = shallowRef(false)
const actionError = shallowRef<string | null>(null)
const actionRequestId = shallowRef(createRequestId())
const bookingPickerVisible = shallowRef(false)
const paymentLookup = shallowRef<TransactionBookingLookupItem | null>(null)
const recordPaymentVisible = shallowRef(false)
const recordPaymentError = shallowRef<string | null>(null)
const openBookingId = shallowRef<number | null>(null)

const periodOptions = computed(() =>
  transactionPeriods.map((value) => ({
    value,
    label: t(`finance.transactions.periods.${transactionPeriodLabelKeys[value]}`),
  })),
)
const typeOptions = computed(() =>
  transactionTypes.map((value) => ({ value, label: typeLabel(value) })),
)
const listedMethods = ref(new Set(transactionMethods))
watch(items, (rows) => rows.forEach((row) => listedMethods.value.add(row.method)), {
  immediate: true,
})
const methodOptions = computed(() =>
  [...listedMethods.value].map((value) => ({ value, label: methodLabel(value) })),
)
const statusOptions = computed(() =>
  transactionStatuses.map((value) => ({ value, label: statusLabel(value) })),
)

const toolbarActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('finance.transactions.actions.editTable'),
    icon: 'table',
    iconOnly: true,
    showArrow: true,
    value: 'edit-table',
    handler: () => {
      showEditTableDialog()
    },
  },
])

/** Actions the list rows offer; adjusting the balance needs the booking, so only the drawer offers it. */
type RowActionKey = Exclude<TransactionActionKey, 'adjust_balance'>

/** Row menu: only the actions the server allows for that row, plus Open booking. */
const isRowActionHidden = (action: RowActionKey) => (id?: number | null) =>
  !items.value.find((item) => item.id === id)?.available_actions.includes(action)

const rowActionHandler = (action: RowActionKey) => (id?: number | null) => {
  if (typeof id === 'number') void openRowAction(id, action)
}

const rowActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('finance.transactions.actions.openBooking'),
    icon: 'calendar-mark',
    iconType: 'line',
    // A payment that could not be verified may belong to a discarded booking.
    isHidden: (id?: number | null) => {
      const item = items.value.find((row) => row.id === id)
      return item ? isUnverifiedTransaction(item) : false
    },
    handler: (id?: number | null) => {
      if (typeof id === 'number') void openRowBooking(id)
    },
  },
  {
    label: t('finance.transactions.actions.markReceived'),
    icon: 'bill-check',
    iconType: 'line',
    isHidden: isRowActionHidden('mark_received'),
    handler: rowActionHandler('mark_received'),
  },
  {
    label: t('finance.transactions.actions.recordRefund'),
    icon: 'refund',
    iconType: 'line',
    isHidden: isRowActionHidden('record_refund'),
    handler: rowActionHandler('record_refund'),
  },
  {
    label: t('finance.transactions.actions.refund'),
    icon: 'refund',
    iconType: 'line',
    divided: true,
    isHidden: isRowActionHidden('refund'),
    handler: rowActionHandler('refund'),
  },
  {
    label: t('finance.transactions.actions.void'),
    icon: 'bill-cross',
    iconType: 'line',
    danger: true,
    divided: (id?: number | null) =>
      !isRowActionHidden('void')(id) && isRowActionHidden('refund')(id),
    isHidden: isRowActionHidden('void'),
    handler: rowActionHandler('void'),
  },
])

const isFiltered = computed(() => Boolean(search.value.trim()) || activeFilterCount.value > 0)

const isToolbarVisible = computed(
  () =>
    isLoading.value ||
    total.value > 0 ||
    isFiltered.value ||
    searchInput.value.trim().length > 0 ||
    Boolean(error.value),
)

/** The existing Record payment form reads booking totals in the calendar drawer shape. */
const paymentBooking = computed(() => {
  const booking = paymentLookup.value
  if (!booking) return null

  return {
    id: booking.id,
    booking_number: booking.booking_number,
    currency: booking.currency,
    status: booking.status,
    total_amount_cents: booking.total_amount_cents,
    payment_summary: {
      balance_due_cents: booking.balance_due_cents,
      net_collected_cents: booking.net_collected_cents,
    },
  }
})

/** The manual payment the open Record refund dialog returns money from. */
const refundablePayment = computed<RefundablePayment | null>(() =>
  actionDetail.value ? refundablePaymentFromDetail(actionDetail.value) : null,
)

const paymentGuestName = computed(
  () => paymentLookup.value?.guest_name ?? t('finance.transactions.unknownGuest'),
)

watch(searchInput, (value, _oldValue, onCleanup) => {
  const timer = window.setTimeout(() => {
    search.value = value
    transactionStore.resetPage()
  }, 300)

  onCleanup(() => window.clearTimeout(timer))
})

watch(
  requestParams,
  async () => {
    await transactionStore.fetchTransactions()
    hasLoaded.value = true
  },
  { immediate: true, deep: true },
)

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  transactionStore.setSort(
    order ? { order_by: prop === 'amount' ? 'amount' : 'transaction_date', order } : null,
  )
}

const retry = () => {
  void transactionStore.fetchTransactions()
}

const showUnverified = () => {
  searchInput.value = ''
  search.value = ''
  transactionStore.showUnverified()
}

const retryDetail = () => {
  if (detail.value) void transactionStore.loadDetail(detail.value.id)
}

const openAction = (action: TransactionActionKey) => {
  if (pendingAction.value || !detail.value) return

  actionDetail.value = detail.value
  activeAction.value = action
  actionError.value = null
  actionRequestId.value = createRequestId()
  actionDialogVisible.value = true
}

const confirmAction = async (payload: TransactionActionPayload) => {
  const current = actionDetail.value
  if (!current) return

  const source = transactionsSource()
  const base = { property_id: propertyId.value, request_id: actionRequestId.value }
  const successMessages: Record<TransactionActionKey, string> = {
    mark_received: t('finance.transactions.messages.markedReceived'),
    refund: t('finance.transactions.messages.refunded'),
    record_refund: t('finance.transactions.messages.refundRecorded'),
    adjust_balance: t('finance.transactions.messages.balanceAdjusted'),
    void: t('finance.transactions.messages.voided'),
  }

  actionError.value = null

  try {
    const done = await transactionStore.runAction(payload.action, () => {
      if (payload.action === 'mark_received') {
        return source.markReceived(current.id, {
          ...base,
          amount_cents: payload.amountCents,
          received_at: payload.receivedAt,
          reference: payload.reference,
          note: payload.note,
        })
      }
      if (payload.action === 'void') {
        return source.void(current.id, { ...base, reason: payload.reason })
      }
      if (payload.action === 'adjust_balance') {
        return source.adjustBalance(current.id, {
          ...base,
          amount_cents: payload.amountCents,
          reason: payload.reason,
        })
      }
      // A refund on a finished stay may settle the balance it reopens (AMST-159).
      return source.refund(
        current.id,
        payload.adjustmentReason === null
          ? base
          : { ...base, adjust_balance: true, adjustment_reason: payload.adjustmentReason },
      )
    })

    if (!done) return

    actionDialogVisible.value = false
    AmMessage({ message: successMessages[payload.action], type: 'success' })
  } catch (caught) {
    // The gateway refunded but the adjustment was not recorded (AMST-159). The refund
    // stands, so show it and leave the server's "adjust by hand" note instead of an error.
    if (transactionErrorCode(caught) === 'ameliastay_balance_adjustment_after_refund') {
      actionDialogVisible.value = false
      AmMessage({
        message: transactionErrorMessage(caught, t('finance.transactions.messages.actionFailed')),
        type: 'warning',
      })
      void transactionStore.loadDetail(current.id)
      void transactionStore.fetchTransactions()
      return
    }
    actionError.value = transactionErrorMessage(
      caught,
      t('finance.transactions.messages.actionFailed'),
    )
    console.error(caught)
  }
}

/** The dialog carries its own request id, so a retry with the same form replays on the server. */
const recordRefund = async (paymentId: number, request: RecordRefundRequest) => {
  const current = actionDetail.value
  if (!current || current.id !== paymentId) return

  actionError.value = null

  try {
    const done = await transactionStore.runAction('record_refund', () =>
      transactionsSource().recordRefund(current.id, request),
    )

    if (!done) return

    actionDialogVisible.value = false
    AmMessage({ message: t('finance.transactions.messages.refundRecorded'), type: 'success' })
  } catch (caught) {
    actionError.value = transactionErrorMessage(
      caught,
      t('finance.transactions.messages.actionFailed'),
    )
    console.error(caught)
  }
}

/** The booking fields the Adjust balance dialog reads (AMST-159). */
const adjustBalanceBooking = (current: TransactionDetail) => ({
  id: current.booking.id,
  booking_number: current.booking.booking_number,
  currency: current.booking.currency,
  total_amount_cents: current.booking.total_amount_cents,
  net_collected_cents: current.booking.net_collected_cents,
  adjustments_cents: current.booking.adjustments_cents,
  balance_due_cents: current.booking.balance_due_cents,
})

const adjustBalance = (request: AdjustBalanceRequest) =>
  confirmAction({
    action: 'adjust_balance',
    amountCents: request.amount_cents,
    reason: request.reason,
  })

const openRecordPayment = () => {
  paymentLookup.value = null
  bookingPickerVisible.value = true
}

const selectPaymentBooking = (booking: TransactionBookingLookupItem) => {
  paymentLookup.value = booking
  recordPaymentError.value = null
  bookingPickerVisible.value = false
  recordPaymentVisible.value = true
}

const recordPayment = async (request: RecordPaymentRequest) => {
  const booking = paymentLookup.value
  if (!booking) return

  recordPaymentError.value = null

  try {
    const done = await transactionStore.runAction('record_payment', async () => {
      await transactionsSource().recordPayment(booking.id, request)
      return null
    })

    if (!done) return

    recordPaymentVisible.value = false
    AmMessage({ message: t('calendar.recordPayment.saved'), type: 'success' })
  } catch (caught) {
    recordPaymentError.value = transactionErrorMessage(
      caught,
      t('calendar.recordPayment.saveFailed'),
    )
    console.error(caught)
  }
}

const openBooking = (bookingId: number) => {
  openBookingId.value = bookingId
}

/** Loads the row's detail without opening the drawer; the dialogs and booking drawer read it. */
const loadRowDetail = async (transactionId: number): Promise<TransactionDetail | null> => {
  await transactionStore.loadDetail(transactionId)
  if (detail.value?.id === transactionId) return detail.value

  AmMessage({
    message: detailError.value ?? t('finance.transactions.messages.detailFailed'),
    type: 'error',
  })
  return null
}

const openRowAction = async (transactionId: number, action: TransactionActionKey) => {
  const loaded = await loadRowDetail(transactionId)
  if (!loaded) return

  if (!loaded.allowed_actions[action].available) {
    AmMessage({ message: t('finance.transactions.messages.actionUnavailable'), type: 'warning' })
    void transactionStore.fetchTransactions()
    return
  }
  openAction(action)
}

const openRowBooking = async (transactionId: number) => {
  const loaded = await loadRowDetail(transactionId)
  if (loaded) openBooking(loaded.booking.id)
}

const refreshAfterBookingChange = () => {
  void transactionStore.fetchTransactions()
  if (detail.value) void transactionStore.loadDetail(detail.value.id)
}
</script>

<style scoped lang="scss">
// Transactions Tab
.amst-finance-transactions {
  display: flex;
  flex-direction: column;
  gap: 16px;
  align-self: stretch;

  // Tablet & Up
  @include tablet-and-up {
    gap: 24px;
  }
}
</style>
