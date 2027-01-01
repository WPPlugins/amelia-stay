<template>
  <DashboardSectionCard class="amst-dashboard-bookings" :title="t('dashboard.bookings.title')">
    <!-- Booking Content -->
    <div
      ref="toolbar"
      class="amst-dashboard-bookings__content am-flex am-flex-direction-column am-gap-16"
    >
      <!-- Date and Search -->
      <div class="amst-dashboard-bookings__control-row">
        <DashboardBookingDateNavigation v-model:selected-date="selectedDate" :today="props.today" />
        <AmInput
          v-model="search"
          class="amst-dashboard-bookings__search"
          icon-start="search"
          :placeholder="
            t(
              toolbarWidth < 400
                ? 'dashboard.bookings.searchMobile'
                : 'dashboard.bookings.searchCompact',
            )
          "
          :aria-label="t('dashboard.bookings.search')"
        />
      </div>
      <!-- /Date and Search -->

      <!-- Booking Modes and Filters -->
      <div
        ref="viewSelector"
        class="amst-dashboard-bookings__control-row amst-dashboard-bookings__views"
      >
        <AmSegmented
          v-model="activeMode"
          class="amst-dashboard-bookings__modes"
          :options="modeOptions"
          :aria-label="t('dashboard.bookings.mode')"
          :full-width="false"
          variant="d"
        />
        <!-- Movement Filters -->
        <div v-if="!isInHouse" class="amst-dashboard-bookings__filter-group am-flex am-gap-8">
          <AmFilter
            class="amst-dashboard-bookings__type"
            :model-value="movementType === 'all' ? null : movementType"
            size="d"
            clearable
            :searchable="false"
            :placeholder="t('dashboard.bookings.movementType')"
            :options="movementTypeOptions"
            :aria-label="t('dashboard.bookings.movementType')"
            @update:model-value="setMovementType"
          />
          <AmFilter
            class="amst-dashboard-bookings__filters"
            :model-value="completion === 'all' ? null : completion"
            size="d"
            clearable
            :searchable="false"
            :placeholder="t('dashboard.bookings.completion')"
            :options="completionOptions"
            :aria-label="t('dashboard.bookings.completion')"
            @update:model-value="setCompletion"
          />
        </div>
        <!-- /Movement Filters -->
      </div>
      <!-- /Booking Modes and Filters -->

      <!-- Booking List -->
      <DashboardBookingList
        :key="activeView"
        :actions="props.actions"
        :bookings="pagedBookings"
        :in-house="isInHouse"
        :width="toolbarWidth"
        @open="emit('open', $event)"
        @sort="sort = $event"
      />
      <!-- /Booking List -->

      <!-- Empty State -->
      <div v-if="visibleBookings.length === 0" class="amst-dashboard-bookings__empty">
        <span class="medium-16">{{ t('dashboard.bookings.emptyTitle') }}</span>
        <span class="regular-14 text-secondary">{{
          t('dashboard.bookings.emptyDescription')
        }}</span>
      </div>
      <!-- /Empty State -->

      <!-- Pagination -->
      <AmPagination
        v-if="visibleBookings.length > pageSize"
        v-model:current-page="page"
        :page-size="pageSize"
        :total="visibleBookings.length"
        layout="total, prev, pager, next, jumper"
        :scroll-ref="bookingsSection"
      />
      <!-- /Pagination -->
    </div>
    <!-- /Booking Content -->
  </DashboardSectionCard>
</template>

<script setup lang="ts">
import type {
  DashboardBooking,
  DashboardBookingCompletion,
  DashboardBookingSort,
  DashboardBookingView,
} from '../dashboardTypes'
import { useElementSize } from '@vueuse/core'
import type { ContextMenuAction } from '@admin/types'
import {
  DASHBOARD_BOOKING_PAGE_SIZE,
  filterDashboardBookings,
  getDashboardBookingPage,
  isDashboardBookingCompleted as isCompleted,
} from '../dashboardBookings'

const props = defineProps<{
  actions: ContextMenuAction[]
  bookings: DashboardBooking[]
  today: string
}>()
const emit = defineEmits<{ open: [booking: DashboardBooking] }>()
const selectedDate = defineModel<string>('selectedDate', { required: true })
const { t } = useI18n()
const toolbar = useTemplateRef('toolbar')
const viewSelector = useTemplateRef('viewSelector')
const { width: toolbarWidth } = useElementSize(toolbar)
const bookingsSection = computed(() => toolbar.value?.closest<HTMLElement>('section') ?? null)
const pageSize = DASHBOARD_BOOKING_PAGE_SIZE
const activeMode = shallowRef<'movements' | 'inHouse'>('movements')
const movementType = shallowRef<'all' | 'arrivals' | 'departures'>('all')
const search = shallowRef('')
const sort = shallowRef<DashboardBookingSort | null>(null)
const completion = shallowRef<DashboardBookingCompletion>('all')
const page = shallowRef(1)
const isInHouse = computed(() => activeMode.value === 'inHouse')
const activeView = computed<DashboardBookingView>(() =>
  isInHouse.value ? 'inHouse' : movementType.value,
)
const bookingLayout = computed(() =>
  toolbarWidth.value < 560 ? 'mobile' : toolbarWidth.value < 680 ? 'compact' : 'wide',
)
const modeOptions = computed(() => [
  {
    value: 'movements',
    label: t('dashboard.bookings.counted', {
      label: t('dashboard.bookings.views.all'),
      count: viewCount('all'),
    }),
  },
  {
    value: 'inHouse',
    label: t('dashboard.bookings.counted', {
      label: t('dashboard.bookings.views.inHouse'),
      count: viewCount('inHouse'),
    }),
  },
])
const movementTypeOptions = computed(() => [
  {
    value: 'arrivals',
    label: t('dashboard.bookings.counted', {
      label: t('dashboard.bookings.views.arrivals'),
      count: viewCount('arrivals'),
    }),
  },
  {
    value: 'departures',
    label: t('dashboard.bookings.counted', {
      label: t('dashboard.bookings.views.departures'),
      count: viewCount('departures'),
    }),
  },
])
const viewBookings = computed(() =>
  props.bookings.filter((booking) =>
    activeView.value === 'all' ? booking.view !== 'inHouse' : booking.view === activeView.value,
  ),
)
const remainingCount = computed(
  () => viewBookings.value.filter((booking) => !isCompleted(booking)).length,
)
const completedViewCount = computed(
  () => viewBookings.value.filter((booking) => isCompleted(booking)).length,
)
const completionOptions = computed(() => [
  {
    value: 'remaining',
    label: t('dashboard.bookings.remaining', { count: remainingCount.value }),
  },
  {
    value: 'completed',
    label: t('dashboard.bookings.completedFilter', { count: completedViewCount.value }),
  },
])
const visibleBookings = computed(() =>
  filterDashboardBookings(
    props.bookings,
    activeView.value,
    completion.value,
    search.value,
    toolbarWidth.value < 560 ? null : sort.value,
  ),
)
const pagedBookings = computed(() => getDashboardBookingPage(visibleBookings.value, page.value))
watch([activeMode, movementType, search, completion, sort, selectedDate], () => {
  page.value = 1
})
watch(
  () => visibleBookings.value.length,
  (total) => {
    page.value = Math.min(page.value, Math.max(1, Math.ceil(total / pageSize)))
  },
)
watch(bookingLayout, () => {
  sort.value = null
  page.value = 1
})
watch(
  activeView,
  () => {
    sort.value = null
    viewSelector.value
      ?.querySelector('.el-segmented__item.is-selected')
      ?.scrollIntoView({ block: 'nearest', inline: 'nearest' })
  },
  { flush: 'post' },
)
const viewCount = (view: DashboardBookingView) =>
  props.bookings.filter((booking) =>
    view === 'all' ? booking.view !== 'inHouse' : booking.view === view,
  ).length

const setMovementType = (value: string | number | (string | number)[] | null) => {
  if (value === null || value === 'all') {
    movementType.value = 'all'
  } else if (value === 'arrivals' || value === 'departures') {
    movementType.value = value
  }
}

const setCompletion = (value: string | number | (string | number)[] | null) => {
  if (value === null || value === 'all') {
    completion.value = 'all'
  } else if (value === 'remaining' || value === 'completed') {
    completion.value = value
  }
}

const showView = async (view: Exclude<DashboardBookingView, 'all'>) => {
  selectedDate.value = props.today
  activeMode.value = view === 'inHouse' ? 'inHouse' : 'movements'
  if (view !== 'inHouse') {
    movementType.value = view
  }
  completion.value = 'remaining'
  search.value = ''
  sort.value = null
  page.value = 1
  await nextTick()
  viewSelector.value
    ?.querySelector<HTMLInputElement>('input:checked')
    ?.focus({ preventScroll: true })
  toolbar.value?.closest('section')?.scrollIntoView({
    block: 'start',
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
  })
}

defineExpose({ showView })
</script>

<style scoped lang="scss">
// Daily bookings
.amst-dashboard-bookings {
  min-width: 0;
  scroll-margin-top: 80px;

  // Booking Content
  &__content {
    min-width: 0;
  }

  // Control Rows
  &__control-row {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
  }

  // View Selector
  &__views {
    min-width: 0;
    flex-wrap: wrap;
  }
  &__modes {
    flex: 0 0 max-content;
    width: max-content;

    :deep(.el-segmented__item) {
      flex: 0 0 auto;
      min-width: max-content;
      padding-inline: 16px;
    }

    :deep(.el-segmented__item-label) {
      flex: 0 0 auto;
      white-space: nowrap;
    }
  }

  // Search and Filters
  &__search {
    flex: 1;
    min-width: 0;
  }
  &__filter-group {
    flex: 0 0 max-content;
    align-items: center;
  }
  &__type,
  &__filters {
    flex: 0 0 max-content;
    width: max-content;

    :deep(.am-filter__button) {
      width: max-content;
    }
  }
  // Empty State
  &__empty {
    display: flex;
    min-height: 132px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    text-align: center;
  }

  // Mobile
  @container dashboard (max-width: 559px) {
    &__control-row {
      flex-direction: column;
      align-items: stretch;
    }
    &__views {
      align-items: flex-start;
    }
    &__modes {
      flex-basis: auto;
      max-width: 100%;

      :deep(.el-segmented__item) {
        padding-inline: 4px;
      }
    }
    &__filter-group {
      flex: 0 1 auto;
      flex-wrap: wrap;
      max-width: 100%;
    }
    &__type,
    &__filters {
      :deep(.am-filter__button) {
        padding-inline: 10px;
      }
    }
  }
}
</style>
