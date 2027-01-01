<template>
  <!-- Accommodation Type List Tablet & Up -->
  <div>
    <AmTable
      :data="rows"
      :is-loading="props.isLoading"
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
            <!-- Number -->
            <span v-if="column.prop === 'sort_order'" class="regular-14">
              {{ t('property.accommodationTypes.values.order', { value: row.sort_order }) }}
            </span>
            <!-- /Number -->

            <!-- Name -->
            <span
              v-else-if="column.prop === 'name'"
              class="regular-14 am-flex am-align-items-center am-gap-8"
            >
              {{ row.name }}
              <!-- No Price -->
              <AmBadge v-if="row.has_price === false" color="orange" size="s">{{
                t('property.accommodationTypes.noPrice')
              }}</AmBadge>
              <!-- /No Price -->
            </span>
            <!-- /Name -->

            <!-- Code -->
            <span v-else-if="column.prop === 'code'" class="regular-14">
              {{ row.code ?? t('common.emptyValue') }}
            </span>
            <!-- /Code -->

            <!-- Beds -->
            <span v-else-if="column.prop === 'beds'" class="regular-14">
              {{ formatBeds(row, t('common.emptyValue')) }}
            </span>
            <!-- /Beds -->

            <!-- Base Occupancy -->
            <span v-else-if="column.prop === 'base_occupancy'" class="regular-14">
              {{ formatBaseOccupancy(row) }}
            </span>
            <!-- /Base Occupancy -->

            <!-- Max Occupancy -->
            <span v-else-if="column.prop === 'max_occupancy'" class="regular-14">
              {{ row.max_occupancy }}
            </span>
            <!-- /Max Occupancy -->

            <!-- Units -->
            <span v-else-if="column.prop === 'unit_count'" class="regular-14">
              {{ row.unit_count }}
            </span>
            <!-- /Units -->

            <!-- Status -->
            <AmBadge
              v-else-if="column.prop === 'status'"
              class="amst-accommodation-type-list__status-badge"
              :color="statusBadgeColor(row.status)"
            >
              {{ t(`property.accommodationTypes.values.${row.status}`) }}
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
            @click.stop="showActions(row)"
          />
          <!-- /Actions -->
        </template>
      </AmTableColumn>
    </AmTable>
  </div>
  <!-- /Accommodation Type List Tablet & Up -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, deleteAccommodationType } from '@ameliastay/shared'
import type { AccommodationTypeListItem } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'
import { formatBaseOccupancy, formatBeds, statusBadgeColor } from './accommodationTypeFormatters'

type AccommodationTypeTableRow = AccommodationTypeListItem & {
  checked?: boolean
}

interface Props {
  actions: ContextMenuAction[]
  items: AccommodationTypeListItem[]
  isLoading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  rowClick: [item: AccommodationTypeListItem]
  sort: [prop: string, order: 'asc' | 'desc' | null]
}>()

const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()
const accommodationTypeStore = useAccommodationTypeStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { currentProperty, page } = storeToRefs(accommodationTypeStore)

const isBulkDeleteLoading = shallowRef(false)
const contextMenuActionsButtonRef: Record<number, Ref<unknown | null> | undefined> = {}

const columns = computed<EditTableColumn[]>(() =>
  (windowSettings.value.pageColumnSettings.propertyAccommodationTypesPage ?? []).filter(
    (setting: EditTableColumn) => setting.visible,
  ),
)

const rows = computed<AccommodationTypeTableRow[]>(() =>
  props.items.map((accommodationType) => ({
    ...accommodationType,
    checked: false,
  })),
)

const getContextMenuButtonRef = (accommodationTypeId: number): Ref<unknown | null> => {
  if (!contextMenuActionsButtonRef[accommodationTypeId]) {
    contextMenuActionsButtonRef[accommodationTypeId] = ref(null)
  }

  return contextMenuActionsButtonRef[accommodationTypeId] as Ref<unknown | null>
}

const setContextMenuButtonRef = (accommodationTypeId: number, value: unknown) => {
  getContextMenuButtonRef(accommodationTypeId).value = value
}

const showActions = (accommodationType: AccommodationTypeTableRow) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(accommodationType.id),
    entityId: accommodationType.id,
  })
}

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  emit('sort', prop, order)
}

const handleRowClick = (row: AccommodationTypeTableRow) => {
  emit('rowClick', row)
}

const handleDeleteCheckedRows = async (selectedRows: AccommodationTypeTableRow[]) => {
  const propertyId = currentProperty.value?.id

  if (!selectedRows.length || typeof propertyId !== 'number') {
    return
  }

  try {
    isBulkDeleteLoading.value = true

    const client = createApiClient()
    const results = await Promise.all(
      selectedRows.map(async (row) => {
        try {
          await deleteAccommodationType(client, propertyId, row.id)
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
        message: t('property.accommodationTypes.messages.bulkDeleted', { count: successCount }),
        type: 'success',
      })
    }

    if (errorCount) {
      AmMessage({
        message: t('property.accommodationTypes.messages.bulkDeleteFailed', { count: errorCount }),
        type: 'error',
      })
    }

    if (successCount) {
      if (successCount >= props.items.length && page.value > 1) {
        page.value -= 1
      }

      await accommodationTypeStore.fetchAccommodationTypes()
    }
  } finally {
    isBulkDeleteLoading.value = false
  }
}
</script>

<style scoped lang="scss">
// Accommodation Type List
.amst-accommodation-type-list {
  // Status Badge
  &__status-badge {
    width: fit-content;
  }
}
</style>
