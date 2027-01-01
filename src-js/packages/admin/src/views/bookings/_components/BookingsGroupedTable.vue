<template>
  <!-- One Scroll Surface -->
  <div
    ref="container"
    class="amst-bookings-grouped"
    :class="{ 'has-pinned-shadow': hasOverflow && !atEnd }"
    :aria-busy="loading"
  >
    <AmScrollbar ref="scrollbar" @scroll="measure">
      <div class="am-pb-12">
        <table ref="table" :style="{ minWidth: `${tableWidth}px` }">
          <colgroup>
            <col
              v-for="column in columns"
              :key="column.prop"
              :style="{ width: `${column.width}px` }"
            />
            <col style="width: 86px" />
          </colgroup>
          <thead>
            <tr>
              <th
                v-for="column in columns"
                :key="column.prop"
                scope="col"
                class="regular-12 text-secondary"
              >
                {{ column.label }}
              </th>
              <th class="is-pinned" scope="col">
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
          <tbody v-if="loading">
            <tr class="is-group">
              <th :colspan="columns.length">
                <div class="amst-bookings-grouped__heading">
                  <BookingCellSkeleton variant="identity" />
                </div>
              </th>
              <td class="is-pinned" />
            </tr>
            <tr v-for="index in 10" :key="index">
              <td v-for="column in columns" :key="column.prop">
                <BookingCellSkeleton :variant="skeletonVariant(column.prop)" />
              </td>
              <td class="is-pinned"><BookingCellSkeleton variant="action" /></td>
            </tr>
          </tbody>
          <!-- /Loading Rows -->
          <!-- Arrival Groups -->
          <tbody v-for="group in loading ? [] : groups" :key="group.date">
            <tr class="is-group">
              <th :colspan="columns.length" scope="rowgroup">
                <span class="amst-bookings-grouped__heading medium-16"
                  ><span v-if="group.date === today" class="amst-bookings-grouped__dot" />{{
                    groupParts(group.date, group.rows.length).title
                  }}<span class="regular-12 text-secondary">{{
                    groupParts(group.date, group.rows.length).meta
                  }}</span></span
                >
              </th>
              <td class="is-pinned" />
            </tr>
            <tr
              v-for="row in group.rows"
              :key="row.id"
              class="is-booking"
              @click="emit('open', row.id)"
            >
              <td v-for="column in columns" :key="column.prop">
                <BookingListCell
                  :row="row"
                  :column="column.prop"
                  :timezone="timezone"
                  @open="emit('open', $event)"
                />
              </td>
              <td class="is-pinned">
                <BookingRowActions :row="row" @action="(action) => emit('action', row, action)" />
              </td>
            </tr>
          </tbody>
          <!-- /Arrival Groups -->
        </table>
      </div>
    </AmScrollbar>
  </div>
  <!-- /One Scroll Surface -->
</template>
<script setup lang="ts">
import type { AmScrollbar } from 'amelia-booking-ui'
import type { BookingListItem } from '@ameliastay/shared'
import type { EditTableColumn } from '@admin/types'
import { useResizeObserver } from '@vueuse/core'
import { groupBookingArrivals } from '../bookingListPresentation'
import { useBookingPresentation } from '../useBookingPresentation'
import { skeletonVariant, type BookingRowAction } from '../bookingRowActions'
import BookingListCell from './BookingListCell.vue'
import BookingRowActions from './BookingRowActions.vue'
import BookingCellSkeleton from '../BookingCellSkeleton.vue'
const props = defineProps<{
  rows: BookingListItem[]
  columns: EditTableColumn[]
  timezone: string
  today: string
  loading: boolean
}>()
const emit = defineEmits<{
  open: [id: number]
  action: [row: BookingListItem, action: BookingRowAction]
}>()
const { t } = useI18n()
const { groupParts } = useBookingPresentation(toRef(props, 'timezone'))
const container = useTemplateRef<HTMLElement>('container')
const table = useTemplateRef<HTMLTableElement>('table')
const shadowHeight = shallowRef('0px')
const scrollbar = useTemplateRef<InstanceType<typeof AmScrollbar>>('scrollbar')
const hasOverflow = shallowRef(false)
const atStart = shallowRef(true)
const atEnd = shallowRef(false)
const groups = computed(() => groupBookingArrivals(props.rows))
const tableWidth = computed(() => props.columns.reduce((width, column) => width + column.width, 86))
const measure = () => {
  const element: HTMLElement | undefined = scrollbar.value?.getWrapRef()
  if (!element) return
  shadowHeight.value = `${table.value?.offsetHeight ?? 0}px`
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
.amst-bookings-grouped {
  overflow-x: hidden;
  max-width: 100%;
  // Same geometry and tokens as AmTable.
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
  // Match AmTable: only separate the pinned column while content remains beneath it.
  &.has-pinned-shadow thead .is-pinned {
    // One full-height shadow matches AmTable without seams between arrival groups.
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
  .is-booking {
    cursor: pointer;
  }
  // Same hover as AmTable: every cell, including the pinned actions cell.
  .is-booking:hover td {
    background: var(--theme-ground-level-2-background);
  }
  // Group bands stay aligned with the same scroll surface and pinned cell.
  .is-group th,
  .is-group td {
    height: 44px;
    background: var(--map-base-danube-fill--3);
  }
  &__heading {
    position: sticky;
    inset-inline-start: 12px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
  &__dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--map-brand-primary-symbol-0);
  }
}
</style>
