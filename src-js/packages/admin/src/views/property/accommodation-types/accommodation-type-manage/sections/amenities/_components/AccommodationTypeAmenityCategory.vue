<template>
  <!-- Amenity Category -->
  <section class="amst-accommodation-type-amenity-category">
    <!-- Header -->
    <header class="amst-accommodation-type-amenity-category__header">
      <span class="medium-14">{{ props.group.category.name }}</span>
      <span class="regular-12 text-secondary">{{ summaryLabel }}</span>
    </header>
    <!-- /Header -->

    <!-- Amenities -->
    <div class="amst-accommodation-type-amenity-category__items">
      <div
        v-for="amenity in props.group.amenities"
        :key="amenity.id"
        class="amst-accommodation-type-amenity-category__item"
      >
        <AmCheckbox
          :model-value="isSelected(amenity.id)"
          @update:model-value="emit('select', amenity, Boolean($event))"
        >
          <span class="regular-14">{{ amenity.name }}</span>
        </AmCheckbox>

        <AmButtonAction
          class="amst-accommodation-type-amenity-category__featured"
          :class="{ 'is-unselected': !isSelected(amenity.id) }"
          priority="primary"
          type="ghost"
          size="xxs"
          icon-start="star"
          :icon-start-type="isFeatured(amenity.id) ? 'fill' : 'outline'"
          :disabled="!isSelected(amenity.id)"
          :aria-label="featuredActionLabel(amenity)"
          :title="featuredActionLabel(amenity)"
          :aria-pressed="isFeatured(amenity.id)"
          @click="emit('feature', amenity, !isFeatured(amenity.id))"
        />
      </div>
    </div>
    <!-- /Amenities -->
  </section>
  <!-- /Amenity Category -->
</template>

<script setup lang="ts">
import type { Amenity, AmenityAssignment } from '@ameliastay/shared'
import type { AccommodationTypeAmenityGroup } from '../useAccommodationTypeAmenitiesCatalog'

interface Props {
  assignmentsById: Map<number, AmenityAssignment>
  group: AccommodationTypeAmenityGroup
}

const { t } = useI18n()

const props = defineProps<Props>()

const emit = defineEmits<{
  feature: [amenity: Amenity, featured: boolean]
  select: [amenity: Amenity, selected: boolean]
}>()

const summaryLabel = computed(() =>
  props.group.featuredCount
    ? t('property.accommodationTypes.manage.amenities.categorySummary', {
        selected: props.group.selectedCount,
        featured: props.group.featuredCount,
      })
    : t('common.countSelected', { count: props.group.selectedCount }),
)

const isSelected = (amenityId: number): boolean => props.assignmentsById.has(amenityId)

const isFeatured = (amenityId: number): boolean =>
  props.assignmentsById.get(amenityId)?.is_featured ?? false

const featuredActionLabel = (amenity: Amenity): string =>
  t(
    isFeatured(amenity.id)
      ? 'property.accommodationTypes.manage.amenities.unfeature'
      : 'property.accommodationTypes.manage.amenities.feature',
    { name: amenity.name },
  )
</script>

<style scoped lang="scss">
// Amenity Category
.amst-accommodation-type-amenity-category {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;

  // Header
  &__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-width: 0;
  }

  // Amenities
  &__items {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 8px 16px;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  // Amenity
  &__item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-width: 0;
    min-height: 24px;

    :deep(.am-checkbox) {
      min-width: 0;
    }

    :deep(.el-checkbox__label) {
      min-width: 0;
      font-size: 14px;
      font-weight: 400;
      line-height: 20px;
    }
  }

  // Featured
  &__featured {
    flex: none;

    &.is-unselected {
      opacity: 0.3;
    }
  }
}
</style>
