<template>
  <!-- Unassigned Bookings Dialog -->
  <AmDialog
    v-model="dialogVisible"
    class="amst-calendar-form-dialog"
    :title="t('calendar.unassigned.title')"
    :subtitle="subtitleLabel"
    width="720"
    show-close
    destroy-on-close
    @closed="handleClosed"
  >
    <div class="amst-calendar-unassigned-dialog am-flex am-flex-direction-column am-gap-16">
      <!-- Filters -->
      <div v-if="showFilters" class="amst-calendar-unassigned-dialog__filters am-flex am-gap-8">
        <AmSearch
          :model-value="searchInput"
          class="amst-calendar-unassigned-dialog__search"
          :placeholder="t('calendar.unassigned.search')"
          :should-collapse-on-mobile="false"
          variant="outlined"
          @input="handleSearchInput"
          @update:model-value="queueSearch"
        />
        <AmFilter
          :model-value="typeFilterValue"
          :clearable="false"
          :options="typeFilterOptions"
          :placeholder="t('calendar.unassigned.allTypes')"
          :searchable="false"
          popover-width="240px"
          type="fill"
          @update:model-value="updateTypeFilter"
        />
        <AmButtonAction
          class="amst-calendar-unassigned-dialog__auto"
          :loading="isAutoAssigning"
          :disabled="!canAutoAssign || isSearchPending"
          @click="handleAutoAssign"
        >
          {{ t('calendar.unassigned.actions.autoAssignAll') }}
        </AmButtonAction>
      </div>
      <!-- /Filters -->

      <AmAlert
        v-if="summary.total > 250"
        type="warning"
        full-width
        :title="t('calendar.unassigned.messages.batchLimit')"
      />

      <AmAlert v-if="actionError" type="error" full-width :title="actionError" />

      <!-- Auto-assignment Result -->
      <span v-if="autoResult?.needsDecision" class="regular-14 text-secondary">
        {{ resultSummaryLabel }}
      </span>
      <!-- /Auto-assignment Result -->

      <!-- Loading -->
      <AmSkeleton
        v-if="showInitialLoading"
        animated
        class="am-flex am-flex-direction-column am-gap-8"
      >
        <template #template>
          <div
            v-for="index in 5"
            :key="index"
            class="amst-calendar-unassigned-dialog__skeleton-row am-flex am-align-items-center am-gap-16"
          >
            <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-disclosure" />

            <div
              class="amst-calendar-unassigned-dialog__skeleton-booking am-flex am-flex-direction-column am-gap-4"
            >
              <div class="am-flex am-align-items-center am-gap-8">
                <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-name" />
                <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-badge" />
              </div>
              <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-meta" />
            </div>

            <div
              class="amst-calendar-unassigned-dialog__skeleton-decision am-flex am-align-items-center am-gap-12"
            >
              <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-availability" />
              <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-action" />
              <AmSkeletonItem class="amst-calendar-unassigned-dialog__skeleton-icon-action" />
            </div>
          </div>
        </template>
      </AmSkeleton>
      <!-- /Loading -->

      <!-- Error -->
      <div
        v-else-if="error"
        class="am-flex am-flex-direction-column am-align-items-center am-gap-12"
      >
        <AmAlert type="error" full-width :title="error" />
        <AmButtonAction priority="secondary" type="border" @click="loadQueue">
          {{ t('calendar.actions.retry') }}
        </AmButtonAction>
      </div>
      <!-- /Error -->

      <!-- Empty -->
      <div
        v-else-if="summary.total === 0"
        class="amst-calendar-unassigned-dialog__empty am-flex am-flex-direction-column am-align-items-center am-gap-8"
      >
        <span class="medium-18">{{ emptyTitle }}</span>
        <span class="regular-14 text-secondary">{{ emptyDescription }}</span>
      </div>
      <!-- /Empty -->

      <!-- Queue -->
      <template v-else>
        <div
          class="amst-calendar-unassigned-dialog__list am-flex am-flex-direction-column am-gap-8"
        >
          <CalendarUnassignedBookingRow
            v-for="booking in items"
            :key="booking.id"
            class="am-flex-shrink-0"
            :assigning="isAssigning && activeAssignmentBookingId === booking.id"
            :allow-placement="props.allowPlacement"
            :booking="booking"
            :error="expandedBookingId === booking.id ? optionsError : null"
            :expanded="expandedBookingId === booking.id"
            :loading="isLoadingOptions && expandedBookingId === booking.id"
            :locale="props.locale"
            :options="getOptions(booking)"
            :selected-accommodation-id="selectedAccommodationId"
            :timezone="props.timezone"
            @assign="handleAssign(booking)"
            @assign-recommended="handleAssignRecommended(booking)"
            @place="handlePlace(booking, $event)"
            @retry="fetchOptions(props.propertyId, booking)"
            @select="selectAccommodation"
            @toggle="toggleBooking(props.propertyId, booking)"
          />
        </div>

        <AmPagination
          v-if="summary.total > perPage"
          :current-page="page"
          :page-size="perPage"
          :page-sizes="[25]"
          :total="summary.total"
          @current-change="changePage"
        />
      </template>
      <!-- /Queue -->
    </div>

    <template #footer>
      <div class="amst-calendar-unassigned-dialog__footer am-flex am-justify-content-end">
        <AmButtonAction priority="secondary" type="border" @click="dialogVisible = false">
          {{ t('common.close') }}
        </AmButtonAction>
      </div>
    </template>
  </AmDialog>
  <!-- /Unassigned Bookings Dialog -->
  <!-- External Block -->
  <BookingExternalBlockDialog
    v-model="externalBlock.isOpen.value"
    :room-number="externalBlock.roomNumber.value"
    :blocks="externalBlock.blocks.value"
    :change-room="true"
    @close="closeExternalBlock"
    @change-room="closeExternalBlock"
  />
  <!-- /External Block -->
</template>

<script setup lang="ts">
import BookingExternalBlockDialog from '../BookingExternalBlockDialog.vue'
import { useExternalBlockDialog } from '@admin/composables/useExternalBlockDialog'
import { useCalendarUnassignedStore } from '@admin/stores/pages/calendar/calendarUnassignedStore'
import type { UnassignedBooking } from '@ameliastay/shared'
import { useDebounceFn } from '@vueuse/core'

const props = withDefaults(
  defineProps<{
    locale: string
    propertyId: number
    timezone: string
    arrivalDate?: string | null
    initialBooking?: { id: number; number: string }
    allowPlacement?: boolean
  }>(),
  { allowPlacement: true },
)

const emit = defineEmits<{
  changed: [feedback: { guest: string; room: string; warning: boolean } | null]
  place: [booking: UnassignedBooking, accommodationId: number | null]
}>()

const dialogVisible = defineModel<boolean>({ required: true })
const { t } = useI18n()
const store = useCalendarUnassignedStore()
const externalBlock = useExternalBlockDialog()
const {
  accommodationTypes,
  actionError,
  autoResult,
  canAutoAssign,
  error,
  expandedBookingId,
  hasActiveFilters,
  isAssigning,
  isAutoAssigning,
  isLoading,
  isLoadingOptions,
  items,
  optionsError,
  page,
  perPage,
  search,
  selectedAccommodationId,
  summary,
} = storeToRefs(store)
const {
  assignAccommodation,
  assignSelected,
  autoAssign,
  clearAutoResult,
  fetchAccommodationTypes,
  fetchOptions,
  fetchQueue,
  getOptions,
  preparePlacement,
  selectAccommodation,
  setAccommodationTypeId,
  setCheckInDate,
  setSearch,
  toggleBooking,
} = store
const searchInput = shallowRef(search.value)
const isSearchPending = shallowRef(false)
const activeAssignmentBookingId = shallowRef<number | null>(null)
const assignmentRoomNumber = shallowRef('')
let searchChangeId = 0
const typeFilterValue = computed(() => store.accommodationTypeId ?? 0)
const typeFilterOptions = computed(() => [
  { value: 0, label: t('calendar.unassigned.allTypes') },
  ...accommodationTypes.value.map(({ id, name }) => ({ value: id, label: name })),
])
const isFilteredQueueState = computed(() => hasActiveFilters.value || isSearchPending.value)
const showFilters = computed(
  () =>
    summary.value.total > 0 ||
    isFilteredQueueState.value ||
    isLoading.value ||
    Boolean(error.value),
)
const showInitialLoading = computed(
  () => isLoading.value && items.value.length === 0 && !isSearchPending.value,
)
const subtitleLabel = computed(() => {
  if (
    error.value ||
    (!isFilteredQueueState.value &&
      (summary.value.total === 0 || (isLoading.value && items.value.length === 0)))
  ) {
    return null
  }

  if (summary.value.auto_assignable === null) {
    return t(
      'calendar.unassigned.entry.accessible',
      { count: summary.value.total },
      summary.value.total,
    )
  }

  return t('calendar.unassigned.footer', {
    total: summary.value.total,
    assignable: summary.value.auto_assignable,
  })
})
const emptyTitle = computed(() =>
  isFilteredQueueState.value
    ? t('calendar.unassigned.empty.filteredTitle')
    : t('calendar.unassigned.empty.title'),
)
const emptyDescription = computed(() =>
  isFilteredQueueState.value
    ? t('calendar.unassigned.empty.filteredDescription')
    : t('calendar.unassigned.empty.description'),
)
const resultSummaryLabel = computed(() =>
  autoResult.value
    ? t('calendar.unassigned.result.summary', {
        assigned: autoResult.value.resolved,
        requested: autoResult.value.requested,
        count: autoResult.value.needsDecision,
      })
    : '',
)

watch(
  () => store.externalBlockError,
  (error) => {
    if (!error || !dialogVisible.value) return
    const booking = store.items.find((item) => item.id === error.bookingId)
    const room = booking
      ? store
          .getOptions(booking)
          ?.options.find((option) => option.accommodation_id === error.accommodationId)
      : null
    externalBlock.open(error.blocks, room?.accommodation_number ?? assignmentRoomNumber.value, {
      changeRoom: true,
    })
  },
)

const loadQueue = async () => {
  await fetchQueue(props.propertyId)
}

const scheduleSearch = useDebounceFn(
  async (value: string, requestedPropertyId: number, requestedChangeId: number) => {
    if (requestedPropertyId !== props.propertyId || requestedChangeId !== searchChangeId) {
      return
    }

    await fetchQueue(requestedPropertyId)
    if (requestedPropertyId === props.propertyId && requestedChangeId === searchChangeId) {
      isSearchPending.value = false
    }
  },
  300,
)

const queueSearch = (value: string) => {
  if (searchInput.value === value) {
    return
  }

  searchInput.value = value
  setSearch(value)
  isSearchPending.value = true
  searchChangeId += 1
  scheduleSearch(value, props.propertyId, searchChangeId)
}

const handleSearchInput = (event: Event) => {
  const target = event.target
  if (target instanceof HTMLInputElement) {
    queueSearch(target.value)
  }
}

const updateTypeFilter = async (value: unknown) => {
  setAccommodationTypeId(Number(value) > 0 ? Number(value) : null)
  await loadQueue()
}

const changePage = async (nextPage: number) => {
  await fetchQueue(props.propertyId, { page: nextPage })
}

const handleAssign = async (booking: UnassignedBooking) => {
  const selected = getOptions(booking)?.options.find(
    ({ accommodation_id }) => accommodation_id === selectedAccommodationId.value,
  )
  activeAssignmentBookingId.value = booking.id
  assignmentRoomNumber.value = selected?.accommodation_number ?? ''

  try {
    const response = await assignSelected(props.propertyId, booking)
    if (response && selected) {
      emit('changed', {
        guest: booking.guest.name ?? booking.booking_number,
        room: selected.accommodation_number,
        warning: response.warnings.length > 0,
      })
    }
  } finally {
    activeAssignmentBookingId.value = null
  }
}

const handleAssignRecommended = async (booking: UnassignedBooking) => {
  const recommended = booking.assignment_summary.recommended_accommodation
  if (!recommended) {
    return
  }

  activeAssignmentBookingId.value = booking.id
  assignmentRoomNumber.value = recommended.number

  try {
    const response = await assignAccommodation(
      props.propertyId,
      booking,
      recommended.id,
      booking.version,
    )
    if (response) {
      emit('changed', {
        guest: booking.guest.name ?? booking.booking_number,
        room: recommended.number,
        warning: response.warnings.length > 0,
      })
    }
  } finally {
    activeAssignmentBookingId.value = null
  }
}

const handlePlace = async (booking: UnassignedBooking, accommodationId: number | null) => {
  if (await preparePlacement(props.propertyId, booking)) {
    dialogVisible.value = false
    emit('place', booking, accommodationId)
  }
}

const handleAutoAssign = async () => {
  if (await autoAssign(props.propertyId)) {
    emit('changed', null)
  }
}

const closeExternalBlock = () => {
  externalBlock.close()
  store.externalBlockError = null
  assignmentRoomNumber.value = ''
}
const handleClosed = () => {
  closeExternalBlock()
  isSearchPending.value = false
  searchInput.value = search.value
}

watch(
  dialogVisible,
  async (visible) => {
    if (!visible) {
      return
    }

    if (store.propertyId !== props.propertyId) store.resetForProperty(props.propertyId)
    const requestedPropertyId = props.propertyId
    const initialBooking = props.initialBooking
    if (initialBooking) {
      setAccommodationTypeId(null)
      setSearch(initialBooking.number)
    }
    setCheckInDate(props.arrivalDate ?? null)
    clearAutoResult()
    isSearchPending.value = false
    searchInput.value = search.value
    await Promise.all([loadQueue(), fetchAccommodationTypes(props.propertyId)])
    if (initialBooking && dialogVisible.value && props.propertyId === requestedPropertyId) {
      const booking = items.value.find(({ id }) => id === initialBooking.id)
      if (booking && expandedBookingId.value !== booking.id) {
        await toggleBooking(requestedPropertyId, booking)
      }
    }
  },
  { immediate: true },
)
</script>

<style scoped lang="scss">
// Unassigned Dialog
.amst-calendar-unassigned-dialog {
  // Filters
  &__filters {
    align-items: center;
  }

  &__search {
    flex: 1 1 auto;
  }

  &__auto {
    flex: 0 0 auto;
  }

  // List
  &__list {
    width: 100%;
  }

  &__skeleton-row {
    box-sizing: border-box;
    height: 64px;
    padding: 12px 16px;
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: 8px;
    background: var(--theme-ground-level-2-foreground);
  }

  &__skeleton-disclosure {
    width: 24px;
    height: 24px;
    border-radius: 50%;
  }

  &__skeleton-booking {
    min-width: 0;
    flex: 1 1 auto;
  }

  &__skeleton-name {
    width: 112px;
    height: 14px;
  }

  &__skeleton-badge {
    width: 72px;
    height: 20px;
    border-radius: 10px;
  }

  &__skeleton-meta {
    width: min(260px, 100%);
    height: 12px;
  }

  &__skeleton-decision {
    flex: 0 0 232px;
  }

  &__skeleton-availability {
    width: 84px;
    height: 14px;
  }

  &__skeleton-action {
    width: 88px;
    height: 32px;
  }

  &__skeleton-icon-action {
    width: 32px;
    height: 32px;
  }

  // Empty
  &__empty {
    justify-content: center;
    min-height: 164px;
    text-align: center;
  }

  &__footer {
    width: 100%;
  }

  // Mobile
  @media (max-width: 767px) {
    &__filters {
      flex-wrap: wrap;
    }

    &__search {
      flex-basis: 100%;
    }

    .am-filter {
      flex: 1 1 auto;
    }

    &__auto {
      flex: 1 1 auto;
    }

    &__skeleton-row {
      position: relative;
      height: 177px;
      padding: 16px;
      border: 0;
      box-shadow: inset 0 0 0 1px var(--map-base-danube-stroke--2);
      flex-direction: column;
      align-items: stretch;
      gap: 12px;
    }

    &__skeleton-disclosure {
      position: absolute;
      top: 24px;
      inset-inline-end: 24px;
    }

    &__skeleton-booking {
      flex: 0 0 80px;
      padding-block-start: 8px;
      box-sizing: border-box;
    }

    &__skeleton-meta {
      margin-top: 12px;
      height: 32px;
    }

    &__skeleton-decision {
      flex: 0 0 40px;
      padding-block-start: 12px;
      border-top: 1px solid var(--theme-divider);
      gap: 8px;
    }

    &__skeleton-availability {
      margin-inline-end: auto;
    }

    &__skeleton-action {
      width: 129px;
      height: 40px;
    }

    &__skeleton-icon-action {
      width: 40px;
      height: 40px;
    }
  }
}
</style>
