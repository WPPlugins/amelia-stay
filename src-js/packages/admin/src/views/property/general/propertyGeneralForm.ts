import { propertyPatchSchema, isValidGuestPhone, formatGuestPhone } from '@ameliastay/shared'
import type {
  GuestIdDocumentBookingFormMode,
  PropertyGeneralDetails,
  PropertyGeneralInput,
  PropertyPatch,
} from '@ameliastay/shared'

export type PropertyGeneralDraft = {
  name: string
  type: PropertyGeneralInput['type'] | ''
  star_rating: number | null
  description: string
  address_line_1: string
  address_line_2: string
  city: string
  state_province: string
  postal_code: string
  country_code: string
  timezone: string
  base_currency: string
  check_in_time: string
  check_out_time: string
  contact_email: string
  contact_phone: string
  website_url: string
  logo_attachment_id: number | null
  collect_guest_id_documents: boolean
  guest_id_document_booking_form: GuestIdDocumentBookingFormMode
  auto_assign_room_on_confirmation: boolean
}
export type GeneralField = keyof PropertyGeneralDraft
export type GeneralErrors = Partial<Record<GeneralField, string>>

export const generalDraft = (property?: PropertyGeneralDetails): PropertyGeneralDraft => ({
  name: property?.name ?? '',
  type: property?.type ?? '',
  star_rating: property?.star_rating ?? null,
  description: property?.description ?? '',
  address_line_1: property?.address_line_1 ?? '',
  address_line_2: property?.address_line_2 ?? '',
  city: property?.city ?? '',
  state_province: property?.state_province ?? '',
  postal_code: property?.postal_code ?? '',
  country_code: property?.country_code ?? '',
  timezone: property?.timezone ?? '',
  base_currency: property?.base_currency ?? '',
  check_in_time: property?.check_in_time.slice(0, 5) ?? '',
  check_out_time: property?.check_out_time.slice(0, 5) ?? '',
  contact_email: property?.settings.contact_email ?? '',
  contact_phone: property?.settings.contact_phone ?? '',
  website_url: property?.settings.website_url ?? '',
  logo_attachment_id: property?.settings.logo_attachment_id ?? null,
  collect_guest_id_documents: property?.settings.collect_guest_id_documents ?? false,
  guest_id_document_booking_form: property?.settings.guest_id_document_booking_form ?? 'off',
  auto_assign_room_on_confirmation: property?.settings.auto_assign_room_on_confirmation ?? false,
})

const nullable = (value: string) => value.trim() || null
export const generalPayload = (draft: PropertyGeneralDraft) => {
  const {
    contact_email,
    contact_phone,
    website_url,
    logo_attachment_id,
    collect_guest_id_documents,
    guest_id_document_booking_form,
    auto_assign_room_on_confirmation,
    ...fields
  } = draft
  return {
    ...fields,
    // Trimmed like the server stores them, so spaces alone are never a change. An empty
    // string stays an empty string: it is what clears a filled address or city.
    name: fields.name.trim(),
    address_line_1: fields.address_line_1.trim(),
    city: fields.city.trim(),
    description: nullable(fields.description),
    address_line_2: nullable(fields.address_line_2),
    state_province: nullable(fields.state_province),
    postal_code: nullable(fields.postal_code),
    settings: {
      contact_email: nullable(contact_email),
      contact_phone: nullable(contact_phone),
      website_url: nullable(website_url),
      logo_attachment_id,
      collect_guest_id_documents,
      guest_id_document_booking_form,
      auto_assign_room_on_confirmation,
    },
  }
}

/**
 * The phone input rewrites a stored number when it mounts ("+381 64 123 4567" becomes
 * "+381641234567", "Call: +1 213 373 4253" becomes "+12133734253"). That is not an edit.
 * Once the user has typed in the field, any difference from the stored text is one,
 * so a repair of a stored value is saved even when it holds the same digits.
 */
const samePhone = (draft: string | null, saved: string | null, typed: boolean) =>
  (draft ?? '') === (saved ?? '') ||
  (!typed && formatGuestPhone(draft ?? '') === formatGuestPhone(saved ?? ''))

/**
 * Only what differs from the saved property. A stored value this form would reject today
 * (a timezone the picker does not list, a website without a scheme) is neither validated
 * nor sent while it is untouched, so it cannot block an unrelated edit.
 */
export const generalChanges = (
  draft: PropertyGeneralDraft,
  baseline: PropertyGeneralDraft,
  phoneTyped = false,
) => {
  const { settings, ...fields } = generalPayload(draft)
  const { settings: savedSettings, ...savedFields } = generalPayload(baseline)
  const changed: Record<string, unknown> = Object.fromEntries(
    Object.entries(fields).filter(
      ([field, value]) => value !== savedFields[field as keyof typeof savedFields],
    ),
  )
  const changedSettings = Object.fromEntries(
    Object.entries(settings).filter(([field, value]) => {
      const saved = savedSettings[field as keyof typeof savedSettings]
      return field === 'contact_phone'
        ? !samePhone(value as string | null, saved as string | null, phoneTyped)
        : value !== saved
    }),
  )
  if (Object.keys(changedSettings).length) changed.settings = changedSettings
  return changed as PropertyPatch
}

export const generalValidation = (
  draft: PropertyGeneralDraft,
  baseline: PropertyGeneralDraft,
  phoneText: string,
  phoneValid: boolean,
): GeneralErrors => {
  const phoneTyped = phoneText.trim() !== ''
  const result = propertyPatchSchema.safeParse(generalChanges(draft, baseline, phoneTyped))
  const errors: GeneralErrors = {}
  if (!result.success) {
    for (const issue of result.error.issues) {
      const field = String(issue.path.at(-1)) as GeneralField
      errors[field] ??= [
        'required',
        'timeInvalid',
        'timezoneInvalid',
        'currencyInvalid',
        'emailInvalid',
        'websiteInvalid',
      ].includes(issue.message)
        ? issue.message
        : 'invalidField'
    }
  }
  // Typed text must be a complete, valid number. An untouched stored phone is not sent, so its
  // format is not this save's concern, whatever it looks like.
  const phoneInvalid = phoneTyped
    ? !phoneValid || !isValidGuestPhone(draft.contact_phone)
    : !samePhone(draft.contact_phone, baseline.contact_phone, false) &&
      !isValidGuestPhone(draft.contact_phone)
  if (phoneInvalid) errors.contact_phone = 'phoneInvalid'
  return errors
}

export interface GeneralSectionProps {
  draft: PropertyGeneralDraft
  errors: GeneralErrors
  update: <K extends GeneralField>(field: K, value: PropertyGeneralDraft[K]) => void
  blur: (field: GeneralField) => void
}

/** Quarter-hour choices plus an existing off-step value. */
export const generalTimeOptions = (savedTime: string) => {
  const options = Array.from(
    { length: 96 },
    (_, index) =>
      String(Math.floor(index / 4)).padStart(2, '0') +
      ':' +
      String((index % 4) * 15).padStart(2, '0'),
  )
  if (/^([01]\d|2[0-3]):[0-5]\d$/.test(savedTime) && !options.includes(savedTime))
    options.push(savedTime)
  return options.sort()
}
