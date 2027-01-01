<template>
  <!-- Financial Summary -->
  <div
    class="amst-settlement-summary am-flex am-flex-direction-column am-gap-12 am-p-16"
    :class="{ 'amst-settlement-summary--loading': props.loading }"
    :aria-busy="props.loading"
    data-testid="settlement-summary"
  >
    <!-- Matched Rule -->
    <div class="am-flex am-flex-direction-column am-gap-2">
      <span class="amst-settlement-summary__label regular-12">
        {{ t('calendar.settlementPreview.matchedRule') }}
      </span>
      <span class="amst-settlement-summary__rule medium-14" data-testid="settlement-rule">
        {{ props.loading ? t('calendar.settlementPreview.calculating') : props.presentation?.rule }}
      </span>
    </div>
    <!-- /Matched Rule -->

    <div class="amst-settlement-summary__divider" />

    <!-- Rows -->
    <div
      v-for="row in rows"
      :key="row.key"
      class="amst-settlement-summary__row am-flex am-align-items-center am-justify-content-between am-gap-8"
      :class="{ 'amst-settlement-summary__row--sub am-pl-12': row.sub }"
      :data-testid="`settlement-row-${row.key}`"
    >
      <span class="amst-settlement-summary__label" :class="row.sub ? 'regular-12' : 'regular-14'">
        {{ row.label }}
      </span>
      <span
        class="amst-settlement-summary__value"
        :class="[
          row.sub ? 'regular-12' : row.emphasis ? 'medium-16' : 'medium-14',
          { 'amst-settlement-summary__value--warning': row.tone === 'warning' },
        ]"
      >
        {{ row.value }}
      </span>
    </div>
    <!-- /Rows -->
  </div>
  <!-- /Financial Summary -->
</template>

<script setup lang="ts">
import type { BookingSettlementAction } from '@ameliastay/shared'
import type { SettlementPresentation, SettlementRow } from './bookingSettlementPresentation'

const props = defineProps<{
  action: BookingSettlementAction
  loading: boolean
  presentation: SettlementPresentation | null
}>()

const { t } = useI18n()

const placeholderRows = computed<SettlementRow[]>(() => {
  const empty = t('calendar.settlementPreview.emptyAmount')
  const row = (key: SettlementRow['key'], label: string, emphasis: boolean): SettlementRow => ({
    key,
    label: t(`calendar.settlementPreview.${label}`),
    value: empty,
    emphasis,
    sub: false,
    tone: 'default',
  })

  return [
    row('paid', 'paidSoFar', false),
    row('fee', props.action === 'no_show' ? 'noShowFee' : 'cancellationFee', false),
    row('refund', 'refund', true),
    row('amountDue', 'amountDue', true),
  ]
})
const rows = computed(() =>
  props.loading || !props.presentation ? placeholderRows.value : props.presentation.rows,
)
</script>

<style scoped lang="scss">
.amst-settlement-summary {
  border-radius: 8px;
  background: var(--map-base-danube-fill--4);
  overflow: hidden;

  // Text
  &__label {
    color: var(--theme-main-text--1);
  }

  &__rule,
  &__value {
    color: var(--map-base-yankees-text-0);
  }

  &__row--sub &__value {
    color: var(--theme-main-text--1);
  }

  &__value {
    white-space: nowrap;

    &--warning {
      color: var(--map-status-warning-symbol-1);
    }
  }

  // Divider
  &__divider {
    height: 1px;
    background: var(--theme-divider);
  }

  // Loading
  &--loading &__rule,
  &--loading &__value {
    color: var(--theme-main-text--1);
  }
}
</style>
