import {
  bulkCreateAccommodations,
  createAccommodation,
  createApiClient,
  createCalendarServicePeriod,
  deleteAccommodation,
  deleteCalendarServicePeriod,
  fetchAllPages,
  listAccommodationServicePeriods,
  listAccommodationTypesPage,
  listAccommodations,
  patchAccommodation,
  updateCalendarServicePeriod,
} from '@ameliastay/shared'
import type {
  Accommodation,
  AccommodationBulkCreatePayload,
  AccommodationCreatePayload,
  AccommodationPatchPayload,
  AccommodationServicePeriod,
  AccommodationTypeListItem,
  CalendarServicePeriodCreatePayload,
  CalendarServicePeriodUpdatePayload,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import {
  activeServicePeriodsByAccommodation,
  groupAccommodations,
  matchesAccommodationSearch,
  type AccommodationSort,
} from '@admin/views/property/accommodations/accommodationPresentation'
import { DateTime } from 'luxon'
import { useAccommodationTypeStore } from './accommodationTypeStore'

type AccommodationApiError = Error & {
  responseBody?: unknown
}

type AccommodationErrorEnvelope = {
  errors?: Array<{ code?: string; message?: string }>
}

const TYPE_PAGE_SIZE = 100

const apiErrorCode = (caught: unknown): string | null => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return null
  }

  const responseBody = (caught as AccommodationApiError).responseBody
  if (typeof responseBody !== 'object' || responseBody === null) {
    return null
  }

  return (responseBody as AccommodationErrorEnvelope).errors?.[0]?.code ?? null
}

const apiErrorData = (caught: unknown): Record<string, unknown> => {
  const body = (
    caught as { responseBody?: { errors?: Array<{ data?: Record<string, unknown> }> } } | null
  )?.responseBody
  return body?.errors?.[0]?.data ?? {}
}

const apiErrorMessage = (caught: unknown, fallback: string): string => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return fallback
  }

  const responseBody = (caught as AccommodationApiError).responseBody
  const message =
    typeof responseBody === 'object' && responseBody !== null
      ? (responseBody as AccommodationErrorEnvelope).errors?.[0]?.message
      : null

  return typeof message === 'string' && message.trim() ? message : fallback
}

export const useAccommodationStore = defineStore('propertyAccommodations', () => {
  const accommodations = ref<Accommodation[]>([])
  const accommodationTypes = ref<AccommodationTypeListItem[]>([])
  const servicePeriods = ref<AccommodationServicePeriod[]>([])
  const today = shallowRef('')
  const search = shallowRef('')
  const typeFilter = shallowRef<number | null>(null)
  const sort = ref<AccommodationSort | null>(null)
  const collapsedTypeIds = ref<number[]>([])
  const isLoading = shallowRef(false)
  const isSaving = shallowRef(false)
  const isDeleting = shallowRef(false)
  const isSavingPeriod = shallowRef(false)
  const periodError = shallowRef('')
  const error = shallowRef<string | null>(null)
  const mutationErrorData = shallowRef<Record<string, unknown>>({})
  const mutationErrorCode = shallowRef<string | null>(null)

  const { windowSettings } = storeToRefs(useWindowSettingsStore())
  const currentPropertyId = computed(() => windowSettings.value.currentProperty?.id ?? null)

  const activeFilterCount = computed(() => (typeFilter.value === null ? 0 : 1))
  const isFiltered = computed(() => search.value.trim() !== '' || activeFilterCount.value > 0)

  const visibleAccommodations = computed(() =>
    accommodations.value.filter(
      (row) =>
        matchesAccommodationSearch(row, search.value) &&
        (typeFilter.value === null || row.accommodation_type_id === typeFilter.value),
    ),
  )

  const groups = computed(() =>
    groupAccommodations(
      accommodationTypes.value,
      accommodations.value,
      visibleAccommodations.value,
      sort.value,
      !isFiltered.value,
    ),
  )

  const activeServicePeriods = computed(() =>
    activeServicePeriodsByAccommodation(servicePeriods.value, today.value),
  )

  const requirePropertyId = (): number => {
    if (currentPropertyId.value === null) {
      throw new Error('No property selected.')
    }

    return currentPropertyId.value
  }

  const getAccommodationById = (accommodationId: number): Accommodation | null =>
    accommodations.value.find((row) => row.id === accommodationId) ?? null

  const getActiveServicePeriod = (accommodationId: number): AccommodationServicePeriod | null =>
    activeServicePeriods.value.get(accommodationId) ?? null

  const fetchTypes = (propertyId: number) =>
    fetchAllPages({
      fetchPage: (page) =>
        listAccommodationTypesPage(createApiClient(), propertyId, {
          order_by: 'sort_order',
          order: 'asc',
          page,
          per_page: TYPE_PAGE_SIZE,
        }),
      getItems: (response) => response.items,
      getPagination: (response) => response,
    })

  const fetchServicePeriods = async (propertyId: number) => {
    const from = today.value
    const to = DateTime.fromISO(from).plus({ days: 1 }).toISODate() ?? from

    servicePeriods.value = await listAccommodationServicePeriods(createApiClient(), {
      property_id: propertyId,
      from,
      to,
    })
  }

  const fetchAll = async (propertyToday: string) => {
    if (currentPropertyId.value === null) {
      accommodations.value = []
      accommodationTypes.value = []
      servicePeriods.value = []
      return
    }

    const propertyId = currentPropertyId.value
    today.value = propertyToday
    isLoading.value = true
    error.value = null

    try {
      const [rows, types] = await Promise.all([
        listAccommodations(createApiClient(), propertyId),
        fetchTypes(propertyId),
        fetchServicePeriods(propertyId),
      ])
      accommodations.value = rows
      accommodationTypes.value = types
    } catch (caught) {
      accommodations.value = []
      error.value = translate('property.accommodations.messages.loadFailed')
      console.error(caught)
    } finally {
      isLoading.value = false
    }
  }

  const refreshAccommodations = async () => {
    accommodations.value = await listAccommodations(createApiClient(), requirePropertyId())
  }

  const refreshServicePeriods = async () => {
    try {
      await fetchServicePeriods(requirePropertyId())
    } catch (caught) {
      console.error(caught)
    }
  }

  const runMutation = async <T>(
    flag: typeof isSaving,
    mutation: (propertyId: number) => Promise<T>,
  ): Promise<T> => {
    flag.value = true
    mutationErrorCode.value = null
    mutationErrorData.value = {}

    try {
      const result = await mutation(requirePropertyId())
      await Promise.all([
        refreshAccommodations(),
        useAccommodationTypeStore().fetchAccommodationTypes(),
      ])
      return result
    } catch (caught) {
      mutationErrorCode.value = apiErrorCode(caught)
      mutationErrorData.value = apiErrorData(caught)
      console.error(caught)
      throw caught
    } finally {
      flag.value = false
    }
  }

  const addAccommodation = (payload: AccommodationCreatePayload) =>
    runMutation(isSaving, (propertyId) =>
      createAccommodation(createApiClient(), propertyId, payload),
    )

  const addAccommodations = (payload: AccommodationBulkCreatePayload) =>
    runMutation(isSaving, (propertyId) =>
      bulkCreateAccommodations(createApiClient(), propertyId, payload),
    )

  const updateAccommodation = (accommodationId: number, payload: AccommodationPatchPayload) =>
    runMutation(isSaving, (propertyId) =>
      patchAccommodation(createApiClient(), propertyId, accommodationId, payload),
    )

  const removeAccommodation = async (
    accommodationId: number,
    blocks: 'move' | 'delete' | null = null,
  ) => {
    const result = await runMutation(isDeleting, (propertyId) =>
      deleteAccommodation(createApiClient(), propertyId, accommodationId, blocks),
    )

    return result?.unassigned_booking_count ?? 0
  }

  const runPeriodMutation = async (mutation: () => Promise<unknown>) => {
    isSavingPeriod.value = true
    periodError.value = ''

    try {
      await mutation()
      await refreshServicePeriods()
    } catch (caught) {
      periodError.value = apiErrorMessage(
        caught,
        translate('property.accommodations.messages.periodSaveFailed'),
      )
      console.error(caught)
      throw caught
    } finally {
      isSavingPeriod.value = false
    }
  }

  const createServicePeriod = (payload: CalendarServicePeriodCreatePayload) =>
    runPeriodMutation(() => createCalendarServicePeriod(createApiClient(), payload))

  const updateServicePeriod = (periodId: number, payload: CalendarServicePeriodUpdatePayload) =>
    runPeriodMutation(() => updateCalendarServicePeriod(createApiClient(), periodId, payload))

  const deleteServicePeriod = (periodId: number) =>
    runPeriodMutation(() =>
      deleteCalendarServicePeriod(createApiClient(), periodId, requirePropertyId()),
    )

  const clearPeriodError = () => {
    periodError.value = ''
  }

  const isGroupCollapsed = (typeId: number) => collapsedTypeIds.value.includes(typeId)

  const toggleGroup = (typeId: number) => {
    collapsedTypeIds.value = isGroupCollapsed(typeId)
      ? collapsedTypeIds.value.filter((id) => id !== typeId)
      : [...collapsedTypeIds.value, typeId]
  }

  const clearFilters = () => {
    typeFilter.value = null
  }

  return {
    accommodationTypes,
    accommodations,
    activeFilterCount,
    addAccommodation,
    addAccommodations,
    clearFilters,
    clearPeriodError,
    collapsedTypeIds,
    createServicePeriod,
    deleteServicePeriod,
    currentPropertyId,
    error,
    fetchAll,
    getAccommodationById,
    getActiveServicePeriod,
    groups,
    isDeleting,
    isFiltered,
    isGroupCollapsed,
    isLoading,
    isSaving,
    isSavingPeriod,
    mutationErrorCode,
    mutationErrorData,
    periodError,
    refreshServicePeriods,
    removeAccommodation,
    search,
    servicePeriods,
    sort,
    today,
    toggleGroup,
    typeFilter,
    updateAccommodation,
    updateServicePeriod,
    visibleAccommodations,
  }
})
