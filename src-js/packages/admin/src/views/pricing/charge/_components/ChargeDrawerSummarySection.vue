<template>
  <!-- Charge Drawer Summary Section -->
  <section class="amst-charge-drawer-summary-section am-flex am-flex-direction-column am-gap-16">
    <!-- Header -->
    <div class="am-flex am-align-items-center am-justify-content-between am-gap-12">
      <div class="am-flex am-align-items-center am-gap-4">
        <AmIcon :name="props.icon" type="line" color="var(--map-base-danube-symbol-2)" />
        <span class="medium-14">{{ props.title }}</span>
      </div>
    </div>
    <!-- /Header -->

    <!-- Summary Tiles -->
    <div v-if="props.tiles.length" class="amst-charge-drawer-summary-section__tiles">
      <div
        v-for="tile in props.tiles"
        :key="tile.label"
        class="amst-charge-drawer-summary-section__tile am-flex am-flex-direction-column am-gap-2"
      >
        <span class="regular-12 text-secondary am-text-cut">{{ tile.label }}</span>
        <span class="medium-14 am-text-cut">{{ tile.value }}</span>
      </div>
    </div>
    <!-- /Summary Tiles -->

    <!-- Rows -->
    <div class="amst-charge-drawer-summary-section__rows am-flex am-flex-direction-column am-gap-4">
      <div
        v-for="row in props.rows"
        :key="row.label"
        class="amst-charge-drawer-summary-section__row"
      >
        <span class="regular-14 text-secondary">{{ row.label }}</span>
        <span class="regular-14 text-align-right">{{ row.value }}</span>
      </div>
    </div>
    <!-- /Rows -->

    <div class="amst-charge-drawer-summary-section__divider" />

    <!-- Explanation -->
    <div class="am-flex am-flex-direction-column am-gap-4">
      <span class="medium-14">{{ t('pricing.tax.drawer.explanation') }}</span>
      <span class="regular-14 text-secondary">{{ props.explanation }}</span>
    </div>
    <!-- /Explanation -->
  </section>
  <!-- /Charge Drawer Summary Section -->
</template>

<script setup lang="ts">
interface SummaryItem {
  label: string
  value: string
}

const props = defineProps<{
  explanation: string
  icon: string
  rows: SummaryItem[]
  tiles: SummaryItem[]
  title: string
}>()

const { t } = useI18n()
</script>

<style scoped lang="scss">
// Charge Drawer Summary Section
.amst-charge-drawer-summary-section {
  // Tiles
  &__tiles {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }

  // Tile
  &__tile {
    min-width: 0;
    min-height: 66px;
    justify-content: center;
    box-sizing: border-box;
    overflow: hidden;
    border-radius: 12px;
    padding: 12px;
    background: var(--map-base-danube-fill--4);
  }

  // Rows
  &__rows {
    min-width: 0;
  }

  // Row
  &__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-width: 0;
  }

  // Divider
  &__divider {
    height: 1px;
    align-self: stretch;
    background: var(--map-base-danube-stroke--2);
  }

  // Mobile
  @include mobile-only {
    &__tiles {
      grid-template-columns: 1fr;
      gap: 16px;
    }

    &__tile {
      min-height: 48px;
      flex-direction: row;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
    }
  }
}
</style>
