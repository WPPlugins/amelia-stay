<template>
  <!-- Plans -->
  <div>
    <div class="am-flex am-flex-direction-column" :class="isMobile ? 'am-gap-16' : 'am-gap-24'">
      <PageToolbar
        v-model:search="search"
        :search-label="t('ratePlans.search')"
        :show-add-new="!!property"
        :show-sort="isMobile"
        :sort="sorting.key"
        :sort-options="sortOptions"
        @update:sort="sort(String($event), 'asc')"
        :number-of-active-filters="Number(!!status) + Number(!!kind)"
        :actions="toolbarActions"
        edit-table-page="ratePlansPage"
        mobile-edit-table
        @add-new="router.push('/plans/new')"
        @clear-filters="clearFilters"
      >
        <template #filters
          ><AmFilter
            v-model="status"
            :placeholder="t('ratePlans.status')"
            size="xs"
            icon="check-circle"
            icon-type="line"
            :options="statusOptions"
            clearable
            :searchable="false" /><AmFilter
            v-model="kind"
            :placeholder="t('ratePlans.type')"
            size="xs"
            icon="tag"
            icon-type="line"
            :options="kindOptions"
            clearable
            :searchable="false"
        /></template>
      </PageToolbar>
      <!-- Status -->
      <div v-if="error" role="alert" class="am-flex am-gap-12">
        <span>{{ error }}</span
        ><AmButtonAction priority="secondary" @click="load">{{
          t('ratePlans.retry')
        }}</AmButtonAction>
      </div>
      <PageEmptyState v-if="!property" :title="t('ratePlans.noProperty')" />
      <PageEmptyState
        v-else-if="!loading && !error && !rows.length"
        :title="t(plans.length ? 'ratePlans.noResults' : 'ratePlans.empty')"
        :subtitle="t(plans.length ? 'ratePlans.noResultsHint' : 'ratePlans.emptyHint')"
      />
      <!-- /Status -->
      <RatePlanTree :rows="rows" :mobile="isMobile" :class="{ 'amst-plan-mobile-list': isMobile }">
        <!-- Desktop Table -->
        <AmTable
          :key="visibleColumns.map((column) => column.prop).join(',')"
          v-if="!isMobile && (rows.length || loading)"
          :data="rows"
          :is-loading="loading"
          :hoverable="!loading"
          @row-click="openPlan($event.plan)"
          @sort="sort"
        >
          <AmTableColumn
            v-for="column in visibleColumns"
            :key="column.prop"
            :prop="column.prop"
            :label="column.label"
            :width="column.width"
            :sortable="column.sortable"
          >
            <template #default="{ row }">
              <!-- Name -->
              <div
                v-if="column.prop === 'name'"
                :data-rate-plan-id="row.plan.id"
                class="amst-plan-name am-flex am-align-items-center am-gap-8"
                :style="{
                  paddingInlineStart: `${8 + row.depth * 36 + (row.hasChildren ? 0 : row.depth ? 4 : 36)}px`,
                }"
              >
                <AmButtonAction
                  v-if="row.hasChildren"
                  :icon-start="collapsed.includes(row.plan.id) ? 'arrow-right' : 'arrow-down'"
                  icon-start-category="arrows"
                  icon-start-type="outline"
                  :aria-expanded="!collapsed.includes(row.plan.id)"
                  type="ghost"
                  priority="secondary"
                  size="xxs"
                  :aria-label="row.plan.name"
                  @click.stop="toggleCollapse(row.plan.id)"
                /><span class="regular-14">{{ row.plan.name }}</span
                ><AmBadge v-if="pending(row.plan)" size="s" color="yellow">{{
                  t('ratePlans.setupPending')
                }}</AmBadge>
              </div>
              <!-- /Name -->
              <!-- Type -->
              <div v-else-if="column.prop === 'type'" class="am-flex am-align-items-center">
                <AmBadge :color="row.plan.parent_rate_plan_id ? 'ocean' : 'purple'" size="s">{{
                  t(row.plan.parent_rate_plan_id ? 'ratePlans.derived' : 'ratePlans.base')
                }}</AmBadge>
              </div>
              <!-- /Type -->
              <!-- Status -->
              <div v-else-if="column.prop === 'status'" class="am-flex am-align-items-center">
                <AmBadge :color="row.plan.status === 'active' ? 'leaf' : 'purple'" size="s">{{
                  t(`ratePlans.${row.plan.status}`)
                }}</AmBadge>
              </div>
              <!-- /Status -->
              <!-- Formula -->
              <span v-else-if="column.prop === 'formula'" class="regular-14 text-secondary">
                <template v-if="row.plan.derivation">
                  {{ parentName(row.plan) }}
                  <span class="medium-14">{{ adjustment(row.plan) }}</span>
                </template>
                <template v-else>{{ t('ratePlans.ownPrices') }}</template>
              </span>
              <!-- /Formula -->
              <!-- Visibility -->
              <div
                v-else-if="column.prop === 'visibility'"
                class="am-flex am-align-items-center am-gap-6 regular-14"
              >
                <AmIcon
                  :name="row.plan.is_public ? 'eye-opened' : 'eye-closed'"
                  size="s"
                  color="var(--map-base-danube-symbol-2)"
                />
                <span>{{ display(row.plan, 'visibility') }}</span>
              </div>
              <!-- /Visibility -->
              <!-- Booking Policy -->
              <span
                v-else-if="column.prop === 'policy'"
                class="regular-14 am-text-cut"
                :class="{ 'text-secondary': row.plan.cancellation_policy_id === null }"
                :title="policy(row.plan)"
                >{{ policy(row.plan) }}</span
              >
              <!-- /Booking Policy -->
              <span v-else class="regular-14">{{ display(row.plan, column.prop) }}</span>
            </template>
          </AmTableColumn>
          <AmTableColumn fixed="right" type="scroll"
            ><template #default="{ row }"
              ><RatePlanActions
                :plan="row.plan"
                @calendar="calendar(row.plan)"
                @duplicate="duplicate(row.plan)"
                @edit="edit(row.plan)"
                @delete="deleteTarget = row.plan" /></template
          ></AmTableColumn>
        </AmTable>
        <!-- /Desktop Table -->
        <!-- Mobile Rows -->
        <AmSkeleton v-if="isMobile && loading" :rows="8" animated />
        <div v-else-if="isMobile" class="am-flex am-flex-direction-column">
          <article
            v-for="row in rows"
            :key="row.plan.id"
            class="amst-plan-mobile"
            role="button"
            tabindex="0"
            :aria-label="row.plan.name"
            :data-rate-plan-id="row.plan.id"
            :style="{ paddingInlineStart: `${16 + row.depth * 24}px` }"
            @click="openPlan(row.plan)"
            @keydown.enter.self.prevent="openPlan(row.plan)"
            @keydown.space.self.prevent="openPlan(row.plan)"
          >
            <!-- Card Content -->
            <div
              class="amst-plan-mobile__content am-flex am-flex-direction-column am-gap-6 am-min-width-0"
            >
              <div class="am-flex am-align-items-center am-gap-8">
                <span data-rate-plan-label class="amst-plan-name-button regular-14">
                  {{ row.plan.name }}
                </span>
                <AmBadge :color="row.plan.parent_rate_plan_id ? 'ocean' : 'purple'" size="s">{{
                  t(row.plan.parent_rate_plan_id ? 'ratePlans.derived' : 'ratePlans.base')
                }}</AmBadge>
              </div>
              <span class="regular-12 text-secondary am-text-cut"
                >{{ formula(row.plan) }} · {{ policy(row.plan) }}</span
              >
              <div class="am-flex am-gap-6">
                <AmBadge :color="row.plan.status === 'active' ? 'leaf' : 'purple'" size="s">{{
                  t(`ratePlans.${row.plan.status}`)
                }}</AmBadge
                ><AmBadge color="white" size="s">{{
                  t(row.plan.is_public ? 'ratePlans.public' : 'ratePlans.private')
                }}</AmBadge
                ><AmBadge v-if="pending(row.plan)" color="yellow" size="s">{{
                  t('ratePlans.setupPending')
                }}</AmBadge>
              </div>
            </div>
            <!-- /Card Content -->
            <!-- Card Actions -->
            <RatePlanActions
              :plan="row.plan"
              @calendar="calendar(row.plan)"
              @duplicate="duplicate(row.plan)"
              @edit="edit(row.plan)"
              @delete="deleteTarget = row.plan"
            />
            <!-- /Card Actions -->
          </article>
        </div>
        <!-- /Mobile Rows -->
      </RatePlanTree>
    </div>
    <!-- Drawer -->
    <RatePlanDrawer
      v-if="selectedPlan && property"
      :plan="selectedPlan"
      :can-go-back="planHistory.length > 0"
      :property="property"
      :plans="plans"
      :policies="policies"
      :pending="pending(selectedPlan)"
      @close="closePlan"
      @back="previousPlan"
      @edit="edit"
      @duplicate="duplicate"
      @create-derived="router.push({ path: '/plans/new', query: { parent: $event.id } })"
      @calendar="calendar"
      @delete="deleteTarget = $event"
      @view="viewLinkedPlan"
    />
    <!-- /Drawer -->
    <!-- Export -->
    <PageExportDialog
      v-model="exportOpen"
      :columns="exportColumns"
      :export-file="exportFile"
      file-name="rate-plans.csv"
      :error-message="t('ratePlans.exportFailed')"
    />
    <!-- /Export -->
    <!-- Delete -->
    <AmDialog
      :model-value="!!deleteTarget"
      :title="t('ratePlans.deleteTitle')"
      width="475"
      :close-on-click-modal="false"
      :close-on-press-escape="!deleting"
      @update:model-value="!deleting && (deleteTarget = null)"
      ><p class="am-m-0 medium-16">{{ deleteTarget?.name }}</p>
      <p class="am-m-0 regular-14 am-mt-16">{{ t('ratePlans.deleteHint') }}</p>
      <p v-if="deleteError" role="alert">{{ deleteError }}</p>
      <template #footer
        ><AmButtonAction priority="secondary" :disabled="deleting" @click="deleteTarget = null">{{
          t('ratePlans.cancel')
        }}</AmButtonAction
        ><AmButtonAction priority="danger" :loading="deleting" @click="remove">{{
          t('ratePlans.delete')
        }}</AmButtonAction></template
      ></AmDialog
    >
    <!-- /Delete -->
  </div>
  <!-- /Plans -->
</template>
<script setup lang="ts">
import { createApiClient, deleteRatePlan } from '@ameliastay/shared'
import type { RatePlan } from '@ameliastay/shared'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'
import { useRatePlans } from './useRatePlans'
import { ratePlanPolicyLabel } from './ratePlanPolicy'
import { hierarchyRows, csvCell, ratePlanAdjustmentLabel } from './ratePlans'
import { pricingError } from '../rateCalendar'
import RatePlanActions from './RatePlanActions.vue'
import RatePlanDrawer from './RatePlanDrawer.vue'
import RatePlanTree from './RatePlanTree.vue'
const { t } = useI18n()
const { formatPrice } = utilPrice()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { showEditTableDialog } = useToolbarStore()
const router = useRouter(),
  route = useRoute()
const { isMobile } = utilResponsive()
const { property, plans, policies, setups, loading, error, load } = useRatePlans()
const search = ref(''),
  status = ref(''),
  kind = ref('')
const collapsed = ref<number[]>([])
const planHistory = ref<RatePlan[]>([])
const selectedPlan = ref<RatePlan | null>(null),
  deleteTarget = ref<RatePlan | null>(null)
const deleting = ref(false),
  deleteError = ref('')
const exportOpen = ref(false)
const sorting = ref({ key: '', direction: 'asc' })
const visibleColumns = computed<EditTableColumn[]>(() =>
  (windowSettings.value.pageColumnSettings.ratePlansPage ?? []).filter((column) => column.visible),
)
const exportColumns = computed(() =>
  ['name', 'type', 'formula', 'policy', 'status', 'visibility'].map((value) => ({
    value,
    label: t(`ratePlans.${value}`),
  })),
)
const sortOptions = computed(() =>
  ['name', 'type', 'status', 'policy'].map((value) => ({ value, label: t(`ratePlans.${value}`) })),
)
const statusOptions = computed(() =>
  ['active', 'inactive'].map((value) => ({ value, label: t(`ratePlans.${value}`) })),
)
const kindOptions = computed(() =>
  ['base', 'derived'].map((value) => ({ value, label: t(`ratePlans.${value}`) })),
)
const filtered = computed(() =>
  plans.value.filter(
    (plan) =>
      plan.name.toLocaleLowerCase().includes(search.value.trim().toLocaleLowerCase()) &&
      (!status.value || plan.status === status.value) &&
      (!kind.value || (plan.parent_rate_plan_id ? 'derived' : 'base') === kind.value),
  ),
)
const sortedPlans = computed(() =>
  [...filtered.value].sort((a, b) =>
    sorting.value.key
      ? display(a, sorting.value.key).localeCompare(display(b, sorting.value.key)) *
        (sorting.value.direction === 'desc' ? -1 : 1)
      : a.sort_order - b.sort_order || a.id - b.id,
  ),
)
const rows = computed(() => {
  return hierarchyRows(
    sortedPlans.value,
    collapsed.value,
    !!search.value || !!status.value || !!kind.value,
  ).map((row) => ({ ...row, id: row.plan.id }))
})
const toolbarActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('ratePlans.columns'),
    icon: 'table',
    iconType: 'line',
    iconOnly: true,
    value: 'edit-table',
    handler: showEditTableDialog,
  },
  {
    label: t('ratePlans.export'),
    icon: 'export',
    iconType: 'line',
    iconOnly: true,
    grouped: false,
    priority: 'secondary',
    handler: () => {
      exportOpen.value = true
    },
  },
])
watch(deleteTarget, () => {
  deleteError.value = ''
})
watch(plans, (value) => {
  const id = Number(route.query.plan)
  if (id) {
    planHistory.value = []
    selectedPlan.value = value.find((plan) => plan.id === id) ?? null
  }
})
watch(
  () => property.value?.id,
  () => {
    selectedPlan.value = null
    planHistory.value = []
    deleteTarget.value = null
    collapsed.value = []
  },
)
const openPlan = (plan: RatePlan) => {
  planHistory.value = []
  selectedPlan.value = plan
}
const viewLinkedPlan = (plan: RatePlan) => {
  if (!selectedPlan.value || selectedPlan.value.id === plan.id) return
  planHistory.value.push(selectedPlan.value)
  selectedPlan.value = plan
}
const previousPlan = () => {
  const previous = planHistory.value.pop()
  if (previous) selectedPlan.value = plans.value.find((plan) => plan.id === previous.id) ?? previous
}
const closePlan = () => {
  selectedPlan.value = null
  planHistory.value = []
}
const pending = (plan: RatePlan) =>
  setups.value.some((item) => item.rate_plan_id === plan.id && item.status === 'pending')
const policy = (plan: RatePlan) =>
  ratePlanPolicyLabel(plan.cancellation_policy_id, policies.value, t)
const parentName = (plan: RatePlan) =>
  plans.value.find((item) => item.id === plan.parent_rate_plan_id)?.name ?? t('common.emptyValue')
const adjustment = (plan: RatePlan) => {
  if (!plan.derivation) return ''
  const delta =
    plan.derivation.type === 'percentage'
      ? Math.round(((plan.derivation.percentage_factor ?? 1) - 1) * 10000) / 100
      : (plan.derivation.fixed_delta_cents ?? 0) / 100
  return ratePlanAdjustmentLabel(
    plan.derivation.type,
    delta,
    property.value?.baseCurrency,
    formatPrice,
  )
}
const formula = (plan: RatePlan) =>
  plan.derivation ? `${parentName(plan)} ${adjustment(plan)}` : t('ratePlans.ownPrices')
const display = (plan: RatePlan, key: string): string =>
  ({
    name: plan.name,
    type: t(plan.parent_rate_plan_id ? 'ratePlans.derived' : 'ratePlans.base'),
    formula: formula(plan),
    policy: policy(plan),
    status: t(`ratePlans.${plan.status}`),
    visibility: t(plan.is_public ? 'ratePlans.public' : 'ratePlans.private'),
  })[key] ?? ''
const clearFilters = () => {
  status.value = ''
  kind.value = ''
}
const toggleCollapse = (id: number) => {
  collapsed.value = collapsed.value.includes(id)
    ? collapsed.value.filter((value) => value !== id)
    : [...collapsed.value, id]
}
const sort = (key: string, direction: string | null) => {
  sorting.value = { key: direction ? key : '', direction: direction ?? 'asc' }
}
const edit = (plan: RatePlan) => {
  void router.push(`/plans/${plan.id}/edit`)
}
const duplicate = (plan: RatePlan) => {
  void router.push({ path: '/plans/new', query: { duplicate: plan.id } })
}
const calendar = (plan: RatePlan) => {
  void router.push({
    path: '/',
    query: {
      plan: plan.id,
      property: property.value?.id,
    },
  })
}
const remove = async () => {
  if (!property.value || !deleteTarget.value || deleting.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await deleteRatePlan(createApiClient(), property.value.id, deleteTarget.value.id)
    selectedPlan.value = null
    planHistory.value = []
    deleteTarget.value = null
    await load()
  } catch (caught) {
    deleteError.value = pricingError(caught).message || t('ratePlans.saveFailed')
  } finally {
    deleting.value = false
  }
}
const exportFile = (fields: string[], delimiter: ',' | ';') => {
  const columns = exportColumns.value.filter((column) => fields.includes(column.value))
  const csv = [
    columns.map((column) => csvCell(column.label)).join(delimiter),
    ...sortedPlans.value.map((plan) =>
      columns.map((column) => csvCell(display(plan, column.value))).join(delimiter),
    ),
  ].join('\r\n')
  return new Blob(['\ufeff', csv], { type: 'text/csv;charset=utf-8' })
}
</script>
<style scoped lang="scss">
// Text row action
.amst-plan-name-button {
  border: 0;
  padding: 0;
  margin: 0;
  background: none;
  color: var(--theme-main-text-0);
  text-align: start;
  cursor: pointer;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
// Mobile full-width feature rows
.amst-plan-mobile-list {
  margin-inline: -16px;
}
// Hierarchical list rows
.amst-plan-name {
  min-height: 54px;
}
.amst-plan-mobile {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--theme-divider);
  cursor: pointer;

  // Keyboard focus
  &:focus-visible {
    outline: 2px solid var(--map-brand-primary-symbol-0);
    outline-offset: -2px;
  }

  // Content
  &__content {
    flex: 1;
  }
}
</style>
