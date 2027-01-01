<template>
  <!-- Accommodation Types Tab -->
  <div class="amst-accommodation-types">
    <!-- No Property -->
    <PageEmptyState
      v-if="!currentProperty"
      :title="t('property.accommodationTypes.empty.noPropertyTitle')"
      :subtitle="t('property.accommodationTypes.empty.noPropertySubtitle')"
    />
    <!-- /No Property -->

    <template v-else>
      <!-- New accommodation pricing -->
      <AmAlert
        v-if="createdWithoutPrice && createdWithoutPrice.property_id === currentProperty.id"
        type="warning"
        full-width
        :title="t('property.accommodationTypes.noPriceTitle', { name: createdWithoutPrice.name })"
        :description="
          t('property.accommodationTypes.noPriceBody', { name: createdWithoutPrice.name })
        "
        :action="setPrices"
        :action-text="t('property.accommodationTypes.setPrices')"
      />
      <!-- /New accommodation pricing -->
      <!-- Toolbar -->
      <PageToolbar
        v-if="isToolbarVisible"
        v-model:search="searchInput"
        :actions="toolbarActions"
        :edit-table-page="editTablePage"
        :number-of-active-filters="activeFilterCount"
        :show-sort="false"
        @clear-filters="accommodationTypeStore.clearFilters"
        @add-new="handleAddNew"
      >
        <template #toolbar-actions-start>
          <!-- Reorder -->
          <AmButtonAction
            priority="secondary"
            icon-start="arrow-round-sort-vertical"
            icon-start-category="arrows"
            icon-start-type="line"
            @click="reorderDialogVisible = true"
          >
            {{ t('property.accommodationTypes.actions.reorder') }}
          </AmButtonAction>
          <!-- /Reorder -->
        </template>

        <template #filters>
          <!-- Status Filter -->
          <AmFilter
            v-model="statusFilter"
            size="xs"
            icon="check-circle"
            :placeholder="t('property.accommodationTypes.filters.status')"
            clearable
            :searchable="false"
            :options="statusFilterOptions"
            @change="accommodationTypeStore.resetPage"
          />
          <!-- /Status Filter -->
        </template>
      </PageToolbar>
      <!-- /Toolbar -->

      <!-- Empty State -->
      <PageEmptyState
        v-if="!isLoading && accommodationTypes.length === 0"
        :title="emptyStateTitle"
        :subtitle="emptyStateSubtitle"
      >
        <template v-if="total === 0 && !search.trim() && activeFilterCount === 0" #actionButton>
          <AmButtonAction icon-start="plus" @click="handleAddNew">
            {{ t('property.accommodationTypes.accommodationType') }}
          </AmButtonAction>
        </template>
      </PageEmptyState>
      <!-- /Empty State -->

      <!-- Accommodation Type List -->
      <template v-if="accommodationTypes.length > 0 || isLoading">
        <!-- Accommodation Type List Mobile -->
        <AccommodationTypeListMobile
          v-if="isMobile"
          :actions="accommodationTypeActions"
          :items="accommodationTypes"
          :is-loading="isLoading"
          @item-click="accommodationTypeStore.openAccommodationTypeDrawer"
        />
        <!-- /Accommodation Type List Mobile -->

        <!-- Accommodation Type List Tablet & Up -->
        <AccommodationTypeListTabletAndUp
          v-else
          :actions="accommodationTypeActions"
          :items="accommodationTypes"
          :is-loading="isLoading"
          @row-click="accommodationTypeStore.openAccommodationTypeDrawer"
          @sort="handleSort"
        />
        <!-- /Accommodation Type List Tablet & Up -->

        <!-- Pagination -->
        <div v-show="total > 0">
          <AmPagination
            v-model:current-page="page"
            v-model:page-size="perPage"
            :total="total"
            @size-change="accommodationTypeStore.resetPage"
          />
        </div>
        <!-- /Pagination -->
      </template>
      <!-- /Accommodation Type List -->
    </template>
  </div>
  <!-- /Accommodation Types Tab -->

  <!-- Reorder Dialog -->
  <AccommodationTypeReorderDialog v-model="reorderDialogVisible" />
  <!-- /Reorder Dialog -->

  <!-- Accommodation Type Drawer -->
  <AccommodationTypeDrawer v-model="drawerVisible" :actions="accommodationTypeActions" />
  <!-- /Accommodation Type Drawer -->
</template>

<script setup lang="ts">
import { listRatePlans, createApiClient } from '@ameliastay/shared'
import { AmMessage } from 'amelia-booking-ui'
import type { AccommodationTypeStatus } from '@ameliastay/shared'
import { MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE } from '@admin/constants/pages'
import { useActionEntityStore } from '@admin/stores/global/actionEntityStore'
import { useToolbarStore } from '@admin/stores/global/toolbarStore'
import {
  ACCOMMODATION_TYPE_TABLE_SORT_MAP,
  useAccommodationTypeStore,
} from '@admin/stores/pages/property/accommodationTypeStore'
import type { ContextMenuAction, EditTablePageKeys } from '@admin/types'
import AccommodationTypeDrawer from './_components/AccommodationTypeDrawer.vue'
import AccommodationTypeListMobile from './_components/AccommodationTypeListMobile.vue'
import AccommodationTypeListTabletAndUp from './_components/AccommodationTypeListTabletAndUp.vue'
import AccommodationTypeReorderDialog from './_components/AccommodationTypeReorderDialog.vue'

const { isMobile } = utilResponsive()
const { t } = useI18n()
const router = useRouter()
const { redirectToWordPressAdminPage } = utilRedirect()
const { handleActionClick } = useActionEntityStore()
const { showEditTableDialog } = useToolbarStore()

const accommodationTypeStore = useAccommodationTypeStore()
const {
  createdWithoutPrice,
  accommodationTypes,
  activeFilterCount,
  currentProperty,
  drawerVisible,
  isLoading,
  page,
  perPage,
  requestParams,
  search,
  statusFilter,
  total,
} = storeToRefs(accommodationTypeStore)

const searchInput = shallowRef(search.value)
const reorderDialogVisible = shallowRef(false)

const editTablePage: EditTablePageKeys = 'propertyAccommodationTypesPage'
const statusFilterOptions: Array<{ value: AccommodationTypeStatus; label: string }> = [
  { value: 'active', label: t('property.accommodationTypes.filters.active') },
  { value: 'inactive', label: t('property.accommodationTypes.filters.inactive') },
]
const toolbarActions: ContextMenuAction[] = [
  {
    label: t('property.accommodationTypes.actions.editTable'),
    icon: 'table',
    iconOnly: true,
    showArrow: true,
    value: 'edit-table',
    handler: () => {
      showEditTableDialog()
    },
  },
]
const accommodationTypeActions: ContextMenuAction[] = [
  {
    label: t('property.accommodationTypes.actions.edit'),
    icon: 'edit',
    handler: (id?: number | null) => {
      if (typeof id !== 'number') {
        return
      }

      openManage(id)
    },
  },
  {
    label: t('property.accommodationTypes.actions.delete'),
    icon: 'trash-bin',
    danger: true,
    divided: true,
    handler: (id?: number | null) => {
      if (typeof id !== 'number') {
        return
      }

      const accommodationType = accommodationTypeStore.getAccommodationTypeById(id)

      handleActionClick(id, 'accommodationType', 'delete', {
        subtitle: t('property.accommodationTypes.deleteDialog.subtitle', {
          name: accommodationType?.name ?? '',
        }),
      })
    },
  },
]

const isToolbarVisible = computed(() => {
  return (
    isLoading.value ||
    total.value > 0 ||
    search.value.trim().length > 0 ||
    searchInput.value.trim().length > 0 ||
    activeFilterCount.value > 0
  )
})

const emptyStateTitle = computed(() =>
  search.value.trim() || activeFilterCount.value > 0
    ? t('property.accommodationTypes.empty.filteredTitle')
    : t('property.accommodationTypes.empty.title'),
)

const emptyStateSubtitle = computed(() =>
  search.value.trim() || activeFilterCount.value > 0
    ? t('property.accommodationTypes.empty.filteredSubtitle')
    : t('property.accommodationTypes.empty.subtitle'),
)

watch(searchInput, (value, _oldValue, onCleanup) => {
  const timer = window.setTimeout(() => {
    search.value = value
    accommodationTypeStore.resetPage()
  }, 300)

  onCleanup(() => window.clearTimeout(timer))
})

watch(
  [() => currentProperty.value?.id, requestParams],
  () => {
    void accommodationTypeStore.fetchAccommodationTypes()
  },
  { immediate: true },
)

watch(
  () => currentProperty.value?.id,
  () => {
    createdWithoutPrice.value = null
  },
)
onUnmounted(() => {
  createdWithoutPrice.value = null
})

const setPrices = async () => {
  const type = createdWithoutPrice.value
  if (!type) return
  try {
    const plans = await listRatePlans(createApiClient(), type.property_id)
    if (createdWithoutPrice.value !== type || currentProperty.value?.id !== type.property_id) return
    const bases = plans
      .filter((plan) => plan.status === 'active' && plan.parent_rate_plan_id === null)
      .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
    const base = bases.find((plan) => plan.is_public) ?? bases[0]
    // Rate plans live on the Pricing admin page, which has its own router.
    redirectToWordPressAdminPage(
      WP_AMELIA_STAY_PRICING_PAGE,
      base ? `/plans/${base.id}/edit?step=prices&type=${type.id}` : `/plans/new?type=${type.id}`,
      { property_id: String(type.property_id) },
    )
  } catch {
    if (createdWithoutPrice.value === type)
      AmMessage({ type: 'error', message: t('ratePlans.loadFailed') })
  }
}

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  if (!order) {
    accommodationTypeStore.setSort(null)
    return
  }

  const sortOptions = ACCOMMODATION_TYPE_TABLE_SORT_MAP[prop]

  if (!sortOptions) {
    return
  }

  accommodationTypeStore.setSort(sortOptions[order])
}

const openManage = (id?: number) => {
  void router.push({
    name: MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
    params: typeof id === 'number' ? { id } : {},
  })
}

const handleAddNew = () => {
  openManage()
}
</script>

<style scoped lang="scss">
// Accommodation Types
.amst-accommodation-types {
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
