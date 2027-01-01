import type {
  AiSetupError,
  AiSetupPropertyType,
  ManualSetupPayload,
  ManualSetupPolicy,
} from '@ameliastay/shared'
import {
  DEFAULT_CURRENCY,
  SUPPORTED_CURRENCIES,
  hasTooManyDecimals,
  isAmountText,
  isEmailText,
  isIntegerIn,
  isTimeZone,
  majorToMinor,
  moneyOf,
} from '@admin/utils/pages/welcome/utilWelcomeForm'

/** The plugin's limits, the same as an AI setup's. */
export const MANUAL_LIMITS = {
  propertyName: 200,
  address: 255,
  roomTypeName: 120,
  /** The platform's `MAX_ROOM_TYPES`, the plugin's `ManualSetupPlanBuilder::MAX_ROOM_TYPES`. */
  roomTypes: 20,
  guests: 20,
  units: 500,
  email: 254,
  /** The plugin's `Money::MAX_CENTS`. */
  priceMinorMax: 9_999_999_999,
} as const

/** The wizard's steps, in order. */
export const MANUAL_STEPS = ['welcome', 'property', 'rooms', 'prices', 'policy', 'page'] as const

export type WelcomeManualStep = (typeof MANUAL_STEPS)[number]

/** The kinds of property the wizard offers; the plugin accepts the others too. */
export const MANUAL_PROPERTY_TYPES: readonly AiSetupPropertyType[] = [
  'hotel',
  'bnb',
  'vacation_rental',
]

/** The cancellation presets, the default first (`CancellationPolicyPresets` in the plugin). */
export const MANUAL_POLICIES: readonly ManualSetupPolicy[] = ['flexible', 'moderate', 'strict']

export const DEFAULT_POLICY: ManualSetupPolicy = 'flexible'

/** One room type of the form: its guests, units and base nightly price. */
export interface WelcomeManualRoomType {
  name: string
  max_occupancy: number
  /** The guests the base price is for. */
  base_occupancy: number
  units: number
  /** Major units as typed. */
  price: string
}

/**
 * The manual setup: the property, its room types (one to start with, each with its units), their
 * base nightly prices and the cancellation preset. Check-in and check-out hours, city and taxes
 * are the plugin's defaults, changed later in Settings.
 */
export interface WelcomeManualForm {
  property: {
    name: string
    type: AiSetupPropertyType | null
    address: string
    country_code: string
    timezone: string
    currency: string
    /** Where booking notifications go; blank means the site's admin email. */
    notification_email: string
  }
  room_types: WelcomeManualRoomType[]
  policy: ManualSetupPolicy
}

/** The fields outside the room types, by their path in the form. */
export const MANUAL_FIELDS = [
  'property.name',
  'property.type',
  'property.address',
  'property.country_code',
  'property.timezone',
  'property.currency',
  'property.notification_email',
  'policy',
] as const

export type WelcomeManualRoomTypeKey =
  | 'name'
  | 'max_occupancy'
  | 'base_occupancy'
  | 'units'
  | 'price'

/** A room type's field, by its position: `room_types.0.price`. Also its path in the request. */
export type WelcomeManualRoomTypeField = `room_types.${number}.${WelcomeManualRoomTypeKey}`

export type WelcomeManualField = (typeof MANUAL_FIELDS)[number] | WelcomeManualRoomTypeField

/** One problem per field, as a translation key and its parameters. */
export type WelcomeManualErrors = Partial<
  Record<WelcomeManualField, { key: string; params?: Record<string, number> }>
>

/** What the server refused per field, in its own words (already translated by the plugin). */
export type WelcomeManualServerErrors = Partial<Record<WelcomeManualField, string>>

const ROOM_TYPE_FIELD = /^room_types\.\d+\.(?:name|max_occupancy|base_occupancy|units|price)$/

const isManualField = (path: string): path is WelcomeManualField =>
  (MANUAL_FIELDS as readonly string[]).includes(path) || ROOM_TYPE_FIELD.test(path)

/** The path of a room type's field. */
export const roomTypeField = (
  index: number,
  key: WelcomeManualRoomTypeKey,
): WelcomeManualRoomTypeField => `room_types.${index}.${key}`

/**
 * The field errors of a refused save: a 422 carries `details.fields` (request path → message).
 * Paths the form has no field for are left out; the error's message covers them.
 */
export const serverFieldErrorsOf = (
  error: Pick<AiSetupError, 'details'>,
): WelcomeManualServerErrors => {
  const fields = error.details.fields
  const errors: WelcomeManualServerErrors = {}

  if (typeof fields !== 'object' || fields === null || Array.isArray(fields)) {
    return errors
  }

  for (const [path, message] of Object.entries(fields)) {
    if (isManualField(path) && typeof message === 'string' && message) {
      errors[path] = message
    }
  }

  return errors
}

/** The value a field holds, by its path; undefined for a room type that is no longer there. */
export const manualFieldValue = (form: WelcomeManualForm, field: WelcomeManualField): unknown => {
  const [section, ...keys] = field.split('.')

  if (section === 'room_types') {
    const room: WelcomeManualRoomType | undefined = form.room_types[Number(keys[0])]

    return room?.[keys[1] as WelcomeManualRoomTypeKey]
  }

  if (section === 'policy') {
    return form.policy
  }

  const values: Record<string, unknown> = form.property

  return values[keys[0]]
}

/** A plain copy of the form as it is now, to tell later which fields were edited since. */
export const copyManualForm = (form: WelcomeManualForm): WelcomeManualForm => ({
  property: { ...form.property },
  room_types: form.room_types.map((room) => ({ ...room })),
  policy: form.policy,
})

/** The wizard step that renders a given form field. */
export const stepOfField = (field: WelcomeManualField): WelcomeManualStep => {
  if (field === 'policy') {
    return 'policy'
  }

  if (field.startsWith('property.')) {
    return 'property'
  }

  return field.endsWith('.price') ? 'prices' : 'rooms'
}

/** The earliest wizard step that has a server field error, or null when none do. */
export const firstStepWithServerError = (
  errors: WelcomeManualServerErrors,
): WelcomeManualStep | null => {
  const steps = new Set(
    Object.keys(errors).map((field) => stepOfField(field as WelcomeManualField)),
  )

  return MANUAL_STEPS.find((step) => steps.has(step)) ?? null
}

/**
 * The server errors still standing: one goes once its field no longer holds the value it was
 * refused with (the user edited it); the others stay until the next save.
 */
export const remainingServerErrors = (
  errors: WelcomeManualServerErrors,
  refused: WelcomeManualForm,
  form: WelcomeManualForm,
): WelcomeManualServerErrors =>
  Object.fromEntries(
    Object.entries(errors).filter(([field]) => {
      const path = field as WelcomeManualField

      return manualFieldValue(form, path) === manualFieldValue(refused, path)
    }),
  ) as WelcomeManualServerErrors

/** What the first room type is called before the owner names it, per kind of property. */
export interface ManualRoomTypeDefaults {
  /** "Standard room": a hotel's or a B&B's first room type. */
  roomName?: string
  /** "Whole property": a vacation rental's one unit. */
  wholePropertyName?: string
}

/** A room type as the form adds it: two guests, in the price too, one unit. */
export const createManualRoomType = (name = ''): WelcomeManualRoomType => ({
  name,
  max_occupancy: 2,
  base_occupancy: 2,
  units: 1,
  price: '',
})

/** The room type a vacation rental starts with: the whole place, four guests, one unit. */
export const createWholePropertyRoomType = (name = ''): WelcomeManualRoomType => ({
  name,
  max_occupancy: 4,
  base_occupancy: 2,
  units: 1,
  price: '',
})

/**
 * The room types a fresh form starts with for a kind of property: one suggested row, named after
 * the kind. Used again when the kind changes while the rows are still the suggested ones.
 */
export const suggestedRoomTypes = (
  type: AiSetupPropertyType | null,
  names: ManualRoomTypeDefaults = {},
): WelcomeManualRoomType[] =>
  type === 'vacation_rental'
    ? [createWholePropertyRoomType(names.wholePropertyName ?? '')]
    : [createManualRoomType(names.roomName ?? '')]

/** Whether the rows are still what `suggestedRoomTypes` gave for one of the kinds, untouched. */
export const isSuggestedRoomTypes = (
  rooms: WelcomeManualRoomType[],
  names: ManualRoomTypeDefaults = {},
): boolean =>
  MANUAL_PROPERTY_TYPES.some(
    (type) => JSON.stringify(rooms) === JSON.stringify(suggestedRoomTypes(type, names)),
  )

/** Whether the form's room types are one unit each (a vacation rental). */
export const isSingleUnit = (form: Pick<WelcomeManualForm, 'property'>): boolean =>
  form.property.type === 'vacation_rental'

export interface ManualFormDefaults {
  timezone?: string | null
  browserTimezone?: string | null
  timeZoneCountries?: Record<string, string>
  countryCurrencies?: Record<string, string>
  countryCodes?: readonly string[]
  /** The site's title, suggested as the property's name. */
  siteName?: string | null
  /** The site's admin email, suggested for booking notifications. */
  adminEmail?: string | null
  roomTypeNames?: ManualRoomTypeDefaults
}

/**
 * A fresh form, filled with what the site knows. The time zone is the site's when WordPress has
 * one, otherwise the browser's; the country is the one that zone lies in and the currency is that
 * country's. The site's title is the property's name and its admin email takes the notifications.
 * All of it is a suggestion the owner can change: the browser says where the person setting up
 * sits, not where the property is.
 */
export const createManualForm = (defaults: ManualFormDefaults = {}): WelcomeManualForm => {
  const timezone =
    [defaults.timezone, defaults.browserTimezone].find((zone) => isTimeZone(zone)) ?? ''
  const zoneCountry = defaults.timeZoneCountries?.[timezone] ?? ''
  const country =
    !defaults.countryCodes || defaults.countryCodes.includes(zoneCountry) ? zoneCountry : ''
  const currency = defaults.countryCurrencies?.[country] ?? ''

  return {
    property: {
      name: (defaults.siteName ?? '').trim().slice(0, MANUAL_LIMITS.propertyName),
      type: 'hotel',
      address: '',
      country_code: country,
      timezone,
      currency: SUPPORTED_CURRENCIES.includes(currency) ? currency : DEFAULT_CURRENCY,
      notification_email: (defaults.adminEmail ?? '').trim(),
    },
    room_types: suggestedRoomTypes('hotel', defaults.roomTypeNames),
    policy: DEFAULT_POLICY,
  }
}

const REQUIRED = { key: 'welcome.validation.required' }

const tooLong = (max: number) => ({ key: 'welcome.validation.tooLong', params: { max } })

const range = (min: number, max: number) => ({
  key: 'welcome.validation.range',
  params: { min, max },
})

const text = (value: string, max: number) => {
  if (!value.trim()) {
    return REQUIRED
  }

  return value.trim().length > max ? tooLong(max) : undefined
}

const optionalText = (value: string, max: number) =>
  value.trim().length > max ? tooLong(max) : undefined

/** Names more than one room type has, compared the way the plugin does: trimmed, any case. */
const duplicateNames = (rooms: WelcomeManualRoomType[]): Set<string> => {
  const seen = new Set<string>()
  const duplicates = new Set<string>()

  for (const room of rooms) {
    const name = room.name.trim().toLowerCase()

    if (name && seen.has(name)) {
      duplicates.add(name)
    }

    seen.add(name)
  }

  return duplicates
}

const validateProperty = (form: WelcomeManualForm): WelcomeManualErrors => {
  const { property } = form

  return {
    'property.name': text(property.name, MANUAL_LIMITS.propertyName),
    'property.type': property.type ? undefined : REQUIRED,
    'property.address': optionalText(property.address, MANUAL_LIMITS.address),
    'property.country_code': /^[A-Z]{2}$/.test(property.country_code) ? undefined : REQUIRED,
    'property.timezone': isTimeZone(property.timezone) ? undefined : REQUIRED,
    'property.currency': SUPPORTED_CURRENCIES.includes(property.currency) ? undefined : REQUIRED,
    'property.notification_email': isEmailText(property.notification_email)
      ? undefined
      : { key: 'welcome.validation.email' },
  }
}

/**
 * The guests in the price, said the way the owner sees the problem: not a number, or more than the
 * room holds (never a bare "from 1 to 1").
 */
const baseGuestsError = (room: WelcomeManualRoomType, maxOk: boolean) => {
  const max = maxOk ? room.max_occupancy : MANUAL_LIMITS.guests

  if (!isIntegerIn(room.base_occupancy, 1, MANUAL_LIMITS.guests)) {
    return range(1, max)
  }

  return room.base_occupancy > max
    ? { key: 'welcome.validation.baseOverMax', params: { max } }
    : undefined
}

/** The rooms step: names, guests and units; the prices are the next step's. */
const validateRooms = (form: WelcomeManualForm): WelcomeManualErrors => {
  const rooms = form.room_types
  const duplicates = duplicateNames(rooms)
  const singleUnit = isSingleUnit(form)
  const errors: WelcomeManualErrors = {}

  rooms.forEach((room, index) => {
    const maxOk = isIntegerIn(room.max_occupancy, 1, MANUAL_LIMITS.guests)

    errors[roomTypeField(index, 'name')] = duplicates.has(room.name.trim().toLowerCase())
      ? { key: 'welcome.validation.duplicateName' }
      : text(room.name, MANUAL_LIMITS.roomTypeName)
    errors[roomTypeField(index, 'max_occupancy')] = maxOk
      ? undefined
      : range(1, MANUAL_LIMITS.guests)
    errors[roomTypeField(index, 'base_occupancy')] = baseGuestsError(room, maxOk)
    errors[roomTypeField(index, 'units')] =
      singleUnit || isIntegerIn(room.units, 1, MANUAL_LIMITS.units)
        ? undefined
        : { key: 'welcome.validation.units', params: { min: 1, max: MANUAL_LIMITS.units } }
  })

  return errors
}

const validatePrices = (form: WelcomeManualForm): WelcomeManualErrors => {
  const errors: WelcomeManualErrors = {}

  form.room_types.forEach((room, index) => {
    const field = roomTypeField(index, 'price')

    if (!room.price.trim()) {
      errors[field] = REQUIRED
    } else if (!isAmountText(room.price)) {
      errors[field] = { key: 'welcome.validation.priceInvalid' }
    } else if (hasTooManyDecimals(room.price)) {
      errors[field] = { key: 'welcome.validation.amountDecimals' }
    } else {
      const minor = majorToMinor(room.price) ?? 0

      if (minor < 1) {
        errors[field] = { key: 'welcome.validation.priceAboveZero' }
      } else if (minor > MANUAL_LIMITS.priceMinorMax) {
        errors[field] = { key: 'welcome.validation.priceInvalid' }
      }
    }
  })

  return errors
}

const validatePolicy = (form: WelcomeManualForm): WelcomeManualErrors => ({
  policy: MANUAL_POLICIES.includes(form.policy) ? undefined : REQUIRED,
})

const withErrorsOnly = (errors: WelcomeManualErrors): WelcomeManualErrors =>
  Object.fromEntries(
    Object.entries(errors).filter(([, error]) => error !== undefined),
  ) as WelcomeManualErrors

/** The problems of one step's fields; the welcome and page steps have none. */
export const validateStep = (
  step: WelcomeManualStep,
  form: WelcomeManualForm,
): WelcomeManualErrors => {
  switch (step) {
    case 'property':
      return withErrorsOnly(validateProperty(form))
    case 'rooms':
      return withErrorsOnly(validateRooms(form))
    case 'prices':
      return withErrorsOnly(validatePrices(form))
    case 'policy':
      return withErrorsOnly(validatePolicy(form))
    default:
      return {}
  }
}

export const validateManualForm = (form: WelcomeManualForm): WelcomeManualErrors =>
  withErrorsOnly({
    ...validateProperty(form),
    ...validateRooms(form),
    ...validatePrices(form),
    ...validatePolicy(form),
  })

/**
 * The request body, or null while the form has an error or no room type. Prices go in major
 * units; a vacation rental sends one unit per type, as the plugin applies it anyway.
 */
export const toManualSetupPayload = (form: WelcomeManualForm): ManualSetupPayload | null => {
  const { property, room_types: roomTypes } = form

  if (Object.keys(validateManualForm(form)).length || !property.type || !roomTypes.length) {
    return null
  }

  const email = property.notification_email.trim()
  const singleUnit = isSingleUnit(form)

  return {
    property: {
      name: property.name.trim(),
      type: property.type,
      address: property.address.trim(),
      country_code: property.country_code,
      timezone: property.timezone,
      currency: property.currency,
      ...(email ? { notification_email: email } : {}),
    },
    room_types: roomTypes.map((room) => ({
      name: room.name.trim(),
      max_occupancy: room.max_occupancy,
      base_occupancy: room.base_occupancy,
      units: singleUnit ? 1 : room.units,
      price: moneyOf(room.price) ?? 0,
    })),
    policy: form.policy,
  }
}
