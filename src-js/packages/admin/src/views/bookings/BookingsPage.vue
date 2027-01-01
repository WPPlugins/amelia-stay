<template>
  <!-- Bookings Page -->
  <div ref="canvas" class="amst-bookings-canvas" :class="{ 'is-mobile': mobile }">
    <ViewPageLayout class="amst-bookings" :active-tab="filters.view" @tab-change="changeView">
      <template #tabs
        ><AmTabPane
          v-for="view in bookingViews"
          :key="view"
          :name="view"
          :label="t(`bookings.views.${view}`)"
          ><template #label
            ><span class="am-flex am-align-items-center am-gap-8"
              >{{ t(`bookings.views.${view}`)
              }}<AmBadge
                v-if="viewCounts"
                size="s"
                :color="view === 'needs_action' && viewCounts[view] > 0 ? 'orange' : 'dusk'"
                >{{ viewCounts[view] }}</AmBadge
              ><AmSkeleton
                v-else-if="loading"
                class="amst-bookings__tab-count-skeleton"
                animated
                :loading="true"
                aria-hidden="true"
                ><template #template
                  ><AmSkeletonItem
                    variant="circle"
                    :style="{
                      width: '24px',
                      height: '20px',
                    }" /></template></AmSkeleton></span></template></AmTabPane
      ></template>
      <!-- Toolbar -->
      <PageToolbar
        v-model:search="filters.search"
        :search-label="t('bookings.search')"
        :search-width="width >= 1040 ? 230 : 219"
        :mobile-filter-spacing="0"
        :show-add-new="false"
        edit-table-page="bookingsPage"
        :actions="toolbarActions"
        :show-sort="false"
        mobile-edit-table
        :number-of-active-filters="activeFilters"
        @clear-filters="clear"
      >
        <template #custom-button>
          <AmButtonAction
            native-type="button"
            icon-start="plus"
            :icon-only="width < 1040"
            :aria-label="t('bookings.newBooking')"
            :disabled="optionsLoading || !!optionsError || !property"
            @click="openCreate"
            >{{ t('bookings.newBooking') }}</AmButtonAction
          >
        </template>
        <template #active-filters
          ><BookingFilters
            v-model="filters"
            :today="today"
            :type-options="typeOptions"
            :facet-counts="facetCounts"
        /></template>
      </PageToolbar>
      <!-- /Toolbar -->
      <!-- Errors -->
      <div v-if="optionsError" class="am-flex am-align-items-center am-gap-8" role="alert">
        <span class="regular-14">{{ optionsError }}</span
        ><AmButtonAction
          native-type="button"
          priority="secondary"
          type="border"
          @click="loadOptions"
          >{{ t('bookings.retry') }}</AmButtonAction
        >
      </div>
      <div
        v-if="error"
        class="am-flex am-flex-direction-column am-align-items-start am-gap-16"
        role="alert"
      >
        <span class="regular-14">{{ error }}</span
        ><AmButtonAction native-type="button" priority="secondary" type="border" @click="load">{{
          t('bookings.retry')
        }}</AmButtonAction>
      </div>
      <!-- /Errors -->
      <!-- Results -->
      <template v-else-if="loading || rows.length">
        <BookingsListMobile
          v-if="mobile"
          :rows="rows"
          :loading="loading"
          :grouped="filters.view === 'upcoming'"
          :today="today"
          :timezone="property?.timezone || 'UTC'"
          @open="openBooking"
          @action="rowAction"
        />
        <BookingsGroupedTable
          v-else-if="filters.view === 'upcoming'"
          :rows="rows"
          :loading="loading"
          :columns="columns"
          :timezone="property?.timezone || 'UTC'"
          :today="today"
          @open="openBooking"
          @action="rowAction"
        />
        <BookingsTableTabletAndUp
          v-else
          :key="filters.view"
          :rows="rows"
          :loading="loading"
          :columns="columns"
          :timezone="property?.timezone || 'UTC'"
          @open="openBooking"
          @action="rowAction"
          @sort="setSort"
        />
      </template>
      <PageEmptyState
        v-else
        :title="t(hasFilters ? 'bookings.noResults' : 'bookings.empty')"
        :subtitle="t(hasFilters ? 'bookings.noResultsDescription' : 'bookings.emptyDescription')"
        ><template #actionButton
          ><AmButtonAction
            v-if="hasFilters"
            native-type="button"
            priority="secondary"
            type="border"
            @click="clear"
            >{{ t('bookings.clear') }}</AmButtonAction
          ><AmButtonAction
            v-else
            native-type="button"
            :disabled="optionsLoading || !!optionsError || !property"
            icon-start="plus"
            @click="openCreate"
            >{{ t('bookings.newBooking') }}</AmButtonAction
          ></template
        ></PageEmptyState
      >
      <AmPagination
        v-show="!error && total > 0"
        v-model:current-page="filters.page"
        v-model:page-size="filters.per_page"
        :total="total"
      />
      <!-- /Results -->
    </ViewPageLayout>
    <!-- Shared Booking Flows -->
    <Teleport to="body">
      <BookingDrawer
        v-if="property"
        v-model="bookingFlowOpen"
        :booking-id="bookingId"
        :initial-action="initialAction"
        :accommodation-types="accommodationTypes"
        :locale="locale.replaceAll('_', '-')"
        :property-id="property.id"
        :timezone="property.timezone"
        @open-booking="openBooking"
        @open-service-period="openCalendar"
        @updated="load"
      />
      <BookingCreateDialog
        v-if="property"
        v-model="createVisible"
        v-model:mode="createMode"
        :accommodation-types="accommodationTypes"
        :currency="property.baseCurrency"
        :default-start-date="today"
        entry="global_create"
        :is-loading-rate-plans="loadingRatePlans"
        :is-saving="saving"
        :property-id="property.id"
        :rate-plans="ratePlans"
        :selection="null"
        :server-error="serverError"
        :external-blocks="externalBlockError?.blocks ?? null"
        :timezone="property.timezone"
        @save="save"
      />
    </Teleport>
    <!-- /Shared Booking Flows -->
  </div>
  <!-- /Bookings Page -->
</template>

<script setup lang="ts">
import type { ContextMenuAction } from '@admin/types'
import { DateTime } from 'luxon'
import { useElementSize } from '@vueuse/core'
import { createApiClient, getCalendarTimeline, getBookingListOptions } from '@ameliastay/shared'
import type { CalendarAccommodationType } from '@ameliastay/shared'
import BookingDrawer from '@admin/components/booking/BookingDrawer.vue'
import BookingCreateDialog from '@admin/components/booking/BookingCreateDialog.vue'
import { useBookingClipboard } from '@admin/composables/useBookingClipboard'
import { useBookingCreate } from '@admin/composables/useBookingCreate'

import { useBookingTabVisibility } from './useBookingTabVisibility'
import { bookingRequestError } from './useBookings'
import { useBookingStore } from '@admin/stores/pages/bookings/bookingStore'
import { bookingViews } from './bookingListPresentation'
import type { BookingListItem, BookingView } from '@ameliastay/shared'
import type { BookingRowAction } from './bookingRowActions'
import BookingFilters from './_components/BookingFilters.vue'
import BookingsListMobile from './_components/BookingsListMobile.vue'
import BookingsGroupedTable from './_components/BookingsGroupedTable.vue'
import BookingsTableTabletAndUp from './_components/BookingsTableTabletAndUp.vue'

const { t, locale } = useI18n()
const { copyReference, copyLink } = useBookingClipboard()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { redirectToWordPressAdminPage } = utilRedirect()
provide('pageTitle', t('bookings.title'))
const canvas = useTemplateRef<HTMLElement>('canvas')
const { width } = useElementSize(canvas)
const { showEditTableDialog } = useToolbarStore()
const toolbarActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('bookings.editTable.action'),
    icon: 'table',
    iconType: 'line',
    iconOnly: true,
    value: 'edit-table',
    handler: showEditTableDialog,
  },
])
const columns = computed(() =>
  (windowSettings.value.pageColumnSettings.bookingsPage ?? []).filter((column) => column.visible),
)
const accommodationTypes = shallowRef<CalendarAccommodationType[]>([])
const typeOptions = shallowRef<{ value: number; label: string }[]>([])
const optionsLoading = shallowRef(true)
const optionsError = shallowRef('')
const bookingFlowOpen = shallowRef(false)
const bookingId = shallowRef<number | null>(null)
const initialAction = shallowRef<BookingRowAction | null>(null)
const property = computed(() => windowSettings.value.currentProperty)
const mobile = computed(() => width.value < 768)
const today = computed(
  () =>
    DateTime.now()
      .setZone(property.value?.timezone || 'UTC')
      .toISODate()!,
)
const bookingStore = useBookingStore()
const { filters, rows, total, viewCounts, facetCounts, loading, error } = storeToRefs(bookingStore)
const { load, clear, setView, setSort } = bookingStore
useBookingTabVisibility(canvas, width, () => filters.value.view)
const {
  visible: createVisible,
  mode: createMode,
  ratePlans,
  loadingRatePlans,
  saving,
  serverError,
  externalBlockError,
  open: openCreate,
  save,
} = useBookingCreate(property, t, load)
const activeFilters = computed(
  () =>
    [
      filters.value.statuses,
      filters.value.accommodation_type_ids,
      filters.value.payment_state ?? [],
      filters.value.source ?? [],
      filters.value.issue ?? [],
    ].filter((value) => value.length > 0).length +
    Number(!!filters.value.date_from || !!filters.value.date_to),
)
const hasFilters = computed(() => activeFilters.value > 0 || !!filters.value.search.trim())
onBeforeUnmount(() => {
  ++optionsRequest
})
let optionsRequest = 0
const loadOptions = async () => {
  const token = ++optionsRequest
  if (!property.value) {
    optionsLoading.value = false
    return
  }
  const id = property.value.id
  optionsLoading.value = true
  optionsError.value = ''
  try {
    const client = createApiClient()
    const timeline = await getCalendarTimeline(client, {
      property_id: id,
      from: today.value,
      to: DateTime.fromISO(today.value).plus({ days: 1 }).toISODate()!,
    })
    const options = await getBookingListOptions(client, id)
    if (token !== optionsRequest) return
    accommodationTypes.value = timeline.accommodation_types
    typeOptions.value = options.accommodation_types.map((item) => ({
      value: item.id,
      label: item.name,
    }))
  } catch (caught) {
    if (token === optionsRequest)
      optionsError.value = bookingRequestError(caught, t('bookings.optionsFailed'))
  } finally {
    if (token === optionsRequest) optionsLoading.value = false
  }
}
const changeView = (view: string) => {
  if (bookingViews.includes(view as BookingView)) setView(view as BookingView)
}
const rowAction = (row: BookingListItem, action: BookingRowAction) => {
  if (action === 'copy-reference') {
    void copyReference(row.booking_number)
    return
  }
  if (action === 'copy-link') {
    void copyLink(row.id, row.check_in)
    return
  }
  initialAction.value = action
  bookingId.value = row.id
  bookingFlowOpen.value = true
}
const openBooking = (id: number) => {
  initialAction.value = null
  bookingId.value = id
  bookingFlowOpen.value = true
}
const openCalendar = () => redirectToWordPressAdminPage(WP_AMELIA_STAY_CALENDAR_PAGE)
watch(
  () => property.value?.id,
  () => {
    bookingFlowOpen.value = false
    accommodationTypes.value = []
    typeOptions.value = []
    void loadOptions()
  },
  { immediate: true },
)
</script>

<style scoped lang="scss">
.amst-bookings-canvas {
  min-width: 0;
  width: 100%;
}
.amst-bookings {
  // Tab count placeholder
  &__tab-count-skeleton {
    width: 24px;
    flex-shrink: 0;
  }

  // The layout and toolbar own padding and spacing at each breakpoint.
  :deep(.amst-vp-layout__main) {
    min-width: 0;
  }
  :deep(.amst-page-toolbar__filters) {
    flex-wrap: nowrap;
    align-items: center;
  }
}
</style>
