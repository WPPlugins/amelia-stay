import type { SelectControlOption } from '@wordpress/components'
import {
  formatAccommodationTypeIdsCsv,
  parseAccommodationTypeIdsCsv,
  parsePositiveInt,
  resolveDefaultAccommodationSelection,
  resolveEffectiveProperty,
} from '../booking/options'
import type {
  AccommodationBlockAttributes,
  BookingBlockAttributes,
  BookingBlockLabels,
  BookingBlockOptionsData,
} from '../booking/types'
import type {
  BookingDiviModuleAttrs,
  DiviInnerContentAttr,
  DiviModuleMetadata,
  DiviSelectOptionsMap,
} from './types'

export const parseDiviInt = parsePositiveInt

const unwrapDiviAttr = (attr: unknown): unknown => {
  if (!attr || typeof attr !== 'object') {
    return attr
  }

  const candidate = attr as DiviInnerContentAttr
  if (candidate.innerContent && typeof candidate.innerContent === 'object') {
    if (
      candidate.innerContent.desktop &&
      typeof candidate.innerContent.desktop === 'object' &&
      'value' in candidate.innerContent.desktop
    ) {
      return candidate.innerContent.desktop.value
    }
    if ('value' in candidate.innerContent) {
      return candidate.innerContent.value
    }
  }

  if (candidate.desktop && typeof candidate.desktop === 'object' && 'value' in candidate.desktop) {
    return candidate.desktop.value
  }

  return 'value' in candidate ? candidate.value : undefined
}

export const extractDiviBookingAttributes = (
  attrs: BookingDiviModuleAttrs | undefined,
): BookingBlockAttributes => {
  const rawType = unwrapDiviAttr(attrs?.accommodationTypeId)
  const accommodationTypeIds = parseAccommodationTypeIdsCsv(rawType)

  return {
    propertyId: parseDiviInt(unwrapDiviAttr(attrs?.propertyId)),
    accommodationTypeId: parseDiviInt(rawType),
    ...(accommodationTypeIds.length > 0 ? { accommodationTypeIds } : {}),
    ratePlanId: parseDiviInt(unwrapDiviAttr(attrs?.ratePlanId)),
  }
}

export const extractDiviAccommodationAttributes = (
  attrs: BookingDiviModuleAttrs | undefined,
): AccommodationBlockAttributes => ({
  propertyId: parseDiviInt(unwrapDiviAttr(attrs?.propertyId)),
  accommodationTypeId: parseDiviInt(unwrapDiviAttr(attrs?.accommodationTypeId)),
  ratePlanId: parseDiviInt(unwrapDiviAttr(attrs?.ratePlanId)),
})

export const toDiviAttrValue = (id: number): { desktop: { value: string } } => ({
  desktop: {
    value: String(id > 0 ? id : 0),
  },
})

export const toDiviSelectOptions = (
  options: readonly SelectControlOption[],
): DiviSelectOptionsMap => {
  const mapped: DiviSelectOptionsMap = {}
  for (const option of options) {
    mapped[String(option.value)] = {
      label: option.label,
    }
  }
  return mapped
}

export const buildDiviModuleMetadata = (
  baseMetadata: DiviModuleMetadata,
  labels: BookingBlockLabels,
): DiviModuleMetadata => {
  const cloned = JSON.parse(JSON.stringify(baseMetadata)) as DiviModuleMetadata

  cloned.title = labels.diviModuleTitle
  cloned.titles = labels.diviModulePluralTitle

  const adminLabelDesktop = cloned.attributes.module?.default?.meta as
    | { adminLabel?: { desktop?: { value?: string } } }
    | undefined
  if (adminLabelDesktop?.adminLabel?.desktop) {
    adminLabelDesktop.adminLabel.desktop.value = labels.diviModuleTitle
  }

  const propertyItem = cloned.attributes.propertyId?.settings?.innerContent?.item
  if (propertyItem) {
    propertyItem.label = labels.propertyLabel
    propertyItem.description = labels.propertyHelp
  }

  const typeItem = cloned.attributes.accommodationTypeId?.settings?.innerContent?.item
  if (typeItem) {
    typeItem.label = labels.accommodationTypeLabel
    typeItem.description = labels.accommodationTypeHelp
  }

  return cloned
}

export const buildDiviAccommodationModuleMetadata = (
  baseMetadata: DiviModuleMetadata,
  labels: BookingBlockLabels,
): DiviModuleMetadata => {
  const cloned = JSON.parse(JSON.stringify(baseMetadata)) as DiviModuleMetadata

  cloned.title = labels.diviAccommodationModuleTitle
  cloned.titles = labels.diviAccommodationModulePluralTitle

  const adminLabelDesktop = cloned.attributes.module?.default?.meta as
    | { adminLabel?: { desktop?: { value?: string } } }
    | undefined
  if (adminLabelDesktop?.adminLabel?.desktop) {
    adminLabelDesktop.adminLabel.desktop.value = labels.diviAccommodationModuleTitle
  }

  const propertyItem = cloned.attributes.propertyId?.settings?.innerContent?.item
  if (propertyItem) {
    propertyItem.label = labels.propertyLabel
    propertyItem.description = labels.accommodationPropertyHelp
  }

  const typeItem = cloned.attributes.accommodationTypeId?.settings?.innerContent?.item
  if (typeItem) {
    typeItem.label = labels.accommodationTypeLabel
    typeItem.description = labels.singleAccommodationTypeHelp
  }

  return cloned
}

export interface DependentAttrSyncState {
  ownerId?: string | null
  previous: Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>
  pending: Partial<Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>> | null
}

const resolveSyncOptions = (
  optionsOrDefaultPropertyId: BookingBlockOptionsData | number | null,
): { options: BookingBlockOptionsData | null; defaultPropertyId: number | null } => {
  if (typeof optionsOrDefaultPropertyId === 'number' || optionsOrDefaultPropertyId === null) {
    return {
      options: null,
      defaultPropertyId: optionsOrDefaultPropertyId,
    }
  }

  return {
    options: optionsOrDefaultPropertyId,
    defaultPropertyId: optionsOrDefaultPropertyId.default_property_id,
  }
}

const computeInitialAccommodationDispatch = (
  options: BookingBlockOptionsData | null,
  current: Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>,
): Partial<Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>> | null => {
  if (!options || current.accommodationTypeId > 0) {
    return null
  }

  const defaults = resolveDefaultAccommodationSelection(
    options,
    current.propertyId,
    current.accommodationTypeId,
  )
  if (!defaults) {
    return null
  }

  return defaults.propertyId !== current.propertyId
    ? defaults
    : { accommodationTypeId: defaults.accommodationTypeId }
}

export const computeDependentAttrSync = (
  previous: Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>,
  current: Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>,
  optionsOrDefaultPropertyId: BookingBlockOptionsData | number | null,
): Partial<Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>> | null => {
  const { options, defaultPropertyId } = resolveSyncOptions(optionsOrDefaultPropertyId)

  if (previous.propertyId !== current.propertyId) {
    const nextTypeId = options
      ? (resolveEffectiveProperty(options, current.propertyId)?.accommodation_types[0]?.id ?? 0)
      : 0
    return current.accommodationTypeId !== nextTypeId ? { accommodationTypeId: nextTypeId } : null
  }

  const initialDispatch = computeInitialAccommodationDispatch(options, current)
  if (initialDispatch) {
    return initialDispatch
  }

  if (
    previous.accommodationTypeId !== current.accommodationTypeId &&
    current.accommodationTypeId > 0 &&
    current.propertyId === 0 &&
    defaultPropertyId !== null &&
    defaultPropertyId > 0
  ) {
    return {
      propertyId: defaultPropertyId,
    }
  }

  return null
}

export const stepDependentAttrSync = (
  state: DependentAttrSyncState,
  current: Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>,
  optionsOrDefaultPropertyId: BookingBlockOptionsData | number | null,
  ownerId?: string | null,
): {
  nextState: DependentAttrSyncState
  dispatch: Partial<Pick<AccommodationBlockAttributes, 'propertyId' | 'accommodationTypeId'>> | null
} => {
  const { options } = resolveSyncOptions(optionsOrDefaultPropertyId)

  if (ownerId !== undefined) {
    const normalizedOwner = ownerId || null
    if (!normalizedOwner || (state.ownerId ?? null) !== normalizedOwner) {
      const initialDispatch = normalizedOwner
        ? computeInitialAccommodationDispatch(options, current)
        : null
      return {
        nextState: {
          ownerId: normalizedOwner,
          previous: {
            propertyId: current.propertyId,
            accommodationTypeId: current.accommodationTypeId,
          },
          pending: initialDispatch,
        },
        dispatch: initialDispatch,
      }
    }
  }

  const nextOwnerField = ownerId !== undefined ? { ownerId } : {}

  if (state.pending) {
    const propertySettled =
      state.pending.propertyId === undefined || current.propertyId === state.pending.propertyId
    const typeSettled =
      state.pending.accommodationTypeId === undefined ||
      current.accommodationTypeId === state.pending.accommodationTypeId

    if (propertySettled && typeSettled) {
      return {
        nextState: {
          ...nextOwnerField,
          previous: {
            propertyId: current.propertyId,
            accommodationTypeId: current.accommodationTypeId,
          },
          pending: null,
        },
        dispatch: null,
      }
    }

    if (
      current.propertyId === state.previous.propertyId &&
      current.accommodationTypeId === state.previous.accommodationTypeId
    ) {
      return {
        nextState: state,
        dispatch: null,
      }
    }
  }

  const dispatch = computeDependentAttrSync(state.previous, current, optionsOrDefaultPropertyId)
  return {
    nextState: {
      ...nextOwnerField,
      previous: {
        propertyId: current.propertyId,
        accommodationTypeId: current.accommodationTypeId,
      },
      pending: dispatch,
    },
    dispatch,
  }
}

export interface MultiDependentAttrSyncSnapshot {
  propertyId: number
  typeCsv: string
}

export interface MultiDependentAttrSyncState {
  ownerId?: string | null
  previous: MultiDependentAttrSyncSnapshot
  pending: Partial<MultiDependentAttrSyncSnapshot> | null
}

export const normalizeDiviTypeCsv = (ids: readonly number[]): string =>
  formatAccommodationTypeIdsCsv(ids)

export const computeMultiDependentAttrSync = (
  previous: MultiDependentAttrSyncSnapshot,
  current: MultiDependentAttrSyncSnapshot,
  defaultPropertyId: number | null,
): Partial<MultiDependentAttrSyncSnapshot> | null => {
  if (previous.propertyId !== current.propertyId) {
    return current.typeCsv !== '0' ? { typeCsv: '0' } : null
  }

  if (
    previous.typeCsv !== current.typeCsv &&
    current.typeCsv !== '0' &&
    current.propertyId === 0 &&
    defaultPropertyId !== null &&
    defaultPropertyId > 0
  ) {
    return {
      propertyId: defaultPropertyId,
    }
  }

  return null
}

export const stepMultiDependentAttrSync = (
  state: MultiDependentAttrSyncState,
  current: MultiDependentAttrSyncSnapshot,
  defaultPropertyId: number | null,
  ownerId?: string | null,
): {
  nextState: MultiDependentAttrSyncState
  dispatch: Partial<MultiDependentAttrSyncSnapshot> | null
} => {
  if (ownerId !== undefined) {
    const normalizedOwner = ownerId || null
    if (!normalizedOwner || (state.ownerId ?? null) !== normalizedOwner) {
      return {
        nextState: {
          ownerId: normalizedOwner,
          previous: {
            propertyId: current.propertyId,
            typeCsv: current.typeCsv,
          },
          pending: null,
        },
        dispatch: null,
      }
    }
  }

  const nextOwnerField = ownerId !== undefined ? { ownerId } : {}

  if (state.pending) {
    const propertySettled =
      state.pending.propertyId === undefined || current.propertyId === state.pending.propertyId
    const typeSettled =
      state.pending.typeCsv === undefined || current.typeCsv === state.pending.typeCsv

    if (propertySettled && typeSettled) {
      return {
        nextState: {
          ...nextOwnerField,
          previous: {
            propertyId: current.propertyId,
            typeCsv: current.typeCsv,
          },
          pending: null,
        },
        dispatch: null,
      }
    }

    if (
      current.propertyId === state.previous.propertyId &&
      current.typeCsv === state.previous.typeCsv
    ) {
      return {
        nextState: state,
        dispatch: null,
      }
    }
  }

  const dispatch = computeMultiDependentAttrSync(state.previous, current, defaultPropertyId)
  return {
    nextState: {
      ...nextOwnerField,
      previous: {
        propertyId: current.propertyId,
        typeCsv: current.typeCsv,
      },
      pending: dispatch,
    },
    dispatch,
  }
}
