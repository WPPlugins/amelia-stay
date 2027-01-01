<template>
  <!-- Calendar Grid -->
  <div class="amst-rate-grid" role="grid" :aria-label="t('pricing.calendar')">
    <div class="amst-rate-grid__table" :style="{ '--rate-days': dates.length }">
      <div class="amst-rate-grid__header" role="row">
        <div class="amst-rate-grid__name amst-rate-grid__corner">
          <strong class="medium-14">{{ t('pricing.typeHeader') }}</strong>
          <span class="regular-12 text-secondary">{{
            t('pricing.priceHeader', { currency: data.currency })
          }}</span>
        </div>
        <div
          v-for="date in dates"
          :key="date"
          class="amst-rate-grid__date"
          :class="{ 'is-today': date === data.today, 'is-weekend': day(date).weekday > 5 }"
          role="columnheader"
        >
          <span
            class="amst-rate-grid__weekday medium-10"
            :class="{ 'text-secondary': date !== data.today }"
            >{{ day(date).toFormat('ccc').toUpperCase() }}</span
          ><strong class="amst-rate-grid__day-number medium-14">{{ day(date).day }}</strong>
          <span v-if="preferences.occupancy_percentage" class="medium-10 text-secondary">{{
            occupancy(date)
          }}</span>
        </div>
      </div>
      <!-- Accommodation Rows -->
      <div v-for="type in types" :key="type.id" class="amst-rate-grid__row" role="row">
        <div class="amst-rate-grid__name">
          <div class="amst-rate-grid__name-content">
            <strong class="medium-14">{{ type.name }}</strong>
            <span class="regular-12 text-secondary">{{ baseLabel(type.id) }}</span>
          </div>
          <div
            v-if="preferences.remaining_rooms || preferences.length_of_stay"
            class="amst-rate-grid__name-stats regular-12 text-secondary"
          >
            <span v-if="preferences.remaining_rooms">{{ t('pricing.remaining') }}</span>
            <span v-if="preferences.length_of_stay">{{ t('pricing.los') }}</span>
          </div>
        </div>
        <div
          v-for="date in dates"
          :key="date"
          class="amst-rate-grid__cell"
          :class="cellClasses(type.id, date)"
          role="gridcell"
          :data-rate-cell="rateCellKey(type.id, date)"
        >
          <slot v-if="inlineKey === rateCellKey(type.id, date)" name="inline" />
          <div
            v-else
            class="amst-rate-grid__price"
            :class="{ 'is-disabled': !cell(type.id, date)?.editable }"
          >
            <!-- Cell Action -->
            <button
              type="button"
              class="amst-rate-grid__open"
              :disabled="!cell(type.id, date)?.editable"
              :aria-label="`${t('pricing.editDate')}: ${type.name}, ${date}`"
              @click="edit(type.id, date)"
              @keydown.f2.prevent="inline(type.id, date)"
            />
            <!-- /Cell Action -->
            <!-- Price Action -->
            <button
              type="button"
              class="amst-rate-grid__amount medium-14"
              :disabled="!cell(type.id, date)?.editable"
              :aria-label="`${t(cell(type.id, date)?.parent_rate_plan_id ? 'pricing.editOverride' : 'pricing.editBaseInline')}: ${type.name}, ${date}, ${money(cell(type.id, date)?.amount_adjusted_cents)}`"
              @click="inline(type.id, date)"
              @keydown.f2.prevent="inline(type.id, date)"
            >
              {{ money(cell(type.id, date)?.amount_adjusted_cents) }}
            </button>
            <!-- /Price Action -->
            <span
              v-if="indicator(type.id, date)"
              class="amst-rate-grid__indicator regular-12 text-secondary"
              >{{ indicator(type.id, date) }}</span
            >
          </div>
          <div
            v-if="preferences.remaining_rooms || preferences.length_of_stay"
            class="amst-rate-grid__stats regular-12 text-secondary"
          >
            <span v-if="preferences.remaining_rooms">{{
              inventory(type.id, date)?.rooms_left ?? t('common.emptyValue')
            }}</span>
            <span v-if="preferences.length_of_stay"
              >{{ cell(type.id, date)?.restrictions.min_los ?? t('common.emptyValue') }} /
              {{ cell(type.id, date)?.restrictions.max_los ?? t('common.emptyValue') }}</span
            >
          </div>
        </div>
      </div>
      <!-- /Accommodation Rows -->
    </div>
  </div>
  <!-- /Calendar Grid -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import type {
  RateCalendar,
  RateCalendarCell,
  RateCalendarPreferences,
  AccommodationTypeListItem,
} from '@ameliastay/shared'
import { rateCellKey } from '../rateCalendar'
import { rateBaseSummary, rateCellIndicators } from '../rateCalendarPresentation'
const { t, locale } = useI18n()
const { formatCompactPrice } = utilPrice()
const props = defineProps<{
  data: RateCalendar
  types: AccommodationTypeListItem[]
  dates: string[]
  preferences: RateCalendarPreferences
  inlineKey?: string
}>()
const emit = defineEmits<{
  edit: [RateCalendarCell]
  inline: [RateCalendarCell]
}>()
const index = computed(
  () =>
    new Map(
      props.data.cells.map((cell) => [rateCellKey(cell.accommodation_type_id, cell.date), cell]),
    ),
)
// These labels depend on server data and locale only.
const dateLabels = computed(
  () =>
    new Map(
      props.dates.map((date) => [
        date,
        DateTime.fromISO(date).setLocale(locale.value.replace('_', '-')),
      ]),
    ),
)
// Formatted once per distinct amount; follows the price format and the calendar currency.
const prices = computed(
  () =>
    new Map(
      props.data.cells
        .flatMap((cell) => [cell.amount_cents, cell.amount_adjusted_cents])
        .filter((amount): amount is number => amount != null)
        .map((amount) => [amount, formatCompactPrice(amount / 100, props.data.currency)]),
    ),
)
const baseLabels = computed(
  () => new Map(props.types.map((type) => [type.id, formatBaseLabel(type.id)])),
)
const indicators = computed(
  () =>
    new Map(
      props.data.cells.map((value) => [
        rateCellKey(value.accommodation_type_id, value.date),
        formatIndicator(value.accommodation_type_id, value.date),
      ]),
    ),
)
const day = (date: string) => dateLabels.value.get(date)!
const baseLabel = (id: number) => baseLabels.value.get(id)
const indicator = (id: number, date: string) => indicators.value.get(rateCellKey(id, date))
const cell = (id: number, date: string) => index.value.get(rateCellKey(id, date))
const inventory = (id: number, date: string) =>
  Array.isArray(props.data.inventory)
    ? undefined
    : props.data.inventory[String(id)]?.find((item) => item.date === date)
const money = (amount: number | null | undefined) =>
  amount == null ? t('common.emptyValue') : (prices.value.get(amount) ?? t('common.emptyValue'))
const occupancy = (date: string) => {
  const value = props.data.occupancy?.find((item) => item.date === date)?.occupancy_percent
  return value == null ? t('common.emptyValue') : `${Math.round(value)}%`
}
const formatBaseLabel = (id: number) => {
  const summary = rateBaseSummary(props.data.cells.filter((c) => c.accommodation_type_id === id))
  return summary.kind === 'fixed'
    ? `${t('pricing.baseShort')} ${money(summary.amountCents)} ${t('pricing.night')}`
    : t(`pricing.${summary.key}`)
}
const formatIndicator = (id: number, date: string) => {
  const value = cell(id, date)
  if (!value) return ''
  return rateCellIndicators(value)
    .map(({ key, params }) => t(`pricing.${key}`, params ?? {}))
    .join(' · ')
}
const cellClasses = (id: number, date: string) => {
  const value = cell(id, date)
  return {
    'is-arrival': value?.restrictions.cta,
    'is-departure': value?.restrictions.ctd,
    'is-closed': value?.restrictions.stop_sell,
  }
}
const edit = (id: number, date: string) => {
  const value = cell(id, date)
  if (value?.editable) emit('edit', value)
}
const inline = (id: number, date: string) => {
  const value = cell(id, date)
  if (value?.editable) emit('inline', value)
}
</script>
<style scoped lang="scss">
@use '../rateCalendarGridLayout' as grid;

.amst-rate-grid {
  @include grid.viewport;
  // Structure
  &__table {
    @include grid.table;
  }
  &__row {
    @include grid.row;
    > .amst-rate-grid__name {
      @include grid.cell;
    }
  }
  &__header {
    @include grid.columns;
    grid-template-rows: minmax(0, 1fr);
    position: sticky;
    top: 0;
    z-index: 4;
    height: 56px;
    background: var(--theme-ground-level-1-foreground);
  }
  &__name {
    position: sticky;
    left: 0;
    z-index: 2;
    @include grid.border;
    background: var(--theme-ground-level-1-foreground);
  }
  &__name-content {
    @include grid.name-content;
  }
  &__corner {
    display: flex;
    flex-direction: column;
    padding: 8px 16px;
    gap: 4px;
    z-index: 5;
  }
  &__name-stats {
    @include grid.stats;
    padding-inline: 16px;
  }
  &__date {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-right: 1px solid var(--theme-divider);
    border-bottom: 1px solid var(--theme-divider);
    &.is-weekend {
      background: var(--map-base-danube-fill--4);
    }
    &.is-today {
      background: var(--map-brand-primary-fill--3);
      color: var(--map-brand-primary-symbol-0);
      .amst-rate-grid__weekday,
      .amst-rate-grid__day-number {
        color: inherit;
      }
    }
  }
  // Cells
  &__cell {
    @include grid.cell;
    position: relative;
    // Keep status fills from tinting the translucent grid dividers.
    background-clip: padding-box;
    &.is-arrival {
      background-color: var(--map-status-error-fill--4);
    }
    &.is-departure {
      background-color: var(--map-status-warning-fill--4);
    }
    &.is-closed {
      background-color: var(--map-base-danube-fill--4);
    }
  }
  &__price {
    position: relative;
    width: 100%;
    min-height: 68px;
    box-sizing: border-box;
    color: var(--map-base-yankees-text-0);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 12px 3px;
    text-align: center;
    &.is-disabled {
      opacity: 0.65;
    }
  }
  // Separate sibling buttons preserve keyboard access to both editing actions.
  &__open,
  &__amount {
    border: 0;
    padding: 0;
    margin: 0;
    background: transparent;
    color: inherit;
    cursor: pointer;
    &:disabled {
      cursor: default;
    }
    &:focus-visible {
      outline: 2px solid var(--map-brand-primary-fill-0);
      outline-offset: -2px;
    }
  }
  &__open {
    position: absolute;
    inset: 0;
    width: 100%;
  }
  &__amount {
    position: relative;
    max-width: 100%;
    &:not(:disabled):focus-visible {
      color: var(--map-brand-primary-symbol-0);
      text-decoration: underline;
      text-underline-offset: 2px;
    }
    &:focus-visible {
      outline-offset: 2px;
    }
  }
  &__indicator {
    pointer-events: none;
  }
  // Hover
  &__price:not(.is-disabled):hover,
  &__price:not(.is-disabled):focus-within {
    background: var(--map-base-danube-fill--4);
  }
  &__amount:not(:disabled):hover {
    color: var(--map-brand-primary-symbol-0);
    text-decoration: underline;
    text-underline-offset: 2px;
  }
  &__stats {
    @include grid.stats;
    align-items: center;
    background: var(--theme-ground-level-1-foreground);
  }
}
</style>
