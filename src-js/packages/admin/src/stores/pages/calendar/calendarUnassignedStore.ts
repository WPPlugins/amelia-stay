import { readExternalBlockError } from '@admin/components/booking/bookingExternalBlock'
import type { ICalExternalBlock } from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import {
  assignBookingAccommodation,
  commitBookingAutoAssignment,
  createApiClient,
  getBookingAssignmentOptions,
  listAllAccommodationTypes,
  listUnassignedBookings,
  previewBookingAutoAssignment,
} from '@ameliastay/shared'
import type {
  AccommodationTypeListItem,
  BookingAssignmentOptionsResponse,
  BookingAssignmentResponse,
  BookingAutoAssignmentSkip,
  UnassignedBooking,
  UnassignedBookingListParams,
} from '@ameliastay/shared'
import { defineStore } from 'pinia'
import { computed, ref, shallowRef } from 'vue'

const PAGE_SIZE = 25
const AUTO_ASSIGNMENT_LIMIT = 250

interface QueueSummary {
  total: number
  arriving_today: number
  auto_assignable: number | null
}

interface AssignmentOptionsCacheEntry {
  version: string
  response: BookingAssignmentOptionsResponse
}

export interface CalendarAutoAssignmentResult {
  requested: number
  resolved: number
  needsDecision: number
  skipped: BookingAutoAssignmentSkip[]
}

type AssignmentApiError = Error & {
  status?: number
  responseBody?: {
    errors?: Array<{ code?: string; message?: string }>
  }
}

const emptySummary = (): QueueSummary => ({
  total: 0,
  arriving_today: 0,
  auto_assignable: 0,
})

const apiErrorStatus = (caught: unknown): number | null =>
  caught instanceof Error && 'status' in caught
    ? ((caught as AssignmentApiError).status ?? null)
    : null

const apiErrorMessage = (caught: unknown, fallback: string): string => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return fallback
  }

  const message = (caught as AssignmentApiError).responseBody?.errors?.[0]?.message

  return typeof message === 'string' && message.trim() ? message : fallback
}

export const useCalendarUnassignedStore = defineStore('calendar-unassigned', () => {
  const propertyId = shallowRef<number | null>(null)
  const items = ref<UnassignedBooking[]>([])
  const accommodationTypes = ref<AccommodationTypeListItem[]>([])
  const summary = ref<QueueSummary>(emptySummary())
  const propertySummary = ref<QueueSummary>(emptySummary())
  const search = shallowRef('')
  const checkInDate = shallowRef<string | null>(null)
  const accommodationTypeId = shallowRef<number | null>(null)
  const page = shallowRef(1)
  const perPage = shallowRef(PAGE_SIZE)
  const expandedBookingId = shallowRef<number | null>(null)
  const selectedAccommodationId = shallowRef<number | null>(null)
  const optionsCache = shallowRef<Record<number, AssignmentOptionsCacheEntry>>({})
  const placementBooking = shallowRef<UnassignedBooking | null>(null)
  const placementOptions = shallowRef<BookingAssignmentOptionsResponse | null>(null)
  const autoResult = shallowRef<CalendarAutoAssignmentResult | null>(null)
  const isLoading = shallowRef(false)
  const isLoadingPropertySummary = shallowRef(false)
  const isLoadingOptions = shallowRef(false)
  const isAssigning = shallowRef(false)
  const isAutoAssigning = shallowRef(false)
  const error = shallowRef<string | null>(null)
  const optionsError = shallowRef<string | null>(null)
  const actionError = shallowRef<string | null>(null)
  const externalBlockError = shallowRef<{
    bookingId: number
    accommodationId: number
    blocks: ICalExternalBlock[]
  } | null>(null)
  let queueRequestId = 0
  let summaryRequestId = 0
  let optionsRequestId = 0
  let accommodationTypesRequestId = 0
  let assignmentRequestId = 0
  let autoAssignmentRequestId = 0

  const hasActiveFilters = computed(
    () =>
      search.value.trim().length > 0 ||
      accommodationTypeId.value !== null ||
      checkInDate.value !== null,
  )
  const totalPages = computed(() => Math.max(1, Math.ceil(summary.value.total / perPage.value)))
  const canAutoAssign = computed(
    () =>
      summary.value.total > 0 &&
      summary.value.total <= AUTO_ASSIGNMENT_LIMIT &&
      (summary.value.auto_assignable ?? 0) > 0 &&
      !isLoading.value &&
      !isAutoAssigning.value,
  )

  const resetForProperty = (nextPropertyId: number | null) => {
    queueRequestId += 1
    summaryRequestId += 1
    optionsRequestId += 1
    accommodationTypesRequestId += 1
    assignmentRequestId += 1
    autoAssignmentRequestId += 1
    externalBlockError.value = null
    propertyId.value = nextPropertyId
    items.value = []
    accommodationTypes.value = []
    summary.value = emptySummary()
    propertySummary.value = emptySummary()
    search.value = ''
    checkInDate.value = null
    accommodationTypeId.value = null
    page.value = 1
    expandedBookingId.value = null
    selectedAccommodationId.value = null
    optionsCache.value = {}
    placementBooking.value = null
    placementOptions.value = null
    autoResult.value = null
    error.value = null
    optionsError.value = null
    actionError.value = null
    isLoading.value = false
    isLoadingPropertySummary.value = false
    isLoadingOptions.value = false
    isAssigning.value = false
    isAutoAssigning.value = false
  }

  const ensureProperty = (nextPropertyId: number) => {
    if (propertyId.value !== nextPropertyId) {
      resetForProperty(nextPropertyId)
    }
  }

  const queueParams = (
    nextPropertyId: number,
    options: { page?: number; perPage?: number } = {},
  ): UnassignedBookingListParams => ({
    property_id: nextPropertyId,
    search: search.value.trim() || undefined,
    check_in_date: checkInDate.value ?? undefined,
    accommodation_type_id: accommodationTypeId.value ?? undefined,
    page: options.page ?? page.value,
    per_page: options.perPage ?? perPage.value,
    order_by: 'check_in',
    order_dir: 'ASC',
  })

  const fetchPropertySummary = async (nextPropertyId: number): Promise<boolean> => {
    ensureProperty(nextPropertyId)
    summaryRequestId += 1
    const currentRequestId = summaryRequestId
    isLoadingPropertySummary.value = true

    try {
      const response = await listUnassignedBookings(createApiClient(), {
        property_id: nextPropertyId,
        page: 1,
        per_page: 1,
      })
      if (currentRequestId === summaryRequestId && propertyId.value === nextPropertyId) {
        propertySummary.value = response.summary
      }
      return true
    } catch (caught) {
      console.error(caught)
      return false
    } finally {
      if (currentRequestId === summaryRequestId) {
        isLoadingPropertySummary.value = false
      }
    }
  }

  const fetchAccommodationTypes = async (nextPropertyId: number): Promise<boolean> => {
    ensureProperty(nextPropertyId)
    accommodationTypesRequestId += 1
    const currentRequestId = accommodationTypesRequestId

    try {
      const response = await listAllAccommodationTypes(createApiClient(), nextPropertyId, {
        status: 'active',
        order_by: 'sort_order',
        order: 'asc',
      })
      if (currentRequestId !== accommodationTypesRequestId || propertyId.value !== nextPropertyId) {
        return false
      }
      accommodationTypes.value = response
      return true
    } catch (caught) {
      console.error(caught)
      return false
    }
  }

  const fetchQueue = async (
    nextPropertyId: number,
    options: { page?: number; silent?: boolean } = {},
  ): Promise<boolean> => {
    ensureProperty(nextPropertyId)
    queueRequestId += 1
    const currentRequestId = queueRequestId
    const nextPage = options.page ?? page.value
    if (!options.silent) {
      isLoading.value = true
    }
    error.value = null

    try {
      const response = await listUnassignedBookings(
        createApiClient(),
        queueParams(nextPropertyId, { page: nextPage }),
      )
      if (currentRequestId !== queueRequestId || propertyId.value !== nextPropertyId) {
        return false
      }

      items.value = response.items
      summary.value = response.summary
      page.value = response.page
      const lastPage = Math.max(1, Math.ceil(response.summary.total / perPage.value))
      if (response.items.length === 0 && response.summary.total > 0 && response.page > lastPage) {
        return fetchQueue(nextPropertyId, { page: lastPage, silent: options.silent })
      }
      if (
        expandedBookingId.value &&
        !items.value.some(({ id }) => id === expandedBookingId.value)
      ) {
        expandedBookingId.value = null
        selectedAccommodationId.value = null
      }
      return true
    } catch (caught) {
      if (currentRequestId === queueRequestId) {
        error.value = apiErrorMessage(caught, translate('calendar.unassigned.messages.loadFailed'))
      }
      console.error(caught)
      return false
    } finally {
      if (currentRequestId === queueRequestId) {
        isLoading.value = false
      }
    }
  }

  const refresh = async (nextPropertyId: number): Promise<void> => {
    await Promise.all([
      fetchQueue(nextPropertyId, { silent: true }),
      fetchPropertySummary(nextPropertyId),
    ])
  }

  const setCheckInDate = (value: string | null) => {
    if (checkInDate.value === value) return
    checkInDate.value = value
    page.value = 1
    expandedBookingId.value = null
    selectedAccommodationId.value = null
    autoResult.value = null
  }

  const setSearch = (value: string) => {
    search.value = value
    page.value = 1
    autoResult.value = null
  }

  const setAccommodationTypeId = (value: number | null) => {
    accommodationTypeId.value = value
    page.value = 1
    autoResult.value = null
  }

  const getOptions = (booking: UnassignedBooking): BookingAssignmentOptionsResponse | null => {
    const cached = optionsCache.value[booking.id]

    return cached?.version === booking.version ? cached.response : null
  }

  const fetchOptions = async (
    nextPropertyId: number,
    booking: UnassignedBooking,
  ): Promise<BookingAssignmentOptionsResponse | null> => {
    ensureProperty(nextPropertyId)
    const cached = getOptions(booking)
    if (cached) {
      return cached
    }

    optionsRequestId += 1
    const currentRequestId = optionsRequestId
    isLoadingOptions.value = true
    optionsError.value = null

    try {
      const response = await getBookingAssignmentOptions(
        createApiClient(),
        booking.id,
        nextPropertyId,
      )
      if (currentRequestId !== optionsRequestId || propertyId.value !== nextPropertyId) {
        return null
      }
      optionsCache.value = {
        ...optionsCache.value,
        [booking.id]: { version: booking.version, response },
      }
      return response
    } catch (caught) {
      if (currentRequestId === optionsRequestId) {
        optionsError.value = apiErrorMessage(
          caught,
          translate('calendar.unassigned.messages.optionsFailed'),
        )
      }
      console.error(caught)
      return null
    } finally {
      if (currentRequestId === optionsRequestId) {
        isLoadingOptions.value = false
      }
    }
  }

  const toggleBooking = async (nextPropertyId: number, booking: UnassignedBooking) => {
    ensureProperty(nextPropertyId)
    if (expandedBookingId.value === booking.id) {
      expandedBookingId.value = null
      selectedAccommodationId.value = null
      return
    }

    expandedBookingId.value = booking.id
    selectedAccommodationId.value = null
    const response = await fetchOptions(nextPropertyId, booking)
    if (expandedBookingId.value !== booking.id || !response) {
      return
    }

    selectedAccommodationId.value =
      response.options.find(({ recommended }) => recommended)?.accommodation_id ?? null
  }

  const selectAccommodation = (accommodationId: number) => {
    selectedAccommodationId.value = accommodationId
    actionError.value = null
  }

  const assignAccommodation = async (
    nextPropertyId: number,
    booking: UnassignedBooking,
    accommodationId: number,
    expectedVersion?: string,
  ): Promise<BookingAssignmentResponse | null> => {
    ensureProperty(nextPropertyId)
    assignmentRequestId += 1
    const currentRequestId = assignmentRequestId
    isAssigning.value = true
    actionError.value = null
    externalBlockError.value = null

    try {
      const response = await assignBookingAccommodation(createApiClient(), booking.id, {
        property_id: nextPropertyId,
        accommodation_id: accommodationId,
        expected_version:
          expectedVersion ?? getOptions(booking)?.booking.version ?? booking.version,
      })
      if (currentRequestId !== assignmentRequestId || propertyId.value !== nextPropertyId) {
        return null
      }
      expandedBookingId.value = null
      selectedAccommodationId.value = null
      optionsCache.value = {}
      await refresh(nextPropertyId)
      return response
    } catch (caught) {
      if (currentRequestId !== assignmentRequestId || propertyId.value !== nextPropertyId) {
        return null
      }
      const external = readExternalBlockError(caught)
      actionError.value = external
        ? translate('calendar.unassigned.messages.assignmentBlocked')
        : apiErrorMessage(
            caught,
            apiErrorStatus(caught) === 409
              ? translate('calendar.unassigned.messages.assignmentChanged')
              : translate('calendar.unassigned.messages.assignmentFailed'),
          )
      if (apiErrorStatus(caught) === 409) {
        optionsCache.value = {}
        await fetchQueue(nextPropertyId, { silent: true })
        const currentBooking = items.value.find(({ id }) => id === booking.id)
        if (currentBooking) {
          expandedBookingId.value = currentBooking.id
          const response = await fetchOptions(nextPropertyId, currentBooking)
          selectedAccommodationId.value =
            response?.options.find(({ recommended }) => recommended)?.accommodation_id ?? null
          if (placementBooking.value?.id === currentBooking.id && response) {
            placementBooking.value = currentBooking
            placementOptions.value = response
          }
        }
      }
      if (currentRequestId !== assignmentRequestId || propertyId.value !== nextPropertyId)
        return null
      externalBlockError.value = external
        ? { bookingId: booking.id, accommodationId, blocks: external.blocks }
        : null
      console.error(caught)
      return null
    } finally {
      if (currentRequestId === assignmentRequestId) {
        isAssigning.value = false
      }
    }
  }

  const assignSelected = async (
    nextPropertyId: number,
    booking: UnassignedBooking,
  ): Promise<BookingAssignmentResponse | null> =>
    selectedAccommodationId.value
      ? assignAccommodation(nextPropertyId, booking, selectedAccommodationId.value)
      : null

  const preparePlacement = async (
    nextPropertyId: number,
    booking: UnassignedBooking,
  ): Promise<boolean> => {
    const response = await fetchOptions(nextPropertyId, booking)
    if (!response) {
      return false
    }

    placementBooking.value = booking
    placementOptions.value = response
    return true
  }

  const clearPlacement = () => {
    placementBooking.value = null
    placementOptions.value = null
  }

  const collectFilteredIds = async (nextPropertyId: number): Promise<number[]> => {
    const pages = Math.ceil(summary.value.total / 100)
    const currentSearch = search.value.trim() || undefined
    const currentAccommodationTypeId = accommodationTypeId.value ?? undefined
    const ids: number[] = []

    for (let currentPage = 1; currentPage <= pages; currentPage += 1) {
      const response = await listUnassignedBookings(createApiClient(), {
        property_id: nextPropertyId,
        search: currentSearch,
        check_in_date: checkInDate.value ?? undefined,
        accommodation_type_id: currentAccommodationTypeId,
        page: currentPage,
        per_page: 100,
        order_by: 'check_in',
        order_dir: 'ASC',
      })
      ids.push(...response.items.map(({ id }) => id))
    }

    return ids
  }

  const autoAssign = async (nextPropertyId: number): Promise<boolean> => {
    if (!canAutoAssign.value) {
      return false
    }

    ensureProperty(nextPropertyId)
    autoAssignmentRequestId += 1
    const currentRequestId = autoAssignmentRequestId
    isAutoAssigning.value = true
    actionError.value = null
    autoResult.value = null

    try {
      const bookingIds = hasActiveFilters.value
        ? await collectFilteredIds(nextPropertyId)
        : undefined
      if (bookingIds?.length === 0) {
        autoResult.value = { requested: 0, resolved: 0, needsDecision: 0, skipped: [] }
        await refresh(nextPropertyId)
        return true
      }
      const preview = await previewBookingAutoAssignment(createApiClient(), {
        property_id: nextPropertyId,
        booking_ids: bookingIds,
      })
      if (currentRequestId !== autoAssignmentRequestId || propertyId.value !== nextPropertyId) {
        return false
      }

      if (!preview.version_token || preview.proposals.length === 0) {
        autoResult.value = {
          requested: preview.summary.requested,
          resolved: 0,
          needsDecision: preview.skipped.length,
          skipped: preview.skipped,
        }
        await refresh(nextPropertyId)
        return true
      }

      const commit = await commitBookingAutoAssignment(createApiClient(), {
        property_id: nextPropertyId,
        version_token: preview.version_token,
        proposals: preview.proposals.map(({ booking_id, accommodation_id, expected_version }) => ({
          booking_id,
          accommodation_id,
          expected_version,
        })),
      })
      if (currentRequestId !== autoAssignmentRequestId || propertyId.value !== nextPropertyId) {
        return false
      }
      const skipped = [...preview.skipped, ...commit.skipped]
      autoResult.value = {
        requested: preview.summary.requested,
        resolved: commit.summary.assigned + commit.summary.unchanged,
        needsDecision: skipped.length,
        skipped,
      }
      optionsCache.value = {}
      expandedBookingId.value = null
      selectedAccommodationId.value = null
      await refresh(nextPropertyId)
      return true
    } catch (caught) {
      if (currentRequestId !== autoAssignmentRequestId || propertyId.value !== nextPropertyId) {
        return false
      }
      actionError.value = apiErrorMessage(
        caught,
        apiErrorStatus(caught) === 409
          ? translate('calendar.unassigned.messages.previewChanged')
          : translate('calendar.unassigned.messages.autoAssignFailed'),
      )
      if (apiErrorStatus(caught) === 409) {
        await refresh(nextPropertyId)
      }
      console.error(caught)
      return false
    } finally {
      if (currentRequestId === autoAssignmentRequestId) {
        isAutoAssigning.value = false
      }
    }
  }

  const clearAutoResult = () => {
    autoResult.value = null
  }

  return {
    accommodationTypeId,
    accommodationTypes,
    checkInDate,
    externalBlockError,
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
    isLoadingPropertySummary,
    items,
    optionsError,
    page,
    perPage,
    placementBooking,
    placementOptions,
    propertyId,
    propertySummary,
    search,
    selectedAccommodationId,
    summary,
    totalPages,
    assignAccommodation,
    assignSelected,
    autoAssign,
    clearAutoResult,
    clearPlacement,
    fetchAccommodationTypes,
    fetchOptions,
    fetchPropertySummary,
    fetchQueue,
    getOptions,
    preparePlacement,
    refresh,
    resetForProperty,
    selectAccommodation,
    setAccommodationTypeId,
    setCheckInDate,
    setSearch,
    toggleBooking,
  }
})
