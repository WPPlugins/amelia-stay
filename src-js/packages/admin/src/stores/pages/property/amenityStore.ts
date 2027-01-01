import {
  createAmenity,
  createApiClient,
  deleteAmenity,
  listAmenities,
  listAmenityCategories,
  updateAmenity,
} from '@ameliastay/shared'
import type {
  Amenity,
  AmenityCategory,
  AmenityListOrder,
  AmenityListOrderBy,
  AmenityListParams,
  AmenityMutationPayload,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'

type AmenityApiError = Error & {
  responseBody?: unknown
  status?: number
}

type AmenityErrorEnvelope = {
  errors?: Array<{ code?: string }>
}

export type AmenitySortOption =
  | 'name_asc'
  | 'name_desc'
  | 'category_asc'
  | 'category_desc'
  | 'usage_asc'
  | 'usage_desc'

export const AMENITY_TABLE_SORT_MAP: Record<
  string,
  { asc: AmenitySortOption; desc: AmenitySortOption }
> = {
  name: { asc: 'name_asc', desc: 'name_desc' },
  category: { asc: 'category_asc', desc: 'category_desc' },
  usage: { asc: 'usage_asc', desc: 'usage_desc' },
}

const amenitySortParamsMap: Record<
  AmenitySortOption,
  { order_by: AmenityListOrderBy; order: AmenityListOrder }
> = {
  name_asc: { order_by: 'name', order: 'asc' },
  name_desc: { order_by: 'name', order: 'desc' },
  category_asc: { order_by: 'category', order: 'asc' },
  category_desc: { order_by: 'category', order: 'desc' },
  usage_asc: { order_by: 'usage', order: 'asc' },
  usage_desc: { order_by: 'usage', order: 'desc' },
}

const apiErrorCode = (caught: unknown): string | null => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return null
  }

  const responseBody = (caught as AmenityApiError).responseBody
  if (typeof responseBody !== 'object' || responseBody === null) {
    return null
  }

  return (responseBody as AmenityErrorEnvelope).errors?.[0]?.code ?? null
}

export const useAmenityStore = defineStore('propertyAmenities', () => {
  const amenities = ref<Amenity[]>([])
  const categories = ref<AmenityCategory[]>([])
  const total = shallowRef(0)
  const page = shallowRef(1)
  const perPage = shallowRef(10)
  const search = shallowRef('')
  const sort = shallowRef<AmenitySortOption | null>(null)
  const categoryFilter = shallowRef<number | null>(null)
  const systemFilter = shallowRef<boolean | null>(null)
  const isLoading = shallowRef(false)
  const isLoadingCategories = shallowRef(false)
  const isSaving = shallowRef(false)
  const isDeleting = shallowRef(false)
  const categoriesLoaded = shallowRef(false)
  const error = shallowRef<string | null>(null)
  const mutationErrorCode = shallowRef<string | null>(null)

  const { windowSettings } = storeToRefs(useWindowSettingsStore())
  const currentProperty = computed(() => windowSettings.value.currentProperty)
  const currentPropertyId = computed(() => currentProperty.value?.id ?? null)
  const activeFilterCount = computed(
    () => [categoryFilter.value, systemFilter.value].filter((value) => value !== null).length,
  )

  const requestParams = computed<AmenityListParams>(() => {
    const params: AmenityListParams = {
      page: page.value,
      per_page: perPage.value,
    }

    const mappedSort = sort.value ? amenitySortParamsMap[sort.value] : null
    if (mappedSort && (mappedSort.order_by !== 'usage' || currentPropertyId.value !== null)) {
      params.order_by = mappedSort.order_by
      params.order = mappedSort.order
    }

    const trimmedSearch = search.value.trim()
    if (trimmedSearch) params.search = trimmedSearch
    if (categoryFilter.value !== null) params.category_id = categoryFilter.value
    if (systemFilter.value !== null) params.is_system = systemFilter.value
    if (currentPropertyId.value !== null) params.property_id = currentPropertyId.value

    return params
  })

  const getAmenityById = (amenityId: number): Amenity | null =>
    amenities.value.find((amenity) => amenity.id === amenityId) ?? null

  const fetchCategories = async () => {
    if (categoriesLoaded.value || isLoadingCategories.value) return

    isLoadingCategories.value = true
    try {
      categories.value = await listAmenityCategories(createApiClient())
      categoriesLoaded.value = true
    } catch (caught) {
      categories.value = []
      error.value = translate('property.amenities.messages.categoriesLoadFailed')
      console.error(caught)
    } finally {
      isLoadingCategories.value = false
    }
  }

  const fetchAmenities = async () => {
    isLoading.value = true
    error.value = null

    try {
      const response = await listAmenities(createApiClient(), requestParams.value)
      amenities.value = response.items
      total.value = response.pagination.total
      page.value = response.pagination.page
      perPage.value = response.pagination.per_page
    } catch (caught) {
      amenities.value = []
      total.value = 0
      error.value = translate('property.amenities.messages.loadFailed')
      console.error(caught)
    } finally {
      isLoading.value = false
    }
  }

  const resetPage = () => {
    page.value = 1
  }

  const setSort = (value: AmenitySortOption | null) => {
    sort.value = value
    page.value = 1
  }

  const clearFilters = () => {
    categoryFilter.value = null
    systemFilter.value = null
    page.value = 1
  }

  const saveAmenity = async (
    payload: AmenityMutationPayload,
    amenityId?: number,
  ): Promise<Amenity> => {
    isSaving.value = true
    mutationErrorCode.value = null

    try {
      const amenity =
        typeof amenityId === 'number'
          ? await updateAmenity(createApiClient(), amenityId, payload)
          : await createAmenity(createApiClient(), payload)

      await fetchAmenities()
      return amenity
    } catch (caught) {
      mutationErrorCode.value = apiErrorCode(caught)
      console.error(caught)
      throw caught
    } finally {
      isSaving.value = false
    }
  }

  const removeAmenity = async (amenityId: number) => {
    isDeleting.value = true
    mutationErrorCode.value = null

    try {
      await deleteAmenity(createApiClient(), amenityId)
      if (amenities.value.length <= 1 && page.value > 1) page.value -= 1
      await fetchAmenities()
    } catch (caught) {
      mutationErrorCode.value = apiErrorCode(caught)
      console.error(caught)
      throw caught
    } finally {
      isDeleting.value = false
    }
  }

  return {
    activeFilterCount,
    amenities,
    categories,
    categoriesLoaded,
    categoryFilter,
    clearFilters,
    currentProperty,
    currentPropertyId,
    error,
    fetchAmenities,
    fetchCategories,
    getAmenityById,
    isDeleting,
    isLoading,
    isLoadingCategories,
    isSaving,
    mutationErrorCode,
    page,
    perPage,
    removeAmenity,
    requestParams,
    resetPage,
    saveAmenity,
    search,
    setSort,
    sort,
    systemFilter,
    total,
  }
})
