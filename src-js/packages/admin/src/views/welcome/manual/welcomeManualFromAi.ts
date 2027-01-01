import type { AiSetupCancellationPreset, AiSetupDraft, ManualSetupPolicy } from '@ameliastay/shared'
import {
  SUPPORTED_CURRENCIES,
  isEmailText,
  isIntegerIn,
  isTimeZone,
  minorToMajor,
} from '@admin/utils/pages/welcome/utilWelcomeForm'
import { PROPERTY_TYPES } from '../ai/_components/cards/welcomeAiCardProperty'
import {
  MANUAL_LIMITS,
  copyManualForm,
  createManualRoomType,
  type WelcomeManualForm,
  type WelcomeManualRoomType,
} from './welcomeManualForm'

/**
 * "Continue manually" from the AI setup: what the assistant's draft holds, as far as the manual
 * form has a field for it. Each piece is carried only when the form would accept it; a piece it
 * would refuse is left as a fresh form has it, so one odd value never costs the rest.
 *
 * Not carried, because the form has no field for it: city, check-in hours, beds, amenities, unit
 * numbering, weekend prices, minimum stay, the non-refundable rate, fees, taxes and the review's
 * extras.
 */

export interface ManualFromAiOptions {
  /** The countries the form offers; a country outside them is not carried. */
  countryCodes?: readonly string[]
}

/** The assistant's presets, as the form's: its "free until" is the flexible one. */
const POLICY_OF_PRESET: Record<AiSetupCancellationPreset, ManualSetupPolicy> = {
  free_until: 'flexible',
  moderate: 'moderate',
  non_refundable: 'strict',
}

/** Trimmed text that fits its field, or null. */
const textOf = (value: string | null | undefined, max: number): string | null => {
  const text = (value ?? '').trim()

  return text && text.length <= max ? text : null
}

const carryProperty = (
  draft: AiSetupDraft,
  fresh: WelcomeManualForm['property'],
  options: ManualFromAiOptions,
): WelcomeManualForm['property'] => {
  const source = draft.property
  const property = { ...fresh }
  const country = source.country_code ?? ''
  const hasCountry =
    /^[A-Z]{2}$/.test(country) && (!options.countryCodes || options.countryCodes.includes(country))

  property.name = textOf(source.name, MANUAL_LIMITS.propertyName) ?? fresh.name
  property.type = PROPERTY_TYPES.find((type) => type === source.type) ?? fresh.type
  property.address = textOf(source.address, MANUAL_LIMITS.address) ?? fresh.address

  if (hasCountry) {
    property.country_code = country
  }

  if (isTimeZone(source.timezone)) {
    property.timezone = source.timezone
  } else if (property.country_code !== fresh.country_code) {
    // The fresh form's zone is the one of its own country: not this property's.
    property.timezone = ''
  }

  if (SUPPORTED_CURRENCIES.includes(draft.currency)) {
    property.currency = draft.currency
  }

  const email = textOf(draft.extras.admin_notify_email, MANUAL_LIMITS.email)

  if (email && isEmailText(email)) {
    property.notification_email = email
  }

  return property
}

/** Room types the form can show: named, each name once, up to the form's limit. */
const carryRoomTypes = (draft: AiSetupDraft): WelcomeManualRoomType[] => {
  const rooms: WelcomeManualRoomType[] = []
  const names = new Set<string>()

  for (const source of draft.room_types) {
    const name = textOf(source.name, MANUAL_LIMITS.roomTypeName)
    const key = name?.toLowerCase()

    if (!name || !key || names.has(key) || rooms.length >= MANUAL_LIMITS.roomTypes) {
      continue
    }

    const blank = createManualRoomType()
    const price = source.price_minor
    const maxOccupancy = isIntegerIn(source.max_occupancy, 1, MANUAL_LIMITS.guests)
      ? source.max_occupancy
      : blank.max_occupancy

    names.add(key)
    rooms.push({
      name,
      max_occupancy: maxOccupancy,
      base_occupancy: isIntegerIn(source.base_occupancy, 1, maxOccupancy)
        ? source.base_occupancy
        : Math.min(blank.base_occupancy, maxOccupancy),
      units: isIntegerIn(source.units.count, 1, MANUAL_LIMITS.units)
        ? source.units.count
        : blank.units,
      price:
        typeof price === 'number' && Number.isFinite(price) && price > 0 ? minorToMajor(price) : '',
    })
  }

  return rooms
}

/**
 * Whether the draft holds anything the owner gave. Before the kind of property is known it holds
 * only what the site suggested (its title as the name, the zone's country): not worth a hand-over.
 */
const isDescribed = (draft: AiSetupDraft): boolean =>
  draft.property.type !== null ||
  !!draft.property.address?.trim() ||
  !!draft.property.city?.trim() ||
  draft.room_types.length > 0

/**
 * The manual form the assistant's draft opens: `fresh` with every piece of the draft that fits. A
 * draft with nothing described yet gives the fresh form.
 */
export const manualFormFromAiDraft = (
  draft: AiSetupDraft,
  fresh: WelcomeManualForm,
  options: ManualFromAiOptions = {},
): WelcomeManualForm => {
  const start = copyManualForm(fresh)

  if (!isDescribed(draft)) {
    return start
  }

  const rooms = carryRoomTypes(draft)

  return {
    property: carryProperty(draft, start.property, options),
    room_types: rooms.length ? rooms : start.room_types,
    policy: POLICY_OF_PRESET[draft.cancellation.preset] ?? start.policy,
  }
}
