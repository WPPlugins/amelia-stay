<template>
  <!-- Accommodation Type Amenities -->
  <div class="amst-accommodation-type-amenities">
    <!-- Error -->
    <p
      v-if="errors.amenity_assignments"
      class="amst-accommodation-type-amenities__error is-error regular-14"
      role="alert"
      tabindex="-1"
    >
      {{ errors.amenity_assignments }}
    </p>
    <!-- /Error -->

    <!-- Catalog Loading -->
    <AmSkeleton v-if="isLoading" class="amst-accommodation-type-amenities__skeleton">
      <template #template>
        <div class="amst-accommodation-type-amenities__skeleton-layout">
          <!-- Search And Category -->
          <div class="amst-accommodation-type-amenities__skeleton-search-and-category">
            <div class="amst-accommodation-type-amenities__skeleton-search-row">
              <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-control" />
              <AmSkeletonItem
                class="amst-accommodation-type-amenities__skeleton-control amst-accommodation-type-amenities__skeleton-copy"
              />
            </div>

            <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-control" />
          </div>
          <!-- /Search And Category -->

          <!-- Summary -->
          <div class="amst-accommodation-type-amenities__skeleton-summary">
            <div class="amst-accommodation-type-amenities__skeleton-summary-group">
              <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-checkbox" />
              <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-summary-label" />
            </div>
            <div
              class="amst-accommodation-type-amenities__skeleton-summary-group amst-accommodation-type-amenities__skeleton-summary-group--end"
            >
              <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-selected" />
              <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-featured" />
            </div>
          </div>
          <!-- /Summary -->

          <!-- Categories -->
          <div class="amst-accommodation-type-amenities__skeleton-categories">
            <section
              v-for="category in 2"
              :key="category"
              class="amst-accommodation-type-amenities__skeleton-category"
            >
              <div class="amst-accommodation-type-amenities__skeleton-category-header">
                <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-title" />
                <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-count" />
              </div>
              <div class="amst-accommodation-type-amenities__skeleton-items">
                <div
                  v-for="amenity in 4"
                  :key="amenity"
                  class="amst-accommodation-type-amenities__skeleton-item"
                >
                  <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-checkbox" />
                  <AmSkeletonItem
                    class="amst-accommodation-type-amenities__skeleton-amenity-label"
                  />
                  <AmSkeletonItem class="amst-accommodation-type-amenities__skeleton-star" />
                </div>
              </div>
            </section>
          </div>
          <!-- /Categories -->
        </div>
      </template>
    </AmSkeleton>
    <!-- /Catalog Loading -->

    <!-- Catalog Error -->
    <div v-else-if="error" class="amst-accommodation-type-amenities__state">
      <span class="regular-14 text-secondary">
        {{ t('property.accommodationTypes.manage.amenities.loadFailed') }}
      </span>
      <AmButtonAction priority="secondary" type="border" size="s" @click="loadCatalog">
        {{ t('property.accommodationTypes.manage.amenities.retry') }}
      </AmButtonAction>
    </div>
    <!-- /Catalog Error -->

    <template v-else>
      <!-- Search And Category -->
      <div class="amst-accommodation-type-amenities__search-and-category">
        <!-- Search And Copy -->
        <div class="amst-accommodation-type-amenities__search-row">
          <AmSearch
            v-model="search"
            :placeholder="t('property.accommodationTypes.manage.amenities.search')"
            :should-collapse-on-mobile="false"
          />
          <AmButtonAction
            priority="secondary"
            type="border"
            icon-start="copy"
            :icon-only="isMobile"
            :aria-label="t('property.accommodationTypes.manage.amenities.copy')"
            :title="t('property.accommodationTypes.manage.amenities.copy')"
            @click="openCopyDialog"
          >
            <template v-if="!isMobile">
              {{ t('property.accommodationTypes.manage.amenities.copy') }}
            </template>
          </AmButtonAction>
        </div>
        <!-- /Search And Copy -->

        <!-- Category Filter -->
        <AmSelect
          v-model="categoryFilterValue"
          class="amst-accommodation-type-amenities__category"
          :clearable="selectedCategoryId !== null"
          @clear="clearCategoryFilter"
        >
          <AmOption
            value="all"
            :label="t('property.accommodationTypes.manage.amenities.allCategories')"
          />
          <AmOption
            v-for="category in sortedCategories"
            :key="category.id"
            :value="category.id"
            :label="category.name"
          />
        </AmSelect>
        <!-- /Category Filter -->
      </div>
      <!-- /Search And Category -->

      <!-- Summary -->
      <div class="amst-accommodation-type-amenities__summary">
        <AmCheckbox v-model="showSelectedOnly">
          <span class="regular-14">
            {{ t('property.accommodationTypes.manage.amenities.showSelectedOnly') }}
          </span>
        </AmCheckbox>
        <span class="regular-12 text-secondary">
          {{ t('common.countSelected', { count: form.amenity_assignments.length }) }}
        </span>
        <AmBadge color="primary" size="s">
          {{
            t('property.accommodationTypes.manage.amenities.featuredCount', {
              count: featuredAmenityCount,
            })
          }}
        </AmBadge>
      </div>
      <!-- /Summary -->

      <!-- Categories -->
      <div v-if="groups.length" class="amst-accommodation-type-amenities__categories">
        <AccommodationTypeAmenityCategory
          v-for="group in groups"
          :key="group.category.id"
          :assignments-by-id="assignmentsById"
          :group="group"
          @select="handleSelect"
          @feature="handleFeature"
        />
      </div>
      <!-- /Categories -->

      <!-- Empty Filter -->
      <div v-else class="amst-accommodation-type-amenities__state">
        <span class="regular-14 text-secondary">
          {{ t('property.accommodationTypes.manage.amenities.noResults') }}
        </span>
      </div>
      <!-- /Empty Filter -->
    </template>

    <AccommodationTypeAmenitiesCopyDialog
      v-model="copyDialogVisible"
      :sources="copySources"
      :is-loading-sources="isLoadingCopySources"
      :is-copying="isCopying"
      @copy="copyAmenities"
    />
  </div>
  <!-- /Accommodation Type Amenities -->
</template>

<script setup lang="ts">
import { createApiClient, getAccommodationType } from '@ameliastay/shared'
import type { AccommodationTypeListItem, Amenity } from '@ameliastay/shared'
import { AmMessage } from 'amelia-booking-ui'
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'
import { useAccommodationTypeStore } from '@admin/stores/pages/property/accommodationTypeStore'
import AccommodationTypeAmenityCategory from './_components/AccommodationTypeAmenityCategory.vue'
import AccommodationTypeAmenitiesCopyDialog from './_components/AccommodationTypeAmenitiesCopyDialog.vue'
import { useAccommodationTypeAmenitiesCatalog } from './useAccommodationTypeAmenitiesCatalog'

const { t } = useI18n()
const { isMobile } = utilResponsive()

const accommodationTypeManageStore = useAccommodationTypeManageStore()
const accommodationTypeStore = useAccommodationTypeStore()
const { currentAccommodationType, currentProperty, errors, featuredAmenityCount, form } =
  storeToRefs(accommodationTypeManageStore)

const {
  assignmentsById,
  error,
  groups,
  isLoading,
  loadCatalog,
  search,
  selectedCategoryId,
  showSelectedOnly,
  sortedCategories,
} = useAccommodationTypeAmenitiesCatalog()

const copyDialogVisible = shallowRef(false)
const copySources = ref<AccommodationTypeListItem[]>([])
const isLoadingCopySources = shallowRef(false)
const isCopying = shallowRef(false)

const categoryFilterValue = computed<string | number>({
  get: () => selectedCategoryId.value ?? 'all',
  set: (value) => {
    selectedCategoryId.value = typeof value === 'number' ? value : null
  },
})

const clearCategoryFilter = () => {
  selectedCategoryId.value = null
}

const handleSelect = (amenity: Amenity, selected: boolean) => {
  accommodationTypeManageStore.setAmenitySelected(amenity.id, selected, amenity.slug)
}

const handleFeature = (amenity: Amenity, featured: boolean) => {
  const result = accommodationTypeManageStore.setAmenityFeatured(amenity.id, featured)

  if (result !== 'limit_reached') {
    return
  }

  AmMessage({
    message: t('property.accommodationTypes.manage.amenities.featuredLimitReached'),
    type: 'warning',
  })
}

const openCopyDialog = async () => {
  copyDialogVisible.value = true
  isLoadingCopySources.value = true

  try {
    const sources = await accommodationTypeStore.fetchAccommodationTypesForReorder()
    copySources.value = sources.filter((source) => source.id !== currentAccommodationType.value?.id)
  } catch (caught) {
    copySources.value = []
    console.error(caught)
    AmMessage({
      message: t('property.accommodationTypes.manage.amenities.copyFailed'),
      type: 'error',
    })
  } finally {
    isLoadingCopySources.value = false
  }
}

const copyAmenities = async (sourceId: number) => {
  if (!currentProperty.value?.id) {
    return
  }

  isCopying.value = true

  try {
    const source = await getAccommodationType(createApiClient(), currentProperty.value.id, sourceId)
    accommodationTypeManageStore.replaceAmenityAssignments(source.amenity_assignments)
    copyDialogVisible.value = false
  } catch (caught) {
    console.error(caught)
    AmMessage({
      message: t('property.accommodationTypes.manage.amenities.copyFailed'),
      type: 'error',
    })
  } finally {
    isCopying.value = false
  }
}
</script>

<style scoped lang="scss">
// Accommodation Type Amenities
.amst-accommodation-type-amenities {
  display: flex;
  flex-direction: column;
  gap: 24px;
  width: 100%;
  min-width: 0;
  padding-bottom: 8px;

  // Error
  &__error {
    margin: 0;
    color: var(--map-status-error-symbol-1);
  }

  // Search And Category
  &__search-and-category {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
    min-width: 0;

    // Tablet & Up
    @include tablet-and-up {
      gap: 16px;
    }
  }

  // Search Row
  &__search-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 40px;
    gap: 16px;
    min-width: 0;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: minmax(0, 1fr) auto;
    }

    :deep(.am-search) {
      max-width: none;
    }
  }

  // Category
  &__category {
    width: 100%;
  }

  // Summary
  &__summary {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 24px;

    > :first-child {
      flex: 1;
      min-width: 0;
    }

    > .regular-12 {
      white-space: nowrap;
    }

    :deep(.el-checkbox__label) {
      font-size: 14px;
      font-weight: 400;
      line-height: 20px;
    }
  }

  // Categories
  &__categories {
    display: flex;
    flex-direction: column;
    gap: 32px;
    width: 100%;
    min-width: 0;
  }

  // State
  &__state {
    display: flex;
    min-height: 160px;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 16px;
    text-align: center;
  }

  // Skeleton
  &__skeleton {
    width: 100%;
  }

  &__skeleton-layout {
    display: flex;
    flex-direction: column;
    gap: 24px;
    width: 100%;
    min-width: 0;
  }

  &__skeleton-search-and-category {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
    min-width: 0;

    // Tablet & Up
    @include tablet-and-up {
      gap: 16px;
    }
  }

  &__skeleton-search-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 40px;
    gap: 16px;
    min-width: 0;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: minmax(0, 1fr) 224px;
    }
  }

  &__skeleton-control {
    width: 100%;
    height: 40px;
  }

  &__skeleton-copy {
    width: 40px;

    // Tablet & Up
    @include tablet-and-up {
      width: 224px;
    }
  }

  &__skeleton-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 24px;
  }

  &__skeleton-summary-group {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;

    &--end {
      justify-content: flex-end;
    }
  }

  &__skeleton-checkbox {
    width: 16px;
    height: 16px;
    flex: none;
  }

  &__skeleton-summary-label {
    width: 116px;
    height: 16px;
  }

  &__skeleton-selected {
    width: 64px;
    height: 14px;
  }

  &__skeleton-star {
    width: 20px;
    height: 20px;
    flex: none;
  }

  &__skeleton-featured {
    width: 88px;
    height: 20px;
  }

  &__skeleton-categories {
    display: flex;
    flex-direction: column;
    gap: 32px;
    width: 100%;
    min-width: 0;
  }

  &__skeleton-category {
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-width: 0;
  }

  &__skeleton-category-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }

  &__skeleton-title {
    width: 152px;
    height: 16px;
  }

  &__skeleton-count {
    width: 72px;
    height: 14px;
  }

  &__skeleton-items {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 8px 16px;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  &__skeleton-item {
    display: grid;
    grid-template-columns: 16px minmax(0, 1fr) 20px;
    align-items: center;
    gap: 8px;
    min-width: 0;
    min-height: 24px;
  }

  &__skeleton-amenity-label {
    width: min(144px, 75%);
    height: 16px;
  }

  &__skeleton-item:nth-child(2n) &__skeleton-amenity-label {
    width: min(112px, 65%);
  }
}
</style>
