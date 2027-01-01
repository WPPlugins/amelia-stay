<template>
  <!-- Amenities List Mobile -->
  <div class="amst-amenities-list-mobile am-flex am-flex-direction-column">
    <AmSkeleton v-if="props.isLoading">
      <template #template>
        <div v-for="item in 10" :key="item" class="amst-amenities-list-mobile__item">
          <AmSkeletonItem style="height: 92px" />
        </div>
      </template>
    </AmSkeleton>

    <template v-else>
      <div
        v-for="amenity in props.items"
        :key="amenity.id"
        class="amst-amenities-list-mobile__item am-flex am-align-items-start am-gap-8"
      >
        <!-- Content -->
        <div class="amst-amenities-list-mobile__content am-flex am-flex-direction-column am-gap-6">
          <span class="regular-14 am-text-cut">{{ amenity.name }}</span>
          <span class="regular-12 text-secondary am-text-cut">
            {{ categoryLabel(amenity.category_id) }}
          </span>
          <span class="regular-12 text-secondary am-text-cut">
            {{ metaLabel(amenity) }}
          </span>
        </div>
        <!-- /Content -->

        <!-- Custom Amenity Actions -->
        <div
          v-if="props.actions.length && !amenity.is_system"
          class="amst-amenities-list-mobile__action am-flex am-align-items-start am-justify-content-end"
        >
          <AmButtonAction
            :ref="(element: unknown) => setContextMenuButtonRef(amenity.id, element)"
            priority="secondary"
            type="ghost"
            size="xs"
            icon-start="dots"
            @click.stop="showActions(amenity)"
          />
        </div>
        <!-- /Custom Amenity Actions -->
      </div>
    </template>
  </div>
  <!-- /Amenities List Mobile -->
</template>

<script setup lang="ts">
import type { Amenity, AmenityCategory } from '@ameliastay/shared'
import type { ContextMenuAction } from '@admin/types'
import { useAmenityPresentation } from '../_composables/useAmenityPresentation'

interface Props {
  actions: ContextMenuAction[]
  categories: AmenityCategory[]
  hasProperty: boolean
  isLoading: boolean
  items: Amenity[]
}

const props = defineProps<Props>()

const { categoryLabel, metaLabel, setContextMenuButtonRef, showActions } = useAmenityPresentation({
  actions: () => props.actions,
  amenities: () => props.items,
  categories: () => props.categories,
  hasProperty: () => props.hasProperty,
})
</script>

<style scoped lang="scss">
// Amenities List Mobile
.amst-amenities-list-mobile {
  align-self: stretch;

  // Item
  &__item {
    margin: 0 -16px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--map-base-danube-stroke--2);
    background: var(--theme-ground-level-2-foreground);
    min-height: 92px;
    box-sizing: border-box;
  }

  // Content
  &__content {
    flex: 1 1 auto;
    min-width: 0;
  }

  // Action
  &__action {
    flex: 0 0 32px;
    width: 32px;
    min-width: 32px;
  }
}
</style>
