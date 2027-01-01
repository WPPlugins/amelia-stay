import {
  createApiClient,
  deleteAccommodationType,
  fetchAllPages,
  getAccommodationType,
  listAccommodationTypesPage,
  reorderAccommodationTypes,
} from '@ameliastay/shared'
import type {
  AccommodationTypeDetail,
  AccommodationTypeListItem,
  AccommodationTypeListOrder,
  AccommodationTypeListOrderBy,
  AccommodationTypeListParams,
  AccommodationTypeStatus,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'

export type AccommodationTypeSortOption =
  | 'sort_order_asc'
  | 'sort_order_desc'
  | 'name_asc'
  | 'name_desc'
  | 'base_occupancy_asc'
  | 'base_occupancy_desc'
  | 'max_occupancy_asc'
  | 'max_occupancy_desc'
  | 'unit_count_asc'
  | 'unit_count_desc'
  | 'status_asc'
  | 'status_desc'

export const ACCOMMODATION_TYPE_TABLE_SORT_MAP: Record<
  string,
  { asc: AccommodationTypeSortOption; desc: AccommodationTypeSortOption }
> = {
  sort_order: { asc: 'sort_order_asc', desc: 'sort_order_desc' },
  name: { asc: 'name_asc', desc: 'name_desc' },
  base_occupancy: { asc: 'base_occupancy_asc', desc: 'base_occupancy_desc' },
  max_occupancy: { asc: 'max_occupancy_asc', desc: 'max_occupancy_desc' },
  unit_count: { asc: 'unit_count_asc', desc: 'unit_count_desc' },
  status: { asc: 'status_asc', desc: 'status_desc' },
}

const accommodationTypeSortParamsMap: Record<
  AccommodationTypeSortOption,
  { order_by: AccommodationTypeListOrderBy; order: AccommodationTypeListOrder }
> = {
  sort_order_asc: { order_by: 'sort_order', order: 'asc' },
  sort_order_desc: { order_by: 'sort_order', order: 'desc' },
  name_asc: { order_by: 'name', order: 'asc' },
  name_desc: { order_by: 'name', order: 'desc' },
  base_occupancy_asc: { order_by: 'base_occupancy', order: 'asc' },
  base_occupancy_desc: { order_by: 'base_occupancy', order: 'desc' },
  max_occupancy_asc: { order_by: 'max_occupancy', order: 'asc' },
  max_occupancy_desc: { order_by: 'max_occupancy', order: 'desc' },
  unit_count_asc: { order_by: 'unit_count', order: 'asc' },
  unit_count_desc: { order_by: 'unit_count', order: 'desc' },
  status_asc: { order_by: 'status', order: 'asc' },
  status_desc: { order_by: 'status', order: 'desc' },
}

export const useAccommodationTypeStore = defineStore('propertyAccommodationTypes', () => {
  const createdWithoutPrice = shallowRef<Pick<
    AccommodationTypeListItem,
    'id' | 'name' | 'property_id'
  > | null>(null)
  const accommodationTypes = ref<AccommodationTypeListItem[]>([])
  const total = shallowRef(0)
  const totalUnitCount = shallowRef(0)
  const page = shallowRef(1)
  const perPage = shallowRef(10)
  const search = shallowRef('')
  const sort = shallowRef<AccommodationTypeSortOption | null>('sort_order_asc')
  const statusFilter = shallowRef<AccommodationTypeStatus | null>(null)
  const drawerAccommodationType = ref<AccommodationTypeDetail | null>(null)
  const drawerVisible = shallowRef(false)
  const isDeleting = shallowRef(false)
  const isLoadingDrawer = shallowRef(false)
  const isLoading = shallowRef(false)
  const isReordering = shallowRef(false)
  const error = shallowRef<string | null>(null)
  let lastOpenAccommodationTypeRequestId = 0
  let lastAccommodationTypesRequestId = 0

  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const currentProperty = computed(() => windowSettings.value.currentProperty)
  const currentPropertyId = computed(() => currentProperty.value?.id ?? null)

  const activeFilterCount = computed(() => (statusFilter.value ? 1 : 0))

  const getAccommodationTypeById = (
    accommodationTypeId: number,
  ): AccommodationTypeListItem | null =>
    accommodationTypes.value.find(
      (accommodationType) => accommodationType.id === accommodationTypeId,
    ) ?? null

  const createOptimisticDrawerAccommodationType = (
    accommodationType: AccommodationTypeListItem,
  ): AccommodationTypeDetail => ({
    ...accommodationType,
    description: null,
    short_description: null,
    size_sqm: null,
    amenities: [],
    amenity_ids: [],
    amenity_assignments: [],
    photos: [],
    buffer_nights_before: accommodationType.buffer_nights_before,
    buffer_nights_after: accommodationType.buffer_nights_after,
  })

  const requirePropertyId = (): number => {
    if (typeof currentPropertyId.value === 'number' && currentPropertyId.value > 0) {
      return currentPropertyId.value
    }

    throw new Error(translate('property.accommodationTypes.messages.noProperty'))
  }

  const requestParams = computed<AccommodationTypeListParams>(() => {
    const params: AccommodationTypeListParams = {
      page: page.value,
      per_page: perPage.value,
    }

    if (sort.value) {
      const mappedSort = accommodationTypeSortParamsMap[sort.value]
      params.order_by = mappedSort.order_by
      params.order = mappedSort.order
    }

    const trimmedSearch = search.value.trim()
    if (trimmedSearch) {
      params.search = trimmedSearch
    }

    if (statusFilter.value) {
      params.status = statusFilter.value
    }

    return params
  })

  const fetchAccommodationTypes = async () => {
    const requestId = ++lastAccommodationTypesRequestId
    if (!currentPropertyId.value) {
      accommodationTypes.value = []
      total.value = 0
      totalUnitCount.value = 0
      error.value = null
      isLoading.value = false
      return
    }

    isLoading.value = true
    error.value = null

    try {
      const response = await listAccommodationTypesPage(
        createApiClient(),
        currentPropertyId.value,
        requestParams.value,
      )

      if (requestId !== lastAccommodationTypesRequestId) return

      accommodationTypes.value = response.items
      total.value = response.total
      page.value = response.page
      perPage.value = response.per_page
      totalUnitCount.value = response.total_unit_count
    } catch (caught) {
      if (requestId !== lastAccommodationTypesRequestId) return

      accommodationTypes.value = []
      total.value = 0
      totalUnitCount.value = 0
      error.value = translate('property.accommodationTypes.messages.loadFailed')
      console.error(caught)
    } finally {
      if (requestId === lastAccommodationTypesRequestId) {
        isLoading.value = false
      }
    }
  }

  const resetPage = () => {
    page.value = 1
  }

  const setSort = (value: AccommodationTypeSortOption | null) => {
    sort.value = value
    page.value = 1
  }

  const openAccommodationTypeDrawer = async (accommodationType: AccommodationTypeListItem) => {
    lastOpenAccommodationTypeRequestId += 1
    const requestId = lastOpenAccommodationTypeRequestId

    drawerAccommodationType.value = createOptimisticDrawerAccommodationType(accommodationType)
    drawerVisible.value = true
    isLoadingDrawer.value = true

    try {
      const detail = await getAccommodationType(
        createApiClient(),
        requirePropertyId(),
        accommodationType.id,
      )

      if (lastOpenAccommodationTypeRequestId !== requestId) {
        return
      }

      drawerAccommodationType.value = detail
    } catch (caught) {
      if (lastOpenAccommodationTypeRequestId !== requestId) {
        return
      }

      error.value = translate('property.accommodationTypes.messages.loadSingleFailed')
      console.error(caught)
    } finally {
      if (lastOpenAccommodationTypeRequestId === requestId) {
        isLoadingDrawer.value = false
      }
    }
  }

  const closeDrawer = () => {
    lastOpenAccommodationTypeRequestId += 1
    drawerVisible.value = false
    drawerAccommodationType.value = null
    isLoadingDrawer.value = false
  }

  const fetchAccommodationTypesForReorder = async (): Promise<AccommodationTypeListItem[]> => {
    const client = createApiClient()
    const propertyId = requirePropertyId()
    const perPageLimit = 100

    return fetchAllPages({
      fetchPage: (page) =>
        listAccommodationTypesPage(client, propertyId, {
          order_by: 'sort_order',
          order: 'asc',
          page,
          per_page: perPageLimit,
        }),
      getItems: (response) => response.items,
      getPagination: (response) => response,
    })
  }

  const reorderTypes = async (ids: number[]) => {
    isReordering.value = true

    try {
      await reorderAccommodationTypes(createApiClient(), requirePropertyId(), { ids })
      await fetchAccommodationTypes()
    } catch (caught) {
      console.error(caught)
      throw caught
    } finally {
      isReordering.value = false
    }
  }

  const removeAccommodationType = async (accommodationTypeId: number) => {
    isDeleting.value = true

    try {
      await deleteAccommodationType(createApiClient(), requirePropertyId(), accommodationTypeId)

      if (accommodationTypes.value.length <= 1 && page.value > 1) {
        page.value -= 1
      }

      await fetchAccommodationTypes()
    } catch (caught) {
      console.error(caught)
      throw caught
    } finally {
      isDeleting.value = false
    }
  }

  const clearFilters = () => {
    statusFilter.value = null
    page.value = 1
  }

  return {
    createdWithoutPrice,
    accommodationTypes,
    activeFilterCount,
    clearFilters,
    currentProperty,
    closeDrawer,
    drawerAccommodationType,
    drawerVisible,
    error,
    fetchAccommodationTypes,
    fetchAccommodationTypesForReorder,
    getAccommodationTypeById,
    isDeleting,
    isLoadingDrawer,
    isLoading,
    isReordering,
    page,
    perPage,
    requestParams,
    resetPage,
    openAccommodationTypeDrawer,
    removeAccommodationType,
    reorderTypes,
    search,
    setSort,
    sort,
    statusFilter,
    total,
    totalUnitCount,
  }
})
