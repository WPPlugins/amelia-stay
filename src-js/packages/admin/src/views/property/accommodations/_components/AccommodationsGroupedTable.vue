<template>
  <!-- One Scroll Surface -->
  <div
    ref="container"
    class="amst-accommodations-grouped"
    :class="{ 'has-pinned-shadow': hasOverflow && !atEnd }"
    :aria-busy="props.loading"
  >
    <AmScrollbar ref="scrollbar" @scroll="measure">
      <div class="am-pb-12">
        <table ref="table" :style="{ minWidth: `${tableWidth}px` }">
          <colgroup>
            <col
              v-for="column in props.columns"
              :key="column.prop"
              :style="{ width: `${column.width}px` }"
            />
            <col style="width: 86px" />
          </colgroup>
          <thead>
            <tr>
              <th
                v-for="column in props.columns"
                :key="column.prop"
                scope="col"
                class="regular-12 text-secondary"
                :aria-sort="ariaSort(column)"
              >
                <div class="am-flex am-align-items-center am-gap-8">
                  <span>{{ column.label }}</span>
                  <AmIcon
                    v-if="isSortable(column)"
                    class="amst-accommodations-grouped__sort"
                    :class="sortClass(column.prop)"
                    role="button"
                    tabindex="0"
                    :aria-label="column.label"
                    size="xs"
                    color="var(--map-base-yankees-text--2)"
                    name="arrow-down-up"
                    type="line"
                    category="arrows"
                    outer-size="20px"
                    @click="toggleSort(column.prop as AccommodationSortProp)"
                    @keydown.enter.prevent="toggleSort(column.prop as AccommodationSortProp)"
                  />
                </div>
              </th>
              <th ref="pinnedHeader" class="is-pinned" scope="col">
                <div v-if="hasOverflow" class="am-flex am-gap-8 am-justify-content-center">
                  <AmButtonAction
                    native-type="button"
                    size="xxs"
                    priority="secondary"
                    icon-start="arrow-left"
                    icon-start-category="arrows"
                    icon-start-size="s"
                    icon-start-type="fill"
                    :aria-label="t('bookings.scrollLeft')"
                    :disabled="atStart"
                    @click="move(-1)"
                  /><AmButtonAction
                    native-type="button"
                    size="xxs"
                    priority="secondary"
                    icon-start="arrow-right"
                    icon-start-category="arrows"
                    icon-start-size="s"
                    icon-start-type="fill"
                    :aria-label="t('bookings.scrollRight')"
                    :disabled="atEnd"
                    @click="move(1)"
                  />
                </div>
              </th>
            </tr>
          </thead>

          <!-- Loading Rows -->
          <tbody v-if="props.loading">
            <tr v-for="index in 8" :key="index">
              <td v-for="column in props.columns" :key="column.prop">
                <AmSkeleton animated>
                  <template #template>
                    <AmSkeletonItem class="amst-accommodations-grouped__skeleton" />
                  </template>
                </AmSkeleton>
              </td>
              <td class="is-pinned" />
            </tr>
          </tbody>
          <!-- /Loading Rows -->

          <!-- Type Groups -->
          <tbody v-for="group in props.loading ? [] : props.groups" :key="group.type.id">
            <!-- Group Header -->
            <tr class="is-group">
              <th :colspan="props.columns.length" scope="rowgroup">
                <div class="amst-accommodations-grouped__group">
                  <button
                    type="button"
                    class="amst-accommodations-grouped__toggle"
                    :aria-expanded="!isCollapsed(group.type.id)"
                    @click="emit('toggle', group.type.id)"
                  >
                    <AmIcon
                      :name="isCollapsed(group.type.id) ? 'arrow-right' : 'arrow-down'"
                      category="arrows"
                      type="outline"
                      size="s"
                      outer-size="20px"
                      color="var(--map-base-danube-symbol-2)"
                    />
                    <span class="medium-16">{{ group.type.name }}</span>
                    <span class="regular-12 text-secondary">{{ countLabel(group.total) }}</span>
                  </button>
                </div>
              </th>
              <td class="is-pinned" />
            </tr>
            <!-- /Group Header -->

            <template v-if="!isCollapsed(group.type.id)">
              <!-- Empty Group -->
              <tr v-if="group.rows.length === 0" class="is-empty-group">
                <td :colspan="props.columns.length">
                  <div class="amst-accommodations-grouped__empty">
                    <div class="am-flex am-flex-direction-column am-gap-4">
                      <span class="medium-14">{{
                        t('property.accommodations.emptyGroup.title')
                      }}</span>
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
                </td>
                <td class="is-pinned" />
              </tr>
              <!-- /Empty Group -->

              <!-- Rows -->
              <tr
                v-for="row in group.rows"
                :key="row.id"
                class="is-accommodation"
                @click="emit('open', row.id)"
              >
                <td v-for="column in props.columns" :key="column.prop">
                  <AccommodationTableCell :row="row" :prop="column.prop" />
                </td>
                <td class="is-pinned">
                  <AccommodationRowMenu :accommodation="row" :actions="props.actions" />
                </td>
              </tr>
              <!-- /Rows -->
            </template>
          </tbody>
          <!-- /Type Groups -->
        </table>
      </div>
    </AmScrollbar>
  </div>
  <!-- /One Scroll Surface -->
</template>

<script setup lang="ts">
import type { AmScrollbar } from 'amelia-booking-ui'
import type { Accommodation } from '@ameliastay/shared'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'
import { useResizeObserver } from '@vueuse/core'
import type {
  AccommodationGroup,
  AccommodationSort,
  AccommodationSortProp,
} from '../accommodationPresentation'
import { useAccommodationGroupLabels } from '../useAccommodationGroupLabels'
import AccommodationRowMenu from './AccommodationRowMenu.vue'
import AccommodationTableCell from './AccommodationTableCell.vue'

const SORTABLE: AccommodationSortProp[] = ['name', 'accommodation_type']

const props = defineProps<{
  actions: (accommodation: Accommodation) => ContextMenuAction[]
  collapsed: number[]
  columns: EditTableColumn[]
  groups: AccommodationGroup[]
  loading: boolean
  sort: AccommodationSort | null
}>()

const emit = defineEmits<{
  add: [typeId: number]
  open: [id: number]
  sort: [sort: AccommodationSort | null]
  toggle: [typeId: number]
}>()

const { t } = useI18n()
const { countLabel } = useAccommodationGroupLabels()
const container = useTemplateRef<HTMLElement>('container')
const table = useTemplateRef<HTMLTableElement>('table')
const scrollbar = useTemplateRef<InstanceType<typeof AmScrollbar>>('scrollbar')
const pinnedHeader = useTemplateRef<HTMLTableCellElement>('pinnedHeader')
const shadowHeight = shallowRef('0px')
const groupWidth = shallowRef('auto')
const hasOverflow = shallowRef(false)
const atStart = shallowRef(true)
const atEnd = shallowRef(false)

const tableWidth = computed(() => props.columns.reduce((width, column) => width + column.width, 86))

const isCollapsed = (typeId: number) => props.collapsed.includes(typeId)

const isSortable = (column: EditTableColumn) =>
  Boolean(column.sortable) && SORTABLE.includes(column.prop as AccommodationSortProp)

const sortClass = (prop: string) => {
  if (props.sort?.prop !== prop) return ''

  return props.sort.order === 'asc' ? 'is-asc' : 'is-desc'
}

const ariaSort = (column: EditTableColumn) => {
  if (props.sort?.prop !== column.prop) return isSortable(column) ? 'none' : undefined

  return props.sort.order === 'asc' ? 'ascending' : 'descending'
}

const toggleSort = (prop: AccommodationSortProp) => {
  if (props.sort?.prop !== prop) {
    emit('sort', { prop, order: 'asc' })
    return
  }

  emit('sort', props.sort.order === 'asc' ? { prop, order: 'desc' } : null)
}

const measure = () => {
  const element: HTMLElement | undefined = scrollbar.value?.getWrapRef()
  if (!element) return
  shadowHeight.value = `${table.value?.offsetHeight ?? 0}px`
  // A wide screen stretches every fixed-layout column, the pinned one too, so measure it.
  const pinnedWidth = pinnedHeader.value?.offsetWidth ?? 86
  groupWidth.value = `${Math.max(element.clientWidth - pinnedWidth - 24, 0)}px`
  hasOverflow.value = element.scrollWidth > element.clientWidth + 1
  atStart.value = Math.abs(element.scrollLeft) < 1
  atEnd.value = Math.abs(element.scrollLeft) + element.clientWidth >= element.scrollWidth - 1
}

const move = (direction: number) => {
  const element: HTMLElement | undefined = scrollbar.value?.getWrapRef()
  if (!element) return
  const rtl = getComputedStyle(element).direction === 'rtl'
  scrollbar.value?.scrollTo({
    left: element.scrollLeft + direction * (rtl ? -1 : 1) * 200,
    behavior: 'smooth',
  })
}

useResizeObserver(container, measure)
useResizeObserver(table, measure)
watch(tableWidth, () => nextTick(measure))
onMounted(measure)
</script>

<style scoped lang="scss">
// Accommodations Grouped Table
.amst-accommodations-grouped {
  overflow-x: hidden;
  max-width: 100%;

  // Same geometry and tokens as the Bookings grouped table.
  table {
    width: 100%;
    table-layout: fixed;
    border-collapse: separate;
    border-spacing: 0;
  }

  th,
  td {
    box-sizing: border-box;
    padding: 8px 12px;
    height: 64px;
    border-bottom: 1px solid var(--theme-divider);
    text-align: start;
    background: var(--theme-ground-level-1-foreground);
  }

  thead th {
    height: 44px;
    text-transform: uppercase;
    font-weight: normal;
  }

  .is-pinned {
    position: sticky;
    inset-inline-end: 0;
    width: 86px;
    text-align: center;
    z-index: 1;
  }

  // Separate the pinned column only while content remains beneath it.
  &.has-pinned-shadow thead .is-pinned {
    &::before {
      content: '';
      position: absolute;
      inset-inline-start: -10px;
      top: 0;
      height: v-bind(shadowHeight);
      width: 10px;
      pointer-events: none;
      box-shadow: inset -10px 0 10px -10px rgba(0, 0, 0, 0.15);

      @include dark {
        box-shadow: inset -10px 0 10px -10px rgba(0, 0, 0, 0.4);
      }

      @include rtl {
        transform: scaleX(-1);
      }
    }
  }

  .is-accommodation {
    cursor: pointer;
  }

  // Same hover as AmTable: every cell, including the pinned actions cell.
  .is-accommodation:hover td {
    background: var(--theme-ground-level-2-background);
  }

  // Group bands stay aligned with the same scroll surface and pinned cell.
  .is-group th,
  .is-group td {
    height: 44px;
    background: var(--map-base-danube-fill--3);
  }

  .is-empty-group td {
    height: 96px;
  }

  // Sort Header (same icon and states as AmTable)
  &__sort {
    border-radius: 4px;
    cursor: pointer;

    &:hover {
      background: var(--theme-hover);
    }

    &.is-asc :deep(path:nth-child(1)),
    &.is-desc :deep(path:nth-child(2)) {
      fill: var(--map-brand-primary-symbol-0) !important;
    }
  }

  // Group Header
  &__group {
    position: sticky;
    inset-inline-start: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    width: v-bind(groupWidth);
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
    white-space: nowrap;
  }

  // Empty Group
  &__empty {
    position: sticky;
    inset-inline-start: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 16px;
    width: v-bind(groupWidth);
    box-sizing: border-box;
    border: 1px dashed var(--theme-divider);
    border-radius: 8px;
  }

  &__skeleton {
    width: 60%;
    height: 16px;
  }
}
</style>
