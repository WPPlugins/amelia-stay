<template>
  <!-- Mobile Accommodations -->
  <div class="amst-accommodations-mobile" :aria-busy="props.loading">
    <!-- Loading -->
    <AmSkeleton v-if="props.loading" animated>
      <template #template>
        <div
          v-for="index in 8"
          :key="index"
          class="amst-accommodations-mobile__card am-flex am-flex-direction-column am-gap-8 am-py-12 am-px-16"
        >
          <AmSkeletonItem class="amst-accommodations-mobile__skeleton" />
          <AmSkeletonItem class="amst-accommodations-mobile__skeleton is-short" />
        </div>
      </template>
    </AmSkeleton>
    <!-- /Loading -->

    <!-- Type Groups -->
    <section v-for="group in props.loading ? [] : props.groups" :key="group.type.id">
      <!-- Group Header -->
      <h3 class="amst-accommodations-mobile__group am-flex am-align-items-center am-px-16">
        <button
          type="button"
          class="amst-accommodations-mobile__toggle"
          :aria-expanded="!isCollapsed(group.type.id)"
          @click="emit('toggle', group.type.id)"
        >
          <AmIcon
            :name="isCollapsed(group.type.id) ? 'arrow-right' : 'arrow-down'"
            category="arrows"
            type="outline"
            size="xs"
            outer-size="16px"
          />
          <span class="medium-14">{{ group.type.name }}</span>
          <span class="regular-12 text-secondary">{{ countLabel(group.total) }}</span>
        </button>
      </h3>
      <!-- /Group Header -->

      <template v-if="!isCollapsed(group.type.id)">
        <!-- Empty Group -->
        <div
          v-if="group.rows.length === 0"
          class="amst-accommodations-mobile__empty am-flex am-flex-direction-column am-gap-12 am-py-12 am-px-16"
        >
          <div class="am-flex am-flex-direction-column am-gap-4">
            <span class="medium-14">{{ t('property.accommodations.emptyGroup.title') }}</span>
            <span class="regular-12 text-secondary">
              {{ t('property.accommodations.emptyGroup.subtitle') }}
            </span>
          </div>
          <AmButtonAction
            native-type="button"
            priority="secondary"
            type="border"
            size="xs"
            icon-start="plus"
            @click="emit('add', group.type.id)"
          >
            {{ t('property.accommodations.emptyGroup.action') }}
          </AmButtonAction>
        </div>
        <!-- /Empty Group -->

        <!-- Cards -->
        <article
          v-for="row in group.rows"
          :key="row.id"
          class="amst-accommodations-mobile__card am-flex am-flex-direction-column am-gap-4 am-py-12 am-px-16"
          @click="emit('open', row.id)"
        >
          <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
            <div
              class="am-flex am-flex-direction-column am-gap-2 amst-accommodations-mobile__identity"
            >
              <span class="medium-14 am-text-cut">{{ row.accommodation_number }}</span>
              <span class="regular-12 text-secondary am-text-cut">
                {{ row.accommodation_type_name || group.type.name }}
              </span>
            </div>
            <div class="am-flex am-align-items-center am-gap-8">
              <AccommodationRowMenu :accommodation="row" :actions="props.actions" />
            </div>
          </div>
          <div v-if="row.status === 'inactive'" class="am-flex">
            <AmBadge color="dusk" size="s">
              {{ t('property.accommodations.status.inactive') }}
            </AmBadge>
          </div>
          <div v-else-if="periodFor(row.id)" class="am-flex">
            <AccommodationServiceChip :period="periodFor(row.id)" />
          </div>
        </article>
        <!-- /Cards -->
      </template>
    </section>
    <!-- /Type Groups -->
  </div>
  <!-- /Mobile Accommodations -->
</template>

<script setup lang="ts">
import { useAccommodationStore } from '@admin/stores/pages/property/accommodationStore'
import type { Accommodation } from '@ameliastay/shared'
import type { ContextMenuAction } from '@admin/types'
import type { AccommodationGroup } from '../accommodationPresentation'
import { useAccommodationGroupLabels } from '../useAccommodationGroupLabels'
import AccommodationRowMenu from './AccommodationRowMenu.vue'
import AccommodationServiceChip from './AccommodationServiceChip.vue'

const props = defineProps<{
  actions: (accommodation: Accommodation) => ContextMenuAction[]
  collapsed: number[]
  groups: AccommodationGroup[]
  loading: boolean
}>()

const emit = defineEmits<{
  add: [typeId: number]
  open: [id: number]
  toggle: [typeId: number]
}>()

const { t } = useI18n()
const { countLabel } = useAccommodationGroupLabels()
const accommodationStore = useAccommodationStore()

const isCollapsed = (typeId: number) => props.collapsed.includes(typeId)

const periodFor = (accommodationId: number) =>
  accommodationStore.getActiveServicePeriod(accommodationId)
</script>

<style scoped lang="scss">
// Mobile Accommodations
.amst-accommodations-mobile {
  color: var(--theme-main-text-0);
  margin-inline: -16px;

  &__card {
    border-bottom: 1px solid var(--theme-divider);
    cursor: pointer;
  }

  &__identity {
    min-width: 0;
  }

  &__group {
    box-sizing: border-box;
    height: 40px;
    margin: 0;
    background: var(--theme-ground-level-2-background);
    border-bottom: 1px solid var(--theme-divider);
  }

  &__toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--theme-main-text-0);
    cursor: pointer;
  }

  &__empty {
    margin: 12px 16px;
    border: 1px dashed var(--theme-divider);
    border-radius: 8px;
    align-items: flex-start;
  }

  &__skeleton {
    width: 40%;
    height: 14px;

    &.is-short {
      width: 25%;
    }
  }
}
</style>
