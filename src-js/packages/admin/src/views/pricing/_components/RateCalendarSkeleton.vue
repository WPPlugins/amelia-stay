<template>
  <!-- Calendar Loading -->
  <div class="amst-rate-skeleton" role="status" :aria-label="t('pricing.loading')" aria-busy="true">
    <AmSkeleton animated>
      <template #template>
        <!-- Mobile List -->
        <div v-if="mobile" aria-hidden="true">
          <div
            v-for="day in days"
            :key="day"
            class="amst-rate-skeleton__mobile-row am-flex am-flex-direction-column am-gap-8"
          >
            <div class="am-flex am-align-items-center am-gap-4">
              <div class="am-flex am-flex-direction-column am-gap-2">
                <AmSkeletonItem class="amst-rate-skeleton__date-label" />
                <AmSkeletonItem class="amst-rate-skeleton__weekday" />
              </div>
              <div
                class="amst-rate-skeleton__mobile-price am-flex am-flex-direction-column am-align-items-end am-gap-2"
              >
                <AmSkeletonItem class="amst-rate-skeleton__price" />
                <AmSkeletonItem class="amst-rate-skeleton__indicator" />
              </div>
              <AmSkeletonItem class="amst-rate-skeleton__arrow" />
            </div>
            <AmSkeletonItem class="amst-rate-skeleton__mobile-summary" />
          </div>
        </div>
        <!-- /Mobile List -->
        <!-- Desktop Grid -->
        <div v-else class="amst-rate-skeleton__viewport" aria-hidden="true">
          <div class="amst-rate-skeleton__table" :style="{ '--rate-days': days }">
            <div class="amst-rate-skeleton__header-row">
              <div
                class="amst-rate-skeleton__name amst-rate-skeleton__corner am-flex am-flex-direction-column am-justify-content-center am-gap-4"
              >
                <AmSkeletonItem class="amst-rate-skeleton__type" />
                <AmSkeletonItem class="amst-rate-skeleton__subtitle" />
              </div>
              <div
                v-for="day in days"
                :key="day"
                class="amst-rate-skeleton__cell am-flex am-flex-direction-column am-align-items-center am-justify-content-center am-gap-4"
              >
                <AmSkeletonItem class="amst-rate-skeleton__weekday" />
                <AmSkeletonItem class="amst-rate-skeleton__day" />
              </div>
            </div>
            <div v-for="row in rows" :key="row" class="amst-rate-skeleton__row">
              <div class="amst-rate-skeleton__name">
                <div class="amst-rate-skeleton__name-content">
                  <AmSkeletonItem class="amst-rate-skeleton__type" />
                  <AmSkeletonItem class="amst-rate-skeleton__subtitle" />
                </div>
                <div v-if="statCount" class="amst-rate-skeleton__stats">
                  <AmSkeletonItem
                    v-for="stat in statCount"
                    :key="stat"
                    class="amst-rate-skeleton__stat-label"
                  />
                </div>
              </div>
              <div v-for="day in days" :key="day" class="amst-rate-skeleton__cell">
                <div
                  class="amst-rate-skeleton__price-row am-flex am-flex-direction-column am-align-items-center am-justify-content-center am-gap-4"
                >
                  <AmSkeletonItem class="amst-rate-skeleton__price" />
                  <AmSkeletonItem
                    v-if="day % 7 > 3 && day % 7 < 7"
                    class="amst-rate-skeleton__indicator"
                  />
                </div>
                <div v-if="statCount" class="amst-rate-skeleton__stats am-align-items-center">
                  <AmSkeletonItem
                    v-for="stat in statCount"
                    :key="stat"
                    class="amst-rate-skeleton__stat"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
        <!-- /Desktop Grid -->
      </template>
    </AmSkeleton>
  </div>
  <!-- /Calendar Loading -->
</template>
<script setup lang="ts">
import type { RateCalendarPreferences } from '@ameliastay/shared'
const props = defineProps<{
  mobile: boolean
  days: number
  rows: number
  preferences: RateCalendarPreferences
}>()
const { t } = useI18n()
const statCount = computed(
  () => Number(props.preferences.remaining_rooms) + Number(props.preferences.length_of_stay),
)
</script>
<style scoped lang="scss">
@use '../rateCalendarGridLayout' as grid;

.amst-rate-skeleton {
  min-width: 0;
  // Desktop grid
  &__viewport {
    @include grid.viewport;
  }
  &__table {
    @include grid.table;
  }
  &__header-row {
    @include grid.columns;
    grid-template-rows: minmax(0, 1fr);
    height: 56px;
    // Stable date placeholders while saved occupancy preferences are loading.
    .amst-rate-skeleton__weekday {
      height: 8px;
    }
  }
  &__row {
    @include grid.row;
    > .amst-rate-skeleton__name,
    > .amst-rate-skeleton__cell {
      @include grid.cell;
    }
  }
  &__name,
  &__cell {
    @include grid.border;
  }
  &__name-content {
    @include grid.name-content;
  }
  &__corner {
    padding: 8px 16px;
  }
  &__price-row {
    min-height: 68px;
    padding-block: 12px;
    box-sizing: border-box;
  }
  &__stats {
    @include grid.stats;
  }
  &__name &__stats {
    padding-inline: 16px;
  }
  // Content shapes
  &__type {
    width: 132px;
    height: 20px;
  }
  &__subtitle {
    width: 116px;
    height: 16px;
  }
  &__weekday {
    width: 24px;
    height: 14px;
  }
  &__day {
    width: 16px;
    height: 14px;
  }
  &__price {
    width: 48px;
    height: 20px;
  }
  &__indicator {
    width: 56px;
    height: 16px;
  }
  &__stat {
    width: 28px;
    height: 16px;
  }
  &__stat-label {
    width: 108px;
    height: 16px;
  }
  // Mobile list
  &__mobile-row {
    padding: 12px 16px 11px;
    border-bottom: 1px solid var(--theme-divider);
  }
  &__mobile-price {
    flex: 1;
    min-height: 40px;
    justify-content: center;
  }
  &__date-label {
    width: 40px;
    height: 20px;
  }
  &__arrow {
    width: 12px;
    height: 16px;
  }
  &__mobile-summary {
    width: 72%;
    height: 16px;
  }
}
</style>
