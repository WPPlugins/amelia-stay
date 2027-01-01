<template>
  <!-- Accommodations Tab -->
  <div class="amst-accommodations">
    <!-- Toolbar -->
    <PageToolbar
      v-if="isToolbarVisible"
      v-model:search="searchInput"
      :actions="toolbarActions"
      :edit-table-page="editTablePage"
      :mobile-filter-spacing="0"
      :number-of-active-filters="activeFilterCount"
      :show-sort="false"
      @add-new="openAddDialog(null)"
      @clear-filters="accommodationStore.clearFilters"
    >
      <template #filters>
        <AccommodationsFilters v-model:type-id="typeFilter" :types="accommodationTypes" />
      </template>
    </PageToolbar>
    <!-- /Toolbar -->

    <!-- Empty State -->
    <PageEmptyState v-if="isEmpty" :title="emptyStateTitle" :subtitle="emptyStateSubtitle">
      <template v-if="error" #actionButton>
        <AmButtonAction priority="secondary" type="border" @click="reload">
          {{ t('property.accommodations.empty.retry') }}
        </AmButtonAction>
      </template>
      <template v-else-if="!isFiltered" #actionButton>
        <AmButtonAction icon-start="plus" @click="openAddDialog(null)">
          {{ t('property.accommodations.add.title') }}
        </AmButtonAction>
      </template>
    </PageEmptyState>
    <!-- /Empty State -->

    <!-- Accommodation List -->
    <template v-else>
      <!-- Mobile -->
      <AccommodationsListMobile
        v-if="isMobile"
        :actions="rowActions"
        :collapsed="collapsedTypeIds"
        :groups="groups"
        :loading="isListLoading"
        @add="openAddDialog"
        @open="openEditById"
        @toggle="accommodationStore.toggleGroup"
      />
      <!-- /Mobile -->

      <!-- Tablet & Up -->
      <AccommodationsGroupedTable
        v-else
        :actions="rowActions"
        :collapsed="collapsedTypeIds"
        :columns="columns"
        :groups="groups"
        :loading="isListLoading"
        :sort="sort"
        @add="openAddDialog"
        @open="openEditById"
        @sort="sort = $event"
        @toggle="accommodationStore.toggleGroup"
      />
      <!-- /Tablet & Up -->
    </template>
    <!-- /Accommodation List -->
  </div>
  <!-- /Accommodations Tab -->

  <!-- Add Dialog -->
  <AccommodationAddDialog
    v-model="addDialogVisible"
    :accommodations="accommodations"
    :default-type-id="addDefaultTypeId"
    :is-saving="isSaving"
    :server-error="serverError"
    :types="accommodationTypes"
    @clear-server-error="serverError = ''"
    @save="saveNew"
  />
  <!-- /Add Dialog -->

  <!-- Edit Dialog -->
  <AccommodationEditDialog
    v-model="editDialogVisible"
    :accommodation="editingAccommodation"
    :accommodations="accommodations"
    :is-saving="isSaving"
    :server-error="serverError"
    :types="accommodationTypes"
    @clear-server-error="serverError = ''"
    @save="saveEdit"
  />
  <!-- /Edit Dialog -->

  <!-- Delete Dialog -->
  <AccommodationDeleteDialog
    v-model="deleteDialogVisible"
    :accommodation="deletingAccommodation"
    :block-count="deletingBlockCount"
    :is-deleting="isDeleting"
    @confirm="confirmDelete"
  />
  <!-- /Delete Dialog -->

  <!-- Service Period Create Dialog -->
  <CalendarServicePeriodCreateDialog
    v-if="currentPropertyId !== null"
    v-model="periodCreateVisible"
    v-model:status="periodCreateStatus"
    :accommodation-types="[]"
    :default-start-date="today"
    entry="accommodation"
    :is-saving="isSavingPeriod"
    :property-id="currentPropertyId"
    :selection="periodSelection"
    :server-error="periodError"
    @save="saveNewPeriod"
  />
  <!-- /Service Period Create Dialog -->

  <!-- Service Period Edit Dialog -->
  <CalendarRoomStatusEditDialog
    v-if="currentPropertyId !== null && periodDetail"
    v-model="periodEditVisible"
    :accommodation-type-name="periodAccommodation?.accommodation_type_name ?? ''"
    :detail="periodDetail"
    :is-saving="isSavingPeriod"
    :property-id="currentPropertyId"
    :room-name="periodAccommodation?.accommodation_number ?? ''"
    :server-error="periodError"
    :timezone="timezone"
    @save="savePeriodEdit"
  />
  <!-- /Service Period Edit Dialog -->

  <!-- Service Period End Dialog -->
  <CalendarRoomStatusOverflowActionDialog
    v-model="periodEndVisible"
    action="end"
    :loading="isSavingPeriod"
    @confirm="confirmEndPeriod"
  />
  <!-- /Service Period End Dialog -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type {
  Accommodation,
  AccommodationPatchPayload,
  AccommodationServicePeriod,
  CalendarServicePeriodCreatePayload,
  CalendarServicePeriodDrawerDetail,
  CalendarServicePeriodUpdatePayload,
} from '@ameliastay/shared'
import { useToolbarStore } from '@admin/stores/global/toolbarStore'
import { useAccommodationStore } from '@admin/stores/pages/property/accommodationStore'
import type { ContextMenuAction, EditTableColumn, EditTablePageKeys } from '@admin/types'
import CalendarRoomStatusEditDialog from '@admin/views/calendar/_components/CalendarRoomStatusEditDialog.vue'
import CalendarRoomStatusOverflowActionDialog from '@admin/views/calendar/_components/CalendarRoomStatusOverflowActionDialog.vue'
import CalendarServicePeriodCreateDialog from '@admin/views/calendar/_components/CalendarServicePeriodCreateDialog.vue'
import type { CalendarDateSelection } from '@admin/views/calendar/calendarSelection'
import { canEndCalendarRoomStatusPeriod } from '@admin/views/calendar/calendarRoomStatusDrawer'
import { DateTime } from 'luxon'
import type {
  AccommodationAddRequest,
  AccommodationServiceStatus,
} from './accommodationPresentation'
import { useAccommodationActions, type AccommodationAction } from './useAccommodationActions'
import AccommodationAddDialog from './_components/AccommodationAddDialog.vue'
import AccommodationDeleteDialog from './_components/AccommodationDeleteDialog.vue'
import AccommodationEditDialog from './_components/AccommodationEditDialog.vue'
import AccommodationsFilters from './_components/AccommodationsFilters.vue'
import AccommodationsGroupedTable from './_components/AccommodationsGroupedTable.vue'
import AccommodationsListMobile from './_components/AccommodationsListMobile.vue'

const { isMobile } = utilResponsive()
const { t } = useI18n()
const { getPropertyTimezone } = utilDateFormatter()
const { showEditTableDialog } = useToolbarStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const accommodationStore = useAccommodationStore()
const {
  accommodationTypes,
  accommodations,
  activeFilterCount,
  collapsedTypeIds,
  currentPropertyId,
  error,
  groups,
  isDeleting,
  isFiltered,
  isLoading,
  isSaving,
  isSavingPeriod,
  mutationErrorCode,
  periodError,
  search,
  sort,
  today,
  typeFilter,
} = storeToRefs(accommodationStore)

const editTablePage: EditTablePageKeys = 'propertyAccommodationsPage'

const { searchInput, isPending: isSearchPending } = useDebouncedSearch(search)

const serverError = shallowRef('')
const addDialogVisible = shallowRef(false)
const addDefaultTypeId = shallowRef<number | null>(null)
const editDialogVisible = shallowRef(false)
const editingAccommodation = ref<Accommodation | null>(null)
const deleteDialogVisible = shallowRef(false)
const deletingBlockCount = shallowRef(0)
const deletingAccommodation = ref<Accommodation | null>(null)
const periodAccommodation = ref<Accommodation | null>(null)
const periodCreateVisible = shallowRef(false)
const periodCreateStatus = shallowRef<AccommodationServiceStatus>('out_of_order')
const periodEditVisible = shallowRef(false)
const periodEndVisible = shallowRef(false)

const timezone = computed(() => getPropertyTimezone())

const toolbarActions: ContextMenuAction[] = [
  {
    label: t('property.accommodations.actions.editTable'),
    icon: 'table',
    iconOnly: true,
    showArrow: true,
    value: 'edit-table',
    handler: () => showEditTableDialog(),
  },
]

const columns = computed<EditTableColumn[]>(() =>
  (windowSettings.value.pageColumnSettings.propertyAccommodationsPage ?? []).filter(
    (column: EditTableColumn) => column.visible,
  ),
)

const activePeriod = computed<AccommodationServicePeriod | null>(() =>
  periodAccommodation.value
    ? accommodationStore.getActiveServicePeriod(periodAccommodation.value.id)
    : null,
)

const periodDetail = computed<CalendarServicePeriodDrawerDetail | null>(() =>
  activePeriod.value
    ? { period: { ...activePeriod.value, created_by_name: '' }, conflicts: [] }
    : null,
)

const periodSelection = computed<CalendarDateSelection | null>(() => {
  const accommodation = periodAccommodation.value
  if (!accommodation) return null

  return {
    accommodationId: accommodation.id,
    accommodationNumber: accommodation.accommodation_number,
    accommodationTypeId: accommodation.accommodation_type_id,
    accommodationTypeName: accommodation.accommodation_type_name ?? '',
    startDate: today.value,
    endDate: DateTime.fromISO(today.value).plus({ days: 1 }).toISODate() ?? today.value,
    startIndex: 0,
    endIndex: 0,
  }
})

const isToolbarVisible = computed(
  () =>
    isLoading.value ||
    accommodations.value.length > 0 ||
    search.value.trim().length > 0 ||
    searchInput.value.trim().length > 0 ||
    activeFilterCount.value > 0,
)

// Search filters the loaded rows in memory, so the debounce window is the only time the list
// could show rows that no longer match the box; show the loading state instead of stale rows.
const isListLoading = computed(() => isLoading.value || isSearchPending.value)

// A failed load shows an error state, never the "no accommodations yet" one.
const isEmpty = computed(
  () =>
    !isListLoading.value &&
    (error.value !== null || accommodations.value.length === 0 || groups.value.length === 0),
)

const emptyStateTitle = computed(() => {
  if (error.value) return error.value

  return isFiltered.value
    ? t('property.accommodations.empty.filteredTitle')
    : t('property.accommodations.empty.title')
})

const emptyStateSubtitle = computed(() => {
  if (error.value) return t('property.accommodations.empty.errorSubtitle')

  return isFiltered.value
    ? t('property.accommodations.empty.filteredSubtitle')
    : t('property.accommodations.empty.subtitle')
})

const propertyToday = () =>
  DateTime.now().setZone(timezone.value).toISODate() ?? DateTime.now().toISODate() ?? ''

const reload = () => {
  void accommodationStore.fetchAll(propertyToday())
}

watch(
  currentPropertyId,
  () => {
    void accommodationStore.fetchAll(propertyToday())
  },
  { immediate: true },
)

const showError = (message: string) => AmMessage({ message, type: 'error' })
const showSuccess = (message: string) => AmMessage({ message, type: 'success' })

const openAddDialog = (typeId: number | null) => {
  addDefaultTypeId.value = typeId
  serverError.value = ''
  addDialogVisible.value = true
}

const openEditDialog = (accommodation: Accommodation) => {
  editingAccommodation.value = accommodation
  serverError.value = ''
  editDialogVisible.value = true
}

const openEditById = (accommodationId: number) => {
  const accommodation = accommodationStore.getAccommodationById(accommodationId)
  if (accommodation) openEditDialog(accommodation)
}

const openEditPeriod = (accommodation: Accommodation) => {
  periodAccommodation.value = accommodation
  accommodationStore.clearPeriodError()
  periodEditVisible.value = true
}

const handleAction = (accommodation: Accommodation, action: AccommodationAction) => {
  switch (action.type) {
    case 'edit':
      openEditDialog(accommodation)
      break
    case 'set-service':
      periodAccommodation.value = accommodation
      periodCreateStatus.value = action.status
      accommodationStore.clearPeriodError()
      periodCreateVisible.value = true
      break
    case 'edit-period':
      openEditPeriod(accommodation)
      break
    case 'end-period':
      periodAccommodation.value = accommodation
      periodEndVisible.value = true
      break
    case 'delete':
      deletingAccommodation.value = accommodation
      deletingBlockCount.value = 0
      deleteDialogVisible.value = true
      break
  }
}

const { buildActions: rowActions } = useAccommodationActions(handleAction)

const mutationMessage = (fallbackKey: string) => {
  switch (mutationErrorCode.value) {
    case 'ameliastay_accommodation_in_house':
      return t('property.accommodations.messages.inHouse')
    case 'ameliastay_accommodation_not_found':
      return t('property.accommodations.messages.notFound')
    default:
      return t(fallbackKey)
  }
}

const saveNew = async (request: AccommodationAddRequest) => {
  try {
    if (request.kind === 'single') {
      await accommodationStore.addAccommodation(request.payload)
      showSuccess(t('property.accommodations.messages.createdOne'))
    } else {
      const result = await accommodationStore.addAccommodations(request.payload)
      showSuccess(
        t(
          'property.accommodations.messages.createdMany',
          { count: result.created_count },
          result.created_count,
        ),
      )
    }
    addDialogVisible.value = false
  } catch {
    if (mutationErrorCode.value === 'ameliastay_accommodation_number_conflict') {
      serverError.value = t('property.accommodations.validation.nameUnavailable')
      return
    }
    if (mutationErrorCode.value === 'ameliastay_accommodation_bulk_conflict') {
      serverError.value = t('property.accommodations.validation.namesUnavailable')
      return
    }
    showError(mutationMessage('property.accommodations.messages.saveFailed'))
  }
}

const saveEdit = async (payload: AccommodationPatchPayload) => {
  if (!editingAccommodation.value) return

  try {
    await accommodationStore.updateAccommodation(editingAccommodation.value.id, payload)
    editDialogVisible.value = false
    showSuccess(t('property.accommodations.messages.updated'))
  } catch {
    if (mutationErrorCode.value === 'ameliastay_accommodation_number_conflict') {
      serverError.value = t('property.accommodations.validation.nameUnavailable')
      return
    }
    showError(mutationMessage('property.accommodations.messages.saveFailed'))
  }
}

const confirmDelete = async (blocks: 'move' | 'delete' | null = null) => {
  const accommodation = deletingAccommodation.value
  if (!accommodation) return

  try {
    const unassigned = await accommodationStore.removeAccommodation(accommodation.id, blocks)
    deleteDialogVisible.value = false
    showSuccess(
      unassigned > 0
        ? t(
            'property.accommodations.messages.deletedWithBookings',
            { count: unassigned, name: accommodation.accommodation_number },
            unassigned,
          )
        : t('property.accommodations.messages.deleted', {
            name: accommodation.accommodation_number,
          }),
    )
  } catch {
    if (mutationErrorCode.value === 'ameliastay_accommodation_has_blocks') {
      // Keep the dialog open: staff choose what happens to the blocked dates, then confirm again.
      deletingBlockCount.value = Math.max(
        1,
        Number(accommodationStore.mutationErrorData.block_count) || 0,
      )
      return
    }
    showError(mutationMessage('property.accommodations.messages.deleteFailed'))
  }
}

const saveNewPeriod = async (payload: CalendarServicePeriodCreatePayload) => {
  try {
    await accommodationStore.createServicePeriod(payload)
    periodCreateVisible.value = false
    showSuccess(t('property.accommodations.messages.periodSaved'))
  } catch {
    // The dialog shows the server error inline.
  }
}

const savePeriodEdit = async (payload: CalendarServicePeriodUpdatePayload) => {
  if (!activePeriod.value) return

  try {
    await accommodationStore.updateServicePeriod(activePeriod.value.id, payload)
    periodEditVisible.value = false
    showSuccess(t('property.accommodations.messages.periodSaved'))
  } catch {
    // The dialog shows the server error inline.
  }
}

const confirmEndPeriod = async () => {
  const period = activePeriod.value
  if (!period || currentPropertyId.value === null) return

  try {
    // A period that started today has no past nights left to keep, so ending it removes it.
    if (canEndCalendarRoomStatusPeriod(period.start_date, period.end_date, today.value)) {
      await accommodationStore.updateServicePeriod(period.id, {
        property_id: currentPropertyId.value,
        service_status: period.service_status,
        reason: period.reason,
        notes: period.notes,
        start_date: period.start_date,
        end_date: today.value,
      })
    } else {
      await accommodationStore.deleteServicePeriod(period.id)
    }
    periodEndVisible.value = false
    showSuccess(t('property.accommodations.messages.periodEnded'))
  } catch {
    showError(periodError.value || t('property.accommodations.messages.periodSaveFailed'))
  }
}
</script>

<style scoped lang="scss">
// Accommodations
.amst-accommodations {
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
