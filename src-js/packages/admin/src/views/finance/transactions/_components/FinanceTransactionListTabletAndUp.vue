<template>
  <!-- Transaction List Tablet & Up -->
  <div>
    <AmTable
      :data="props.items"
      :is-loading="props.isLoading"
      :skeleton-rows="10"
      :hoverable="true"
      :row-class-name="rowClassName"
      @row-click="handleRowClick"
      @sort="handleSort"
    >
      <template v-for="column in columns" :key="column.prop">
        <AmTableColumn
          :prop="column.prop"
          :label="column.label"
          :width="column.width"
          :fixed="columnFixed(column.prop)"
          :sortable="Boolean(column.sortable)"
        >
          <template #default="{ row }">
            <!-- Date -->
            <div
              v-if="column.prop === 'transaction_date'"
              class="am-flex am-flex-direction-column am-gap-2"
            >
              <span class="amst-transaction-list__text regular-14">{{
                formatListDate(row.transaction_date)
              }}</span>
              <span class="amst-transaction-list__text regular-12 text-secondary">{{
                formatTime(row.transaction_date)
              }}</span>
            </div>
            <!-- /Date -->

            <!-- Booking -->
            <span
              v-else-if="column.prop === 'booking'"
              class="amst-transaction-list__text regular-14 am-text-cut"
            >
              {{ row.booking.booking_number }}
            </span>
            <!-- /Booking -->

            <!-- Guest -->
            <span
              v-else-if="column.prop === 'guest'"
              class="amst-transaction-list__text regular-14 am-text-cut"
            >
              {{ row.guest?.name ?? t('finance.transactions.unknownGuest') }}
            </span>
            <!-- /Guest -->

            <!-- Type -->
            <div
              v-else-if="column.prop === 'type'"
              class="am-flex am-flex-direction-column am-gap-2"
            >
              <span class="amst-transaction-list__text regular-14">{{ typeLabel(row.type) }}</span>
              <span
                v-if="row.payment"
                class="amst-transaction-list__text regular-12 text-secondary am-text-cut"
              >
                {{
                  t('finance.transactions.refundOf', {
                    date: formatShortDate(row.payment.transaction_date),
                  })
                }}
              </span>
            </div>
            <!-- /Type -->

            <!-- Method -->
            <span
              v-else-if="column.prop === 'method'"
              class="amst-transaction-list__text regular-14 am-text-cut"
            >
              {{ methodText(row) }}
            </span>
            <!-- /Method -->

            <!-- Status -->
            <AmBadge
              v-else-if="column.prop === 'status'"
              class="amst-transaction-list__badge"
              :color="transactionStatusColor(row.status)"
            >
              {{ itemStatusLabel(row) }}
            </AmBadge>
            <!-- /Status -->

            <!-- Amount -->
            <span
              v-else-if="column.prop === 'amount'"
              class="amst-transaction-list__amount amst-transaction-list__text medium-14"
            >
              {{ formatAmount(row) }}
            </span>
            <!-- /Amount -->
          </template>
        </AmTableColumn>
      </template>

      <AmTableColumn v-if="props.actions.length" fixed="right" type="scroll">
        <template #default="{ row }">
          <!-- Actions -->
          <AmButtonAction
            :ref="(el: unknown) => setContextMenuButtonRef(row.id, el)"
            icon-start="dots"
            type="ghost"
            priority="secondary"
            size="xs"
            :aria-label="t('finance.transactions.actions.more')"
            @click.stop="openRowMenu(row)"
          />
          <!-- /Actions -->
        </template>
      </AmTableColumn>
    </AmTable>
  </div>
  <!-- /Transaction List Tablet & Up -->
</template>

<script setup lang="ts">
import type { TransactionListItem } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'
import { transactionStatusColor } from '../transactionPresentation'
import { useTransactionFormat } from '../useTransactionFormat'

interface Props {
  items: TransactionListItem[]
  isLoading: boolean
  actions: ContextMenuAction[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  rowClick: [transactionId: number]
  sort: [prop: string, order: 'asc' | 'desc' | null]
}>()

const { t } = useI18n()
const {
  formatAmount,
  formatListDate,
  formatShortDate,
  formatTime,
  methodText,
  itemStatusLabel,
  typeLabel,
} = useTransactionFormat()

const { windowSettings } = storeToRefs(useWindowSettingsStore())

const columns = computed<EditTableColumn[]>(() =>
  (windowSettings.value.pageColumnSettings.financeTransactionsPage ?? []).filter(
    (setting: EditTableColumn) => setting.visible,
  ),
)

// Amount stays pinned so the money is visible while narrower canvases scroll the table.
const columnFixed = (prop: string) => (prop === 'amount' ? 'right' : undefined)

const { openContextMenu } = useContextMenuStore()
const contextMenuButtonRefs: Record<number, Ref<unknown | null>> = {}

const getContextMenuButtonRef = (transactionId: number): Ref<unknown | null> => {
  contextMenuButtonRefs[transactionId] ??= ref(null)

  return contextMenuButtonRefs[transactionId]
}

const setContextMenuButtonRef = (transactionId: number, value: unknown) => {
  getContextMenuButtonRef(transactionId).value = value
}

const openRowMenu = (row: TransactionListItem) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(row.id),
    entityId: row.id,
  })
}

const rowClassName = (row: unknown) =>
  (row as TransactionListItem).status === 'voided' ? 'amst-transaction-list__row--voided' : ''

const handleRowClick = (row: TransactionListItem) => {
  emit('rowClick', row.id)
}

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  emit('sort', prop, order)
}
</script>

<style scoped lang="scss">
// Transaction List
.amst-transaction-list {
  // Badge
  &__badge {
    width: fit-content;
  }

  // Amount
  &__amount {
    display: block;
    white-space: nowrap;
  }
}
</style>

<style lang="scss">
// Transaction List
.amst-transaction-list {
  // Voided Row
  &__row--voided {
    .amst-transaction-list__text {
      text-decoration: line-through;
      color: var(--theme-main-text--1);
    }
  }
}
</style>
