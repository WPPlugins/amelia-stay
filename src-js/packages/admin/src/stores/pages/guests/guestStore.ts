import {
  createApiClient,
  deleteGuest,
  listGuestBookings,
  listGuests,
  updateGuestNotes,
} from '@ameliastay/shared'
import type {
  Guest,
  GuestBookingHistoryItem,
  GuestListOrderBy,
  GuestListParams,
  GuestListPagination,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'

export type GuestSortOption =
  | 'created_desc'
  | 'created_asc'
  | 'name_asc'
  | 'name_desc'
  | 'email_asc'
  | 'email_desc'
  | 'total_stays_asc'
  | 'total_stays_desc'
  | 'total_nights_asc'
  | 'total_nights_desc'
  | 'total_spend_asc'
  | 'total_spend_desc'
  | 'first_stay_asc'
  | 'first_stay_desc'
  | 'last_stay_asc'
  | 'last_stay_desc'

export type GuestRepeatFilterOption = 'repeat' | 'first_time'

export const GUEST_TABLE_SORT_MAP: Record<string, { asc: GuestSortOption; desc: GuestSortOption }> =
  {
    guest: { asc: 'name_asc', desc: 'name_desc' },
    email: { asc: 'email_asc', desc: 'email_desc' },
    created_at: { asc: 'created_asc', desc: 'created_desc' },
    total_stays: { asc: 'total_stays_asc', desc: 'total_stays_desc' },
    total_nights: { asc: 'total_nights_asc', desc: 'total_nights_desc' },
    total_spend: { asc: 'total_spend_asc', desc: 'total_spend_desc' },
    first_stay: { asc: 'first_stay_asc', desc: 'first_stay_desc' },
    last_stay: { asc: 'last_stay_asc', desc: 'last_stay_desc' },
  }

const guestSortParamsMap: Record<
  GuestSortOption,
  { order_by: GuestListOrderBy; order: 'asc' | 'desc' }
> = {
  created_desc: { order_by: 'created_at', order: 'desc' },
  created_asc: { order_by: 'created_at', order: 'asc' },
  name_asc: { order_by: 'last_name', order: 'asc' },
  name_desc: { order_by: 'last_name', order: 'desc' },
  email_asc: { order_by: 'email', order: 'asc' },
  email_desc: { order_by: 'email', order: 'desc' },
  total_stays_asc: { order_by: 'total_stays', order: 'asc' },
  total_stays_desc: { order_by: 'total_stays', order: 'desc' },
  total_nights_asc: { order_by: 'total_nights', order: 'asc' },
  total_nights_desc: { order_by: 'total_nights', order: 'desc' },
  total_spend_asc: { order_by: 'total_revenue', order: 'asc' },
  total_spend_desc: { order_by: 'total_revenue', order: 'desc' },
  first_stay_asc: { order_by: 'first_stay_date', order: 'asc' },
  first_stay_desc: { order_by: 'first_stay_date', order: 'desc' },
  last_stay_asc: { order_by: 'last_stay_date', order: 'asc' },
  last_stay_desc: { order_by: 'last_stay_date', order: 'desc' },
}

export const useGuestStore = defineStore('guests', () => {
  const { windowSettings } = storeToRefs(useWindowSettingsStore())
  const guests = ref<Guest[]>([])
  const collectsGuestIdDocuments = ref(false)
  const total = shallowRef(0)
  const page = shallowRef(1)
  const perPage = shallowRef(10)
  const search = shallowRef('')
  const sort = shallowRef<GuestSortOption | null>(null)
  const nationality = shallowRef<string | null>(null)
  const repeat = shallowRef<GuestRepeatFilterOption | null>(null)
  const isLoading = shallowRef(false)
  const isLoadingNote = shallowRef(false)
  const isDeletingGuest = shallowRef(false)
  const deletingGuestId = shallowRef<number | null>(null)
  const error = shallowRef<string | null>(null)
  const drawerGuest = ref<Guest | null>(null)
  const drawerGuestVisible = shallowRef(false)
  const drawerBookingHistory = shallowRef<GuestBookingHistoryItem[]>([])
  const drawerBookingPagination = shallowRef<GuestListPagination | null>(null)
  const isLoadingDrawerBookings = shallowRef(false)
  let lastFetchGuestBookingsRequestId = 0
  let guestListRequestId = 0

  const activeFilterCount = computed(() => {
    let count = 0
    if (nationality.value) count += 1
    if (repeat.value) count += 1
    return count
  })

  const requestParams = computed<GuestListParams>(() => {
    const params: GuestListParams = {
      page: page.value,
      per_page: perPage.value,
      property_id: windowSettings.value.currentProperty?.id,
    }

    if (sort.value) {
      const mappedSort = guestSortParamsMap[sort.value]
      params.order_by = mappedSort.order_by
      params.order = mappedSort.order
    }

    const trimmedSearch = search.value.trim()
    if (trimmedSearch) {
      params.search = trimmedSearch
    }

    if (nationality.value) {
      params.nationality_code = nationality.value
    }

    if (repeat.value) {
      params.is_repeat = repeat.value === 'repeat'
    }

    return params
  })

  const fetchGuests = async () => {
    const requestId = ++guestListRequestId
    isLoading.value = true
    error.value = null

    try {
      const response = await listGuests(createApiClient(), requestParams.value)
      if (requestId !== guestListRequestId) return
      collectsGuestIdDocuments.value = response.collects_guest_id_documents ?? false
      guests.value = response.guests
      total.value = response.pagination.total
      page.value = response.pagination.page
      perPage.value = response.pagination.per_page
    } catch (caught) {
      if (requestId !== guestListRequestId) return
      guests.value = []
      total.value = 0
      error.value = translate('guests.messages.loadFailed')
      console.error(caught)
    } finally {
      if (requestId === guestListRequestId) isLoading.value = false
    }
  }

  const clearFilters = () => {
    nationality.value = null
    repeat.value = null
    page.value = 1
  }

  const clearSearchAndFilters = () => {
    search.value = ''
    clearFilters()
  }

  const resetPage = () => {
    page.value = 1
  }

  const setSort = (value: GuestSortOption | null) => {
    sort.value = value
    page.value = 1
  }

  const mergeGuestUpdate = (guest: Guest, updatedGuest: Guest): Guest => ({
    ...guest,
    ...updatedGuest,
    ...(updatedGuest.id_document
      ? {
          id_document: {
            type: updatedGuest.id_document.type,
            number_masked: updatedGuest.id_document.number_masked,
            issuing_country_code: updatedGuest.id_document.issuing_country_code,
            updated_at: updatedGuest.id_document.updated_at,
          },
        }
      : {}),
    stats: updatedGuest.stats ?? guest.stats,
  })

  const syncUpdatedGuest = (updatedGuest: Guest) => {
    guests.value = guests.value.map((guest) =>
      guest.id === updatedGuest.id ? mergeGuestUpdate(guest, updatedGuest) : guest,
    )

    if (drawerGuest.value?.id === updatedGuest.id) {
      drawerGuest.value = mergeGuestUpdate(drawerGuest.value, updatedGuest)
    }
  }

  const updateGuestNoteFromTable = async (guestId: number, note: string) => {
    isLoadingNote.value = true

    try {
      const updatedGuest = await updateGuestNotes(createApiClient(), guestId, note)
      syncUpdatedGuest(updatedGuest)
      error.value = null
    } catch (caught) {
      error.value = translate('guests.messages.noteSaveFailed')
      console.error(caught)
      throw caught
    } finally {
      isLoadingNote.value = false
    }
  }

  const fetchGuestBookings = async (guestId: number, historyPage = 1, historyPageSize = 5) => {
    lastFetchGuestBookingsRequestId += 1
    const requestId = lastFetchGuestBookingsRequestId

    isLoadingDrawerBookings.value = true

    try {
      const response = await listGuestBookings(createApiClient(), guestId, {
        page: historyPage,
        per_page: historyPageSize,
      })

      if (lastFetchGuestBookingsRequestId !== requestId) {
        return
      }

      drawerBookingHistory.value = response.bookings
      drawerBookingPagination.value = response.pagination
      error.value = null
    } catch (caught) {
      if (lastFetchGuestBookingsRequestId !== requestId) {
        return
      }

      drawerBookingHistory.value = []
      drawerBookingPagination.value = null
      error.value = translate('guests.messages.bookingHistoryLoadFailed')
      console.error(caught)
    } finally {
      if (lastFetchGuestBookingsRequestId === requestId) {
        isLoadingDrawerBookings.value = false
      }
    }
  }

  const openGuestDrawer = (guest: Guest) => {
    drawerGuest.value = guest
    drawerGuestVisible.value = true
    drawerBookingHistory.value = []
    drawerBookingPagination.value = null
    void fetchGuestBookings(guest.id)
  }

  const closeGuestDrawer = () => {
    lastFetchGuestBookingsRequestId += 1
    drawerGuestVisible.value = false
    drawerGuest.value = null
    drawerBookingHistory.value = []
    drawerBookingPagination.value = null
    isLoadingDrawerBookings.value = false
  }

  const saveDrawerNote = async (note: string) => {
    const guestId = drawerGuest.value?.id

    if (typeof guestId !== 'number') {
      return
    }

    isLoadingNote.value = true

    try {
      const updatedGuest = await updateGuestNotes(createApiClient(), guestId, note)
      syncUpdatedGuest(updatedGuest)
      error.value = null
    } catch (caught) {
      error.value = translate('guests.messages.noteSaveFailed')
      console.error(caught)
      throw caught
    } finally {
      isLoadingNote.value = false
    }
  }

  const deleteGuestById = async (guestId: number) => {
    isDeletingGuest.value = true
    deletingGuestId.value = guestId

    try {
      error.value = null
      await deleteGuest(createApiClient(), guestId)

      if (guests.value.length === 1 && page.value > 1) {
        page.value -= 1
        return
      }

      await fetchGuests()
    } catch (caught) {
      error.value = translate('guests.messages.deleteFailed')
      console.error(caught)
    } finally {
      isDeletingGuest.value = false
      deletingGuestId.value = null
    }
  }

  return {
    activeFilterCount,
    clearFilters,
    clearSearchAndFilters,
    closeGuestDrawer,
    deleteGuestById,
    deletingGuestId,
    drawerBookingHistory,
    drawerBookingPagination,
    drawerGuest,
    drawerGuestVisible,
    error,
    collectsGuestIdDocuments,
    fetchGuestBookings,
    fetchGuests,
    guests,
    isDeletingGuest,
    isLoading,
    isLoadingDrawerBookings,
    isLoadingNote,
    nationality,
    openGuestDrawer,
    page,
    perPage,
    repeat,
    requestParams,
    resetPage,
    search,
    setSort,
    sort,
    saveDrawerNote,
    total,
    updateGuestNoteFromTable,
  }
})
