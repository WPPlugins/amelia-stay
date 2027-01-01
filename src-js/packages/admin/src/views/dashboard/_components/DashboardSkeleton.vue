<template>
  <AmSkeleton
    class="amst-dashboard-skeleton"
    animated
    role="status"
    :aria-label="t('dashboard.messages.loading')"
  >
    <template #template>
      <!-- Page Action -->
      <div class="amst-dashboard-skeleton__actions am-flex am-justify-content-end">
        <AmSkeletonItem class="amst-dashboard-skeleton__action" />
      </div>
      <!-- /Page Action -->

      <!-- Metrics -->
      <div class="amst-dashboard-skeleton__metrics">
        <div v-for="metric in metrics" :key="metric" class="amst-dashboard-skeleton__metric">
          <div class="am-flex am-align-items-center am-gap-8">
            <AmSkeletonItem class="amst-dashboard-skeleton__icon" />
            <AmSkeletonItem class="amst-dashboard-skeleton__line is-title" />
          </div>
          <AmSkeletonItem class="amst-dashboard-skeleton__value" />
          <AmSkeletonItem class="amst-dashboard-skeleton__progress" />
          <AmSkeletonItem class="amst-dashboard-skeleton__line" />
        </div>
      </div>
      <!-- /Metrics -->

      <!-- Sections -->
      <div class="amst-dashboard-skeleton__sections">
        <!-- Bookings -->
        <DashboardSectionCard class="amst-dashboard-skeleton__bookings">
          <div class="am-flex am-align-items-center am-justify-content-between am-gap-12">
            <AmSkeletonItem class="amst-dashboard-skeleton__heading" />
            <AmSkeletonItem class="amst-dashboard-skeleton__line" />
          </div>
          <div class="amst-dashboard-skeleton__controls">
            <AmSkeletonItem class="amst-dashboard-skeleton__control is-date" />
            <AmSkeletonItem class="amst-dashboard-skeleton__control" />
          </div>
          <div class="amst-dashboard-skeleton__controls">
            <AmSkeletonItem class="amst-dashboard-skeleton__control is-date" />
            <AmSkeletonItem class="amst-dashboard-skeleton__control is-filter" />
            <AmSkeletonItem class="amst-dashboard-skeleton__control is-filter" />
          </div>
          <div>
            <div v-for="booking in 5" :key="booking" class="amst-dashboard-skeleton__row">
              <AmSkeletonItem class="amst-dashboard-skeleton__line is-short" />
              <div class="am-flex am-flex-direction-column am-gap-8">
                <AmSkeletonItem class="amst-dashboard-skeleton__line is-title" />
                <AmSkeletonItem class="amst-dashboard-skeleton__line" />
              </div>
              <AmSkeletonItem class="amst-dashboard-skeleton__line" />
              <AmSkeletonItem class="amst-dashboard-skeleton__line is-short" />
            </div>
          </div>
        </DashboardSectionCard>
        <!-- /Bookings -->
      </div>
      <!-- /Sections -->
    </template>
  </AmSkeleton>
</template>

<script setup lang="ts">
const { t } = useI18n()
const metrics = ['arrivals', 'departures', 'inHouse']
</script>

<style scoped lang="scss">
// Dashboard loading layout: mirrors the loaded page so nothing jumps when data arrives.
.amst-dashboard-skeleton {
  display: flex;
  flex-direction: column;
  gap: 24px;

  // Shared pieces
  &__action {
    width: 148px;
    height: 40px;
    border-radius: 8px;
  }
  &__icon {
    flex: none;
    width: 32px;
    height: 32px;
    border-radius: 8px;
  }
  &__line {
    width: 96px;
    max-width: 100%;
    height: 12px;

    &.is-short {
      width: 48px;
    }
    &.is-title {
      width: 120px;
      height: 14px;
    }
    &.is-wide {
      width: 240px;
    }
  }
  &__heading {
    width: 160px;
    max-width: 100%;
    height: 24px;
  }
  &__value {
    width: 128px;
    height: 40px;
  }
  &__progress {
    width: 100%;
    height: 6px;
    border-radius: 4px;
  }

  // Tiles
  &__metric {
    background: var(--theme-ground-level-1-foreground);
    border-radius: 12px;
    box-shadow: var(--shadow-sheet);

    // Dark
    @include dark {
      box-shadow: none;
    }
  }

  // Metrics
  &__metrics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;

    > :last-child:nth-child(odd) {
      grid-column: 1 / -1;
    }
  }
  &__metric {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 12px;
    padding: 20px 24px;
  }

  // Sections
  &__sections {
    display: grid;
    gap: 24px;
    min-width: 0;
  }

  // Bookings
  &__bookings {
    min-width: 0;
  }
  &__controls {
    display: flex;
    gap: 12px;
    min-width: 0;
  }
  &__control {
    flex: 1;
    min-width: 0;
    height: 40px;
    border-radius: 8px;

    &.is-date {
      flex: 0 1 296px;
    }
    &.is-filter {
      flex: 0 1 120px;
    }
  }
  &__row {
    display: grid;
    grid-template-columns: 64px minmax(0, 2fr) minmax(0, 1fr) 64px;
    align-items: center;
    gap: 16px;
    min-height: 64px;
    border-bottom: 1px solid var(--theme-divider);
  }

  // Desktop
  @container dashboard (min-width: 1040px) {
    &__metrics {
      grid-template-columns: none;
      grid-auto-columns: minmax(0, 1fr);
      grid-auto-flow: column;
      gap: 24px;

      > :last-child:nth-child(odd) {
        grid-column: auto;
      }
    }
  }

  // Mobile
  @container dashboard (max-width: 767px) {
    gap: 16px;

    // One tile per row, as the loaded tiles.
    &__metrics {
      grid-template-columns: minmax(0, 1fr);
    }
    &__metric {
      padding: 16px;
    }
    &__sections {
      gap: 16px;
    }
    &__controls {
      flex-direction: column;
    }
    &__control,
    &__control.is-date,
    &__control.is-filter {
      flex: none;
    }
    &__row {
      grid-template-columns: 48px minmax(0, 1fr) 48px;

      > :nth-child(3) {
        display: none;
      }
    }
  }
}
</style>
