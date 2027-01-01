<template>
  <!-- Nightly Prices Skeleton -->
  <AmSkeleton animated aria-hidden="true">
    <template #template>
      <div class="amst-plan-nightly-skeleton am-flex am-flex-direction-column am-gap-16">
        <AmSkeletonItem variant="rect" class="amst-plan-nightly-skeleton__date" />
        <!-- Prices Table -->
        <AmScrollbar class="amst-plan-nightly-skeleton__table" always>
          <div>
            <div
              v-for="row in rows + 1"
              :key="row"
              class="amst-plan-nightly-skeleton__row"
              :style="{
                gridTemplateColumns: `minmax(120px, 1.5fr) repeat(${columns}, minmax(88px, 1fr))`,
              }"
            >
              <div
                v-for="column in columns + 1"
                :key="column"
                class="amst-plan-nightly-skeleton__cell am-flex am-align-items-center am-py-8"
                :class="{ 'is-header': row === 1 }"
              >
                <AmSkeletonItem variant="rect" class="amst-plan-nightly-skeleton__text" />
              </div>
            </div>
          </div>
        </AmScrollbar>
        <!-- /Prices Table -->
      </div>
    </template>
  </AmSkeleton>
  <!-- /Nightly Prices Skeleton -->
</template>

<script setup lang="ts">
defineProps<{ rows: number; columns: number }>()
</script>

<style scoped lang="scss">
// Date range and price table
.amst-plan-nightly-skeleton {
  &__date {
    width: 176px;
    max-width: 100%;
    height: 16px;
  }

  &__row {
    display: grid;
    width: 100%;
    min-width: max-content;
    border-bottom: 1px solid var(--theme-divider);
  }

  // Match the loaded table's 8px vertical padding and 20px body line
  &__cell {
    min-width: 0;

    &:not(:first-child) {
      justify-content: end;
    }

    &.is-header .amst-plan-nightly-skeleton__text {
      height: 16px;
    }
  }

  &__text {
    width: 70%;
    max-width: 128px;
    height: 20px;
  }
}
</style>
