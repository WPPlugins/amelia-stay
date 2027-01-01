<template>
  <div
    ref="toolbar"
    class="amst-calendar-toolbar"
    :class="{
      'is-disabled': props.disabled,
      'is-search-expanded': isSearchExpanded || props.search.length > 0,
      'is-filters-expanded': isFiltersExpanded,
    }"
    :aria-disabled="props.disabled"
    :inert="props.disabled"
  >
    <div
      class="amst-calendar-toolbar__controls am-flex am-align-items-center am-gap-column-8 am-gap-row-16"
    >
      <!-- Navigation -->
      <CalendarDateNavigation
        class="amst-calendar-toolbar__navigation"
        :anchor-date="props.anchorDate"
        :range-label="props.rangeLabel"
        @next="emit('next')"
        @previous="emit('previous')"
        @update-anchor-date="emit('updateAnchorDate', $event)"
      />
      <AmButtonAction
        class="amst-calendar-toolbar__today"
        priority="secondary"
        type="fill"
        @click="emit('today')"
      >
        {{ t('calendar.actions.today') }}
      </AmButtonAction>
      <CalendarScaleSwitcher
        class="amst-calendar-toolbar__scale"
        :model-value="props.scale"
        @update-model-value="emit('updateScale', $event)"
      />
      <!-- /Navigation -->

      <!-- Search -->
      <div ref="searchButton" class="amst-calendar-toolbar__search-toggle">
        <AmButtonAction
          priority="secondary"
          type="fill"
          icon-start="search"
          icon-start-type="line"
          :aria-label="t('calendar.search')"
          :aria-expanded="isSearchExpanded || props.search.length > 0"
          @click="openSearch"
        />
      </div>
      <div
        ref="searchContainer"
        class="amst-calendar-toolbar__search am-flex am-align-items-center am-gap-8"
      >
        <AmSearch
          :model-value="props.search"
          :placeholder="t('calendar.search')"
          :aria-label="t('calendar.search')"
          :should-collapse-on-mobile="false"
          :variant="isCompact ? 'filled' : 'outlined'"
          @input-blurred="handleSearchBlur"
          @update:model-value="emit('updateSearch', $event)"
        />
      </div>
      <!-- /Search -->

      <!-- Actions -->
      <span class="amst-calendar-toolbar__line-break" aria-hidden="true" />
      <!-- Filter Toggle -->
      <FilterButton
        class="amst-calendar-toolbar__filter-toggle"
        :active-filters-number="activeFilterCount"
        :active="isFiltersExpanded || activeFilterCount > 0"
        :label="t('calendar.filters.toggle')"
        :expanded="isFiltersExpanded"
        @click="isFiltersExpanded = !isFiltersExpanded"
      />
      <!-- /Filter Toggle -->

      <CalendarToolbarMoreMenu
        class="amst-calendar-toolbar__more"
        :compact="isCompact"
        @today="emit('today')"
        @open-personal-settings="emit('openPersonalSettings')"
      />

      <CalendarCreateMenu
        class="amst-calendar-toolbar__create"
        @new-booking="emit('createBooking')"
        @set-room-status="emit('createRoomStatus')"
        @block-dates="emit('createBlock')"
      />
      <!-- /Actions -->

      <!-- Secondary Controls -->
      <div
        v-if="isFiltersExpanded || hasAttention"
        class="amst-calendar-toolbar__secondary am-flex am-align-items-center am-gap-8"
      >
        <!-- Price Plan -->
        <CalendarRatePlanFilter
          v-if="isFiltersExpanded && hasPriceControl"
          class="amst-calendar-toolbar__price-plan"
          :plans="props.ratePlans ?? []"
          :model-value="props.selectedRatePlanId ?? null"
          :disabled="props.ratePlanDisabled"
          @update-model-value="emit('updateRatePlan', $event)"
        />
        <!-- /Price Plan -->

        <!-- Status -->
        <div v-if="isFiltersExpanded" class="amst-calendar-toolbar__status">
          <CalendarStatusFilter
            :model-value="props.statuses"
            @update-model-value="emit('updateStatuses', $event)"
          />
        </div>
        <!-- /Status -->

        <!-- Work Queues -->
        <CalendarAttentionMenu
          v-if="hasAttention"
          class="amst-calendar-toolbar__alerts"
          :overdue-count="props.overdueCount"
          :conflict-count="props.conflictCount"
          :unassigned-count="props.unassignedCount"
          @open-overdue="emit('openOverdue')"
          @open-conflicts="emit('navigateConflict')"
          @open-unassigned="emit('openUnassigned')"
        />
        <!-- /Work Queues -->
      </div>
      <!-- /Secondary Controls -->
    </div>
  </div>
</template>

<script setup lang="ts">
import {
  isCalendarStatusFilterActive,
  type CalendarFilterStatus,
} from '@admin/composables/useCalendarFilters'
import { useElementSize, useEventListener } from '@vueuse/core'
import type { CalendarScale } from '../calendarDate'
import type { CalendarTimelineResponse } from '@ameliastay/shared'

const { t } = useI18n()

const props = defineProps<{
  anchorDate: string
  ratePlans?: CalendarTimelineResponse['rate_plans']
  selectedRatePlanId?: number | null
  showPrices?: boolean
  ratePlanDisabled?: boolean
  conflictCount: number
  overdueCount: number
  disabled: boolean
  rangeLabel: string
  scale: CalendarScale
  search: string
  searchMatchCount: number
  statuses: CalendarFilterStatus[]
  keyboardShortcutsEnabled: boolean
  unassignedCount: number
}>()

const emit = defineEmits<{
  createBooking: []
  updateRatePlan: [value: number]
  createRoomStatus: []
  createBlock: []
  next: []
  navigateSearch: [direction: 'next' | 'previous']
  navigateConflict: []
  openPersonalSettings: []
  openOverdue: []
  openUnassigned: []
  previous: []
  today: []
  updateAnchorDate: [value: string]
  updateScale: [value: CalendarScale]
  updateSearch: [value: string]
  updateStatuses: [value: CalendarFilterStatus[]]
}>()

const toolbar = useTemplateRef<HTMLDivElement>('toolbar')
const searchContainer = useTemplateRef<HTMLDivElement>('searchContainer')
const searchButton = useTemplateRef<HTMLDivElement>('searchButton')
const isSearchExpanded = shallowRef(false)
const isFiltersExpanded = shallowRef(false)
const { width } = useElementSize(toolbar)
const isCompact = computed(() => width.value < 656)
const hasPriceControl = computed(() => Boolean(props.showPrices && props.ratePlans?.length))
const activeFilterCount = computed(
  () =>
    Number(isCalendarStatusFilterActive(props.statuses)) +
    Number(
      hasPriceControl.value &&
        props.ratePlans?.some((plan) => plan.id === props.selectedRatePlanId),
    ),
)
const hasAttention = computed(
  () => props.overdueCount > 0 || props.unassignedCount > 0 || props.conflictCount > 0,
)

const getSearchInput = (): HTMLInputElement | null =>
  searchContainer.value?.querySelector('input') ?? null

const openSearch = async () => {
  isSearchExpanded.value = true
  await nextTick()
  getSearchInput()?.focus()
}

const handleSearchBlur = () => {
  isSearchExpanded.value = Boolean(getSearchInput()?.value)
}

const closeSearch = () => {
  handleSearchBlur()
  getSearchInput()?.blur()
  if (isCompact.value && !isSearchExpanded.value) {
    searchButton.value?.querySelector('button')?.focus()
  }
}

const isEditableTarget = (target: EventTarget | null): boolean =>
  target instanceof HTMLElement &&
  (target.matches('input, textarea, select') || target.isContentEditable)

const handleSearchShortcut = (event: KeyboardEvent) => {
  if (props.disabled) return

  if (event.key === 'Escape' && searchContainer.value?.contains(event.target as Node)) {
    event.preventDefault()
    closeSearch()
    return
  }

  if (!props.keyboardShortcutsEnabled) return

  if (
    event.key === '/' &&
    !event.altKey &&
    !event.ctrlKey &&
    !event.metaKey &&
    !event.shiftKey &&
    !isEditableTarget(event.target)
  ) {
    event.preventDefault()
    void openSearch()
    return
  }

  if (
    event.key === 'Enter' &&
    props.searchMatchCount > 0 &&
    searchContainer.value?.contains(globalThis.document.activeElement)
  ) {
    event.preventDefault()
    emit('navigateSearch', event.shiftKey ? 'previous' : 'next')
  }
}

useEventListener(globalThis.document, 'keydown', handleSearchShortcut)
</script>

<style scoped lang="scss">
.amst-calendar-toolbar {
  container: calendar-toolbar / inline-size;
  min-width: 0;

  &.is-disabled {
    opacity: 0.65;
    pointer-events: none;
  }

  // Mobile Surface Inset
  @include mobile-only {
    margin-inline: 16px;
  }

  &__controls {
    flex-wrap: wrap;
  }
  &__controls > * {
    box-sizing: border-box;
    min-width: 0;
  }
  &__navigation {
    order: 1;
    flex: 0 0 calc(100% - 48px);
  }
  &__search-toggle {
    order: 2;
    flex: 0 0 40px;
  }
  &__scale {
    order: 3;
    flex: 1 0 0;
  }
  &__status {
    min-width: 0;
    max-width: 240px;
    flex: 0 1 auto;
  }
  &__price-plan {
    min-width: 0;
    max-width: 100%;
    flex: 0 1 auto;
  }
  &__create {
    order: 6;
    flex: 0 0 40px;
  }
  &__alerts {
    margin-left: auto;
    flex: 0 0 auto;
  }
  &__more {
    order: 5;
    flex: 0 0 40px;
  }
  &__filter-toggle {
    order: 4;
    flex: 0 0 40px;
  }
  &__today,
  &__line-break,
  &__search {
    display: none;
  }
  &__search :deep(.am-search) {
    flex: 1;
    min-width: 0;
  }

  // Expanded Mobile Search
  @container calendar-toolbar (max-width: 655px) {
    .is-search-expanded &__navigation,
    .is-search-expanded &__search-toggle {
      display: none;
    }
    .is-search-expanded &__search {
      display: flex;
      order: 1;
      flex: 0 0 100%;
    }
  }

  &__secondary {
    order: 7;
    flex: 0 0 100%;
    flex-wrap: wrap;
  }

  // Primary Actions Above Search and Filter Fields
  @container calendar-toolbar (min-width: 656px) {
    &__controls {
      row-gap: 0;
    }
    &__navigation {
      flex-basis: 288px;
    }
    &__today {
      display: inline-flex;
      order: 2;
      flex: 0 0 80px;
      padding-inline: 8px;
    }
    &__scale {
      flex: 0 0 128px;
    }
    &__filter-toggle {
      margin-left: auto;
    }
    &__line-break {
      display: block;
      order: 7;
      flex: 0 0 100%;
      height: 0;
    }
    &__search {
      display: flex;
      order: 8;
      flex: 1 1 128px;
      max-width: 230px;
    }
    &__search,
    &__status,
    &__price-plan,
    &__alerts {
      margin-top: 12px;
    }
    &__secondary {
      display: contents;
    }
    &__status {
      order: 11;
      max-width: 200px;
    }
    &__price-plan {
      order: 10;
      max-width: 360px;
    }
    &__alerts {
      order: 12;
    }
    &__search-toggle {
      display: none;
    }
  }

  // One Primary Row When the Available Canvas Fits
  @container calendar-toolbar (min-width: 864px) {
    &__controls {
      row-gap: 12px;
    }
    &__search,
    &__status,
    &__price-plan,
    &__alerts {
      margin-top: 0;
    }
    &__line-break {
      display: none;
    }
    &__search {
      order: 4;
      flex: 1 1 128px;
    }
    &__filter-toggle {
      order: 5;
      margin-left: 0;
    }
    &__more {
      order: 6;
      margin-left: auto;
    }
    &__create {
      order: 7;
    }
    &__secondary {
      display: flex;
      order: 8;
    }
    &__status {
      max-width: 240px;
    }
  }

  // Work Queues Inline on Wide Canvases
  @container calendar-toolbar (min-width: 1200px) {
    &__secondary {
      display: contents;
    }
    &__alerts {
      order: 6;
    }
    &__more {
      order: 7;
      margin-left: 0;
    }
    &__create {
      order: 8;
    }
    &__controls:not(:has(.amst-calendar-toolbar__alerts)) &__more {
      margin-left: auto;
    }
    .is-filters-expanded &__line-break {
      display: block;
      order: 9;
    }
  }
}
</style>
