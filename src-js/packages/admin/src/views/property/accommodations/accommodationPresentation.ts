import type {
  Accommodation,
  AccommodationBulkCreatePayload,
  AccommodationCreatePayload,
  AccommodationHousekeepingStatus,
  AccommodationLifecycleStatus,
  AccommodationServicePeriod,
  AccommodationTypeListItem,
} from '@ameliastay/shared'

export type AccommodationSortProp = 'name' | 'accommodation_type'
export type AccommodationSortOrder = 'asc' | 'desc'
export type AccommodationNamingPattern = 'sequential' | 'prefix'
export type AccommodationServiceStatus = AccommodationServicePeriod['service_status']

export type AccommodationAddRequest =
  | { kind: 'single'; payload: AccommodationCreatePayload }
  | { kind: 'bulk'; payload: AccommodationBulkCreatePayload }

export interface AccommodationSort {
  prop: AccommodationSortProp
  order: AccommodationSortOrder
}

export interface AccommodationGroup {
  type: Pick<AccommodationTypeListItem, 'id' | 'name'>
  rows: Accommodation[]
  total: number
}

export const serviceStatusBadgeColors: Record<AccommodationServiceStatus, 'red' | 'dusk'> = {
  out_of_order: 'red',
  out_of_service: 'dusk',
}

/** Housekeeping choices from ready to not ready, the order in which rooms are suggested. */
export const housekeepingStatusLabelKeys: ReadonlyArray<{
  value: AccommodationHousekeepingStatus
  labelKey: string
}> = [
  { value: 'inspected', labelKey: 'calendar.unassigned.housekeeping.inspected' },
  { value: 'clean', labelKey: 'calendar.unassigned.housekeeping.clean' },
  { value: 'dirty', labelKey: 'calendar.unassigned.housekeeping.dirty' },
]

export const lifecycleStatusLabelKeys: ReadonlyArray<{
  value: AccommodationLifecycleStatus
  labelKey: string
}> = [
  { value: 'active', labelKey: 'property.accommodations.status.active' },
  { value: 'inactive', labelKey: 'property.accommodations.status.inactive' },
]

const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' })

export const compareAccommodationNames = (left: string, right: string): number =>
  collator.compare(left, right)

const compareRows =
  (sort: AccommodationSort | null) => (left: Accommodation, right: Accommodation) => {
    const byName = compareAccommodationNames(left.accommodation_number, right.accommodation_number)

    return sort?.prop === 'name' && sort.order === 'desc' ? -byName : byName
  }

/**
 * Group the full property list by accommodation type, keeping types without rooms visible
 * when no search or filter narrows the list.
 */
export const groupAccommodations = (
  types: Array<Pick<AccommodationTypeListItem, 'id' | 'name'>>,
  allRows: Accommodation[],
  visibleRows: Accommodation[],
  sort: AccommodationSort | null,
  includeEmptyTypes: boolean,
): AccommodationGroup[] => {
  const groups = types.map<AccommodationGroup>((type) => ({
    type,
    rows: [],
    total: allRows.filter((row) => row.accommodation_type_id === type.id).length,
  }))
  const byType = new Map(groups.map((group) => [group.type.id, group]))

  visibleRows.forEach((row) => {
    let group = byType.get(row.accommodation_type_id)
    if (!group) {
      group = {
        type: { id: row.accommodation_type_id, name: row.accommodation_type_name ?? '' },
        rows: [],
        total: 0,
      }
      byType.set(group.type.id, group)
      groups.push(group)
    }
    group.rows.push(row)
  })

  groups.forEach((group) => {
    group.rows.sort(compareRows(sort))
    group.total = Math.max(group.total, group.rows.length)
  })

  const visibleGroups = groups.filter((group) => group.rows.length > 0 || includeEmptyTypes)
  if (sort?.prop !== 'accommodation_type') return visibleGroups

  const direction = sort.order === 'desc' ? -1 : 1

  return [...visibleGroups].sort(
    (left, right) => direction * compareAccommodationNames(left.type.name, right.type.name),
  )
}

export const matchesAccommodationSearch = (row: Accommodation, search: string): boolean => {
  const query = search.trim().toLocaleLowerCase()

  return query === '' || row.accommodation_number.toLocaleLowerCase().includes(query)
}

/**
 * Next free sequential number after the highest purely numeric name in the property.
 */
export const nextSequentialStart = (rows: Accommodation[], prefix = ''): number => {
  const numbers = rows
    .map((row) => row.accommodation_number)
    .filter((name) => name.startsWith(prefix))
    .map((name) => name.slice(prefix.length))
    .filter((suffix) => /^\d+$/.test(suffix))
    .map(Number)

  return numbers.length ? Math.max(...numbers) + 1 : 1
}

/**
 * Normalize a bulk-add prefix for preview and create.
 *
 * Only leading whitespace is dropped: the server trims every generated name, so a leading space
 * could never survive. Inner and trailing spaces are part of the name (`QA 101`), so they stay.
 */
export const normalizeAccommodationPrefix = (prefix: string): string => prefix.trimStart()

export const buildAccommodationNames = (prefix: string, start: number, count: number): string[] =>
  Array.from({ length: Math.max(count, 0) }, (_, index) => `${prefix}${start + index}`)

export const activeServicePeriodsByAccommodation = (
  periods: AccommodationServicePeriod[],
  today: string,
): Map<number, AccommodationServicePeriod> => {
  const active = new Map<number, AccommodationServicePeriod>()

  periods
    .filter(
      (period) =>
        period.start_date <= today && (period.end_date === null || period.end_date > today),
    )
    .forEach((period) => {
      const current = active.get(period.accommodation_id)
      if (!current || current.service_status === 'out_of_service') {
        active.set(period.accommodation_id, period)
      }
    })

  return active
}
