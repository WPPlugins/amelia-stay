<template>
  <!-- Preview Loading -->
  <section
    class="amst-rate-preview-skeleton"
    role="status"
    :aria-label="t('pricing.loading')"
    aria-busy="true"
  >
    <AmSkeleton animated>
      <template #template>
        <!-- Previous Layout -->
        <div
          v-if="reuseLayout"
          class="amst-rate-preview-skeleton__replica"
          aria-hidden="true"
          inert
        >
          <slot />
        </div>
        <!-- /Previous Layout -->
        <!-- Initial Layout -->
        <div
          v-else
          class="am-flex am-flex-direction-column am-p-16"
          :class="restrictions ? 'am-gap-16' : 'am-gap-8'"
          aria-hidden="true"
        >
          <template v-if="restrictions">
            <div class="am-flex am-flex-direction-column am-gap-4">
              <AmSkeletonItem class="amst-rate-preview-skeleton__title" />
              <AmSkeletonItem class="amst-rate-preview-skeleton__date" />
            </div>
            <div v-if="restrictionChanges" class="am-flex am-flex-direction-column am-gap-8">
              <div class="am-flex am-flex-direction-column am-gap-4">
                <AmSkeletonItem class="amst-rate-preview-skeleton__title" />
                <AmSkeletonItem class="amst-rate-preview-skeleton__date" />
              </div>
              <div class="amst-rate-preview-skeleton__values">
                <AmSkeletonItem
                  v-for="column in 3"
                  :key="column"
                  class="amst-rate-preview-skeleton__date"
                />
                <AmSkeletonItem
                  v-for="column in 3"
                  :key="`value-${column}`"
                  class="amst-rate-preview-skeleton__value"
                />
              </div>
            </div>
            <AmSkeletonItem v-else class="amst-rate-preview-skeleton__date" />
            <AmSkeletonItem class="amst-rate-preview-skeleton__date" />
          </template>
          <template v-else>
            <AmSkeletonItem class="amst-rate-preview-skeleton__title" />
            <AmSkeletonItem class="amst-rate-preview-skeleton__amount" />
            <AmSkeletonItem v-if="calculation" class="amst-rate-preview-skeleton__context" />
            <div v-if="noChange" class="am-pt-8">
              <AmSkeletonItem class="amst-rate-preview-skeleton__date" />
            </div>
          </template>
        </div>
        <!-- /Initial Layout -->
      </template>
    </AmSkeleton>
  </section>
  <!-- /Preview Loading -->
</template>
<script setup lang="ts">
defineProps<{
  restrictions?: boolean
  calculation?: boolean
  noChange?: boolean
  restrictionChanges?: boolean
  reuseLayout?: boolean
}>()
const { t } = useI18n()
</script>
<style scoped lang="scss">
.amst-rate-preview-skeleton {
  background: var(--theme-main-yankees--4);
  border-radius: 8px;
  :deep(.am-skeleton-item) {
    display: block;
  }
  // First preview follows the same title, price, context and action order.
  &__title {
    width: 160px;
    max-width: 100%;
    height: 20px;
  }
  &__amount {
    width: 58%;
    height: 22px;
  }
  &__context {
    width: 72%;
    height: 20px;
  }
  &__date {
    width: 62%;
    height: 16px;
  }
  &__values {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 8px;
  }
  &__value {
    width: 90%;
    height: 20px;
  }
  // Recalculations retain the actual preview's rows, wrapping and spacing.
  &__replica {
    pointer-events: none;
    :deep(strong),
    :deep(p),
    :deep(.amst-restriction-preview span),
    :deep(.amst-restriction-preview th),
    :deep(.amst-restriction-preview td) {
      position: relative;
      color: transparent !important;
      border-color: transparent;
      background: none;
      &::after {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: min(var(--preview-placeholder-width, 72%), 100%);
        border-radius: 4px;
        background: linear-gradient(
          90deg,
          var(--theme-skeleton) 25%,
          var(--theme-skeleton-to) 37%,
          var(--theme-skeleton) 63%
        );
        background-size: 400% 100%;
        animation: rate-preview-loading 1.4s ease infinite;
      }
      * {
        visibility: hidden;
      }
    }
    :deep(section > strong:first-child) {
      --preview-placeholder-width: 160px;
    }
    :deep(.amst-rate-preview > strong:nth-child(2)) {
      --preview-placeholder-width: 58%;
    }
    :deep(.regular-12) {
      --preview-placeholder-width: 62%;
    }
    // Keep table placeholders inside the cell padding, clear of row dividers.
    :deep(.amst-restriction-preview th)::after,
    :deep(.amst-restriction-preview td)::after {
      top: 8px;
      bottom: 8px;
    }
    :deep(.amst-restriction-preview thead th)::after {
      top: 0;
    }
  }
}
@keyframes rate-preview-loading {
  0% {
    background-position: 100% 50%;
  }
  100% {
    background-position: 0 50%;
  }
}
@media (prefers-reduced-motion: reduce) {
  .amst-rate-preview-skeleton__replica :deep(*)::after {
    animation: none;
  }
}
</style>
