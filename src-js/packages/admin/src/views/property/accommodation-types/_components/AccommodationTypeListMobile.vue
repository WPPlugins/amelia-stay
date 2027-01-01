<template>
  <!-- Accommodation Type List Mobile -->
  <div class="amst-accommodation-type-list-mobile am-flex am-flex-direction-column">
    <AmSkeleton v-if="isLoading">
      <template #template>
        <div v-for="item in 10" :key="item" class="amst-accommodation-type-list-mobile__item">
          <AmSkeletonItem style="height: 66px" />
        </div>
      </template>
    </AmSkeleton>

    <template v-else>
      <div
        v-for="item in items"
        :key="item.id"
        class="amst-accommodation-type-list-mobile__item am-flex am-align-items-start am-gap-8"
        role="button"
        tabindex="0"
        @click="emit('itemClick', item)"
        @keydown.enter.self="emit('itemClick', item)"
        @keydown.space.self.prevent="emit('itemClick', item)"
      >
        <!-- Content -->
        <div
          class="amst-accommodation-type-list-mobile__item__content am-flex am-flex-direction-column am-gap-6"
        >
          <!-- Name -->
          <div class="am-flex am-align-items-center am-gap-8">
            <span class="regular-14 am-text-cut">{{ item.name }}</span>
            <!-- No Price -->
            <AmBadge v-if="item.has_price === false" color="orange" size="s">{{
              t('property.accommodationTypes.noPrice')
            }}</AmBadge>
            <!-- /No Price -->
          </div>
          <!-- /Name -->

          <!-- Meta -->
          <span class="regular-12 text-secondary am-text-cut">
            {{ metaLabel(item) }}
          </span>
          <!-- /Meta -->
        </div>
        <!-- /Content -->

        <!-- Actions -->
        <div
          class="amst-accommodation-type-list-mobile__item__action am-flex am-align-items-start am-justify-content-end"
        >
          <AmButtonAction
            v-if="props.actions.length"
            :ref="(el: unknown) => setContextMenuButtonRef(item.id, el)"
            priority="secondary"
            type="ghost"
            size="xs"
            icon-start="dots"
            @click.stop="openAccommodationTypeContextMenu(item)"
          />
        </div>
        <!-- /Actions -->
      </div>
    </template>
  </div>
  <!-- /Accommodation Type List Mobile -->
</template>

<script setup lang="ts">
import type { AccommodationTypeListItem } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction } from '@admin/types'
import { formatBeds } from './accommodationTypeFormatters'

interface Props {
  actions: ContextMenuAction[]
  items: AccommodationTypeListItem[]
  isLoading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  itemClick: [item: AccommodationTypeListItem]
}>()

const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()

const contextMenuActionsButtonRef: Record<number, Ref<unknown | null> | undefined> = {}

const getContextMenuButtonRef = (accommodationTypeId: number): Ref<unknown | null> => {
  if (!contextMenuActionsButtonRef[accommodationTypeId]) {
    contextMenuActionsButtonRef[accommodationTypeId] = ref(null)
  }

  return contextMenuActionsButtonRef[accommodationTypeId] as Ref<unknown | null>
}

const setContextMenuButtonRef = (accommodationTypeId: number, value: unknown) => {
  getContextMenuButtonRef(accommodationTypeId).value = value
}

const metaLabel = (item: AccommodationTypeListItem): string =>
  [
    formatBeds(item, t('common.emptyValue')),
    t('property.accommodationTypes.mobile.occupancy', { count: item.max_occupancy }),
    t('property.accommodationTypes.mobile.units', { count: item.unit_count }),
  ].join(' - ')

const openAccommodationTypeContextMenu = (accommodationType: AccommodationTypeListItem) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(accommodationType.id),
    entityId: accommodationType.id,
  })
}
</script>

<style scoped lang="scss">
// Accommodation Type List Mobile
.amst-accommodation-type-list-mobile {
  align-self: stretch;

  // Item
  &__item {
    margin: 0 -16px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--map-base-danube-stroke--2);
    background: var(--theme-ground-level-2-foreground);
    min-height: 66px;
    box-sizing: border-box;

    // Content
    &__content {
      flex: 1 1 auto;
      min-width: 0;
    }

    // Action
    &__action {
      align-self: flex-start;
      flex: 0 0 32px;
      width: 32px;
      min-width: 32px;
    }
  }
}
</style>
