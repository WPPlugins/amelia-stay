import type { AiSetupBed, AiSetupBedType, AiSetupRoomType } from '@ameliastay/shared'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import { isIntegerIn } from '@admin/utils/pages/welcome/utilWelcomeForm'

/** The platform's limits (`RoomType` / `Units` in the Amelia Stay draft schema). */
export const ROOM_TYPES_MAX = 20
export const ROOM_TYPE_NAME_MAX = 120
export const GUESTS_MAX = 20
export const BEDS_MAX = 10
export const BED_COUNT_MAX = 10
export const SIZE_MAX = 10_000
export const UNITS_MAX = 500
export const UNIT_PREFIX_MAX = 20
export const UNIT_START_MAX = 99_999
export const CUSTOM_AMENITIES_MAX = 20
export const CUSTOM_AMENITY_MAX = 60

export const BED_TYPES: readonly AiSetupBedType[] = [
  'single',
  'double',
  'queen',
  'king',
  'twin',
  'sofa_bed',
  'bunk',
  'futon',
  'crib',
]

/**
 * Catalog amenities a room type can carry (`AmenityCatalogDefaults.php`, categories that apply to
 * accommodation types). Anything else is a custom amenity.
 */
export const ROOM_AMENITY_SLUGS: readonly string[] = [
  'air_conditioning',
  'heating',
  'fan',
  'soundproofing',
  'private_entrance',
  'blackout_curtains',
  'indoor_fireplace',
  'non_smoking',
  'linens',
  'wardrobe',
  'sofa_bed',
  'hangers',
  'extra_pillows_blankets',
  'private_bathroom',
  'shower',
  'bathtub',
  'hot_water',
  'hair_dryer',
  'toiletries',
  'towels',
  'bathrobe',
  'slippers',
  'bidet',
  'washer',
  'dryer',
  'drying_rack',
  'iron',
  'kitchen',
  'kitchenette',
  'refrigerator',
  'minibar',
  'microwave',
  'coffee_maker',
  'electric_kettle',
  'toaster',
  'stovetop',
  'oven',
  'dishwasher',
  'kitchenware',
  'dining_table',
  'cooking_basics',
  'wifi',
  'desk',
  'dedicated_workspace',
  'ethernet',
  'telephone',
  'tv',
  'cable_satellite_channels',
  'streaming_services',
  'board_games',
  'books_reading_material',
  'balcony',
  'terrace',
  'patio',
  'outdoor_furniture',
  'outdoor_dining_area',
  'bbq_grill',
  'sea_view',
  'mountain_view',
  'garden_view',
  'city_view',
  'pool_view',
  'swimming_pool',
  'hot_tub',
  'sauna',
  'fitness_center',
  'crib',
  'high_chair',
  'baby_bath',
  'children_books_toys',
  'wheelchair_accessible',
  'roll_in_shower',
  'grab_rails',
  'step_free_access',
  'accessible_toilet',
  'elevator_access',
  'ground_floor',
  'accessible_parking',
  'wide_doorway',
  'well_lit_path',
  'safe',
  'smoke_detector',
  'carbon_monoxide_detector',
  'fire_extinguisher',
  'first_aid_kit',
  'key_card_access',
  'recycling',
  'energy_efficient_lighting',
  'water_saving_fixtures',
]

export interface WelcomeAiRoomTypeRow {
  id: string
  name: string
  base_occupancy: number
  max_occupancy: number
  max_adults: number
  max_children: number
  beds: AiSetupBed[]
  /** Square metres; null when not given. */
  size_sqm: number | null
  amenities: string[]
  custom_amenities: string[]
  units: {
    count: number
    prefix: string
    /** First unit number; NaN = let the platform number it after the types before it. */
    start: number
  }
}

export const toRoomTypeRows = (types: readonly AiSetupRoomType[]): WelcomeAiRoomTypeRow[] =>
  types.map((type) => ({
    id: type.id,
    name: type.name,
    base_occupancy: type.base_occupancy,
    max_occupancy: type.max_occupancy,
    max_adults: type.max_adults,
    max_children: type.max_children,
    beds: type.beds.map((bed) => ({ type: bed.type, count: bed.count })),
    size_sqm: type.size_sqm,
    amenities: [...type.amenities],
    custom_amenities: [...type.custom_amenities],
    units: { count: type.units.count, prefix: type.units.prefix, start: type.units.start },
  }))

/** A new room type as the card adds it: one double bed, two guests, one unit. */
export const newRoomTypeRow = (id: string): WelcomeAiRoomTypeRow => ({
  id,
  name: '',
  base_occupancy: 2,
  max_occupancy: 2,
  max_adults: 2,
  max_children: 0,
  beds: [{ type: 'double', count: 1 }],
  size_sqm: null,
  amenities: [],
  custom_amenities: [],
  units: { count: 1, prefix: '', start: Number.NaN },
})

const isGuests = (value: number) => isIntegerIn(value, 0, GUESTS_MAX)

/** Values the platform's schema takes (the step's own rules come from `isRoomTypesComplete`). */
export const isRoomTypeRowSendable = (row: WelcomeAiRoomTypeRow): boolean =>
  row.name.trim() !== '' &&
  row.name.trim().length <= ROOM_TYPE_NAME_MAX &&
  [row.base_occupancy, row.max_occupancy, row.max_adults, row.max_children].every(isGuests) &&
  row.beds.length <= BEDS_MAX &&
  row.beds.every((bed) => isIntegerIn(bed.count, 1, BED_COUNT_MAX)) &&
  (row.size_sqm === null || isIntegerIn(row.size_sqm, 1, SIZE_MAX)) &&
  row.custom_amenities.length <= CUSTOM_AMENITIES_MAX &&
  row.custom_amenities.every(
    (amenity) => amenity.trim() !== '' && amenity.trim().length <= CUSTOM_AMENITY_MAX,
  ) &&
  isIntegerIn(row.units.count, 1, UNITS_MAX) &&
  row.units.prefix.trim().length <= UNIT_PREFIX_MAX &&
  (Number.isNaN(row.units.start) || isIntegerIn(row.units.start, 0, UNIT_START_MAX))

/**
 * The room types step's patch: the whole list (the platform matches rows by id). Prices are left
 * out (the prices step owns them), and a first unit number only goes when the user changed it:
 * the platform keeps any number it is sent as the user's, so types the user did not number move
 * out of the way when a type before them grows.
 */
export const toRoomTypesPatch = (
  rows: readonly WelcomeAiRoomTypeRow[],
  source: readonly AiSetupRoomType[],
): WelcomeAiPatch | null => {
  if (rows.length > ROOM_TYPES_MAX || !rows.every(isRoomTypeRowSendable)) {
    return null
  }

  return {
    room_types: rows.map((row) => {
      const previous = source.find((type) => type.id === row.id)
      const numbered = !Number.isNaN(row.units.start) && row.units.start !== previous?.units.start

      return {
        id: row.id,
        name: row.name.trim(),
        base_occupancy: row.base_occupancy,
        max_occupancy: row.max_occupancy,
        max_adults: row.max_adults,
        max_children: row.max_children,
        beds: row.beds.map((bed) => ({ type: bed.type, count: bed.count })),
        size_sqm: row.size_sqm,
        amenities: [...new Set(row.amenities)],
        custom_amenities: [...new Set(row.custom_amenities.map((amenity) => amenity.trim()))],
        units: {
          count: row.units.count,
          prefix: row.units.prefix.trim(),
          ...(numbered ? { start: row.units.start } : {}),
        },
      }
    }),
  }
}

/** `Occupancy.php`: what the plugin refuses for a room type. */
export const isOccupancyValid = (row: WelcomeAiRoomTypeRow): boolean =>
  row.base_occupancy >= 1 &&
  row.max_occupancy >= 1 &&
  row.max_adults >= 1 &&
  row.base_occupancy <= row.max_occupancy &&
  row.base_occupancy <= row.max_adults + row.max_children &&
  row.max_adults <= row.max_occupancy &&
  row.max_adults + row.max_children <= row.max_occupancy

/** Names are compared as the platform does: trimmed, in any case. */
export const duplicateRoomTypeNames = (rows: readonly WelcomeAiRoomTypeRow[]): Set<string> => {
  const seen = new Set<string>()
  const duplicates = new Set<string>()

  rows.forEach((row) => {
    const key = row.name.trim().toLowerCase()

    if (key && seen.has(key)) {
      duplicates.add(key)
    }

    seen.add(key)
  })

  return duplicates
}

/** At least one type; unique names; valid occupancy and at least one bed per type. */
export const isRoomTypesComplete = (rows: readonly WelcomeAiRoomTypeRow[]): boolean =>
  rows.length > 0 &&
  duplicateRoomTypeNames(rows).size === 0 &&
  rows.every((row) => isOccupancyValid(row) && row.beds.length > 0)
