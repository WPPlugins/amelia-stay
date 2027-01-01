<template>
  <!-- Toolbar Loading -->
  <AmSkeleton :loading="loading" animated :aria-busy="loading">
    <template #template>
      <div class="amst-rate-toolbar" role="status" :aria-label="t('pricing.loading')">
        <div class="amst-rate-toolbar__filters am-flex am-gap-12" aria-hidden="true">
          <AmSkeletonItem class="amst-rate-toolbar__skeleton-control" />
          <AmSkeletonItem class="amst-rate-toolbar__skeleton-control" />
        </div>
        <div class="amst-rate-toolbar__dates am-flex am-gap-8" aria-hidden="true">
          <AmSkeletonItem class="amst-rate-toolbar__skeleton-button" />
          <AmSkeletonItem class="amst-rate-toolbar__skeleton-date" />
          <AmSkeletonItem class="amst-rate-toolbar__skeleton-button" />
        </div>
        <div class="amst-rate-toolbar__actions am-flex am-gap-8" aria-hidden="true">
          <AmSkeletonItem class="amst-rate-toolbar__skeleton-button" />
          <AmSkeletonItem class="amst-rate-toolbar__edit amst-rate-toolbar__skeleton-edit" />
        </div>
      </div>
    </template>
    <!-- /Toolbar Loading -->
    <!-- Rate Toolbar -->
    <div class="amst-rate-toolbar">
      <div class="amst-rate-toolbar__filters am-flex am-gap-12">
        <AmFormItem :label="t('pricing.plan')">
          <AmSelect
            :model-value="planId"
            full-width
            @update:model-value="emit('plan', Number($event))"
          >
            <AmOption v-for="plan in plans" :key="plan.id" :value="plan.id" :label="plan.name" />
          </AmSelect>
        </AmFormItem>
        <AmFormItem v-if="mobile" :label="t('pricing.type')">
          <AmSelect
            :model-value="mobileTypeId"
            full-width
            @update:model-value="emit('mobileType', Number($event))"
          >
            <AmOption v-for="type in types" :key="type.id" :value="type.id" :label="type.name" />
          </AmSelect>
        </AmFormItem>
        <AmFilter
          v-else
          :model-value="typeIds"
          type="border"
          size="d"
          is-full-width
          clearable
          :searchable="false"
          :placeholder="t('pricing.types')"
          :all-selected-label="t('pricing.allTypes')"
          :options="typeOptions"
          @update:model-value="updateTypes"
        />
      </div>
      <CalendarDateNavigation
        class="amst-rate-toolbar__dates"
        :anchor-date="anchor"
        :range-label="rangeLabel"
        @previous="emit('navigate', -1)"
        @next="emit('navigate', 1)"
        @update-anchor-date="emit('anchor', $event)"
      />
      <div class="amst-rate-toolbar__actions am-flex am-gap-8">
        <AmButtonAction
          ref="menuButton"
          priority="secondary"
          icon-start="dots"
          :aria-label="t('pricing.settings')"
          @click="openMenu"
        />
      </div>
    </div>
    <!-- /Rate Toolbar -->
  </AmSkeleton>
</template>
<script setup lang="ts">
import type { PricingPlan, AccommodationTypeListItem } from '@ameliastay/shared'
import CalendarDateNavigation from '../../calendar/_components/CalendarDateNavigation.vue'
const { t } = useI18n()
const props = defineProps<{
  loading: boolean
  plans: PricingPlan[]
  types: AccommodationTypeListItem[]
  planId: number
  typeIds: number[]
  mobileTypeId: number
  mobile: boolean
  anchor: string
  rangeLabel: string
}>()
const emit = defineEmits<{
  plan: [number]
  types: [number[]]
  mobileType: [number]
  navigate: [number]
  anchor: [string]
  auxiliary: ['legend' | 'settings']
}>()
const typeOptions = computed(() =>
  props.types.map((type) => ({ value: type.id, label: type.name })),
)
const menuButton = ref()
const updateTypes = (value: string | number | Array<string | number> | null) => {
  emit('types', Array.isArray(value) ? value.map(Number) : [])
}
const openMenu = () =>
  useContextMenuStore().openContextMenu({
    contextMenuButtonRef: menuButton,
    actions: [
      {
        label: t('pricing.legend'),
        icon: 'notes-tips',
        handler: () => emit('auxiliary', 'legend'),
      },
      {
        label: t('pricing.settings'),
        icon: 'settings',
        handler: () => emit('auxiliary', 'settings'),
      },
    ],
  })
</script>
<style scoped lang="scss">
.amst-rate-toolbar {
  display: grid;
  grid-template-columns: 1fr;
  gap: 16px;
  padding-top: 8px;
  // Loading controls
  &__skeleton-control,
  &__skeleton-button,
  &__skeleton-date,
  &__skeleton-edit {
    height: 40px;
    border-radius: 8px;
  }
  &__skeleton-button {
    width: 40px;
    flex: 0 0 40px;
  }
  &__skeleton-date {
    flex: 1;
    min-width: 0;
  }
  &__skeleton-edit {
    width: 120px;
  }
  // Filters
  &__filters {
    min-width: 0;
    > * {
      flex: 1;
      min-width: 0;
      margin: 0;
    }
  }
  :deep(.am-filter__button) {
    border-radius: 8px;
  }
  &__actions {
    justify-content: flex-end;
  }
  // Mobile
  @include mobile-only {
    padding: 0 16px;
    &__filters {
      gap: 8px;
    }
    &__edit {
      order: -1;
      flex: 1;
    }
  }
  // Tablet
  @include tablet-and-up {
    grid-template-columns: 296px 1fr;
    &__filters {
      grid-column: 1 / -1;
    }
  }
  // Desktop
  @container rate-calendar (min-width: 944px) {
    grid-template-columns: 296px minmax(0, 1fr) auto;
    &__filters {
      grid-column: 2;
      grid-row: 1;
    }
    &__dates {
      grid-column: 1;
      grid-row: 1;
    }
  }
}
</style>
