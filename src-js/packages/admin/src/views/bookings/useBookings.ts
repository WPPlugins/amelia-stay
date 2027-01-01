import { computed, onScopeDispose, reactive, shallowRef, watch } from 'vue'
import type { Ref } from 'vue'
import { createApiClient, listBookings } from '@ameliastay/shared'
import type {
  BookingListItem,
  BookingListParams,
  BookingView,
  BookingListPage,
  BookingListSort,
} from '@ameliastay/shared'
import type { WindowSettings } from '@admin/types'

export const bookingRequestError = (caught: unknown, fallback: string): string => {
  const response = (
    caught as { responseBody?: { errors?: { message?: string }[]; message?: string } }
  )?.responseBody
  return response?.errors?.[0]?.message || response?.message || fallback
}

export const useBookings = (
  property: Ref<WindowSettings['currentProperty']>,
  t: (key: string) => string,
) => {
  const filters = reactive<Omit<BookingListParams, 'property_id'>>({
    view: 'upcoming',
    payment_state: [],
    source: [],
    issue: [],
    search: '',
    statuses: [],
    accommodation_type_ids: [],
    date_type: 'check_in',
    date_from: '',
    date_to: '',
    page: 1,
    per_page: 10,
    order_by: 'check_in',
    order_dir: 'asc',
  })
  const rows = shallowRef<BookingListItem[]>([])
  const total = shallowRef(0)
  const viewCounts = shallowRef<BookingListPage['view_counts']>()
  const facetCounts = shallowRef<BookingListPage['facet_counts']>()
  const loading = shallowRef(false)
  const error = shallowRef('')
  const params = computed<BookingListParams>(() => ({
    ...filters,
    property_id: property.value?.id ?? 0,
    search: filters.search.trim(),
    statuses: [...filters.statuses],
    payment_state: [...(filters.payment_state ?? [])],
    source: [...(filters.source ?? [])],
    issue: [...(filters.issue ?? [])],
    accommodation_type_ids: [...filters.accommodation_type_ids],
  }))
  let request = 0
  let timer: ReturnType<typeof setTimeout> | undefined
  const load = async () => {
    clearTimeout(timer)
    const token = ++request
    facetCounts.value = undefined
    if (!property.value) {
      rows.value = []
      total.value = 0
      viewCounts.value = undefined
      loading.value = false
      error.value = t('calendar.messages.selectProperty')
      return
    }
    loading.value = true
    error.value = ''
    try {
      const result = await listBookings(createApiClient(), params.value)
      if (token !== request) return
      if (result.total > 0 && filters.page > Math.ceil(result.total / filters.per_page)) {
        filters.page = Math.ceil(result.total / filters.per_page)
        return
      }
      rows.value = result.items
      total.value = result.total
      viewCounts.value = result.view_counts
      facetCounts.value = result.facet_counts
    } catch (caught) {
      if (token === request) error.value = bookingRequestError(caught, t('bookings.loadFailed'))
    } finally {
      if (token === request) loading.value = false
    }
  }
  const filterKey = computed(() =>
    JSON.stringify([
      params.value.property_id,
      filters.view,
      filters.payment_state,
      filters.source,
      filters.issue,
      filters.search,
      filters.statuses,
      filters.accommodation_type_ids,
      filters.date_type,
      filters.date_from,
      filters.date_to,
      filters.order_by,
      filters.order_dir,
      filters.per_page,
    ]),
  )
  watch(
    filterKey,
    () => {
      filters.page = 1
    },
    { flush: 'sync' },
  )
  watch(
    params,
    (next, previous) => {
      ++request
      facetCounts.value = undefined
      loading.value = true
      error.value = ''
      clearTimeout(timer)
      const delay = previous && next.search !== previous.search ? 250 : 0
      timer = setTimeout(() => {
        void load()
      }, delay)
    },
    { immediate: true },
  )
  watch(
    () => property.value?.id,
    () => {
      rows.value = []
      total.value = 0
      viewCounts.value = undefined
    },
  )
  const clear = () => {
    Object.assign(filters, {
      search: '',
      statuses: [],
      payment_state: [],
      source: [],
      issue: [],
      accommodation_type_ids: [],
      date_from: '',
      date_to: '',
    })
  }
  const setView = (view: BookingView) => {
    if (view === filters.view) return
    Object.assign(filters, {
      view,
      statuses: [],
      issue: [],
      date_from: '',
      date_to: '',
      date_type: ['in_house', 'past'].includes(view) ? 'check_out' : 'check_in',
      page: 1,
    })
    setSort(null, null)
  }
  const setSort = (key: BookingListSort | null, direction: 'asc' | 'desc' | null) => {
    const view = filters.view ?? 'upcoming'
    filters.order_by =
      key ??
      (view === 'needs_action'
        ? 'urgency'
        : ['in_house', 'past'].includes(view)
          ? 'check_out'
          : 'check_in')
    filters.order_dir = direction ?? (['past', 'all'].includes(view) ? 'desc' : 'asc')
  }
  onScopeDispose(() => {
    ++request
    clearTimeout(timer)
  })
  return {
    filters,
    rows,
    total,
    viewCounts,
    facetCounts,
    setView,
    setSort,
    loading,
    error,
    params,
    load,
    clear,
  }
}
