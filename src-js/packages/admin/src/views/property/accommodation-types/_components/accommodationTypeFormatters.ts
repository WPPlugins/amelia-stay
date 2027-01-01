import type { AccommodationTypeListItem, AccommodationTypeStatus } from '@ameliastay/shared'

type BedConfiguration = {
  beds?: Array<{
    type?: unknown
    count?: unknown
  }>
}

const isBedConfiguration = (value: unknown): value is BedConfiguration => {
  return typeof value === 'object' && value !== null
}

export const formatBedType = (value: unknown): string => {
  if (typeof value !== 'string' || !value.trim()) {
    return ''
  }

  return value.replace(/[-_]+/g, ' ')
}

export const formatBeds = (
  accommodationType: AccommodationTypeListItem,
  fallback: string,
): string => {
  const beds = accommodationType.bed_configurations.flatMap((configuration) => {
    if (!isBedConfiguration(configuration) || !Array.isArray(configuration.beds)) {
      return []
    }

    return configuration.beds
  })
  const labels = beds
    .map((bed) => {
      const type = formatBedType(bed.type)
      const count = typeof bed.count === 'number' && bed.count > 0 ? bed.count : null

      if (!type) {
        return ''
      }

      return count ? `${count} x ${type}` : type
    })
    .filter(Boolean)

  return labels.length ? labels.join(', ') : fallback
}

export const formatBaseOccupancy = (accommodationType: AccommodationTypeListItem): string => {
  const adults = accommodationType.base_occupancy_adults ?? accommodationType.base_occupancy
  const children = accommodationType.base_occupancy_children ?? 0

  return children > 0 ? `${adults} + ${children}` : String(adults)
}

export const statusBadgeColor = (status: AccommodationTypeStatus): 'leaf' | 'dusk' =>
  status === 'active' ? 'leaf' : 'dusk'
