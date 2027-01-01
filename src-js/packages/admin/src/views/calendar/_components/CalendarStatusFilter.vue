<template>
  <AmFilter
    :model-value="props.modelValue"
    type="fill"
    size="d"
    icon="check-circle"
    :searchable="false"
    clearable
    :placeholder="t('calendar.filters.status')"
    :all-selected-label="t('calendar.filters.allStatuses')"
    :options="options"
    @update:model-value="handleUpdate"
  />
</template>

<script setup lang="ts">
import type { CalendarFilterStatus } from '@admin/composables/useCalendarFilters'

const { t } = useI18n()

const props = defineProps<{
  modelValue: CalendarFilterStatus[]
}>()

const emit = defineEmits<{
  updateModelValue: [value: CalendarFilterStatus[]]
}>()

const options: Array<{ value: CalendarFilterStatus; label: string }> = [
  { value: 'confirmed', label: t('calendar.statuses.confirmed') },
  { value: 'tentative', label: t('calendar.statuses.tentative') },
  { value: 'checked_in', label: t('calendar.statuses.checkedIn') },
  { value: 'checked_out', label: t('calendar.statuses.checkedOut') },
  { value: 'cancelled', label: t('calendar.statuses.cancelled') },
  { value: 'no_show', label: t('calendar.statuses.noShow') },
  { value: 'out_of_order', label: t('calendar.statuses.outOfOrder') },
  { value: 'out_of_service', label: t('calendar.statuses.outOfService') },
]

const handleUpdate = (value: string | number | Array<string | number> | null) => {
  const statuses = value ?? []
  if (Array.isArray(statuses)) {
    emit('updateModelValue', statuses.map(String) as CalendarFilterStatus[])
  }
}
</script>

<style scoped lang="scss">
.am-filter {
  width: fit-content;
  max-width: 100%;
  min-width: 0;

  :deep(.am-filter__button) {
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
  }

  :deep(.am-filter__button__tag--with-label),
  :deep(.am-filter__button__placeholder) {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}
</style>
