<template>
  <!-- Parent Calculation -->
  <span v-if="calculation" :class="[compact ? 'regular-12' : 'regular-14', 'text-secondary']">{{
    calculation
  }}</span>
  <!-- /Parent Calculation -->
</template>
<script setup lang="ts">
import type { RateCalendarCell } from '@ameliastay/shared'
const { t, locale } = useI18n()
const { formatPrice } = utilPrice()
const props = defineProps<{
  cell: RateCalendarCell
  parent: RateCalendarCell | null
  parentName: string
  compact?: boolean
  currency: string
}>()
const calculation = computed(() => {
  const amount = props.parent?.amount_adjusted_cents
  if (amount == null) return ''
  const base = `${props.parentName} ${formatPrice(amount / 100, props.currency)}`
  const value = props.cell.derivation_factor
  const delta = props.cell.derivation_delta_cents
  const expression =
    props.cell.derivation_type === 'percentage' && value != null
      ? `${base} × ${new Intl.NumberFormat(locale.value.replace('_', '-'), { minimumFractionDigits: 2, maximumFractionDigits: 4 }).format(value)}`
      : delta != null
        ? `${base} ${delta < 0 ? '−' : '+'} ${formatPrice(Math.abs(delta) / 100, props.currency)}`
        : base
  const derived =
    props.cell.derivation_type === 'percentage' && value != null
      ? Math.round(amount * value)
      : amount + (delta ?? 0)
  return props.cell.cost_floor_cents != null && derived < props.cell.cost_floor_cents
    ? `${expression} · ${t('pricing.costFloorApplied', { amount: formatPrice(props.cell.cost_floor_cents / 100, props.currency) })}`
    : expression
})
</script>
