<template>
  <div
    class="amst-page-toolbar"
    :style="{
      '--amst-toolbar-search-width': searchWidth ? `${searchWidth}px` : undefined,
      '--amst-toolbar-mobile-filter-spacing': `${mobileFilterSpacing}px`,
    }"
  >
    <!-- Page Toolbar Wrapper -->
    <div class="amst-page-toolbar__wrapper">
      <!-- Toolbar Actions and Tools -->
      <div class="amst-page-toolbar__container">
        <!-- Actions Section -->
        <div class="amst-page-toolbar__actions">
          <!-- Search -->
          <AmSearch
            v-if="showSearch"
            v-model="localSearch"
            class="amst-page-toolbar__actions__search"
            :class="{ 'amst-page-toolbar__actions__search--smaller': !!$slots['custom-button'] }"
            :label="getSearchLabel()"
            :placeholder="getSearchLabel()"
            :variant="isMobile ? 'filled' : 'outlined'"
            @input-focused="handleSearchInputFocus"
            @input-blurred="handleSearchInputBlur"
            @toggle-input-visibility="onToggleSearchVisibility"
          />
          <!-- /Search -->

          <!-- Sort -->
          <AmFilter
            v-if="showSortValue"
            v-model="localSort"
            icon="sort"
            popover-width="180"
            :placeholder="t('common.sort')"
            :clearable="true"
            :options="props.sortOptions"
            :show-only-icon-on-mobile="true"
            :searchable="false"
            class="amst-page-toolbar__actions__sort"
          />
          <!-- /Sort -->

          <!-- Date Picker Tablet & Up -->
          <div
            v-if="($slots.datepicker && !isMobile) || inlineFiltersAndDatePicker"
            class="amst-page-toolbar__actions__datepicker-tablet-and-up"
            :class="[
              { 'amst-page-toolbar__actions__show-inline': inlineFiltersAndDatePicker },
              {
                'amst-page-toolbar__actions__datepicker-tablet-and-up--smaller':
                  !!$slots['custom-button'],
              },
            ]"
          >
            <slot name="datepicker" />
          </div>
          <!-- /Date Picker Tablet & Up -->

          <!-- Toggle Filters -->
          <FilterButton
            v-if="($slots.filters || $slots['active-filters']) && shouldShowActionsAndTools"
            :label="t('common.filters')"
            :expanded="isFiltersSectionVisible"
            :active-filters-number="numberOfActiveFilters"
            :active="isFiltersSectionVisible || numberOfActiveFilters > 0"
            @click="toggleFiltersSectionVisibility"
          />
          <!-- /Toggle Filters -->
        </div>
        <!-- /Actions Section -->

        <!-- Tools Section Mobile & Tablet -->
        <div
          v-if="shouldShowActionsAndTools && hasToolsToShow"
          class="amst-page-toolbar__tools-mobile-and-tablet"
        >
          <AmButtonAction
            native-type="button"
            v-if="shouldShowActionsOnMobile"
            ref="contextMenuButtonRef"
            priority="secondary"
            icon-start="dots"
            :aria-label="t('common.moreActions')"
            @click="showActionsAndTools()"
          />

          <!-- Show if there is only one action -->
          <AmButtonAction
            v-if="!isMobile && visibleActions.length === 1"
            native-type="button"
            priority="secondary"
            :icon-start="visibleActions[0].icon as string"
            :aria-label="visibleActions[0].label as string"
            :icon-start-type="visibleActions[0].iconType || 'fill'"
            @click="runAction(visibleActions[0])"
          >
            <template v-if="!visibleActions[0].iconOnly" #default>
              {{ visibleActions[0].label }}
            </template>
          </AmButtonAction>
          <!-- /Show if there is only one action -->

          <!-- Custom Button -->
          <div v-if="$slots['custom-button']">
            <slot name="custom-button" />
          </div>
          <!-- /Custom Button -->

          <!-- New Entity -->
          <AmButtonAction
            native-type="button"
            v-if="shouldShowAddNewButton()"
            icon-start="plus"
            @click="addNewEntity"
          />
          <!-- /New Entity -->
        </div>
        <!-- /Tools Section Mobile & Tablet -->

        <!-- Tools Section Desktop -->
        <div class="amst-page-toolbar__tools-desktop am-gap-24">
          <!-- Start Actions & Grouped Actions & Edit Table -->
          <div class="am-flex am-gap-8">
            <!-- Start Actions -->
            <div v-if="$slots['toolbar-actions-start']" class="am-mr-16">
              <slot name="toolbar-actions-start" />
            </div>
            <!-- /Start Actions -->

            <!-- Grouped Actions -->
            <template v-if="formattedActions.groupedActions.length">
              <AmGroupButton>
                <template
                  v-for="action in formattedActions.groupedActions"
                  :key="action.label as string"
                >
                  <AmTooltip :content="action.label as string" placement="top">
                    <AmButtonOption
                      native-type="button"
                      priority="secondary"
                      :icon-start="action.icon as string"
                      :class="{ 'am-ml-16': action.divided }"
                      :active="action.isSelected ? action.isSelected() : undefined"
                      :aria-label="action.label as string"
                      @click="runAction(action)"
                    >
                      <template v-if="!action.iconOnly" #default>
                        {{ action.label }}
                      </template>
                    </AmButtonOption>
                  </AmTooltip>
                </template>
              </AmGroupButton>
            </template>
            <!-- /Grouped Actions -->

            <!-- Edit Table -->
            <AmTooltip
              v-if="editTableAction"
              :content="editTableAction.label as string"
              placement="top"
            >
              <AmButtonAction
                native-type="button"
                priority="secondary"
                icon-start="table"
                :aria-label="editTableAction.label as string"
                @click="runAction(editTableAction)"
              />
            </AmTooltip>
            <!-- Edit Table -->
          </div>
          <!-- /Start Actions & Grouped Actions & Edit Table -->

          <!-- Single Actions (Except Edit Table) & New Entity -->
          <div
            v-if="
              formattedActions.singleActions.filter((action: ContextMenuAction) => {
                return action.value !== 'edit-table' && !action.isHidden?.()
              }).length ||
              shouldShowAddNewButton() ||
              $slots['custom-button']
            "
            class="am-flex am-gap-8"
          >
            <!-- Single Actions -->
            <template
              v-for="action in formattedActions.singleActions.filter(
                (action: ContextMenuAction) => action.value !== 'edit-table',
              )"
              :key="action.label as string"
            >
              <AmTooltip
                v-if="!action.isHidden?.()"
                :content="action.label as string"
                :disabled="action?.tooltipDisabled"
                placement="top"
              >
                <AmButtonAction
                  native-type="button"
                  :priority="action?.priority || 'secondary'"
                  :type="action?.type || 'fill'"
                  :disabled="action.isDisabled?.()"
                  :aria-label="action.label as string"
                  :icon-start="action.icon as string"
                  :icon-start-type="action.iconType || 'fill'"
                  @click="runAction(action)"
                >
                  <template v-if="!action.iconOnly" #default>
                    {{ action.label }}
                  </template>
                </AmButtonAction>
              </AmTooltip>
            </template>
            <!-- /Single Actions -->

            <!-- Custom Button -->
            <div v-if="$slots['custom-button']">
              <slot name="custom-button" />
            </div>
            <!-- /Custom Button -->

            <!-- New Entity -->
            <AmButtonAction
              native-type="button"
              v-if="shouldShowAddNewButton()"
              icon-start="plus"
              @click="addNewEntity"
            >
              {{ getAddNewLabel() }}
            </AmButtonAction>
            <!-- /New Entity -->
          </div>
          <!-- /Single Actions (Except Edit Table) & New Entity -->
        </div>
        <!-- /Tools Section Desktop -->
      </div>
      <!-- /Toolbar Actions and Tools -->

      <!-- Filters Section & Date Picker Mobile -->
      <div
        v-if="
          (isFiltersSectionVisible && !!(useSlots()['filters'] || useSlots()['active-filters'])) ||
          (!!$slots.datepicker && isMobile && !inlineFiltersAndDatePicker)
        "
        class="am-flex am-flex-direction-column am-pt-16"
      >
        <!-- Filters Section -->
        <AmScrollbar
          v-if="
            isFiltersSectionVisible && !!(useSlots()['filters'] || useSlots()['active-filters'])
          "
        >
          <div class="amst-page-toolbar__filters am-flex am-gap-8">
            <slot name="active-filters"><slot name="filters" /></slot>
            <AmButtonAction
              native-type="button"
              v-if="numberOfActiveFilters > 0"
              priority="secondary"
              size="xxs"
              type="ghost"
              @click="emit('clearFilters')"
            >
              {{ t('common.clearFilters') }}
            </AmButtonAction>
          </div>
        </AmScrollbar>
        <!-- /Filters Section -->

        <!-- Date Picker Mobile -->
        <div
          v-if="$slots.datepicker && isMobile && !inlineFiltersAndDatePicker"
          class="amst-page-toolbar__datepicker-mobile"
        >
          <slot name="datepicker" />
        </div>
        <!-- /Date Picker Mobile -->
      </div>
      <!-- Filters Section & Date Picker Mobile -->
    </div>
    <!-- /Page Toolbar Wrapper -->

    <!-- Edit Table Dialog -->
    <PageEditTableDialog
      v-if="editTablePage"
      :edit-table-page="editTablePage"
      :fixed-columns="fixedColumns"
    />
    <!-- /Edit Table Dialog -->
  </div>
</template>

<script setup lang="ts">
import type { ContextMenuAction, EditTablePageKeys } from '@admin/types'

interface Props {
  initiallyShowFilters?: boolean
  mobileEditTable?: boolean
  actions?: ContextMenuAction[]
  editTablePage?: EditTablePageKeys | null
  fixedColumns?: string[]
  numberOfActiveFilters?: number
  search?: string
  searchLabel?: string
  searchWidth?: number
  mobileFilterSpacing?: number
  showSearch?: boolean
  showAddNew?: boolean
  showSort?: boolean | { value: boolean }
  sort?: string | number | null
  sortOptions?: { value: string | number; label: string }[]
}

const props = withDefaults(defineProps<Props>(), {
  actions: () => [],
  numberOfActiveFilters: 0,
  search: '',
  searchLabel: '',
  mobileFilterSpacing: 12,
  sort: '',
  sortOptions: () => [],
  showSearch: true,
  showAddNew: true,
  showSort: true,
  editTablePage: null,
})

const emit = defineEmits([
  'toggleFiltersSectionVisibility',
  'update:sort',
  'update:search',
  'toolsDropdownClick',
  'addNew',
  'clearFilters',
])

const { isMobile } = utilResponsive()
const { t } = useI18n()

const { openContextMenu } = useContextMenuStore()

const contextMenuButtonRef = ref()
const isSearchInputExpanded: Ref<boolean> = ref(false)
const isFiltersSectionVisible: Ref<boolean> = ref(props.initiallyShowFilters ?? false)
const isSearchInputFocused: Ref<boolean> = ref(false)
const formattedActions: Ref<{
  groupedActions: ContextMenuAction[]
  singleActions: ContextMenuAction[]
}> = ref({
  groupedActions: [],
  singleActions: [],
})

const shouldShowActionsAndTools = computed(() => {
  return (
    !isSearchInputExpanded.value ||
    (isSearchInputExpanded.value &&
      localSearch.value.trim().length > 0 &&
      !isSearchInputFocused.value)
  )
})

const showSortValue = computed(() => {
  const rawValue = props.showSort

  if (rawValue && typeof rawValue === 'object' && 'value' in rawValue) {
    return Boolean(rawValue.value)
  }

  return Boolean(rawValue)
})

const shouldShowActionsOnMobile = computed(() => {
  return visibleActions.value.length > (isMobile.value ? 0 : 1)
})

const visibleActions = computed(() => {
  return props.actions.filter((action) => {
    if (isMobile.value && !props.mobileEditTable && action.value === 'edit-table') {
      return false
    }

    return !action.isHidden || !action.isHidden()
  })
})

const hasToolsToShow = computed(() => {
  const hasVisibleActions = visibleActions.value.length > 0
  const hasCustomButton = !!useSlots()['custom-button']
  const hasAddNew = shouldShowAddNewButton()

  return hasVisibleActions || hasCustomButton || hasAddNew
})

const editTableAction = computed(() => {
  return formattedActions.value.singleActions.find((action) => action.value === 'edit-table')
})

const inlineFiltersAndDatePicker = computed(() => {
  return false
})

const localSearch = computed({
  get() {
    return props.search
  },
  set(value: string) {
    emit('update:search', value)
  },
})

const localSort = computed({
  get() {
    return props.sort
  },
  set(value) {
    emit('update:sort', value)
  },
})

onMounted(() => {
  formatActions()
})

watch(
  () => props.actions,
  () => {
    formatActions()
  },
  { deep: true },
)

const formatActions = () => {
  formattedActions.value.groupedActions = []
  formattedActions.value.singleActions = []

  for (const action of props.actions) {
    if (action?.grouped) {
      formattedActions.value.groupedActions.push(action)

      continue
    }

    formattedActions.value.singleActions.push(action)
  }
}

const runAction = (action: ContextMenuAction) => {
  if (action.isDisabled?.()) return
  action.handler?.()
}

const showActionsAndTools = () => {
  openContextMenu({
    actions: visibleActions.value,
    contextMenuButtonRef,
  })
}

const handleSearchInputFocus = () => {
  isSearchInputFocused.value = true
}

const handleSearchInputBlur = () => {
  isSearchInputFocused.value = false
}

const onToggleSearchVisibility = (value: boolean) => {
  isSearchInputExpanded.value = value
}

const toggleFiltersSectionVisibility = () => {
  isFiltersSectionVisible.value = !isFiltersSectionVisible.value
  emit('toggleFiltersSectionVisibility', isFiltersSectionVisible.value)
}

const addNewEntity = () => {
  emit('addNew')
}

const getSearchLabel = () => {
  if (props.searchLabel) {
    return props.searchLabel
  }

  const labels = {
    financeTaxesPage: t('pricing.tax.search'),
    financeTransactionsPage: t('finance.transactions.search'),
    guestsPage: t('guests.search'),
    propertyAccommodationTypesPage: t('property.accommodationTypes.search'),
    propertyAmenitiesPage: t('property.amenities.search'),
    propertyAccommodationsPage: t('property.accommodations.search'),
  }

  return labels[props.editTablePage as keyof typeof labels] ?? t('common.search')
}

const getAddNewLabels = () => {
  return {
    financeTaxesPage: t('pricing.tax.actions.tax'),
    guestsPage: t('guests.guest'),
    ratePlansPage: t('ratePlans.singular'),
    propertyAccommodationTypesPage: t('property.accommodationTypes.accommodationType'),
    propertyAmenitiesPage: t('property.amenities.amenity'),
    propertyAccommodationsPage: t('property.accommodations.addButton'),
  }
}

const getAddNewLabel = () => {
  const labels = getAddNewLabels()
  return labels[props.editTablePage as keyof typeof labels] ?? t('common.add')
}

const shouldShowAddNewButton = () => {
  const labels = getAddNewLabels()

  return Boolean(props.showAddNew && props.editTablePage && props.editTablePage in labels)
}
</script>

<style scoped lang="scss">
// Page Toolbar
.amst-page-toolbar {
  // Wrapper
  &__wrapper {
    display: flex;
    flex-direction: column;
    gap: 0;
    justify-content: space-between;
  }

  // Container
  &__container {
    display: flex;
    flex: 1;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  // Filters
  &__filters {
    margin-bottom: var(--amst-toolbar-mobile-filter-spacing, 12px);

    // Tablet & Up
    @include tablet-and-up {
      margin-bottom: 0;
    }
  }

  // Actions
  &__actions {
    display: flex;
    flex: 1;
    gap: 8px;

    // Search
    &__search {
      min-width: 40px;

      // Tablet & Up
      @include tablet-and-up {
        width: 100%;
        max-width: var(--amst-toolbar-search-width, 190px);
      }

      &--smaller {
        // Tablet & Up
        @include tablet-and-up {
          width: var(--amst-toolbar-search-width, 160px);
          max-width: var(--amst-toolbar-search-width, 160px);
        }
      }

      // Desktop Small & Up
      @include desktop-small-and-up {
        width: var(--amst-toolbar-search-width, 230px);
        max-width: var(--amst-toolbar-search-width, 230px);
      }
    }

    // Sort
    &__sort {
      flex-shrink: 0;
    }

    // Date Picker Tablet & Up
    &__datepicker-tablet-and-up {
      display: none;
      flex: 1;

      // Tablet & Up
      @include tablet-and-up {
        display: flex;
        flex: none;
        width: 310px;
        max-width: 310px;
      }

      &--smaller {
        // Tablet & Up
        @include tablet-and-up {
          width: 300px;
          max-width: 300px;
        }
      }
    }

    &__show-inline {
      display: flex;
    }

    // Filters Button
    &__filters-button {
      flex-shrink: 0;
    }
  }

  // Tools Mobile
  &__tools-mobile-and-tablet {
    display: flex;
    gap: 8px;

    // Desktop Large
    @include desktop-large {
      display: none;
    }
  }

  // Tools Tablet & Up
  &__tools-desktop {
    display: none;

    // Desktop Large
    @include desktop-large {
      display: flex;
    }
  }

  // Datepicker Mobile
  &__datepicker-mobile {
    display: flex;

    // Tablet & Up
    @include tablet-and-up {
      display: none;
    }
  }
}
</style>
