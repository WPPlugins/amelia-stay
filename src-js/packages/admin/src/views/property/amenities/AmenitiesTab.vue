<template>
  <!-- Amenities Tab -->
  <div class="amst-amenities">
    <!-- Toolbar -->
    <PageToolbar
      v-if="isToolbarVisible"
      v-model:search="searchInput"
      :actions="toolbarActions"
      :edit-table-page="editTablePage"
      :number-of-active-filters="activeFilterCount"
      :show-add-new="true"
      :show-sort="false"
      @add-new="openAddDialog"
      @clear-filters="amenityStore.clearFilters"
    >
      <template #filters>
        <AmenitiesFilters
          v-model:category-id="categoryFilter"
          v-model:is-system="systemFilter"
          :categories="categories"
          @change="amenityStore.resetPage"
        />
      </template>
    </PageToolbar>
    <!-- /Toolbar -->

    <!-- Empty State -->
    <PageEmptyState
      v-if="!isLoading && amenities.length === 0"
      :title="emptyStateTitle"
      :subtitle="emptyStateSubtitle"
    >
      <template v-if="total === 0 && !search.trim() && activeFilterCount === 0" #actionButton>
        <AmButtonAction icon-start="plus" @click="openAddDialog">
          {{ t('property.amenities.amenity') }}
        </AmButtonAction>
      </template>
    </PageEmptyState>
    <!-- /Empty State -->

    <!-- Amenity List -->
    <template v-if="amenities.length > 0 || isLoading">
      <!-- Mobile -->
      <AmenitiesListMobile
        v-if="isMobile"
        :actions="amenityActions"
        :categories="categories"
        :has-property="currentPropertyId !== null"
        :is-loading="isLoading"
        :items="amenities"
      />
      <!-- /Mobile -->

      <!-- Tablet & Up -->
      <AmenitiesTable
        v-else
        :actions="amenityActions"
        :categories="categories"
        :has-property="currentPropertyId !== null"
        :is-loading="isLoading"
        :items="amenities"
        @sort="handleSort"
      />
      <!-- /Tablet & Up -->

      <!-- Pagination -->
      <div v-show="total > 0">
        <AmPagination
          v-model:current-page="page"
          v-model:page-size="perPage"
          :total="total"
          @size-change="amenityStore.resetPage"
        />
      </div>
      <!-- /Pagination -->
    </template>
    <!-- /Amenity List -->
  </div>
  <!-- /Amenities Tab -->

  <!-- Add/Edit Dialog -->
  <AmenityFormDialog
    v-model="formDialogVisible"
    :amenity="editingAmenity"
    :categories="categories"
    :is-saving="isSaving"
    :server-name-error="serverNameError"
    @clear-server-error="serverNameError = ''"
    @save="saveAmenity"
  />
  <!-- /Add/Edit Dialog -->

  <!-- Delete Dialog -->
  <AmDialog
    v-model="deleteDialogVisible"
    :title="t('property.amenities.deleteDialog.title')"
    :subtitle="deleteDialogSubtitle"
    width="475"
    show-close
    @closed="deleteCandidateId = null"
  >
    <template #footer>
      <AmButtonAction
        priority="secondary"
        :disabled="isDeleting"
        @click="deleteDialogVisible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction priority="danger" :loading="isDeleting" @click="confirmDelete">
        {{ t('common.delete') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Delete Dialog -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type { Amenity, AmenityMutationPayload } from '@ameliastay/shared'
import { useToolbarStore } from '@admin/stores/global/toolbarStore'
import { AMENITY_TABLE_SORT_MAP, useAmenityStore } from '@admin/stores/pages/property/amenityStore'
import type { ContextMenuAction, EditTablePageKeys } from '@admin/types'
import AmenitiesFilters from './_components/AmenitiesFilters.vue'
import AmenitiesListMobile from './_components/AmenitiesListMobile.vue'
import AmenitiesTable from './_components/AmenitiesTable.vue'
import AmenityFormDialog from './_components/AmenityFormDialog.vue'

const { isMobile } = utilResponsive()
const { t } = useI18n()
const { showEditTableDialog } = useToolbarStore()

const amenityStore = useAmenityStore()
const {
  activeFilterCount,
  amenities,
  categories,
  categoryFilter,
  currentPropertyId,
  isDeleting,
  isLoading,
  isSaving,
  mutationErrorCode,
  page,
  perPage,
  requestParams,
  search,
  sort,
  systemFilter,
  total,
} = storeToRefs(amenityStore)

const searchInput = shallowRef(search.value)
const formDialogVisible = shallowRef(false)
const editingAmenity = ref<Amenity | null>(null)
const serverNameError = shallowRef('')
const deleteCandidateId = shallowRef<number | null>(null)
const deleteDialogVisible = shallowRef(false)

const editTablePage: EditTablePageKeys = 'propertyAmenitiesPage'

const toolbarActions: ContextMenuAction[] = [
  {
    label: t('property.amenities.actions.editTable'),
    icon: 'table',
    iconOnly: true,
    showArrow: true,
    value: 'edit-table',
    handler: () => showEditTableDialog(),
  },
]

const amenityActions = computed<ContextMenuAction[]>(() => {
  return [
    {
      label: t('property.amenities.actions.edit'),
      icon: 'edit',
      handler: (id?: number | null) => {
        if (typeof id === 'number') openEditDialog(id)
      },
    },
    {
      label: t('property.amenities.actions.delete'),
      icon: 'trash-bin',
      danger: true,
      divided: true,
      handler: (id?: number | null) => {
        if (typeof id !== 'number') return
        deleteCandidateId.value = id
        deleteDialogVisible.value = true
      },
    },
  ]
})

const isToolbarVisible = computed(
  () =>
    isLoading.value ||
    total.value > 0 ||
    search.value.trim().length > 0 ||
    searchInput.value.trim().length > 0 ||
    activeFilterCount.value > 0,
)

const isFiltered = computed(() => search.value.trim().length > 0 || activeFilterCount.value > 0)

const emptyStateTitle = computed(() =>
  isFiltered.value
    ? t('property.amenities.empty.filteredTitle')
    : t('property.amenities.empty.title'),
)

const emptyStateSubtitle = computed(() =>
  isFiltered.value
    ? t('property.amenities.empty.filteredSubtitle')
    : t('property.amenities.empty.subtitle'),
)

const deleteDialogSubtitle = computed(() => t('property.amenities.deleteDialog.subtitle'))

watch(searchInput, (value, _oldValue, onCleanup) => {
  const timer = window.setTimeout(() => {
    search.value = value
    amenityStore.resetPage()
  }, 300)

  onCleanup(() => window.clearTimeout(timer))
})

watch(
  requestParams,
  () => {
    void amenityStore.fetchAmenities()
  },
  { immediate: true },
)

watch(currentPropertyId, (propertyId) => {
  if (propertyId === null && sort.value?.startsWith('usage_')) {
    amenityStore.setSort(null)
  }
})

void amenityStore.fetchCategories()

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  if (!order) {
    amenityStore.setSort(null)
    return
  }

  const sortOptions = AMENITY_TABLE_SORT_MAP[prop]
  if (sortOptions) amenityStore.setSort(sortOptions[order])
}

const openAddDialog = () => {
  editingAmenity.value = null
  serverNameError.value = ''
  formDialogVisible.value = true
}

const openEditDialog = (amenityId: number) => {
  const amenity = amenityStore.getAmenityById(amenityId)
  if (!amenity || amenity.is_system) return

  editingAmenity.value = amenity
  serverNameError.value = ''
  formDialogVisible.value = true
}

const saveAmenity = async (payload: AmenityMutationPayload) => {
  const isEdit = editingAmenity.value !== null

  try {
    await amenityStore.saveAmenity(payload, editingAmenity.value?.id)
    formDialogVisible.value = false
    AmMessage({
      message: t(
        isEdit ? 'property.amenities.messages.updated' : 'property.amenities.messages.created',
      ),
      type: 'success',
    })
  } catch {
    if (mutationErrorCode.value === 'ameliastay_amenity_conflict') {
      serverNameError.value = t('property.amenities.validation.nameTaken')
      return
    }

    AmMessage({
      message: t('property.amenities.messages.saveFailed'),
      type: 'error',
    })
  }
}

const confirmDelete = async () => {
  if (typeof deleteCandidateId.value !== 'number') return

  try {
    await amenityStore.removeAmenity(deleteCandidateId.value)
    deleteDialogVisible.value = false
    AmMessage({ message: t('property.amenities.messages.deleted'), type: 'success' })
  } catch {
    const message =
      mutationErrorCode.value === 'ameliastay_amenity_in_use'
        ? t('property.amenities.messages.inUse')
        : t('property.amenities.messages.deleteFailed')
    AmMessage({ message, type: 'error' })
  }
}
</script>

<style scoped lang="scss">
// Amenities
.amst-amenities {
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
