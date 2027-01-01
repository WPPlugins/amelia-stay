<template>
  <!-- Tax List Tablet & Up -->
  <div>
    <AmTable
      :data="rows"
      :is-loading="isLoading"
      :is-bulk-delete-loading="isBulkDeleteLoading"
      :skeleton-rows="10"
      :hoverable="true"
      @row-click="handleRowClick"
      @sort="handleSort"
      @delete-checked-rows="handleDeleteCheckedRows"
    >
      <AmTableColumn :fixed="true" type="selection" />
      <template v-for="column in columns" :key="column.prop">
        <AmTableColumn
          :prop="column.prop"
          :label="column.label"
          :width="column.width"
          :sortable="Boolean(column.sortable)"
        >
          <template #default="{ row }">
            <!-- Order -->
            <span v-if="column.prop === 'sort_order'" class="regular-14">
              {{ t('pricing.tax.values.order', { value: row.sort_order }) }}
            </span>
            <!-- /Order -->

            <!-- Public Title -->
            <span v-else-if="column.prop === 'public_title'" class="regular-14">
              {{ row.public_title }}
            </span>
            <!-- /Public Title -->

            <!-- Internal Name -->
            <span v-else-if="column.prop === 'internal_name'" class="regular-14">
              {{ row.internal_name }}
            </span>
            <!-- /Internal Name -->

            <!-- Code -->
            <span v-else-if="column.prop === 'code'" class="regular-14">
              {{ row.code ?? t('common.emptyValue') }}
            </span>
            <!-- /Code -->

            <!-- Kind -->
            <span v-else-if="column.prop === 'kind'" class="regular-14">
              {{ t(`pricing.tax.values.${row.kind}`) }}
            </span>
            <!-- /Kind -->

            <!-- Type -->
            <span v-else-if="column.prop === 'charge_type'" class="regular-14">
              {{ chargeTypeLabel(row.charge_type, t) }}
            </span>
            <!-- /Type -->

            <!-- Amount -->
            <span
              v-else-if="column.prop === 'amount'"
              class="amst-tax-list__amount regular-14"
              :title="formatTaxAmount(row, t, formatPrice, currentProperty?.baseCurrency)"
            >
              {{ formatChargeTableAmount(row, t, formatPrice, currentProperty?.baseCurrency) }}
            </span>
            <!-- /Amount -->

            <!-- Behavior -->
            <span v-else-if="column.prop === 'behavior'" class="regular-14">
              {{ formatTaxBehavior(row, t) }}
            </span>
            <!-- /Behavior -->

            <!-- Applies To -->
            <span v-else-if="column.prop === 'applies_to'" class="regular-14">
              {{ formatTaxAppliesTo(row, t) }}
            </span>
            <!-- /Applies To -->

            <!-- Accommodation Types -->
            <div
              v-else-if="column.prop === 'accommodation_types'"
              class="amst-tax-list__accommodation-types"
            >
              <span v-if="row.applies_to_all_accommodation_types" class="regular-14 am-text-cut">
                {{ t('pricing.tax.values.allAccommodationTypes') }}
              </span>
              <div
                v-else-if="row.accommodation_types.length"
                class="regular-14 am-flex am-gap-8 am-align-items-center"
              >
                <span class="regular-14 am-text-cut">
                  {{ row.accommodation_types[0].name }}
                </span>
                <AmTooltip
                  v-if="row.accommodation_types.length > 1"
                  trigger="click"
                  :content="accommodationTypeTooltip(row)"
                  class="am-overflow-visible"
                  @click.stop
                >
                  <AmBadge class="am-cursor-pointer" color="dusk" size="s">
                    +{{ row.accommodation_types.length - 1 }}
                  </AmBadge>
                </AmTooltip>
              </div>
              <span v-else class="regular-14">
                {{ formatChargeAccommodationTypes(row, t) }}
              </span>
            </div>
            <!-- /Accommodation Types -->

            <!-- Date Scope -->
            <span v-else-if="column.prop === 'starts_at'" class="regular-14">
              {{ formatChargeDateScope(row, t, formatDate) }}
            </span>
            <!-- /Date Scope -->

            <!-- Limits -->
            <span v-else-if="column.prop === 'limits'" class="regular-14">
              {{ formatChargeLimits(row, t) }}
            </span>
            <!-- /Limits -->

            <!-- Status -->
            <AmBadge
              v-else-if="column.prop === 'status'"
              class="amst-tax-list__status-badge"
              :color="statusBadgeColor(row.is_active)"
            >
              {{ statusLabel(row.is_active) }}
            </AmBadge>
            <!-- /Status -->
          </template>
        </AmTableColumn>
      </template>

      <AmTableColumn v-if="props.actions.length" fixed="right" type="scroll">
        <template #default="{ row }">
          <!-- Actions -->
          <AmButtonAction
            :ref="(el: unknown) => setContextMenuButtonRef(row.id, el)"
            icon-start="dots"
            type="ghost"
            priority="secondary"
            size="xs"
            @click.stop="showActionsAndTools(row)"
          />
          <!-- /Actions -->
        </template>
      </AmTableColumn>
    </AmTable>
  </div>
  <!-- /Tax List Tablet & Up -->
</template>

<script setup lang="ts">
import type { ChargeRule } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'
import {
  formatTaxAmount,
  formatChargeTableAmount,
  formatTaxAppliesTo,
  formatTaxBehavior,
  formatChargeDateScope,
  formatChargeLimits,
  formatChargeAccommodationTypes,
  chargeTypeLabel,
} from './chargeFormatters'

type TaxTableRow = ChargeRule & {
  checked?: boolean
}

interface Props {
  actions: ContextMenuAction[]
  items: ChargeRule[]
  isLoading: boolean
  isBulkDeleteLoading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  rowClick: [chargeRuleId: number]
  sort: [prop: string, order: 'asc' | 'desc' | null]
  deleteCheckedRows: [rows: TaxTableRow[]]
}>()

const { formatPrice } = utilPrice()
const { formatDate } = utilDateFormatter()
const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const contextMenuActionsButtonRef: Record<number, Ref<unknown | null> | undefined> = {}

const currentProperty = computed(() => windowSettings.value.currentProperty)

const columns = computed<EditTableColumn[]>(() => {
  const configuredColumns = windowSettings.value.pageColumnSettings.financeTaxesPage ?? []
  const visibleColumns = configuredColumns.filter((setting: EditTableColumn) => setting.visible)

  return visibleColumns
})

const rows = computed<TaxTableRow[]>(() =>
  props.items.map((chargeRule) => ({
    ...chargeRule,
    checked: false,
  })),
)

const getContextMenuButtonRef = (chargeRuleId: number): Ref<unknown | null> => {
  if (!contextMenuActionsButtonRef[chargeRuleId]) {
    contextMenuActionsButtonRef[chargeRuleId] = ref(null)
  }

  return contextMenuActionsButtonRef[chargeRuleId] as Ref<unknown | null>
}

const setContextMenuButtonRef = (chargeRuleId: number, value: unknown) => {
  getContextMenuButtonRef(chargeRuleId).value = value
}

const statusLabel = (isActive: boolean): string =>
  isActive ? t('pricing.tax.status.active') : t('pricing.tax.status.inactive')

const statusBadgeColor = (isActive: boolean) => (isActive ? 'leaf' : 'dusk')

const accommodationTypeTooltip = (chargeRule: ChargeRule): string =>
  chargeRule.accommodation_types
    .slice(1)
    .map((accommodationType) => accommodationType.name)
    .join(', ')

const showActionsAndTools = (chargeRule: TaxTableRow) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(chargeRule.id),
    entityId: chargeRule.id,
  })
}

const handleRowClick = (chargeRule: TaxTableRow) => {
  emit('rowClick', chargeRule.id)
}

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  emit('sort', prop, order)
}

const handleDeleteCheckedRows = (selectedRows: TaxTableRow[]) => {
  emit('deleteCheckedRows', selectedRows)
}
</script>

<style scoped lang="scss">
// Tax List
.amst-tax-list {
  // Status Badge
  &__status-badge {
    width: fit-content;
  }

  // Amount
  &__amount {
    display: inline-block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    vertical-align: middle;
  }
}
</style>
