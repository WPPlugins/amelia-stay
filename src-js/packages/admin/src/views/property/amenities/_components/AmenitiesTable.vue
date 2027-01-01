<template>
  <!-- Amenities Table -->
  <div>
    <AmTable
      :data="props.items"
      :is-loading="props.isLoading"
      :skeleton-rows="10"
      :hoverable="false"
      @sort="handleSort"
    >
      <template v-for="column in columns" :key="column.prop">
        <AmTableColumn
          :prop="column.prop"
          :label="column.label"
          :width="column.width"
          :sortable="isColumnSortable(column)"
        >
          <template #default="{ row }">
            <!-- Name -->
            <span v-if="column.prop === 'name'" class="regular-14">
              {{ row.name }}
            </span>
            <!-- /Name -->

            <!-- Category -->
            <span v-else-if="column.prop === 'category'" class="regular-14">
              {{ categoryLabel(row.category_id) }}
            </span>
            <!-- /Category -->

            <!-- Type -->
            <span v-else-if="column.prop === 'type'" class="regular-14">
              {{ typeLabel(row) }}
            </span>
            <!-- /Type -->

            <!-- Usage -->
            <span v-else-if="column.prop === 'usage'" class="regular-14">
              {{ usageLabel(row) }}
            </span>
            <!-- /Usage -->
          </template>
        </AmTableColumn>
      </template>

      <AmTableColumn v-if="props.actions.length" fixed="right" type="scroll">
        <template #default="{ row }">
          <!-- Custom Amenity Actions -->
          <AmButtonAction
            v-if="!row.is_system"
            :ref="(element: unknown) => setContextMenuButtonRef(row.id, element)"
            icon-start="dots"
            type="ghost"
            priority="secondary"
            size="xs"
            @click.stop="showActions(row)"
          />
          <!-- /Custom Amenity Actions -->
        </template>
      </AmTableColumn>
    </AmTable>
  </div>
  <!-- /Amenities Table -->
</template>

<script setup lang="ts">
import type { Amenity, AmenityCategory } from '@ameliastay/shared'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'
import { useAmenityPresentation } from '../_composables/useAmenityPresentation'

interface Props {
  actions: ContextMenuAction[]
  categories: AmenityCategory[]
  hasProperty: boolean
  isLoading: boolean
  items: Amenity[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  sort: [prop: string, order: 'asc' | 'desc' | null]
}>()

const { windowSettings } = storeToRefs(useWindowSettingsStore())

const columns = computed<EditTableColumn[]>(() =>
  (windowSettings.value.pageColumnSettings.propertyAmenitiesPage ?? []).filter(
    (column: EditTableColumn) => column.visible,
  ),
)

const { categoryLabel, setContextMenuButtonRef, showActions, typeLabel, usageLabel } =
  useAmenityPresentation({
    actions: () => props.actions,
    amenities: () => props.items,
    categories: () => props.categories,
    hasProperty: () => props.hasProperty,
  })

const isColumnSortable = (column: EditTableColumn): boolean =>
  Boolean(column.sortable && (column.prop !== 'usage' || props.hasProperty))

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  emit('sort', prop, order)
}
</script>
