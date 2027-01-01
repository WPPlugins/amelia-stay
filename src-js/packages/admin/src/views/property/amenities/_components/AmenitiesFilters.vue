<template>
  <!-- Amenity Filters -->
  <div class="amst-amenities-filters am-flex am-gap-8">
    <!-- Category -->
    <AmFilter
      :model-value="props.categoryId"
      size="xs"
      icon="check-circle"
      popover-width="240"
      :placeholder="t('property.amenities.filters.category')"
      clearable
      searchable
      :options="categoryOptions"
      @update:model-value="emit('update:categoryId', normalizeCategory($event))"
      @change="emit('change')"
    />
    <!-- /Category -->

    <!-- Type -->
    <AmFilter
      :model-value="typeFilterValue"
      size="xs"
      icon="settings"
      popover-width="180"
      :placeholder="t('property.amenities.filters.type')"
      clearable
      :searchable="false"
      :options="typeOptions"
      @update:model-value="emit('update:isSystem', normalizeType($event))"
      @change="emit('change')"
    />
    <!-- /Type -->
  </div>
  <!-- /Amenity Filters -->
</template>

<script setup lang="ts">
import type { AmenityCategory } from '@ameliastay/shared'

interface Props {
  categories: AmenityCategory[]
  categoryId: number | null
  isSystem: boolean | null
}

const props = defineProps<Props>()

const emit = defineEmits<{
  change: []
  'update:categoryId': [value: number | null]
  'update:isSystem': [value: boolean | null]
}>()

const { t } = useI18n()

const categoryOptions = computed(() =>
  props.categories.map((category) => ({ value: category.id, label: category.name })),
)

const typeOptions = computed(() => [
  { value: 'predefined', label: t('property.amenities.filters.predefined') },
  { value: 'custom', label: t('property.amenities.filters.custom') },
])

const typeFilterValue = computed(() => {
  if (props.isSystem === null) return null

  return props.isSystem ? 'predefined' : 'custom'
})

const normalizeCategory = (value: unknown): number | null =>
  typeof value === 'number' && value > 0 ? value : null

const normalizeType = (value: unknown): boolean | null => {
  if (value === 'predefined') return true
  if (value === 'custom') return false

  return null
}
</script>

<style scoped lang="scss">
// Amenity Filters
.amst-amenities-filters {
  width: max-content;
  min-width: max-content;
}
</style>
