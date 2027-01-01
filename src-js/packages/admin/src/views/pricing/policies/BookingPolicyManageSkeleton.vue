<template>
  <!-- Policy Loading Shape -->
  <AmSkeleton animated aria-hidden="true">
    <template #template>
      <div class="am-flex am-flex-direction-column am-gap-24 am-min-width-0">
        <!-- Name -->
        <AmSkeletonItem v-if="isEdit" class="amst-policy-skeleton__notice" />
        <AmSkeletonItem class="amst-policy-skeleton__control" />
        <!-- /Name -->

        <!-- Payment -->
        <div class="am-flex am-flex-direction-column am-gap-20">
          <AmSkeletonItem class="amst-policy-skeleton__heading" />
          <div class="amst-policy-skeleton__payment-fields">
            <AmSkeletonItem class="amst-policy-skeleton__control" />
            <AmSkeletonItem class="amst-policy-skeleton__control" />
          </div>
          <AmSkeletonItem class="amst-policy-skeleton__hint" />
          <div class="am-flex am-align-items-center am-gap-8">
            <AmSkeletonItem class="amst-policy-skeleton__checkbox" />
            <AmSkeletonItem class="amst-policy-skeleton__checkbox-label" />
          </div>
        </div>
        <!-- /Payment -->

        <div class="amst-policy-skeleton__divider" />

        <!-- Cancellation -->
        <div class="am-flex am-flex-direction-column am-gap-16">
          <AmSkeletonItem class="amst-policy-skeleton__heading" />
          <AmSkeletonItem class="amst-policy-skeleton__hint" />
          <div class="amst-policy-skeleton__table">
            <div class="amst-policy-skeleton__table-header am-p-12">
              <AmSkeletonItem class="amst-policy-skeleton__hint" />
            </div>
            <div
              class="amst-policy-skeleton__rule am-p-12 am-flex am-flex-direction-column am-gap-12"
            >
              <div class="amst-policy-skeleton__rule-fields">
                <AmSkeletonItem class="amst-policy-skeleton__control" />
                <AmSkeletonItem class="amst-policy-skeleton__control" />
                <div
                  class="amst-policy-skeleton__action am-flex am-align-items-center am-justify-content-center"
                >
                  <AmSkeletonItem class="amst-policy-skeleton__lock" />
                </div>
              </div>
              <AmSkeletonItem class="amst-policy-skeleton__hint" />
            </div>
            <div class="am-p-12"><AmSkeletonItem class="amst-policy-skeleton__button" /></div>
          </div>
        </div>
        <!-- /Cancellation -->
      </div>

      <!-- Refund Preview -->
      <div
        class="amst-policy-skeleton__preview am-flex am-flex-direction-column am-gap-16"
        :class="compact ? 'am-p-16' : 'am-p-20'"
      >
        <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
          <AmSkeletonItem class="amst-policy-skeleton__preview-title" />
          <AmSkeletonItem class="amst-policy-skeleton__badge" />
        </div>
        <AmSkeletonItem class="amst-policy-skeleton__hint" />
        <div class="amst-policy-skeleton__preview-inputs">
          <AmSkeletonItem v-for="field in 4" :key="field" class="amst-policy-skeleton__control" />
        </div>
        <AmSkeletonItem class="amst-policy-skeleton__hint" />
        <AmSkeletonItem class="amst-policy-skeleton__result am-my-12" />
      </div>
      <!-- /Refund Preview -->
    </template>
  </AmSkeleton>
  <!-- /Policy Loading Shape -->
</template>

<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core'
defineProps<{ isEdit: boolean }>()
const compact = useMediaQuery('(max-width: 863px)')
</script>

<style scoped lang="scss">
.amst-policy-skeleton {
  // Fields and labels
  &__control,
  &__button {
    height: 40px;
    border-radius: 8px;
  }
  &__heading {
    width: 144px;
    height: 24px;
  }
  &__hint {
    width: 80%;
    height: 16px;
  }
  &__deposit-label {
    width: 96px;
    height: 20px;
  }
  &__checkbox {
    flex: 0 0 16px;
    height: 16px;
  }
  &__checkbox-label {
    width: 280px;
    max-width: calc(100% - 24px);
    height: 24px;
  }
  &__notice {
    height: 76px;
  }
  &__divider {
    border-top: 1px solid var(--theme-divider);
  }

  // Payment and cancellation layout
  &__payment-fields {
    display: grid;
    gap: 20px 16px;
  }
  &__table {
    border: 1px solid var(--theme-divider);
    border-radius: 8px;
  }
  &__table-header {
    display: none;
    border-bottom: 1px solid var(--theme-divider);
  }
  &__rule {
    border-bottom: 1px solid var(--theme-divider);
  }
  &__rule-fields {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 40px;
    gap: 12px;
  }
  &__rule-fields > .amst-policy-skeleton__control {
    grid-column: 1;
    min-width: 0;
  }
  &__action {
    grid-column: 2;
    grid-row: 1;
    width: 40px;
    height: 40px;
  }
  &__lock {
    width: 24px;
    height: 24px;
  }
  &__button {
    width: 136px;
    max-width: 100%;
  }
  @media (min-width: 768px) and (max-width: 863px), (min-width: 1040px) {
    &__payment-fields {
      grid-template-columns: 1fr 1fr;
    }
    &__table-header {
      display: block;
    }
    &__rule-fields {
      grid-template-columns: 152px 200px minmax(0, 1fr) 40px;
    }
    &__rule-fields > .amst-policy-skeleton__control {
      grid-column: auto;
      grid-row: 1;
    }
    &__action {
      grid-column: 4;
    }
  }

  // Preview
  &__preview {
    align-self: start;
    min-width: 0;
    border-radius: 12px;
    background: var(--map-base-danube-fill--4);
  }
  &__preview-title {
    width: 112px;
    height: 22px;
  }
  &__badge {
    width: 74px;
    height: 20px;
  }
  &__preview-inputs {
    display: grid;
    gap: 16px;
  }
  &__result {
    width: 90%;
    height: 20px;
  }

  // Mobile
  @media (max-width: 767px) {
    &__deposit-label {
      display: none;
    }
  }

  // Tablet preview
  @media (min-width: 768px) and (max-width: 863px) {
    &__preview-inputs {
      grid-template-columns: 1fr 1fr;
    }
  }
}
</style>
