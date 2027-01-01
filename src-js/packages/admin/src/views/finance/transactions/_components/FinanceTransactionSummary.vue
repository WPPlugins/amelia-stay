<template>
  <!-- Transaction Summary -->
  <section class="amst-transaction-summary" :aria-label="t('finance.transactions.summary.label')">
    <!-- Loading -->
    <AmSkeleton v-if="props.isLoading && !props.summary">
      <template #template>
        <div class="amst-transaction-summary__grid">
          <AmSkeletonItem
            v-for="item in 3"
            :key="item"
            class="amst-transaction-summary__skeleton"
          />
        </div>
      </template>
    </AmSkeleton>
    <!-- /Loading -->

    <!-- Totals -->
    <div v-else-if="props.summary" class="amst-transaction-summary__grid">
      <div v-for="tile in tiles" :key="tile.key" class="amst-transaction-summary__tile">
        <span class="regular-12 text-secondary">{{ tile.label }}</span>
        <span
          class="amst-transaction-summary__value"
          :class="isMobile ? 'medium-14' : 'medium-18'"
          >{{ tile.value }}</span
        >
      </div>
    </div>
    <!-- /Totals -->

    <!-- Excluded Currencies -->
    <p
      v-if="props.summary && props.summary.excluded_currencies.length"
      class="amst-transaction-summary__note regular-12 text-secondary"
    >
      {{
        t('finance.transactions.summary.excluded', {
          currency: props.summary.currency,
          others: props.summary.excluded_currencies.join(', '),
        })
      }}
    </p>
    <!-- /Excluded Currencies -->
  </section>
  <!-- /Transaction Summary -->
</template>

<script setup lang="ts">
import type { TransactionSummary } from '@ameliastay/shared'
import { useTransactionFormat } from '../useTransactionFormat'

const props = defineProps<{
  summary: TransactionSummary | null
  isLoading: boolean
}>()

const { t } = useI18n()
const { isMobile } = utilResponsive()
const { formatMoney } = useTransactionFormat()

const tiles = computed(() => {
  if (!props.summary) return []

  const { currency } = props.summary

  return [
    {
      key: 'collected',
      label: t('finance.transactions.summary.collected'),
      value: formatMoney(props.summary.collected_cents, currency),
    },
    {
      key: 'refunded',
      label: t('finance.transactions.summary.refunded'),
      value: formatMoney(-props.summary.refunded_cents, currency),
    },
    {
      key: 'pending',
      label: t('finance.transactions.summary.pending'),
      value: formatMoney(props.summary.pending_cents, currency),
    },
  ]
})
</script>

<style scoped lang="scss">
// Transaction Summary
.amst-transaction-summary {
  // Grid
  &__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;

    // Tablet & Up
    @include tablet-and-up {
      gap: 16px;
    }
  }

  // Tile
  &__tile {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
    padding: 12px;
    border-radius: 12px;
    background: var(--map-base-danube-fill--4);

    // Tablet & Up
    @include tablet-and-up {
      padding: 12px 16px;
    }
  }

  // Value
  &__value {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  // Note
  &__note {
    margin: 8px 0 0;
  }

  // Skeleton
  &__skeleton {
    height: 68px;
    border-radius: 12px;
  }
}
</style>
