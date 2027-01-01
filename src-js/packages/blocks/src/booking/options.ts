import type { SelectControlOption } from '@wordpress/components'
import { formatLabel } from './config'
import type {
  AccommodationBlockAttributes,
  BookingBlockAttributes,
  BookingBlockLabels,
  BookingBlockOptionsData,
  BookingBlockPropertyOption,
} from './types'

export type BookingTargetMode = 'booking' | 'accommodation'

export interface AccommodationTypeChecklistItem {
  id: number
  label: string
  checked: boolean
  unavailable: boolean
}

export interface BookingBlockScopeSummary {
  propertyText: string
  accommodationTypeText: string
  hasMissingProperty: boolean
  hasMissingAccommodationType: boolean
  missingAccommodationTypeIds: number[]
  hasNoActiveProperties: boolean
  hasNoAccommodationTypes: boolean
  requiresAccommodationTypeSelection: boolean
}

export const parsePositiveInt = (raw: unknown): number => {
  if (typeof raw === 'number') {
    return Number.isSafeInteger(raw) && raw > 0 ? raw : 0
  }
  if (typeof raw === 'string') {
    const trimmed = raw.trim()
    if (!/^\d+$/.test(trimmed)) {
      return 0
    }
    const parsed = Number(trimmed)
    return Number.isSafeInteger(parsed) && parsed > 0 ? parsed : 0
  }
  return 0
}

export const parseAccommodationTypeIdsCsv = (raw: unknown): number[] => {
  if (typeof raw === 'number') {
    return Number.isSafeInteger(raw) && raw > 0 ? [raw] : []
  }

  let tokens: unknown[] = []
  if (typeof raw === 'string') {
    const trimmed = raw.trim()
    if (!trimmed || trimmed === '0') {
      return []
    }
    tokens = trimmed.split(',')
  } else if (Array.isArray(raw)) {
    tokens = raw
  } else {
    return []
  }

  if (tokens.length === 0) {
    return []
  }

  const parsedIds: number[] = []
  for (const token of tokens) {
    const id = parsePositiveInt(token)
    if (id <= 0) {
      return []
    }
    parsedIds.push(id)
  }

  return Array.from(new Set(parsedIds)).sort((a, b) => a - b)
}

export const normalizeAccommodationTypeIds = (ids: unknown, legacyTypeId?: unknown): number[] => {
  if (Array.isArray(ids)) {
    const normalized = Array.from(
      new Set(ids.map((item) => parsePositiveInt(item)).filter((id) => id > 0)),
    ).sort((a, b) => a - b)
    if (normalized.length > 0) {
      return normalized
    }
  } else {
    const fromCsv = parseAccommodationTypeIdsCsv(ids)
    if (fromCsv.length > 0) {
      return fromCsv
    }
  }

  const fallback = parsePositiveInt(legacyTypeId)
  return fallback > 0 ? [fallback] : []
}

export const formatAccommodationTypeIdsCsv = (ids: readonly number[]): string => {
  const normalized = normalizeAccommodationTypeIds(ids)
  return normalized.length > 0 ? normalized.join(',') : '0'
}

export const resolveEffectiveProperty = (
  data: BookingBlockOptionsData,
  propertyId: number,
): BookingBlockPropertyOption | null => {
  if (propertyId > 0) {
    return data.properties.find((property) => property.id === propertyId) ?? null
  }

  if (data.default_property_id !== null) {
    const byDefaultId = data.properties.find((property) => property.id === data.default_property_id)
    if (byDefaultId) {
      return byDefaultId
    }
  }

  return data.properties[0] ?? null
}

export const buildPropertySelectOptions = (
  data: BookingBlockOptionsData,
  propertyId: number,
  labels: BookingBlockLabels,
): SelectControlOption[] => {
  const defaultProperty = resolveEffectiveProperty(data, 0)
  const options: SelectControlOption[] = [
    {
      label: defaultProperty
        ? formatLabel(labels.defaultPropertyNamedOption, { name: defaultProperty.name })
        : labels.defaultPropertyOption,
      value: '0',
    },
    ...data.properties.map((property) => ({
      label: property.name,
      value: String(property.id),
    })),
  ]

  if (propertyId > 0 && !data.properties.some((property) => property.id === propertyId)) {
    options.push({
      label: formatLabel(labels.unavailablePropertyOption, { id: propertyId }),
      value: String(propertyId),
    })
  }

  return options
}

export const buildAccommodationTypeSelectOptions = (
  property: BookingBlockPropertyOption | null,
  accommodationTypeId: number,
  labels: BookingBlockLabels,
  firstOptionLabel: string = labels.allAccommodationTypesOption,
): SelectControlOption[] => {
  const types = property?.accommodation_types ?? []
  const options: SelectControlOption[] = [
    {
      label: firstOptionLabel,
      value: '0',
    },
    ...types.map((type) => ({
      label: type.name,
      value: String(type.id),
    })),
  ]

  if (accommodationTypeId > 0 && !types.some((type) => type.id === accommodationTypeId)) {
    options.push({
      label: formatLabel(labels.unavailableAccommodationTypeOption, { id: accommodationTypeId }),
      value: String(accommodationTypeId),
    })
  }

  return options
}

export const buildSingleAccommodationTypeSelectOptions = (
  property: BookingBlockPropertyOption | null,
  accommodationTypeId: number,
  labels: BookingBlockLabels,
): SelectControlOption[] => {
  const types = property?.accommodation_types ?? []
  const options: SelectControlOption[] = []

  if (accommodationTypeId <= 0 || types.length === 0) {
    options.push({
      label: labels.selectAccommodationTypeOption,
      value: '0',
    })
  }

  for (const type of types) {
    options.push({
      label: type.name,
      value: String(type.id),
    })
  }

  if (accommodationTypeId > 0 && !types.some((type) => type.id === accommodationTypeId)) {
    options.push({
      label: formatLabel(labels.unavailableAccommodationTypeOption, { id: accommodationTypeId }),
      value: String(accommodationTypeId),
    })
  }

  return options
}

export const resolveDefaultAccommodationSelection = (
  data: BookingBlockOptionsData,
  propertyId: number,
  accommodationTypeId: number,
): Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'> | null => {
  if (accommodationTypeId > 0) {
    return null
  }

  const effectiveProperty = resolveEffectiveProperty(data, propertyId)
  const firstType = effectiveProperty?.accommodation_types[0]
  if (!effectiveProperty || !firstType) {
    return null
  }

  return {
    propertyId: propertyId > 0 ? propertyId : effectiveProperty.id,
    accommodationTypeId: firstType.id,
  }
}

export const applyAccommodationPropertyChange = (
  data: BookingBlockOptionsData | null,
  nextPropertyId: number,
): Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'> => {
  const normalizedPropertyId = nextPropertyId > 0 ? nextPropertyId : 0
  if (!data) {
    return {
      propertyId: normalizedPropertyId,
      accommodationTypeId: 0,
    }
  }

  const effectiveProperty = resolveEffectiveProperty(data, normalizedPropertyId)
  const firstTypeId = effectiveProperty?.accommodation_types[0]?.id ?? 0

  return {
    propertyId: normalizedPropertyId,
    accommodationTypeId: firstTypeId,
  }
}

export const buildAccommodationTypeChecklistItems = (
  property: BookingBlockPropertyOption | null,
  selectedTypeIds: readonly number[],
  labels: BookingBlockLabels,
): AccommodationTypeChecklistItem[] => {
  const normalizedSelected = normalizeAccommodationTypeIds(selectedTypeIds)
  const selectedSet = new Set(normalizedSelected)
  const types = property?.accommodation_types ?? []
  const activeIds = new Set(types.map((type) => type.id))

  const items: AccommodationTypeChecklistItem[] = types.map((type) => ({
    id: type.id,
    label: type.name,
    checked: selectedSet.has(type.id),
    unavailable: false,
  }))

  for (const id of normalizedSelected) {
    if (!activeIds.has(id)) {
      items.push({
        id,
        label: formatLabel(labels.unavailableAccommodationTypeOption, { id }),
        checked: true,
        unavailable: true,
      })
    }
  }

  return items
}

export const applyPropertyChange = (
  nextPropertyId: number,
): Pick<BookingBlockAttributes, 'propertyId' | 'accommodationTypeId' | 'accommodationTypeIds'> => ({
  propertyId: nextPropertyId > 0 ? nextPropertyId : 0,
  accommodationTypeId: 0,
  accommodationTypeIds: [],
})

export const applyAccommodationTypeChange = (
  currentPropertyId: number,
  defaultPropertyId: number | null,
  nextAccommodationTypeId: number,
): Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'> => {
  const normalizedTypeId = nextAccommodationTypeId > 0 ? nextAccommodationTypeId : 0
  if (normalizedTypeId > 0 && currentPropertyId === 0 && defaultPropertyId !== null) {
    return {
      propertyId: defaultPropertyId,
      accommodationTypeId: normalizedTypeId,
    }
  }

  return {
    propertyId: currentPropertyId > 0 ? currentPropertyId : 0,
    accommodationTypeId: normalizedTypeId,
  }
}

export const toggleAccommodationTypeSelection = (
  currentPropertyId: number,
  defaultPropertyId: number | null,
  currentTypeIds: readonly number[],
  toggledTypeId: number,
  checked: boolean,
): Pick<BookingBlockAttributes, 'propertyId' | 'accommodationTypeId' | 'accommodationTypeIds'> => {
  const normalizedCurrent = normalizeAccommodationTypeIds(currentTypeIds)
  const nextSet = new Set(normalizedCurrent)

  if (toggledTypeId > 0) {
    if (checked) {
      nextSet.add(toggledTypeId)
    } else {
      nextSet.delete(toggledTypeId)
    }
  }

  const nextIds = Array.from(nextSet).sort((a, b) => a - b)
  const resolvedPropertyId =
    nextIds.length > 0 &&
    currentPropertyId === 0 &&
    defaultPropertyId !== null &&
    defaultPropertyId > 0
      ? defaultPropertyId
      : currentPropertyId > 0
        ? currentPropertyId
        : 0

  return {
    propertyId: resolvedPropertyId,
    accommodationTypeId: 0,
    accommodationTypeIds: nextIds,
  }
}

export const clearAccommodationTypeSelection = (
  currentPropertyId: number,
): Pick<BookingBlockAttributes, 'propertyId' | 'accommodationTypeId' | 'accommodationTypeIds'> => ({
  propertyId: currentPropertyId > 0 ? currentPropertyId : 0,
  accommodationTypeId: 0,
  accommodationTypeIds: [],
})

export const buildScopeSummary = (
  data: BookingBlockOptionsData | null,
  attributes: {
    propertyId: number
    accommodationTypeId?: number
    accommodationTypeIds?: readonly number[]
  },
  labels: BookingBlockLabels,
  mode: BookingTargetMode = 'booking',
): BookingBlockScopeSummary => {
  const selectedIds =
    mode === 'accommodation'
      ? parsePositiveInt(attributes.accommodationTypeId) > 0
        ? [parsePositiveInt(attributes.accommodationTypeId)]
        : []
      : normalizeAccommodationTypeIds(
          attributes.accommodationTypeIds,
          attributes.accommodationTypeId,
        )

  const emptyTypesLabel =
    mode === 'accommodation'
      ? labels.selectAccommodationTypeOption
      : labels.allAccommodationTypesOption

  if (!data) {
    return {
      propertyText:
        attributes.propertyId > 0 ? `#${attributes.propertyId}` : labels.defaultPropertyOption,
      accommodationTypeText:
        selectedIds.length > 0 ? selectedIds.map((id) => `#${id}`).join(', ') : emptyTypesLabel,
      hasMissingProperty: false,
      hasMissingAccommodationType: false,
      missingAccommodationTypeIds: [],
      hasNoActiveProperties: false,
      hasNoAccommodationTypes: false,
      requiresAccommodationTypeSelection: false,
    }
  }

  const hasNoActiveProperties = data.properties.length === 0
  const effectiveProperty = resolveEffectiveProperty(data, attributes.propertyId)
  const hasMissingProperty = attributes.propertyId > 0 && effectiveProperty === null
  const hasNoAccommodationTypes =
    !hasNoActiveProperties &&
    !hasMissingProperty &&
    effectiveProperty !== null &&
    effectiveProperty.accommodation_types.length === 0

  const missingAccommodationTypeIds = hasMissingProperty
    ? []
    : selectedIds.filter(
        (id) => !(effectiveProperty?.accommodation_types.some((type) => type.id === id) ?? false),
      )

  let propertyText = labels.scopeUnconfigured
  if (hasMissingProperty) {
    propertyText = formatLabel(labels.unavailablePropertyOption, { id: attributes.propertyId })
  } else if (effectiveProperty) {
    propertyText =
      attributes.propertyId === 0
        ? formatLabel(labels.scopeDefaultProperty, { name: effectiveProperty.name })
        : effectiveProperty.name
  }

  const accommodationTypeText =
    selectedIds.length === 0
      ? emptyTypesLabel
      : selectedIds
          .map((id) => {
            if (!hasMissingProperty && effectiveProperty) {
              const found = effectiveProperty.accommodation_types.find((type) => type.id === id)
              if (found) {
                return found.name
              }
            }
            return formatLabel(labels.unavailableAccommodationTypeOption, { id })
          })
          .join(', ')

  const requiresAccommodationTypeSelection =
    mode === 'accommodation' &&
    selectedIds.length === 0 &&
    !hasNoActiveProperties &&
    !hasMissingProperty &&
    !hasNoAccommodationTypes

  return {
    propertyText,
    accommodationTypeText,
    hasMissingProperty,
    hasMissingAccommodationType: missingAccommodationTypeIds.length > 0,
    missingAccommodationTypeIds,
    hasNoActiveProperties,
    hasNoAccommodationTypes,
    requiresAccommodationTypeSelection,
  }
}

export const parseShortcodeAttributes = (
  named: Record<string, string | undefined>,
): BookingBlockAttributes => {
  const accommodationTypeIds = parseAccommodationTypeIdsCsv(
    named.type ?? named.accommodation_type_id,
  )

  return {
    propertyId: parsePositiveInt(named.property ?? named.property_id),
    accommodationTypeId: 0,
    accommodationTypeIds,
    ratePlanId: parsePositiveInt(named.rate_plan ?? named.rate_plan_id),
  }
}

export const parseAccommodationShortcodeAttributes = (
  named: Record<string, string | undefined>,
): AccommodationBlockAttributes => ({
  propertyId: parsePositiveInt(named.property ?? named.property_id),
  accommodationTypeId: parsePositiveInt(named.type ?? named.accommodation_type_id),
  ratePlanId: parsePositiveInt(named.rate_plan ?? named.rate_plan_id),
})

const FORM_BLOCK_NAMES = new Set(['ameliastay/booking', 'ameliastay/accommodation'])

interface BlockTreeNode {
  name?: unknown
  innerBlocks?: unknown
}

export const countFormBlocksInTree = (blocks: unknown): number => {
  if (!Array.isArray(blocks)) {
    return 0
  }

  let count = 0
  for (const item of blocks) {
    if (!item || typeof item !== 'object') {
      continue
    }
    const node = item as BlockTreeNode
    if (typeof node.name === 'string' && FORM_BLOCK_NAMES.has(node.name)) {
      count += 1
    }
    if (Array.isArray(node.innerBlocks)) {
      count += countFormBlocksInTree(node.innerBlocks)
    }
  }

  return count
}
