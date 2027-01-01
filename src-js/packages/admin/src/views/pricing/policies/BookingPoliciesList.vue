<template>
  <!-- Policy List -->
  <div class="amst-policy-list">
    <!-- Desktop -->
    <AmTable
      v-if="!mobile"
      :key="columns.map((column) => column.prop).join(',')"
      :data="policies"
      :is-loading="loading"
      @row-click="emit('view', $event)"
      @sort="emit('sort')"
    >
      <AmTableColumn
        v-for="column in columns"
        :key="column.prop"
        :fixed="column.prop === 'name' ? 'left' : false"
        :prop="column.prop"
        :label="column.label"
        :width="column.width"
        :sortable="Boolean(column.sortable)"
      >
        <template #default="{ row }">
          <!-- Name -->
          <div
            v-if="column.prop === 'name'"
            class="am-flex am-align-items-center am-gap-8 am-min-width-0"
          >
            <button
              type="button"
              class="amst-policy-list__name regular-14 am-text-cut"
              :data-policy-view="row.id"
              @click.stop="emit('view', row)"
            >
              {{ row.name }}</button
            ><AmBadge v-if="row.is_default" class="am-flex-shrink-0" color="purple" size="s">{{
              t('bookingPolicies.default')
            }}</AmBadge>
          </div>
          <!-- /Name -->
          <!-- Terms -->
          <BookingPolicyTerm v-else :term="policyTerms(row, t)[column.prop]" />
          <!-- /Terms -->
        </template>
      </AmTableColumn>
      <AmTableColumn fixed="right" type="scroll"
        ><template #default="{ row }"
          ><BookingPolicyActions
            v-if="canManage"
            :policy="row"
            @edit="emit('edit', row)"
            @default="emit('default', row)"
            @delete="emit('delete', row)" /></template
      ></AmTableColumn>
    </AmTable>
    <!-- /Desktop -->
    <!-- Mobile -->
    <AmSkeleton v-else-if="loading" animated :rows="8" />
    <div v-else class="am-flex am-flex-direction-column">
      <article
        v-for="policy in policies"
        :key="policy.id"
        class="amst-policy-list__card am-flex am-align-items-start am-gap-8 am-px-16 am-py-12"
        role="button"
        tabindex="0"
        :data-policy-view="policy.id"
        @click="emit('view', policy)"
        @keydown.enter.self.prevent="emit('view', policy)"
        @keydown.space.self.prevent="emit('view', policy)"
      >
        <div class="am-flex am-flex-direction-column am-gap-12 am-flex-1 am-min-width-0">
          <div class="am-flex am-align-items-center am-gap-8 am-min-width-0">
            <span class="regular-14 am-text-cut">{{ policy.name }}</span
            ><AmBadge v-if="policy.is_default" class="am-flex-shrink-0" color="purple" size="s">{{
              t('bookingPolicies.default')
            }}</AmBadge>
          </div>
          <dl class="amst-policy-list__grid am-m-0">
            <div v-for="key in mobileTerms" :key="key" class="am-min-width-0">
              <dt class="regular-12 text-secondary am-mb-4">
                {{ t(`bookingPolicies.${key}`) }}
              </dt>
              <dd class="am-m-0"><BookingPolicyTerm :term="policyTerms(policy, t)[key]" /></dd>
            </div>
          </dl>
        </div>
        <BookingPolicyActions
          v-if="canManage"
          class="am-flex-shrink-0"
          :policy="policy"
          @edit="emit('edit', policy)"
          @default="emit('default', policy)"
          @delete="emit('delete', policy)"
        />
      </article>
    </div>
    <!-- /Mobile -->
  </div>
  <!-- /Policy List -->
</template>
<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core'
import type { BookingPolicy } from '@ameliastay/shared'
import type { EditTableColumn } from '@admin/types'
import { policyTerms } from './bookingPolicies'
import BookingPolicyTerm from './BookingPolicyTerm.vue'
import BookingPolicyActions from './BookingPolicyActions.vue'
type PolicyTermKey = keyof ReturnType<typeof policyTerms>
type PolicyColumn = EditTableColumn & { prop: 'name' | PolicyTermKey }
const mobileTerms = ['deposit', 'balance', 'free', 'late'] as const
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const mobile = useMediaQuery('(max-width: 767px)')
defineProps<{ policies: BookingPolicy[]; loading: boolean; canManage: boolean }>()
const emit = defineEmits<{
  view: [BookingPolicy]
  edit: [BookingPolicy]
  default: [BookingPolicy]
  delete: [BookingPolicy]
  sort: []
}>()
const columns = computed(() =>
  (windowSettings.value.pageColumnSettings.bookingPoliciesPage ?? []).filter(
    (column): column is PolicyColumn =>
      column.visible && (column.prop === 'name' || mobileTerms.some((key) => key === column.prop)),
  ),
)
</script>
<style scoped lang="scss">
.amst-policy-list {
  min-width: 0;
  max-width: 100%;
  // Reuse AmTable's pinned scroll/actions column; this feature uses an 80px step.
  :deep(.am-table__header__cell--fixed-right),
  :deep(.am-table__body__cell--fixed-right) {
    width: 80px !important;
  }
  :deep(.am-table__body__row) {
    height: 64px;
  }
  :deep(.am-table__body__cell__content) {
    white-space: nowrap;
  }
  // Cards
  &__card {
    margin-inline: -16px;
    border-bottom: 1px solid var(--theme-divider);
    cursor: pointer;
    &:focus-visible {
      outline: 2px solid var(--map-brand-primary-symbol-0);
    }
  }
  &__name {
    border: 0;
    padding: 0;
    background: none;
    color: inherit;
    text-align: start;
    cursor: pointer;
    &:focus-visible {
      outline: 2px solid var(--map-brand-primary-symbol-0);
    }
  }
  &__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 12px;
    :deep(.amst-policy-term),
    :deep(.amst-policy-term .am-text-cut) {
      white-space: normal;
    }
  }
}
</style>
