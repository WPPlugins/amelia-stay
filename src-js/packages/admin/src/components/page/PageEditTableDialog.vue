<template>
  <!-- Edit Table Dialog -->
  <AmDialog
    v-model="localModelValue"
    :title="dialogTitle"
    :subtitle="dialogSubtitle"
    width="475"
    show-close
    @open="onEditTableDialogOpen"
  >
    <!-- Fixed Columns -->
    <div
      v-for="column in localFixedColumns"
      :key="column.prop"
      class="am-flex am-align-items-center am-justify-content-between am-py-6"
    >
      <span class="regular-14">{{ column.label }}</span>
      <AmCheckbox v-model="column.visible" :disabled="column.required" />
    </div>
    <!-- /Fixed Columns -->

    <!-- Movable Columns -->
    <Draggable v-model="localEditTableColumns" item-key="prop" handle=".amst-column-drag-handle">
      <template #item="{ element }">
        <div class="am-flex am-align-items-center am-justify-content-between am-py-6">
          <div class="am-flex am-gap-4 am-align-items-center">
            <AmIcon
              class="amst-column-drag-handle am-cursor-grab"
              name="drag"
              color="var(--map-base-yankees-text-0)"
            />
            <span class="regular-14">{{ element.label }}</span>
          </div>
          <div>
            <AmCheckbox v-model="element.visible" :disabled="element.required" />
          </div>
        </div>
      </template>
    </Draggable>
    <!-- /Movable Columns -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="toolbarStore.hideEditTableDialog">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction
        :loading="isLoadingEditTable"
        @click="
          toolbarStore.saveEditTable(editTablePage, [
            ...localFixedColumns,
            ...localEditTableColumns,
          ])
        "
      >
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Edit Table Dialog -->
</template>
<script setup lang="ts">
import Draggable from 'vuedraggable'
import type { EditTableColumn, EditTablePageKeys } from '@admin/types'

interface Props {
  editTablePage: EditTablePageKeys
  fixedColumns?: string[]
}

const props = withDefaults(defineProps<Props>(), {
  fixedColumns: () => [],
})

const { t } = useI18n()

const toolbarStore = useToolbarStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const localEditTableColumns = ref<EditTableColumn[]>([])
const localFixedColumns = ref<EditTableColumn[]>([])

const localModelValue = computed({
  get() {
    return toolbarStore.editTableDialogVisible
  },
  set() {
    toolbarStore.hideEditTableDialog()
  },
})

const isLoadingEditTable = computed(() => toolbarStore.isLoadingEditTable)

const dialogTitle = computed(() => {
  const labels = {
    financeTaxesPage: t('pricing.tax.editTable.title'),
    financeTransactionsPage: t('finance.transactions.editTable.title'),
    guestsPage: t('guests.editTable.title'),
    ratePlansPage: t('ratePlans.columns'),
    bookingPoliciesPage: t('bookingPolicies.columns'),
    bookingsPage: t('bookings.editTable.title'),
    propertyAccommodationTypesPage: t('property.accommodationTypes.editTable.title'),
    propertyAmenitiesPage: t('property.amenities.editTable.title'),
    propertyAccommodationsPage: t('property.accommodations.editTable.title'),
  }

  return labels[props.editTablePage]
})

const dialogSubtitle = computed(() => {
  const labels = {
    financeTaxesPage: t('pricing.tax.editTable.subtitle'),
    financeTransactionsPage: t('finance.transactions.editTable.subtitle'),
    guestsPage: t('guests.editTable.subtitle'),
    ratePlansPage: t('ratePlans.editTableHint'),
    bookingPoliciesPage: t('bookingPolicies.editTableHint'),
    bookingsPage: t('bookings.editTable.subtitle'),
    propertyAccommodationTypesPage: t('property.accommodationTypes.editTable.subtitle'),
    propertyAmenitiesPage: t('property.amenities.editTable.subtitle'),
    propertyAccommodationsPage: t('property.accommodations.editTable.subtitle'),
  }

  return labels[props.editTablePage]
})

const onEditTableDialogOpen = () => {
  const columns: EditTableColumn[] = JSON.parse(
    JSON.stringify(windowSettings.value.pageColumnSettings[props.editTablePage] ?? []),
  )
  localFixedColumns.value = props.fixedColumns.flatMap((prop) =>
    columns.filter((column) => column.prop === prop),
  )
  localEditTableColumns.value = columns.filter(
    (column) => !props.fixedColumns.includes(column.prop),
  )
}
</script>
