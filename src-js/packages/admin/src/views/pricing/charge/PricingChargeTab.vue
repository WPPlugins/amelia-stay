<template>
  <div>
    <!-- Charge Tab -->
    <div class="amst-pricing-charge">
      <!-- No Property -->
      <PageEmptyState
        v-if="!currentProperty"
        :title="t('pricing.tax.empty.noPropertyTitle')"
        :subtitle="t('pricing.tax.empty.noPropertySubtitle')"
      />
      <!-- /No Property -->

      <template v-else>
        <!-- Toolbar -->
        <PageToolbar
          v-if="isToolbarVisible"
          v-model:search="searchInput"
          :actions="toolbarActions"
          :edit-table-page="editTablePage"
          :number-of-active-filters="activeFilterCount"
          :show-sort="false"
          @clear-filters="clearFilters"
          @add-new="openManage()"
        >
          <template #toolbar-actions-start>
            <div class="am-flex am-align-items-center am-gap-8">
              <!-- Reorder -->
              <AmButtonAction
                priority="secondary"
                icon-start="arrow-round-sort-vertical"
                icon-start-category="arrows"
                icon-start-type="line"
                @click="reorderDialogVisible = true"
              >
                {{ t('pricing.tax.actions.reorder') }}
              </AmButtonAction>
              <!-- /Reorder -->

              <!-- Preview -->
              <AmButtonAction
                priority="secondary"
                icon-start="eye-opened"
                @click="previewDialogVisible = true"
              >
                {{ t('pricing.tax.form.preview') }}
              </AmButtonAction>
              <!-- /Preview -->
            </div>
          </template>

          <template #filters>
            <!-- Status Filter -->
            <AmFilter
              v-model="statusFilter"
              size="xs"
              icon="check-circle"
              :placeholder="t('pricing.tax.filters.status')"
              clearable
              :searchable="false"
              :options="statusFilterOptions"
            />
            <!-- /Status Filter -->

            <!-- Type Filter -->
            <AmFilter
              v-model="kindFilter"
              size="xs"
              icon="tag"
              :placeholder="t('pricing.tax.filters.kind')"
              clearable
              :searchable="false"
              :options="kindFilterOptions"
            />
            <!-- /Type Filter -->

            <!-- Type Filter -->
            <AmFilter
              v-model="chargeTypeFilter"
              size="xs"
              icon="ticket-discount"
              :placeholder="t('pricing.tax.filters.type')"
              clearable
              :searchable="false"
              :options="chargeTypeFilterOptions"
            />
            <!-- /Type Filter -->

            <!-- Behavior Filter -->
            <AmFilter
              v-model="behaviorFilter"
              size="xs"
              icon="settings"
              :placeholder="t('pricing.tax.filters.behavior')"
              clearable
              :searchable="false"
              :options="behaviorFilterOptions"
            />
            <!-- /Behavior Filter -->
          </template>
        </PageToolbar>
        <!-- /Toolbar -->

        <!-- Empty State -->
        <PageEmptyState
          v-if="!isLoading && filteredChargeRules.length === 0"
          :title="emptyStateTitle"
          :subtitle="emptyStateSubtitle"
        >
          <template
            v-if="chargeRules.length === 0 && !search.trim() && activeFilterCount === 0"
            #actionButton
          >
            <AmButtonAction icon-start="plus" @click="openManage()">
              {{ t('pricing.tax.actions.tax') }}
            </AmButtonAction>
          </template>
        </PageEmptyState>
        <!-- /Empty State -->

        <!-- Tax List -->
        <template v-if="filteredChargeRules.length > 0 || isLoading">
          <!-- Tax List Mobile -->
          <PricingChargeListMobile
            v-if="isMobile"
            :actions="chargeActions"
            :items="filteredChargeRules"
            :is-loading="isLoading"
            @row-click="openDrawer"
          />
          <!-- /Tax List Mobile -->

          <!-- Tax List Tablet & Up -->
          <PricingChargeListTabletAndUp
            v-else
            :actions="chargeActions"
            :items="filteredChargeRules"
            :is-loading="isLoading"
            :is-bulk-delete-loading="isBulkDeleteLoading"
            @delete-checked-rows="handleDeleteCheckedRows"
            @row-click="openDrawer"
            @sort="handleSort"
          />
          <!-- /Tax List Tablet & Up -->
        </template>
        <!-- /Tax List -->
      </template>
    </div>
    <!-- /Charge Tab -->

    <!-- Charge Drawer -->
    <ChargeDrawer v-model="drawerVisible" :actions="chargeActions" />
    <!-- /Charge Drawer -->

    <!-- Reorder Dialog -->
    <ChargeReorderDialog v-model="reorderDialogVisible" />
    <!-- /Reorder Dialog -->

    <!-- Preview Dialog -->
    <ChargePreviewDialog v-model="previewDialogVisible" />
    <!-- /Preview Dialog -->

    <!-- Delete Dialog -->
    <AmDialog
      v-model="deleteDialogVisible"
      :title="t('pricing.tax.deleteDialog.title')"
      :subtitle="deleteDialogSubtitle"
      width="475"
      show-close
      @closed="deleteCandidateId = null"
    >
      <template #footer>
        <AmButtonAction priority="secondary" @click="deleteDialogVisible = false">
          {{ t('common.cancel') }}
        </AmButtonAction>
        <AmButtonAction priority="danger" :loading="isDeleting" @click="confirmDelete">
          {{ t('common.delete') }}
        </AmButtonAction>
      </template>
    </AmDialog>
    <!-- /Delete Dialog -->
  </div>
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { useToolbarStore } from '@admin/stores/global/toolbarStore'
import { CHARGE_TABLE_SORT_MAP, useChargeStore } from '@admin/stores/pages/pricing/chargeStore'
import { createApiClient, deleteChargeRule } from '@ameliastay/shared'
import type {
  ChargeBehaviorFilter,
  ChargeKind,
  ChargeRule,
  ChargeStatusFilter,
  ChargeType,
} from '@ameliastay/shared'
import type { ContextMenuAction, EditTablePageKeys } from '@admin/types'
import PricingChargeListMobile from './_components/PricingChargeListMobile.vue'
import PricingChargeListTabletAndUp from './_components/PricingChargeListTabletAndUp.vue'
import ChargeDrawer from './_components/ChargeDrawer.vue'
import ChargePreviewDialog from './_components/ChargePreviewDialog.vue'
import ChargeReorderDialog from './_components/ChargeReorderDialog.vue'

const { isMobile } = utilResponsive()
const { t } = useI18n()
const router = useRouter()
const { showEditTableDialog } = useToolbarStore()

const chargeStore = useChargeStore()
const {
  currentProperty,
  behaviorFilter,
  drawerVisible,
  filteredChargeRules,
  isDeleting,
  isLoading,
  kindFilter,
  search,
  statusFilter,
  chargeRules,
  chargeTypeFilter,
  requestParams,
} = storeToRefs(chargeStore)

const searchInput = shallowRef(search.value)
const deleteCandidateId = shallowRef<number | null>(null)
const deleteDialogVisible = shallowRef(false)
const isBulkDeleteLoading = shallowRef(false)
const previewDialogVisible = shallowRef(false)
const reorderDialogVisible = shallowRef(false)

const editTablePage: EditTablePageKeys = 'financeTaxesPage'
const statusFilterOptions: Array<{ value: ChargeStatusFilter; label: string }> = [
  { value: 'active', label: t('pricing.tax.filters.active') },
  { value: 'inactive', label: t('pricing.tax.filters.inactive') },
]
const kindFilterOptions: Array<{ value: ChargeKind; label: string }> = [
  { value: 'tax', label: t('pricing.tax.values.tax') },
  { value: 'fee', label: t('pricing.tax.values.fee') },
]
const chargeTypeFilterOptions = computed<Array<{ value: ChargeType; label: string }>>(() => [
  { value: 'percentage_of_accommodation', label: t('pricing.tax.types.percentageOfAccommodation') },
  { value: 'flat_per_booking', label: t('pricing.tax.types.flatPerBooking') },

  {
    value: 'flat_per_person' as ChargeType,
    label: t('pricing.tax.types.flatPerPerson'),
  },
  {
    value: 'flat_per_person_per_night' as ChargeType,
    label: t('pricing.tax.types.flatPerPersonPerNight'),
  },
  {
    value: 'flat_per_accommodation_night' as ChargeType,
    label: t('pricing.tax.types.flatPerAccommodationNight'),
  },
  {
    value: 'flat_per_accommodation' as ChargeType,
    label: t('pricing.tax.types.flatPerAccommodation'),
  },
])
const behaviorFilterOptions: Array<{ value: ChargeBehaviorFilter; label: string }> = [
  { value: 'inclusive', label: t('pricing.tax.filters.inclusive') },
  { value: 'exclusive', label: t('pricing.tax.filters.exclusive') },
  { value: 'compound', label: t('pricing.tax.filters.compound') },
]

const toolbarActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('pricing.tax.actions.editTable'),
    icon: 'table',
    iconOnly: true,
    showArrow: true,
    value: 'edit-table',
    handler: () => {
      showEditTableDialog()
    },
  },
])

const activeFilterCount = computed(
  () =>
    [statusFilter.value, kindFilter.value, chargeTypeFilter.value, behaviorFilter.value].filter(
      Boolean,
    ).length,
)

const isToolbarVisible = computed(() => {
  return (
    isLoading.value ||
    chargeRules.value.length > 0 ||
    search.value.trim().length > 0 ||
    searchInput.value.trim().length > 0 ||
    activeFilterCount.value > 0
  )
})

const emptyStateTitle = computed(() =>
  search.value.trim() || activeFilterCount.value > 0
    ? t('pricing.tax.empty.filteredTitle')
    : t('pricing.tax.empty.title'),
)

const emptyStateSubtitle = computed(() =>
  search.value.trim() || activeFilterCount.value > 0
    ? t('pricing.tax.empty.filteredSubtitle')
    : t('pricing.tax.empty.subtitle'),
)

const deleteCandidate = computed(() =>
  typeof deleteCandidateId.value === 'number'
    ? chargeStore.getChargeById(deleteCandidateId.value)
    : null,
)

const deleteDialogSubtitle = computed(() =>
  t('pricing.tax.deleteDialog.subtitle', {
    name: deleteCandidate.value?.name ?? '',
  }),
)

const chargeActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('pricing.tax.actions.edit'),
    icon: 'edit',
    handler: (id?: number | null) => {
      if (typeof id === 'number') {
        openManage(id)
      }
    },
  },
  {
    label: (id?: number | null) => {
      const chargeRule = typeof id === 'number' ? chargeStore.getChargeById(id) : null
      return chargeRule?.is_active
        ? t('pricing.tax.actions.deactivate')
        : t('pricing.tax.actions.activate')
    },
    icon: (id?: number | null) => {
      const chargeRule = typeof id === 'number' ? chargeStore.getChargeById(id) : null
      return chargeRule?.is_active ? 'cart-cross' : 'cart-check'
    },
    iconType: 'line',
    handler: (id?: number | null) => {
      if (typeof id === 'number') {
        void toggleCharge(id)
      }
    },
  },
  {
    label: t('pricing.tax.actions.delete'),
    icon: 'trash-bin',
    danger: true,
    divided: true,
    handler: (id?: number | null) => {
      if (typeof id !== 'number') {
        return
      }

      deleteCandidateId.value = id
      deleteDialogVisible.value = true
    },
  },
])

watch(searchInput, (value, _oldValue, onCleanup) => {
  const timer = window.setTimeout(() => {
    search.value = value
  }, 300)

  onCleanup(() => window.clearTimeout(timer))
})

watch(
  [() => currentProperty.value?.id, requestParams],
  () => {
    void chargeStore.fetchChargeRules()
  },
  { immediate: true },
)

const clearFilters = () => {
  chargeStore.clearFilters()
}

const openDrawer = (chargeRuleId: number) => {
  void chargeStore.openChargeDrawer(chargeRuleId)
}

const openManage = (chargeRuleId?: number) => {
  void router.push({
    name: MANAGE_TAX_PAGE,
    params: typeof chargeRuleId === 'number' ? { id: chargeRuleId } : {},
  })
}

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  if (!order) {
    chargeStore.setSort(null)
    return
  }

  const sortOptions = CHARGE_TABLE_SORT_MAP[prop]

  if (!sortOptions) {
    return
  }

  chargeStore.setSort(sortOptions[order])
}

const toggleCharge = async (chargeRuleId: number) => {
  try {
    const updatedChargeRule = await chargeStore.toggleCharge(chargeRuleId)

    if (!updatedChargeRule) {
      return
    }

    AmMessage({
      message: updatedChargeRule.is_active
        ? t('pricing.tax.messages.activated')
        : t('pricing.tax.messages.deactivated'),
      type: 'success',
    })
  } catch {
    AmMessage({ message: t('pricing.tax.messages.toggleFailed'), type: 'error' })
  }
}

const confirmDelete = async () => {
  if (typeof deleteCandidateId.value !== 'number') {
    return
  }

  try {
    await chargeStore.removeCharge(deleteCandidateId.value)
    deleteDialogVisible.value = false
    AmMessage({ message: t('pricing.tax.messages.deleted'), type: 'success' })
  } catch {
    AmMessage({ message: t('pricing.tax.messages.deleteFailed'), type: 'error' })
  }
}

const handleDeleteCheckedRows = async (selectedRows: Array<ChargeRule & { checked?: boolean }>) => {
  if (!selectedRows.length || !currentProperty.value) {
    return
  }

  isBulkDeleteLoading.value = true

  try {
    const client = createApiClient()
    const propertyId = currentProperty.value.id
    const results = await Promise.all(
      selectedRows.map(async (row) => {
        try {
          await deleteChargeRule(client, propertyId, row.id)
          return 'success' as const
        } catch (caught) {
          console.error(caught)
          return 'error' as const
        }
      }),
    )

    const successCount = results.filter((result) => result === 'success').length
    const errorCount = results.length - successCount

    if (successCount) {
      AmMessage({
        message: t('pricing.tax.messages.bulkDeleted', { count: successCount }),
        type: 'success',
      })
    }

    if (errorCount) {
      AmMessage({
        message: t('pricing.tax.messages.bulkDeleteFailed', { count: errorCount }),
        type: 'error',
      })
    }

    if (successCount) {
      await chargeStore.fetchChargeRules()
    }
  } finally {
    isBulkDeleteLoading.value = false
  }
}
</script>

<style scoped lang="scss">
// Charge Tab
.amst-pricing-charge {
  display: flex;
  flex-direction: column;
  gap: 16px;
  align-self: stretch;

  // Tablet & Up
  @include tablet-and-up {
    gap: 24px;
  }
}
</style>
