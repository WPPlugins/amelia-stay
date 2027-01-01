<template>
  <!-- Mobile Dates -->
  <div class="amst-rate-list">
    <button
      v-for="cell in cells"
      :key="cell.date"
      class="amst-rate-list__row"
      :disabled="!cell.editable"
      @click="emit('edit', cell)"
    >
      <span class="am-flex am-align-items-center am-gap-4">
        <span class="amst-rate-list__date"
          ><strong class="medium-14">{{ day(cell.date).toFormat('LLL d') }}</strong
          ><span class="medium-10 text-secondary">{{
            day(cell.date).toFormat('ccc').toUpperCase()
          }}</span></span
        >
        <span class="amst-rate-list__price"
          ><strong class="medium-16">{{ money(cell.amount_adjusted_cents) }}</strong
          ><span class="regular-12 text-secondary">{{ indicator(cell) }}</span></span
        >
        <AmIcon
          name="arrow-right"
          category="arrows"
          type="outline"
          size="s"
          color="var(--map-base-danube-symbol-2)"
        />
      </span>
      <span class="regular-12 text-secondary">{{ summary(cell) }}</span>
    </button>
  </div>
  <!-- /Mobile Dates -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import type { RateCalendar, RateCalendarCell, RateCalendarPreferences } from '@ameliastay/shared'
import { rateCellIndicators } from '../rateCalendarPresentation'
const { t, locale } = useI18n()
const { formatCompactPrice } = utilPrice()
const props = defineProps<{
  data: RateCalendar
  typeId: number
  preferences: RateCalendarPreferences
}>()
const emit = defineEmits<{ edit: [RateCalendarCell] }>()
const cells = computed(() =>
  props.data.cells.filter((c) => c.accommodation_type_id === props.typeId),
)
const day = (value: string) => DateTime.fromISO(value).setLocale(locale.value.replace('_', '-'))
const money = (amount: number | null) =>
  amount == null ? t('common.emptyValue') : formatCompactPrice(amount / 100, props.data.currency)
const indicator = (cell: RateCalendarCell) =>
  rateCellIndicators(cell)
    .map(({ key, params }) => t(`pricing.${key}`, params ?? {}))
    .join(' · ')
const summary = (cell: RateCalendarCell) => {
  const inventory = Array.isArray(props.data.inventory)
    ? undefined
    : props.data.inventory[String(props.typeId)]?.find((item) => item.date === cell.date)
  const occupancy = props.data.occupancy?.find((item) => item.date === cell.date)?.occupancy_percent
  return [
    props.preferences.remaining_rooms
      ? t('pricing.left', { count: inventory?.rooms_left ?? t('common.emptyValue') })
      : '',
    props.preferences.occupancy_percentage
      ? t('pricing.occupancyValue', {
          value: occupancy == null ? t('common.emptyValue') : Math.round(occupancy),
        })
      : '',
    props.preferences.length_of_stay
      ? t('pricing.losValue', {
          min: cell.restrictions.min_los ?? t('common.emptyValue'),
          max: cell.restrictions.max_los ?? t('common.emptyValue'),
        })
      : '',
  ]
    .filter(Boolean)
    .join(' · ')
}
</script>
<style scoped lang="scss">
.amst-rate-list {
  // Rows
  &__row {
    width: 100%;
    padding: 12px 16px 11px;
    border: 0;
    border-bottom: 1px solid var(--theme-divider);
    background: var(--theme-ground-level-1-foreground);
    color: var(--map-base-yankees-text-0);
    text-align: start;
    display: flex;
    flex-direction: column;
    gap: 8px;
    cursor: pointer;
    > span {
      width: 100%;
    }
    &:disabled {
      opacity: 0.65;
      cursor: default;
    }
  }
  &__date {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 70px;
  }
  &__price {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 2px;
    min-height: 40px;
    justify-content: center;
  }
}
</style>
