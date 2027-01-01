<template>
  <!-- Accommodation Filters -->
  <div class="amst-accommodations-filters am-flex am-gap-8">
    <!-- Accommodation Type -->
    <AmFilter
      :model-value="props.typeId"
      size="xs"
      icon="key"
      popover-width="240"
      :placeholder="t('property.accommodations.filters.accommodationType')"
      clearable
      searchable
      :options="typeOptions"
      @update:model-value="emit('update:typeId', normalizeType($event))"
    />
    <!-- /Accommodation Type -->
  </div>
  <!-- /Accommodation Filters -->
</template>

<script setup lang="ts">
const props = defineProps<{
  typeId: number | null
  types: Array<{ id: number; name: string }>
}>()

const emit = defineEmits<{
  'update:typeId': [value: number | null]
}>()

const { t } = useI18n()

const typeOptions = computed(() =>
  props.types.map((type) => ({ value: type.id, label: type.name })),
)

const normalizeType = (value: unknown): number | null =>
  typeof value === 'number' && value > 0 ? value : null
</script>

<style scoped lang="scss">
// Accommodation Filters
.amst-accommodations-filters {
  width: max-content;
  min-width: max-content;
}
</style>
