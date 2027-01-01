<template>
  <!-- Date Comparisons -->
  <div class="am-flex am-flex-direction-column am-gap-20">
    <table
      v-for="group in groups"
      :key="group.key"
      class="amst-plan-price-comparison regular-14"
      :aria-busy="loading"
    >
      <caption v-if="group.label" class="medium-14 am-pb-8">
        {{
          group.label
        }}
      </caption>
      <colgroup>
        <col />
        <col class="amst-plan-price-comparison__amount" />
        <col class="amst-plan-price-comparison__amount" />
      </colgroup>
      <thead class="regular-12 text-secondary">
        <tr>
          <th scope="col" class="am-px-8 am-py-8">{{ t('ratePlans.accommodation') }}</th>
          <th scope="col" class="am-px-8 am-py-8">{{ t('ratePlans.parentShort') }}</th>
          <th scope="col" class="am-px-8 am-py-8">{{ t('ratePlans.thisPlan') }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in group.rows" :key="row.id">
          <th scope="row" class="am-px-8 am-py-12">{{ row.name }}</th>
          <td class="am-px-8 am-py-12 text-secondary">
            <div class="amst-plan-price-comparison__value">
              <span :class="{ 'amst-plan-price-comparison__hidden': loading }">{{
                row.parent
              }}</span>
              <AmSkeleton
                v-if="loading"
                animated
                class="amst-plan-price-comparison__loading"
                aria-hidden="true"
              >
                <template #template><AmSkeletonItem variant="text" /></template>
              </AmSkeleton>
            </div>
          </td>
          <td :title="loading ? undefined : row.priceHint" class="am-px-8 am-py-12 medium-14">
            <div class="amst-plan-price-comparison__value">
              <span :class="{ 'amst-plan-price-comparison__hidden': loading }">{{
                row.price
              }}</span>
              <AmSkeleton
                v-if="loading"
                animated
                class="amst-plan-price-comparison__loading"
                aria-hidden="true"
              >
                <template #template><AmSkeletonItem variant="text" /></template>
              </AmSkeleton>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <!-- /Date Comparisons -->
</template>

<script setup lang="ts">
const { t } = useI18n()

defineProps<{
  loading?: boolean
  groups: {
    key: string
    label: string
    rows: { id: number; name: string; parent: string; price: string; priceHint?: string }[]
  }[]
}>()
</script>

<style scoped lang="scss">
// Date comparison
.amst-plan-price-comparison {
  width: 100%;
  table-layout: fixed;
  border-collapse: collapse;

  caption,
  th:first-child {
    text-align: start;
  }

  th,
  td {
    border-bottom: 1px solid var(--theme-divider);
    text-align: end;
    overflow-wrap: anywhere;
    vertical-align: middle;
  }

  th {
    font-weight: inherit;
  }

  th:last-child,
  td:last-child {
    background: var(--map-base-danube-fill--3);
  }

  // Reserve the price text space while its skeleton is visible
  &__value {
    display: grid;
    align-items: center;
    justify-items: end;
    min-height: 20px;

    > * {
      grid-area: 1 / 1;
    }
  }

  &__hidden {
    visibility: hidden;
  }

  &__loading {
    width: 64px;
    max-width: 100%;

    :deep(.am-skeleton-item) {
      display: block;
      height: 16px;
    }
  }

  // Amount columns
  &__amount {
    width: 112px;

    // Mobile
    @include mobile-only {
      width: 80px;
    }
  }
}
</style>
