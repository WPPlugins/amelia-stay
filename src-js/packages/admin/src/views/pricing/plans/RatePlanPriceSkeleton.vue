<template>
  <!-- Price Preview Skeleton -->
  <AmSkeleton animated aria-hidden="true">
    <template #template>
      <div class="amst-plan-price-skeleton am-flex am-flex-direction-column am-gap-8">
        <AmSkeletonItem variant="rect" class="amst-plan-price-skeleton__date" />
        <!-- Preview Table -->
        <div>
          <div v-for="row in 4" :key="row" class="amst-plan-price-skeleton__row">
            <div
              v-for="column in 3"
              :key="column"
              class="amst-plan-price-skeleton__cell am-flex am-align-items-center am-px-8"
              :class="row === 1 ? 'am-py-8' : 'am-py-12'"
            >
              <AmSkeletonItem variant="rect" class="amst-plan-price-skeleton__text" />
            </div>
          </div>
        </div>
        <!-- /Preview Table -->
      </div>
    </template>
  </AmSkeleton>
  <!-- /Price Preview Skeleton -->
</template>

<style scoped lang="scss">
// Compact price preview
.amst-plan-price-skeleton {
  &__date {
    width: 112px;
    height: 20px;
  }

  // Match the loaded comparison columns
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 120px 120px;
    border-bottom: 1px solid var(--theme-divider);

    // Mobile
    @include mobile-only {
      grid-template-columns: minmax(0, 1fr) 80px 80px;
    }
  }

  &__cell {
    min-width: 0;

    &:not(:first-child) {
      justify-content: end;
    }

    &:last-child {
      background: var(--map-base-danube-fill--3);
    }
  }

  &__text {
    width: 70%;
    height: 16px;
  }
}
</style>
