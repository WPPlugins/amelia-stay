import type { RoomSizeUnit } from '@admin/types'

type RoomSizeInput = number | string | null | undefined

export const SQUARE_METERS_TO_SQUARE_FEET = 10.76391041671

// Sizes are stored in square metres with two decimals.
const SQUARE_METERS_STORAGE_FACTOR = 100

export const normalizeRoomSizeUnit = (unit?: string): RoomSizeUnit =>
  unit === 'sqft' ? 'sqft' : 'sqm'

export const formatRoomSizeNumber = (
  sizeSqm: RoomSizeInput,
  unit: RoomSizeUnit = 'sqm',
): string => {
  if (sizeSqm === null || typeof sizeSqm === 'undefined' || sizeSqm === '') {
    return ''
  }

  const numericSize = Number(sizeSqm)

  if (!Number.isFinite(numericSize)) {
    return ''
  }

  if (unit === 'sqft') {
    return String(Math.round(numericSize * SQUARE_METERS_TO_SQUARE_FEET))
  }

  return String(numericSize)
}

export const formatRoomSizeDisplayValue = (
  sizeSqm: RoomSizeInput,
  unit: RoomSizeUnit = 'sqm',
  fallback = '',
): string => formatRoomSizeNumber(sizeSqm, unit) || fallback

/**
 * Converts a size typed in the given unit to square metres, the unit sizes are stored in.
 * Returns null for an empty value and NaN for a value that is not a number.
 */
export const convertRoomSizeToSqm = (
  size: RoomSizeInput,
  unit: RoomSizeUnit = 'sqm',
): number | null => {
  const value = typeof size === 'string' ? size.trim() : size

  if (value === null || typeof value === 'undefined' || value === '') {
    return null
  }

  const numericSize = Number(value)

  if (!Number.isFinite(numericSize)) {
    return Number.NaN
  }

  if (unit === 'sqft') {
    return (
      Math.round((numericSize / SQUARE_METERS_TO_SQUARE_FEET) * SQUARE_METERS_STORAGE_FACTOR) /
      SQUARE_METERS_STORAGE_FACTOR
    )
  }

  return numericSize
}

/**
 * Square metres to save for a size typed in the given unit. A value that still equals the
 * displayed stored size keeps the stored square metres, so saving an untouched form never
 * changes them.
 */
export const resolveRoomSizeSqm = (
  size: RoomSizeInput,
  unit: RoomSizeUnit = 'sqm',
  storedSizeSqm: number | null = null,
): number | null => {
  const sizeSqm = convertRoomSizeToSqm(size, unit)

  if (sizeSqm === null || storedSizeSqm === null) {
    return sizeSqm
  }

  return Number(size) === Number(formatRoomSizeNumber(storedSizeSqm, unit))
    ? storedSizeSqm
    : sizeSqm
}

const utilRoomSize = () => {
  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const getRoomSizeUnit = (): RoomSizeUnit =>
    normalizeRoomSizeUnit(windowSettings.value.measurementSettings?.roomSizeUnit)

  const formatRoomSizeValue = (sizeSqm: RoomSizeInput, fallback = ''): string =>
    formatRoomSizeDisplayValue(sizeSqm, getRoomSizeUnit(), fallback)

  return {
    formatRoomSizeValue,
    getRoomSizeUnit,
  }
}

export default utilRoomSize
