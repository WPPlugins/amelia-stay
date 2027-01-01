<template>
  <!-- Accommodation Type Drawer -->
  <AmDrawer
    v-if="drawerAccommodationType"
    v-model="localModelValue"
    :title="t('property.accommodationTypes.drawer.title')"
    class="amst-accommodation-type-drawer"
    @closed="accommodationTypeStore.closeDrawer"
  >
    <!-- Header Actions -->
    <template #headerActions>
      <AmButtonAction
        ref="headerActionsButtonRef"
        icon-start="dots"
        type="ghost"
        priority="secondary"
        :size="isMobile ? 'l' : 's'"
        @click="handleOpenContextMenu"
      />
    </template>
    <!-- /Header Actions -->

    <!-- Content -->
    <div class="amst-accommodation-type-drawer__content am-flex am-flex-direction-column">
      <!-- Profile -->
      <DrawerSection>
        <!-- Profile Header -->
        <div
          class="amst-accommodation-type-drawer__profile-header am-flex am-align-items-center am-justify-content-between am-gap-12"
        >
          <!-- Profile Header Content -->
          <span class="amst-accommodation-type-drawer__name medium-18 am-text-cut">
            {{ drawerAccommodationType.name }}
          </span>
          <!-- /Profile Header Content -->

          <!-- Profile Status Skeleton -->
          <template v-if="isLoadingDrawer">
            <AmSkeletonItem class="amst-accommodation-type-drawer__status-skeleton" />
          </template>
          <!-- /Profile Status Skeleton -->

          <!-- Profile Status -->
          <div v-else class="am-flex am-align-items-center am-gap-8">
            <AmBadge
              class="amst-accommodation-type-drawer__status"
              :color="statusBadgeColor(drawerAccommodationType.status)"
            >
              {{ t(`property.accommodationTypes.values.${drawerAccommodationType.status}`) }}
            </AmBadge>
            <!-- No Price -->
            <AmBadge v-if="drawerAccommodationType.has_price === false" color="orange" size="d">{{
              t('property.accommodationTypes.noPrice')
            }}</AmBadge>
            <!-- /No Price -->
          </div>
          <!-- /Profile Status -->
        </div>
        <!-- /Profile Header -->

        <!-- Profile Skeleton -->
        <AmSkeleton
          v-if="isLoadingDrawer"
          class="amst-accommodation-type-drawer__rows amst-accommodation-type-drawer__rows-skeleton"
        >
          <template #template>
            <div v-for="item in 7" :key="item" class="amst-accommodation-type-drawer__row-skeleton">
              <AmSkeletonItem class="amst-accommodation-type-drawer__row-label-skeleton" />
              <AmSkeletonItem class="amst-accommodation-type-drawer__row-value-skeleton" />
            </div>
          </template>
        </AmSkeleton>
        <!-- /Profile Skeleton -->

        <!-- Profile Rows -->
        <div
          v-else
          class="amst-accommodation-type-drawer__rows am-flex am-flex-direction-column am-gap-4"
        >
          <div
            v-for="row in summaryRows"
            :key="row.label"
            class="amst-accommodation-type-drawer__row"
          >
            <span class="amst-accommodation-type-drawer__row-label regular-14 text-secondary">
              {{ row.label }}
            </span>
            <span class="amst-accommodation-type-drawer__row-value regular-14">
              {{ row.value }}
            </span>
          </div>
        </div>
        <!-- /Profile Rows -->
      </DrawerSection>
      <!-- /Profile -->

      <!-- Amenities Skeleton -->
      <DrawerSection v-if="isLoadingDrawer">
        <section
          class="amst-accommodation-type-drawer__section am-flex am-flex-direction-column am-gap-12"
        >
          <AmSkeleton class="amst-accommodation-type-drawer__section-skeleton">
            <template #template>
              <div
                class="amst-accommodation-type-drawer__section-header am-flex am-align-items-center am-gap-8"
              >
                <AmSkeletonItem class="amst-accommodation-type-drawer__icon-skeleton" />
                <AmSkeletonItem class="amst-accommodation-type-drawer__section-title-skeleton" />
              </div>
              <div class="amst-accommodation-type-drawer__chips">
                <AmSkeletonItem
                  v-for="item in 6"
                  :key="item"
                  class="amst-accommodation-type-drawer__chip-skeleton"
                />
              </div>
            </template>
          </AmSkeleton>
        </section>
      </DrawerSection>
      <!-- /Amenities Skeleton -->

      <!-- Amenities -->
      <DrawerSection v-else-if="amenityLabels.length">
        <section
          class="amst-accommodation-type-drawer__section am-flex am-flex-direction-column am-gap-12"
        >
          <!-- Amenities Header -->
          <div
            class="amst-accommodation-type-drawer__section-header am-flex am-align-items-center am-gap-8"
          >
            <AmIcon name="filter" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">
              {{ t('property.accommodationTypes.drawer.amenities') }}
            </span>
          </div>
          <!-- /Amenities Header -->

          <!-- Amenity Chips -->
          <div class="amst-accommodation-type-drawer__chips">
            <AmBadge v-for="amenity in amenityLabels" :key="amenity" color="dusk" size="s">
              {{ amenity }}
            </AmBadge>
          </div>
          <!-- /Amenity Chips -->
        </section>
      </DrawerSection>
      <!-- /Amenities -->

      <!-- Photos Skeleton -->
      <DrawerSection v-if="isLoadingDrawer">
        <section
          class="amst-accommodation-type-drawer__section am-flex am-flex-direction-column am-gap-12"
        >
          <AmSkeleton class="amst-accommodation-type-drawer__section-skeleton">
            <template #template>
              <div
                class="amst-accommodation-type-drawer__section-header am-flex am-align-items-center am-gap-8"
              >
                <AmSkeletonItem class="amst-accommodation-type-drawer__icon-skeleton" />
                <AmSkeletonItem class="amst-accommodation-type-drawer__section-title-skeleton" />
              </div>
              <div class="amst-accommodation-type-drawer__photos">
                <AmSkeletonItem class="amst-accommodation-type-drawer__cover" />
                <div class="amst-accommodation-type-drawer__thumbnail-grid">
                  <AmSkeletonItem
                    v-for="item in isMobile ? 3 : 4"
                    :key="item"
                    class="amst-accommodation-type-drawer__thumbnail-item"
                  />
                </div>
              </div>
            </template>
          </AmSkeleton>
        </section>
      </DrawerSection>
      <!-- /Photos Skeleton -->

      <!-- Photos -->
      <DrawerSection v-else-if="photoItems.length">
        <section
          class="amst-accommodation-type-drawer__section am-flex am-flex-direction-column am-gap-12"
        >
          <!-- Photos Header -->
          <div
            class="amst-accommodation-type-drawer__section-header am-flex am-align-items-center am-gap-8"
          >
            <AmIcon name="image-gallery" type="line" color="var(--map-base-danube-symbol-2)" />
            <span class="medium-14">
              {{ t('property.accommodationTypes.drawer.photos') }}
            </span>
          </div>
          <!-- /Photos Header -->

          <!-- Photo Grid -->
          <div class="amst-accommodation-type-drawer__photos">
            <div class="amst-accommodation-type-drawer__cover">
              <AmImage
                class="amst-accommodation-type-drawer__image"
                :src="coverPhoto?.url"
                :alt="coverPhoto?.alt"
                :preview-src-list="photoPreviewUrls"
                :initial-index="0"
                :preview-teleported="true"
                fit="cover"
              />
              <span class="amst-accommodation-type-drawer__cover-label medium-10">
                {{ t('property.accommodationTypes.drawer.cover') }}
              </span>
            </div>

            <div
              v-if="thumbnailPhotos.length"
              class="amst-accommodation-type-drawer__thumbnail-grid"
            >
              <!-- Thumbnail -->
              <div
                v-for="(photo, index) in thumbnailPhotos"
                :key="photo.url"
                class="amst-accommodation-type-drawer__thumbnail-item"
              >
                <AmImage
                  class="amst-accommodation-type-drawer__thumbnail"
                  :src="photo.url"
                  :alt="photo.alt"
                  :preview-src-list="photoPreviewUrls"
                  :initial-index="index + 1"
                  :preview-teleported="true"
                  fit="cover"
                />

                <!-- Overflow Count -->
                <span
                  v-if="index === thumbnailPhotos.length - 1 && photoOverflowCount > 0"
                  class="amst-accommodation-type-drawer__photo-overflow medium-18"
                >
                  +{{ photoOverflowCount }}
                </span>
                <!-- /Overflow Count -->
              </div>
              <!-- /Thumbnail -->
            </div>
          </div>
          <!-- /Photo Grid -->
        </section>
      </DrawerSection>
      <!-- /Photos -->
    </div>
    <!-- /Content -->
  </AmDrawer>
  <!-- /Accommodation Type Drawer -->
</template>

<script setup lang="ts">
import type { AccommodationTypeDetail } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction } from '@admin/types'
import { formatBeds, statusBadgeColor } from './accommodationTypeFormatters'

type SummaryRow = {
  label: string
  value: string
}

type PhotoItem = {
  url: string
  alt: string
}

type LooseRecord = Record<string, unknown>

const props = defineProps<{
  actions: ContextMenuAction[]
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const { isMobile } = utilResponsive()
const { formatRoomSizeValue, getRoomSizeUnit } = utilRoomSize()
const { openContextMenu } = useContextMenuStore()
const { t } = useI18n()

const accommodationTypeStore = useAccommodationTypeStore()
const { drawerAccommodationType, isLoadingDrawer } = storeToRefs(accommodationTypeStore)
const headerActionsButtonRef = ref()

const localModelValue = computed({
  get: () => props.modelValue,
  set: (value: boolean) => {
    emit('update:modelValue', value)
  },
})

const fallback = computed(() => t('common.emptyValue'))

const isLooseRecord = (value: unknown): value is LooseRecord =>
  typeof value === 'object' && value !== null && !Array.isArray(value)

const readableString = (value: unknown): string => {
  if (typeof value !== 'string') {
    return ''
  }

  return value.trim()
}

const recordString = (record: LooseRecord, keys: string[]): string => {
  const match = keys.map((key) => readableString(record[key])).find((value) => value.length > 0)

  return match ?? ''
}

const formatAmenityLabel = (value: string): string =>
  value
    .replace(/[-_]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
    .replace(/\b\w/g, (character) => character.toUpperCase())

const translatedAmenityLabel = (value: string): string => {
  const slug = value.trim()

  if (!slug) {
    return ''
  }

  const translationKey = `property.accommodationTypes.amenityLabels.${slug}`
  const translated = t(translationKey)

  return translated === translationKey ? formatAmenityLabel(slug) : translated
}

const formatPersonCount = (count: number, singularKey: string, pluralKey: string): string => {
  const key = count === 1 ? singularKey : pluralKey

  return t(key, { count })
}

const formatAdultChildCount = (adults: number, children: number): string => {
  const adultLabel = formatPersonCount(
    adults,
    'property.accommodationTypes.drawer.adult',
    'property.accommodationTypes.drawer.adults',
  )

  if (children <= 0) {
    return adultLabel
  }

  const childLabel = formatPersonCount(
    children,
    'property.accommodationTypes.drawer.child',
    'property.accommodationTypes.drawer.children',
  )

  return t('property.accommodationTypes.drawer.adultsChildren', {
    adults: adultLabel,
    children: childLabel,
  })
}

const formatBaseOccupancyLabel = (accommodationType: AccommodationTypeDetail): string => {
  const adults = accommodationType.base_occupancy_adults ?? accommodationType.base_occupancy
  const children = accommodationType.base_occupancy_children ?? 0

  return formatAdultChildCount(adults, children)
}

const formatMaxOccupancyLabel = (accommodationType: AccommodationTypeDetail): string =>
  formatAdultChildCount(accommodationType.max_adults, accommodationType.max_children)

const formatSize = (accommodationType: AccommodationTypeDetail): string => {
  if (accommodationType.size_sqm === null) {
    return fallback.value
  }

  const roomSizeUnit = getRoomSizeUnit()

  return t(`property.accommodationTypes.drawer.sizeValue.${roomSizeUnit}`, {
    value: formatRoomSizeValue(accommodationType.size_sqm),
  })
}

const formatDescription = (accommodationType: AccommodationTypeDetail): string =>
  accommodationType.description?.trim() ||
  accommodationType.short_description?.trim() ||
  fallback.value

const summaryRows = computed<SummaryRow[]>(() => {
  if (!drawerAccommodationType.value) {
    return []
  }

  return [
    {
      label: t('property.accommodationTypes.drawer.code'),
      value: drawerAccommodationType.value.code ?? fallback.value,
    },
    {
      label: t('property.accommodationTypes.drawer.beds'),
      value: formatBeds(drawerAccommodationType.value, fallback.value),
    },
    {
      label: t('property.accommodationTypes.drawer.baseOccupancy'),
      value: formatBaseOccupancyLabel(drawerAccommodationType.value),
    },
    {
      label: t('property.accommodationTypes.drawer.maxOccupancy'),
      value: formatMaxOccupancyLabel(drawerAccommodationType.value),
    },
    {
      label: t('property.accommodationTypes.drawer.units'),
      value: String(drawerAccommodationType.value.unit_count),
    },
    {
      label: t('property.accommodationTypes.drawer.size'),
      value: formatSize(drawerAccommodationType.value),
    },
    {
      label: t('property.accommodationTypes.drawer.description'),
      value: formatDescription(drawerAccommodationType.value),
    },
  ]
})

const amenityLabels = computed<string[]>(() => {
  if (!drawerAccommodationType.value) {
    return []
  }

  const labels = drawerAccommodationType.value.amenities
    .map((amenity) => {
      if (typeof amenity === 'string') {
        return translatedAmenityLabel(readableString(amenity))
      }

      if (isLooseRecord(amenity)) {
        return translatedAmenityLabel(recordString(amenity, ['label', 'name', 'title']))
      }

      return ''
    })
    .filter((label) => label.length > 0)

  return Array.from(new Set(labels))
})

const isUsablePhotoUrl = (value: unknown): value is string => {
  const url = readableString(value)

  return /^(https?:\/\/|\/|data:image\/|blob:)/.test(url)
}

const photoItems = computed<PhotoItem[]>(() => {
  if (!drawerAccommodationType.value) {
    return []
  }

  return drawerAccommodationType.value.photos.flatMap((photo, index) => {
    const url = [photo.url, photo.thumbnail_url].find(isUsablePhotoUrl)

    if (!url) {
      return []
    }

    const alt = photo.alt || photo.caption || ''

    return [
      {
        url: url.trim(),
        alt:
          alt ||
          t('property.accommodationTypes.drawer.photoAlt', {
            number: index + 1,
          }),
      },
    ]
  })
})

const coverPhoto = computed(() => photoItems.value[0] ?? null)

const visiblePhotoLimit = computed(() => (isMobile.value ? 4 : 5))

const thumbnailPhotos = computed(() => photoItems.value.slice(1, visiblePhotoLimit.value))

const photoOverflowCount = computed(() =>
  Math.max(photoItems.value.length - visiblePhotoLimit.value, 0),
)

const photoPreviewUrls = computed(() => photoItems.value.map((photo) => photo.url))

const handleOpenContextMenu = () => {
  if (!drawerAccommodationType.value) {
    return
  }

  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: headerActionsButtonRef,
    entityId: drawerAccommodationType.value.id,
    popperBackground: 'level-1-foreground',
  })
}
</script>

<style scoped lang="scss">
// Accommodation Type Drawer
.amst-accommodation-type-drawer {
  // Content
  &__content {
    align-items: stretch;
  }

  // Profile Header
  &__profile-header {
    min-width: 0;
  }

  // Name
  &__name {
    min-width: 0;
  }

  // Status
  &__status {
    width: fit-content;
  }

  // Status Skeleton
  &__status-skeleton {
    flex: 0 0 52px;
    width: 52px;
    height: 20px;
    border-radius: 10px;
  }

  // Rows
  &__rows {
    min-width: 0;
  }

  // Rows Skeleton
  &__rows-skeleton {
    gap: 4px;
  }

  // Row
  &__row {
    display: grid;
    grid-template-columns: minmax(112px, 40%) minmax(0, 1fr);
    gap: 12px;
    align-items: start;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: minmax(138px, 36%) minmax(0, 1fr);
    }
  }

  // Row Label
  &__row-label {
    min-width: 0;
  }

  // Row Value
  &__row-value {
    min-width: 0;
    text-align: right;
    overflow-wrap: anywhere;
  }

  // Row Skeleton
  &__row-skeleton {
    display: grid;
    grid-template-columns: minmax(112px, 40%) minmax(0, 1fr);
    gap: 12px;
    align-items: center;
    min-height: 20px;

    &:nth-child(2n) {
      .amst-accommodation-type-drawer__row-label-skeleton {
        width: 48%;
      }

      .amst-accommodation-type-drawer__row-value-skeleton {
        width: 92%;
      }
    }

    &:nth-child(3n) {
      .amst-accommodation-type-drawer__row-label-skeleton {
        width: 72%;
      }

      .amst-accommodation-type-drawer__row-value-skeleton {
        width: 64%;
      }
    }

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: minmax(138px, 36%) minmax(0, 1fr);
    }
  }

  // Row Label Skeleton
  &__row-label-skeleton {
    width: 64%;
    height: 16px;
  }

  // Row Value Skeleton
  &__row-value-skeleton {
    justify-self: end;
    width: 78%;
    height: 16px;

    .amst-accommodation-type-drawer__row-skeleton:nth-child(4n) & {
      width: 48%;
    }

    .amst-accommodation-type-drawer__row-skeleton:nth-child(5n) & {
      width: 86%;
    }
  }

  // Section Header
  &__section-header {
    min-width: 0;
  }

  // Section Skeleton
  &__section-skeleton {
    gap: 12px;
  }

  // Icon Skeleton
  &__icon-skeleton {
    width: 24px;
    height: 24px;
    border-radius: 6px;
  }

  // Section Title Skeleton
  &__section-title-skeleton {
    width: 92px;
    height: 16px;
  }

  // Chips
  &__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: flex-start;
  }

  // Chip Skeleton
  &__chip-skeleton {
    width: 60px;
    height: 20px;
    border-radius: 10px;

    &:nth-child(2) {
      width: 80px;
    }

    &:nth-child(3) {
      width: 100px;
    }

    &:nth-child(4) {
      width: 120px;
    }

    &:nth-child(5) {
      width: 70px;
    }

    &:nth-child(6) {
      width: 96px;
    }
  }

  // Photos
  &__photos {
    display: grid;
    gap: 8px;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: 304px 208px;
    }
  }

  // Cover
  &__cover {
    position: relative;
    height: 140px;
    min-height: 140px;
    overflow: hidden;
    border-radius: 6px;
    background: var(--map-base-danube-fill--3);

    // Tablet & Up
    @include tablet-and-up {
      width: 304px;
      height: 208px;
      min-height: 208px;
    }
  }

  // Image
  &__image {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 140px;

    // Tablet & Up
    @include tablet-and-up {
      min-height: 208px;
    }

    // Inner
    :deep(.el-image__inner) {
      width: 100%;
      height: 100%;
    }
  }

  // Cover Label
  &__cover-label {
    position: absolute;
    left: 8px;
    bottom: 8px;
    padding: 2px 6px;
    border-radius: 4px;
    color: var(--theme-wb);
    background: var(--theme-bw-o90);
  }

  // Thumbnail Grid
  &__thumbnail-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;

    // Tablet & Up
    @include tablet-and-up {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  // Thumbnail
  &__thumbnail-item {
    position: relative;
    display: block;
    width: 100%;
    height: 93px;
    overflow: hidden;
    border-radius: 6px;
    background: var(--map-base-danube-fill--3);

    // Tablet & Up
    @include tablet-and-up {
      width: 100px;
      height: 100px;
    }
  }

  // Thumbnail
  &__thumbnail {
    display: block;
    width: 100%;
    height: 100%;

    // Inner
    :deep(.el-image__inner) {
      width: 100%;
      height: 100%;
    }
  }

  // Photo Overflow
  &__photo-overflow {
    position: absolute;
    inset: 0;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primitive-white);
    background: var(--theme-tint);
    pointer-events: none;
  }
}
</style>
