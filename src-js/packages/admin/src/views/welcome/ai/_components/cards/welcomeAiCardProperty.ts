import type { AiSetupDraft, AiSetupPropertyType } from '@ameliastay/shared'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import { toHourMinute } from '@admin/utils/pages/welcome/utilWelcomeForm'

/** The platform's limits (`Property` in the Amelia Stay draft schema). */
export const PROPERTY_NAME_MAX = 200
export const PROPERTY_ADDRESS_MAX = 255
export const PROPERTY_CITY_MAX = 100

export const PROPERTY_TYPES: readonly AiSetupPropertyType[] = [
  'hotel',
  'bnb',
  'vacation_rental',
  'hostel',
  'resort',
]

export interface WelcomeAiPropertyForm {
  type: AiSetupPropertyType | null
  name: string
  address: string
  city: string
  country_code: string
  timezone: string
  currency: string
  check_in: string
  check_out: string
}

export const toPropertyForm = (draft: AiSetupDraft): WelcomeAiPropertyForm => ({
  type: draft.property.type,
  name: draft.property.name ?? '',
  address: draft.property.address ?? '',
  city: draft.property.city ?? '',
  country_code: (draft.property.country_code ?? '').toUpperCase(),
  timezone: draft.property.timezone,
  currency: draft.currency,
  check_in: toHourMinute(draft.property.check_in) ?? draft.property.check_in,
  check_out: toHourMinute(draft.property.check_out) ?? draft.property.check_out,
})

const blankToNull = (value: string) => value.trim() || null

/**
 * The property step's patch, or null while a value is one the platform would refuse outright.
 * A blank name, address or city is sent as null: the step is then simply not ready yet. A
 * different `type` re-seeds rooms, prices and taxes from that template on the platform, so the
 * card only changes it after the user confirms.
 */
export const toPropertyPatch = (form: WelcomeAiPropertyForm): WelcomeAiPatch | null => {
  const checkIn = toHourMinute(form.check_in)
  const checkOut = toHourMinute(form.check_out)

  if (
    form.name.trim().length > PROPERTY_NAME_MAX ||
    form.address.trim().length > PROPERTY_ADDRESS_MAX ||
    form.city.trim().length > PROPERTY_CITY_MAX ||
    (form.country_code !== '' && !/^[A-Za-z]{2}$/.test(form.country_code)) ||
    !/^[A-Z]{3}$/.test(form.currency) ||
    form.timezone.trim() === '' ||
    form.timezone.length > 64 ||
    !checkIn ||
    !checkOut
  ) {
    return null
  }

  return {
    ...(form.type ? { type: form.type } : {}),
    name: blankToNull(form.name),
    address: blankToNull(form.address),
    city: blankToNull(form.city),
    country_code: form.country_code ? form.country_code.toUpperCase() : null,
    timezone: form.timezone,
    currency: form.currency,
    check_in: checkIn,
    check_out: checkOut,
  }
}

/** Everything the plugin needs to create the property (the step's blocking warnings). */
export const isPropertyComplete = (form: WelcomeAiPropertyForm): boolean =>
  !!form.type &&
  [form.name, form.address, form.city, form.country_code, form.timezone].every(
    (value) => value.trim() !== '',
  )

export {
  timeZonesOfCountry,
  timeZoneForCountry,
  propertyZoneOptions,
} from '@admin/utils/pages/welcome/utilWelcomeCountry'
