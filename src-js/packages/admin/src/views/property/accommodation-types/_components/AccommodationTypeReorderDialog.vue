<template>
  <!-- Accommodation Type Reorder Dialog -->
  <AmDialog
    v-model="localModelValue"
    class="amst-accommodation-type-reorder-dialog"
    :title="t('property.accommodationTypes.reorderDialog.title')"
    width="475"
    destroy-on-close
    @open="onOpen"
    @closed="onClosed"
  >
    <!-- Body -->
    <div
      class="amst-accommodation-type-reorder-dialog__body am-flex am-flex-direction-column am-gap-24"
    >
      <!-- Description -->
      <div>
        <span class="regular-16 text-secondary">
          {{ t('property.accommodationTypes.reorderDialog.description') }}
        </span>
      </div>
      <!-- /Description -->

      <!-- Loading -->
      <AmSkeleton v-if="isLoadingFetch">
        <template #template>
          <div class="am-flex am-flex-direction-column am-gap-8">
            <div
              v-for="item in 4"
              :key="item"
              class="amst-accommodation-type-reorder-dialog__item amst-accommodation-type-reorder-dialog__item-skeleton"
            >
              <AmSkeletonItem class="amst-accommodation-type-reorder-dialog__drag-skeleton" />
              <div class="am-flex am-flex-direction-column am-gap-4 am-flex-1">
                <AmSkeletonItem class="amst-accommodation-type-reorder-dialog__title-skeleton" />
                <AmSkeletonItem class="amst-accommodation-type-reorder-dialog__meta-skeleton" />
              </div>
            </div>
          </div>
        </template>
      </AmSkeleton>
      <!-- /Loading -->

      <!-- Accommodation Types -->
      <Draggable
        v-else
        v-model="types"
        item-key="id"
        class="am-flex am-flex-direction-column am-gap-8"
      >
        <template #item="{ element }">
          <div
            class="amst-accommodation-type-reorder-dialog__item amst-accommodation-type-reorder-dialog__type-item"
          >
            <AmIcon name="drag" color="var(--map-base-danube-symbol-2)" />
            <div
              class="amst-accommodation-type-reorder-dialog__content am-flex am-flex-direction-column am-gap-2"
            >
              <span class="amst-accommodation-type-reorder-dialog__title regular-16">
                {{ element.name }}
              </span>
              <span class="amst-accommodation-type-reorder-dialog__meta regular-12 text-muted">
                {{ reorderMeta(element) }}
              </span>
            </div>
          </div>
        </template>
      </Draggable>
      <!-- /Accommodation Types -->
    </div>
    <!-- /Body -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="localModelValue = false">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :disabled="isLoadingFetch" :loading="isLoadingSave" @click="onSave">
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Accommodation Type Reorder Dialog -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type { AccommodationTypeListItem } from '@ameliastay/shared'
import Draggable from 'vuedraggable'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const accommodationTypeStore = useAccommodationTypeStore()

const isLoadingFetch = shallowRef(false)
const isLoadingSave = shallowRef(false)
const types = ref<AccommodationTypeListItem[]>([])

const localModelValue = computed({
  get() {
    return props.modelValue
  },
  set(value: boolean) {
    emit('update:modelValue', value)
  },
})

const onOpen = async () => {
  try {
    isLoadingFetch.value = true
    types.value = await accommodationTypeStore.fetchAccommodationTypesForReorder()
  } catch {
    AmMessage({ message: t('property.accommodationTypes.messages.loadFailed'), type: 'error' })
  } finally {
    isLoadingFetch.value = false
  }
}

const onClosed = () => {
  types.value = []
  isLoadingFetch.value = false
  isLoadingSave.value = false
}

const reorderMeta = (accommodationType: AccommodationTypeListItem): string =>
  t('property.accommodationTypes.reorderDialog.meta', {
    code: accommodationType.code ?? t('common.emptyValue'),
    occupancy: accommodationType.max_occupancy,
    units: accommodationType.unit_count,
  })

const onSave = async () => {
  try {
    isLoadingSave.value = true
    await accommodationTypeStore.reorderTypes(
      types.value.map((accommodationType) => accommodationType.id),
    )
    AmMessage({ message: t('property.accommodationTypes.messages.reordered'), type: 'success' })
    localModelValue.value = false
  } catch {
    AmMessage({
      message: t('property.accommodationTypes.messages.reorderFailed'),
      type: 'error',
    })
  } finally {
    isLoadingSave.value = false
  }
}
</script>

<style scoped lang="scss">
// Accommodation Type Reorder Dialog
.amst-accommodation-type-reorder-dialog {
  // Item
  &__item {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 54px;
    padding: 7px 12px 7px 8px;
    border-radius: 4px;
    box-sizing: border-box;
    cursor: grab;

    // RTL
    @include rtl {
      padding: 7px 8px 7px 12px;
    }
  }

  &__type-item {
    border-left: 4px solid var(--map-base-danube-fill-2);
  }

  &__content {
    flex: 1 1 auto;
    min-width: 0;
  }

  &__title,
  &__meta {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  // Skeleton
  &__item-skeleton {
    min-height: 54px;
    cursor: default;
  }

  &__drag-skeleton {
    width: 20px;
    height: 20px;
    border-radius: 4px;
    flex: 0 0 20px;
  }

  &__title-skeleton {
    width: 38%;
    height: 20px;
  }

  &__meta-skeleton {
    width: 64%;
    height: 16px;
  }
}
</style>
