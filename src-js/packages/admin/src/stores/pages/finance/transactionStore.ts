import { defineStore, storeToRefs } from 'pinia'
import { computed, ref, shallowRef } from 'vue'
import type {
  TransactionActionKey,
  TransactionDetail,
  TransactionListItem,
  TransactionListOrder,
  TransactionListOrderBy,
  TransactionListParams,
  TransactionMethod,
  TransactionStatus,
  TransactionSummary,
  TransactionSummaryParams,
  TransactionType,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { useWindowSettingsStore } from '@admin/stores/global/windowSettingsStore'
import { transactionPeriodRange } from '@admin/views/finance/transactions/transactionPresentation'
import type { TransactionPeriod } from '@admin/views/finance/transactions/transactionPresentation'
import { transactionsSource } from '@admin/views/finance/transactions/transactionsSource'

type TransactionApiError = Error & {
  responseBody?: { errors?: Array<{ code?: string; message?: string }> }
}

export const transactionErrorMessage = (caught: unknown, fallback: string): string => {
  const message = (caught as TransactionApiError | null)?.responseBody?.errors?.[0]?.message

  return typeof message === 'string' && message.trim() ? message : fallback
}

/** Machine-readable code of a failed transaction request, or null when there is none. */
export const transactionErrorCode = (caught: unknown): string | null => {
  const code = (caught as TransactionApiError | null)?.responseBody?.errors?.[0]?.code

  return typeof code === 'string' && code ? code : null
}

export const useTransactionStore = defineStore('financeTransaction', () => {
  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const items = shallowRef<TransactionListItem[]>([])
  const total = shallowRef(0)
  const page = shallowRef(1)
  const perPage = shallowRef(10)
  const search = shallowRef('')
  const period = shallowRef<TransactionPeriod | null>(null)
  // Deep refs: AmFilter edits multi-select arrays in place on desktop.
  const typeFilter = ref<TransactionType[]>([])
  const methodFilter = ref<TransactionMethod[]>([])
  const statusFilter = ref<TransactionStatus[]>([])
  /** Only payments of the last 30 days that could not be verified (the page notice's link). */
  const unverifiedOnly = shallowRef(false)
  const sort = shallowRef<{ order_by: TransactionListOrderBy; order: TransactionListOrder } | null>(
    null,
  )
  const summary = shallowRef<TransactionSummary | null>(null)
  const isLoading = shallowRef(false)
  const error = shallowRef<string | null>(null)
  const drawerVisible = shallowRef(false)
  const detail = shallowRef<TransactionDetail | null>(null)
  const isDetailLoading = shallowRef(false)
  const detailError = shallowRef<string | null>(null)
  const pendingAction = shallowRef<TransactionActionKey | 'record_payment' | null>(null)
  let listRequestId = 0
  let detailRequestId = 0

  const propertyId = computed(() => windowSettings.value.currentProperty?.id ?? 0)
  const timezone = computed(() => windowSettings.value.currentProperty?.timezone || 'UTC')

  const summaryParams = computed<TransactionSummaryParams>(() => {
    const params: TransactionSummaryParams = { property_id: propertyId.value }
    const trimmedSearch = search.value.trim()

    if (trimmedSearch) params.search = trimmedSearch
    if (period.value) Object.assign(params, transactionPeriodRange(period.value, timezone.value))
    if (typeFilter.value.length) params.types = [...typeFilter.value]
    if (methodFilter.value.length) params.methods = [...methodFilter.value]
    if (statusFilter.value.length) params.statuses = [...statusFilter.value]
    if (unverifiedOnly.value) params.unverified = true

    return params
  })

  const requestParams = computed<TransactionListParams>(() => {
    const params: TransactionListParams = {
      ...summaryParams.value,
      page: page.value,
      per_page: perPage.value,
    }

    if (sort.value) Object.assign(params, sort.value)

    return params
  })

  const activeFilterCount = computed(
    () =>
      [
        period.value,
        unverifiedOnly.value,
        ...[typeFilter, methodFilter, statusFilter].map((f) => f.value.length),
      ].filter(Boolean).length,
  )

  const fetchTransactions = async () => {
    const requestId = ++listRequestId
    isLoading.value = true
    error.value = null

    try {
      const source = transactionsSource()
      const [list, totals] = await Promise.all([
        source.list(requestParams.value),
        source.summary(summaryParams.value),
      ])

      if (requestId !== listRequestId) return

      items.value = list.items
      total.value = list.total
      summary.value = totals
    } catch (caught) {
      if (requestId !== listRequestId) return

      items.value = []
      total.value = 0
      summary.value = null
      error.value = translate('finance.transactions.messages.loadFailed')
      console.error(caught)
    } finally {
      if (requestId === listRequestId) isLoading.value = false
    }
  }

  const resetPage = () => {
    page.value = 1
  }

  const setSort = (value: typeof sort.value) => {
    sort.value = value
    page.value = 1
  }

  const clearFilters = () => {
    period.value = null
    typeFilter.value = []
    methodFilter.value = []
    statusFilter.value = []
    unverifiedOnly.value = false
    page.value = 1
  }

  /** Lists only the payments the notice counts: the other filters are cleared. */
  const showUnverified = () => {
    clearFilters()
    unverifiedOnly.value = true
  }

  const loadDetail = async (transactionId: number) => {
    const requestId = ++detailRequestId
    isDetailLoading.value = true
    detailError.value = null

    try {
      const result = await transactionsSource().get(transactionId, propertyId.value)

      if (requestId === detailRequestId) detail.value = result
    } catch (caught) {
      if (requestId !== detailRequestId) return

      detailError.value = transactionErrorMessage(
        caught,
        translate('finance.transactions.messages.detailFailed'),
      )
      console.error(caught)
    } finally {
      if (requestId === detailRequestId) isDetailLoading.value = false
    }
  }

  const openDrawer = (transactionId: number) => {
    detail.value = null
    drawerVisible.value = true
    void loadDetail(transactionId)
  }

  const closeDrawer = () => {
    detailRequestId += 1
    drawerVisible.value = false
    detail.value = null
    detailError.value = null
    isDetailLoading.value = false
  }

  /**
   * Runs one ledger action at a time. A second call while one is in flight is
   * ignored, and the request id makes a retried call idempotent on the server.
   */
  const runAction = async (
    action: TransactionActionKey | 'record_payment',
    perform: () => Promise<TransactionDetail | null>,
  ): Promise<boolean> => {
    if (pendingAction.value) return false

    pendingAction.value = action

    try {
      const updated = await perform()

      if (updated && detail.value?.id === updated.id) detail.value = updated
      void fetchTransactions()

      return true
    } finally {
      pendingAction.value = null
    }
  }

  return {
    activeFilterCount,
    clearFilters,
    closeDrawer,
    detail,
    detailError,
    drawerVisible,
    error,
    fetchTransactions,
    isDetailLoading,
    isLoading,
    items,
    loadDetail,
    methodFilter,
    openDrawer,
    page,
    pendingAction,
    perPage,
    period,
    propertyId,
    requestParams,
    resetPage,
    runAction,
    search,
    setSort,
    showUnverified,
    sort,
    statusFilter,
    summary,
    timezone,
    total,
    typeFilter,
    unverifiedOnly,
  }
})
