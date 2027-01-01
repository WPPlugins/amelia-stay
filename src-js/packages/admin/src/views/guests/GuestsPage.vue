<template>
  <!-- Guests Page -->
  <ViewPageLayout class="amst-guests">
    <!-- Page Toolbar -->
    <PageToolbar
      v-if="isToolbarVisible"
      v-model:search="search"
      v-model:sort="sort"
      :edit-table-page="editTablePage"
      :fixed-columns="['guest']"
      :actions="toolbarActions"
      :number-of-active-filters="activeFilterCount"
      :sort-options="sortOptions"
      :show-sort="isMobile"
      @add-new="handleAddNew"
      @update:search="guestsStore.resetPage"
      @update:sort="guestsStore.resetPage"
      @clear-filters="guestsStore.clearFilters"
    >
      <template #filters>
        <!-- Nationality -->
        <AmFilter
          v-model="nationality"
          size="xs"
          icon="flag"
          :placeholder="t('guests.nationality')"
          clearable
          searchable
          :options="nationalityOptions"
          :remote-method="loadNationalityOptions"
          @change="guestsStore.resetPage"
        />
        <!-- /Nationality -->

        <!-- Repeat -->
        <AmFilter
          v-model="repeat"
          size="xs"
          :placeholder="t('guests.repeat')"
          icon="arrow-tail-refresh"
          icon-category="arrows"
          clearable
          :searchable="false"
          :options="repeatOptions"
          @change="guestsStore.resetPage"
        />
        <!-- /Repeat -->
      </template>
    </PageToolbar>
    <!-- /Page Toolbar -->

    <!-- Empty State -->
    <PageEmptyState
      v-if="!isLoading && guests.length === 0"
      :title="t('guests.emptyTitle')"
      :subtitle="hasSearchOrFilters ? t('guests.noResultsSubtitle') : t('guests.emptySubtitle')"
    >
      <template #actionButton>
        <AmButtonAction v-if="hasSearchOrFilters" @click="guestsStore.clearSearchAndFilters">
          {{ t('guests.clearSearchAndFilters') }}
        </AmButtonAction>
        <AmButtonAction v-else icon-start="plus" @click="handleAddNew">
          {{ t('guests.guest') }}
        </AmButtonAction>
      </template>
    </PageEmptyState>
    <!-- /Empty State -->

    <!-- Guests Table -->
    <template v-if="guests.length > 0 || isLoading">
      <!-- Guests List Mobile -->
      <GuestsListMobile
        v-if="isMobile"
        :actions="guestEntityActions"
        @row-click="guestsStore.openGuestDrawer"
      />
      <!-- /Guests List Mobile -->

      <!-- Guests List Tablet & Up -->
      <GuestsTableTabletAndUp
        v-else
        :actions="guestEntityActions"
        @row-click="guestsStore.openGuestDrawer"
      />
      <!-- /Guests List Tablet & Up -->

      <!-- Pagination -->
      <div v-show="total > 0">
        <AmPagination
          v-model:current-page="page"
          v-model:page-size="perPage"
          :total="total"
          @size-change="guestsStore.resetPage"
        />
      </div>
      <!-- /Pagination -->
    </template>
    <!-- /Guests Table -->

    <!-- Guests Drawer -->
    <GuestsDrawer
      v-model="drawerGuestVisible"
      :actions="guestEntityActions"
      @open-booking="openBooking"
    />
    <!-- /Guests Drawer -->
  </ViewPageLayout>
  <!-- /Guests Page -->

  <!-- Booking Details -->
  <GuestsBookingDrawer
    v-if="selectedBooking"
    :booking="selectedBooking"
    @close="selectedBooking = null"
    @updated="guestsStore.fetchGuests"
  />
  <!-- /Booking Details -->
</template>

<script setup lang="ts">
import { createApiClient, listGuestNationalities } from '@ameliastay/shared'
import type { GuestBookingHistoryItem } from '@ameliastay/shared'
import { AmMessage } from 'amelia-booking-ui'
import {
  type GuestRepeatFilterOption,
  type GuestSortOption,
} from '@admin/stores/pages/guests/guestStore'
import type { ContextMenuAction, EditTableColumn, EditTablePageKeys } from '@admin/types'

type NationalityOption = {
  value: string
  label: string
  icon?: string
  iconCategory?: 'flags'
}

const { isMobile } = utilResponsive()
const { getCountryFlagIcon, getCountryLabel } = utilCountry()
const { t } = useI18n()
const router = useRouter()

provide('pageTitle', t('guests.title'))

const guestsStore = useGuestStore()
const { handleActionClick } = useActionEntityStore()
const { showEditTableDialog } = useToolbarStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const {
  activeFilterCount,
  drawerGuestVisible,
  nationality,
  guests,
  isLoading,
  page,
  perPage,
  repeat,
  requestParams,
  search,
  sort,
  total,
} = storeToRefs(guestsStore)

const nationalityOptions = shallowRef<NationalityOption[]>([])
const allNationalityOptions = shallowRef<NationalityOption[]>([])
const hasLoadedNationalities = shallowRef(false)
const selectedBooking = shallowRef<GuestBookingHistoryItem | null>(null)

const editTablePage: EditTablePageKeys = 'guestsPage'
const sortOptionsByColumnProp: Record<
  string,
  { asc: GuestSortOption; desc: GuestSortOption; ascLabel: string; descLabel: string }
> = {
  guest: {
    asc: 'name_asc',
    desc: 'name_desc',
    ascLabel: t('guests.sort.guestAsc'),
    descLabel: t('guests.sort.guestDesc'),
  },
  total_stays: {
    asc: 'total_stays_asc',
    desc: 'total_stays_desc',
    ascLabel: t('guests.sort.totalStaysAsc'),
    descLabel: t('guests.sort.totalStaysDesc'),
  },
  total_nights: {
    asc: 'total_nights_asc',
    desc: 'total_nights_desc',
    ascLabel: t('guests.sort.totalNightsAsc'),
    descLabel: t('guests.sort.totalNightsDesc'),
  },
  total_spend: {
    asc: 'total_spend_asc',
    desc: 'total_spend_desc',
    ascLabel: t('guests.sort.totalSpendAsc'),
    descLabel: t('guests.sort.totalSpendDesc'),
  },
  first_stay: {
    asc: 'first_stay_asc',
    desc: 'first_stay_desc',
    ascLabel: t('guests.sort.firstStayAsc'),
    descLabel: t('guests.sort.firstStayDesc'),
  },
  last_stay: {
    asc: 'last_stay_asc',
    desc: 'last_stay_desc',
    ascLabel: t('guests.sort.lastStayAsc'),
    descLabel: t('guests.sort.lastStayDesc'),
  },
  created_at: {
    asc: 'created_asc',
    desc: 'created_desc',
    ascLabel: t('guests.sort.oldest'),
    descLabel: t('guests.sort.newest'),
  },
}
const repeatOptions: Array<{ value: GuestRepeatFilterOption; label: string }> = [
  { value: 'repeat', label: t('guests.filters.repeatGuests') },
  { value: 'first_time', label: t('guests.filters.firstTimeGuests') },
]
const toolbarActions = [
  {
    label: t('guests.actions.editTable'),
    icon: 'table',
    iconOnly: true,
    showArrow: true,
    value: 'edit-table',
    handler: () => {
      showEditTableDialog()
    },
  },
]
const guestEntityActions: ContextMenuAction[] = [
  {
    label: t('guests.actions.edit'),
    icon: 'edit',
    handler: (id?: number | null) => {
      if (typeof id !== 'number') {
        return
      }

      guestsStore.closeGuestDrawer()
      void router.push({ name: MANAGE_GUEST_DETAILS_PAGE, params: { id } })
    },
  },
  {
    label: t('guests.actions.newBooking'),
    icon: 'plus',
    handler: () => {
      AmMessage({ message: t('guests.messages.newBookingUnavailable'), type: 'warning' })
    },
  },
  {
    label: t('guests.actions.delete'),
    icon: 'trash-bin',
    danger: true,
    divided: true,
    handler: (id?: number | null) => {
      if (typeof id !== 'number') {
        return
      }

      const guest = guests.value.find((item) => item.id === id) ?? guestsStore.drawerGuest
      if (!guest) return
      handleActionClick(id, 'guest', 'delete', {
        subtitle: t('guests.deleteDialog.namedSubtitle', {
          name: `${guest.first_name} ${guest.last_name}`.trim(),
        }),
      })
    },
  },
]

const sortOptions = computed<Array<{ value: GuestSortOption; label: string }>>(() => {
  const guestsColumns = windowSettings.value.pageColumnSettings.guestsPage ?? []
  const options: Array<{ value: GuestSortOption; label: string }> = []

  guestsColumns.forEach((column: EditTableColumn) => {
    if (!column.sortable) {
      return
    }

    const sortConfig = sortOptionsByColumnProp[column.prop]

    if (!sortConfig) {
      return
    }

    options.push({ value: sortConfig.asc, label: sortConfig.ascLabel })
    options.push({ value: sortConfig.desc, label: sortConfig.descLabel })
  })

  return options
})

const hasSearchOrFilters = computed(
  () => search.value.trim().length > 0 || activeFilterCount.value > 0,
)

const isToolbarVisible = computed(() => {
  return (
    isLoading.value ||
    total.value > 0 ||
    search.value.trim().length > 0 ||
    activeFilterCount.value > 0
  )
})

const openBooking = (booking: GuestBookingHistoryItem) => {
  selectedBooking.value = booking
  guestsStore.closeGuestDrawer()
}

const handleAddNew = () => {
  void router.push({ name: MANAGE_GUEST_DETAILS_PAGE })
}

watch(
  requestParams,
  () => {
    void guestsStore.fetchGuests()
  },
  { immediate: true },
)

const applyNationalitySearchFilter = (searchValue: string) => {
  const normalizedSearch = searchValue.trim().toLowerCase()

  if (!normalizedSearch) {
    nationalityOptions.value = [...allNationalityOptions.value]
    return
  }

  nationalityOptions.value = allNationalityOptions.value.filter((option) => {
    return (
      option.value.toLowerCase().includes(normalizedSearch) ||
      option.label.toLowerCase().includes(normalizedSearch)
    )
  })
}

const loadNationalityOptions = async (searchValue: string) => {
  try {
    if (!hasLoadedNationalities.value) {
      const response = await listGuestNationalities(createApiClient(), {})

      const options = response.nationalities.map((code) => {
        const normalizedCode = code.trim().toUpperCase()
        const flagIcon = getCountryFlagIcon(normalizedCode)

        return {
          value: normalizedCode,
          label: getCountryLabel(normalizedCode, normalizedCode),
          ...(flagIcon ? { icon: flagIcon, iconCategory: 'flags' as const } : {}),
        }
      })

      allNationalityOptions.value = options.sort((left, right) => {
        const byLabel = left.label.localeCompare(right.label, 'en', { sensitivity: 'base' })

        if (byLabel !== 0) {
          return byLabel
        }

        return left.value.localeCompare(right.value, 'en', { sensitivity: 'base' })
      })
      hasLoadedNationalities.value = true
    }

    applyNationalitySearchFilter(searchValue)
  } catch {
    allNationalityOptions.value = []
    nationalityOptions.value = []
  }
}
</script>
