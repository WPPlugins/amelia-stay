<template>
  <!-- Transaction List Mobile -->
  <div class="amst-transaction-list-mobile am-flex am-flex-direction-column am-align-items-start">
    <AmSkeleton v-if="props.isLoading">
      <template #template>
        <div v-for="item in 8" :key="item" class="amst-transaction-list-mobile__item">
          <AmSkeletonItem style="height: 96px" />
        </div>
      </template>
    </AmSkeleton>

    <template v-else>
      <div
        v-for="transaction in props.items"
        :key="transaction.id"
        class="amst-transaction-list-mobile__item am-flex am-flex-direction-column am-gap-4"
        :class="{ 'is-voided': transaction.status === 'voided' }"
        @click="emit('rowClick', transaction.id)"
      >
        <!-- Guest and Status -->
        <div class="am-flex am-align-items-start am-justify-content-between am-gap-8">
          <button
            type="button"
            class="amst-transaction-list-mobile__strike amst-transaction-list-mobile__name medium-14 am-text-cut"
            @click.stop="emit('rowClick', transaction.id)"
          >
            {{ transaction.guest?.name ?? t('finance.transactions.unknownGuest') }}
          </button>
          <AmBadge :color="transactionStatusColor(transaction.status)" size="s">
            {{ itemStatusLabel(transaction) }}
          </AmBadge>
        </div>
        <!-- /Guest and Status -->

        <!-- Type and Method -->
        <span class="amst-transaction-list-mobile__strike medium-12 am-text-cut">
          {{ typeLabel(transaction.type) }} · {{ methodText(transaction) }}
        </span>
        <!-- /Type and Method -->

        <!-- Booking -->
        <span class="amst-transaction-list-mobile__strike regular-12 am-text-cut">
          {{ transaction.booking.booking_number }}
        </span>
        <!-- /Booking -->

        <!-- Date, Amount and Actions -->
        <div class="am-flex am-align-items-center am-gap-8">
          <span
            class="amst-transaction-list-mobile__strike amst-transaction-list-mobile__date regular-12 text-secondary am-text-cut"
          >
            {{ formatListDate(transaction.transaction_date) }} ·
            {{ formatTime(transaction.transaction_date) }}
          </span>
          <span
            class="amst-transaction-list-mobile__strike amst-transaction-list-mobile__amount medium-14"
          >
            {{ formatAmount(transaction) }}
          </span>
          <AmButtonAction
            v-if="props.actions.length"
            :ref="(el: unknown) => setContextMenuButtonRef(transaction.id, el)"
            priority="secondary"
            type="ghost"
            size="xs"
            icon-start="dots"
            :aria-label="t('finance.transactions.actions.more')"
            @click.stop="openRowMenu(transaction)"
          />
        </div>
        <!-- /Date, Amount and Actions -->
      </div>
    </template>
  </div>
  <!-- /Transaction List Mobile -->
</template>

<script setup lang="ts">
import type { TransactionListItem } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction } from '@admin/types'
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
}>()

const { t } = useI18n()
const { formatAmount, formatListDate, formatTime, itemStatusLabel, methodText, typeLabel } =
  useTransactionFormat()

const { openContextMenu } = useContextMenuStore()
const contextMenuButtonRefs: Record<number, Ref<unknown | null>> = {}

const getContextMenuButtonRef = (transactionId: number): Ref<unknown | null> => {
  contextMenuButtonRefs[transactionId] ??= ref(null)

  return contextMenuButtonRefs[transactionId]
}

const setContextMenuButtonRef = (transactionId: number, value: unknown) => {
  getContextMenuButtonRef(transactionId).value = value
}

const openRowMenu = (transaction: TransactionListItem) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(transaction.id),
    entityId: transaction.id,
  })
}
</script>

<style scoped lang="scss">
// Transaction List Mobile
.amst-transaction-list-mobile {
  align-self: stretch;

  // Item
  &__item {
    margin: 0 -16px;
    padding: 12px 16px;
    box-shadow: inset 0 -1px 0 var(--theme-divider);
    background: var(--theme-ground-level-2-foreground);
    align-self: stretch;
    box-sizing: border-box;
    cursor: pointer;

    // Voided
    &.is-voided {
      .amst-transaction-list-mobile__strike {
        text-decoration: line-through;
        color: var(--theme-main-text--1);
      }
    }
  }

  // Name opens the transaction; the card is clickable too, the button is the keyboard target.
  &__name {
    min-width: 0;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--theme-main-text-0);
    text-align: start;
    cursor: pointer;
  }

  // Date
  &__date {
    flex: 1 1 auto;
    min-width: 0;
  }

  // Amount
  &__amount {
    flex: 0 0 auto;
    white-space: nowrap;
  }
}
</style>
