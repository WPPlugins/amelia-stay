import type { CheckoutGuest, ConfirmRefusal } from '../checkout/contract'
import type { PhoneResult, Registration } from './details-types'
import { t } from './labels'
import type { LabelSource } from './labels'
import type { GuestField } from './state'

type FieldErrors = Partial<Record<GuestField, string>>
interface DetailsInput extends LabelSource, Registration {
  guest: CheckoutGuest
  phone: { national: string }
  specialRequests: string
}
const fieldOrder: GuestField[] = [
  'firstName',
  'lastName',
  'email',
  'phone',
  'id_document_type',
  'id_document_number',
  'id_document_country',
  'specialRequests',
]
const length = (value: string): number => Array.from(value).length

/** The form's own email check. */
export const validEmail = (value: string): boolean => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)

/** Synchronous validation also works before the optional phone chunk has loaded. */
export const validateDetails = (state: DetailsInput, phone: PhoneResult): FieldErrors => {
  const errors: FieldErrors = {}
  for (const field of ['firstName', 'lastName'] as const) {
    const value = state.guest[field].trim()
    if (!value)
      errors[field] = t(
        state,
        field === 'firstName' ? 'errorFirstNameRequired' : 'errorLastNameRequired',
      )
    else if (length(value) > 100) errors[field] = t(state, 'errorNameTooLong')
  }
  const email = state.guest.email.trim()
  if (!email) errors.email = t(state, 'errorEmailRequired')
  else if (!validEmail(email)) errors.email = t(state, 'errorEmailInvalid')
  if (!state.phone.national.trim()) errors.phone = t(state, 'errorPhoneRequired')
  else if (!phone.valid)
    errors.phone = phone.example
      ? t(state, 'errorPhoneInvalid', { example: phone.example })
      : t(state, 'errorPhoneInvalidPlain')
  const doc = state.idDocument
  if (
    state.idDocumentMode === 'required' ||
    (state.idDocumentMode === 'optional' && (doc?.type || doc?.number.trim() || doc?.country))
  ) {
    if (!doc?.type) errors.id_document_type = t(state, 'errorDocumentType')
    if (!doc?.number.trim()) errors.id_document_number = t(state, 'errorDocumentNumber')
    else if (length(doc.number.trim()) > 40)
      errors.id_document_number = t(state, 'errorDocumentLength')
    if (!doc?.country) errors.id_document_country = t(state, 'errorDocumentCountry')
  }
  if (length(state.specialRequests) > 2000) errors.specialRequests = t(state, 'errorFieldGeneric')
  return errors
}

/** Field order is stable regardless of the order errors were assigned. */
export const firstInvalidField = (errors: FieldErrors): GuestField | null =>
  fieldOrder.find((field) => !!errors[field]) ?? null

/** Only our translated labels reach the fields; server sentences are never displayed. */
export const serverFieldErrors = (refusal: ConfirmRefusal, source: LabelSource, example = '') => {
  if (refusal.code === 'ameliastay_guest_id_document_invalid') {
    const { field, reason } = refusal.data
    const errors: FieldErrors = {}
    if (field === 'id_document_type') errors[field] = t(source, 'errorDocumentType')
    if (field === 'id_document_number')
      errors[field] = t(
        source,
        reason === 'too_long' ? 'errorDocumentLength' : 'errorDocumentNumber',
      )
    if (field === 'id_document_country') errors[field] = t(source, 'errorDocumentCountry')
    return { errors, unknown: !firstInvalidField(errors) }
  }
  const fields: Record<string, GuestField> = {
    first_name: 'firstName',
    last_name: 'lastName',
    email: 'email',
    phone: 'phone',
    special_requests: 'specialRequests',
  }
  const params = refusal.data.params
  const details = refusal.data.details as Record<string, { code?: string }> | undefined
  const names = Array.isArray(params)
    ? params
    : [
        ...new Set([
          ...Object.keys(params && typeof params === 'object' ? params : {}),
          ...Object.keys(details ?? {}),
        ]),
      ]
  const errors: FieldErrors = {}
  let unknown = names.length === 0
  for (const name of names) {
    const field = fields[String(name)]
    if (!field) {
      unknown = true
      continue
    }
    const code = details?.[String(name)]?.code ?? ''
    const requiredCode =
      field === 'firstName' || field === 'lastName'
        ? 'ameliastay_guest_name_required'
        : field === 'phone'
          ? 'ameliastay_guest_phone_required'
          : field === 'email'
            ? 'ameliastay_guest_email_required'
            : ''
    const required =
      refusal.code === 'rest_missing_callback_param' ||
      (requiredCode !== '' && code === requiredCode)
    let message = t(source, 'errorFieldGeneric')
    if ((field === 'firstName' || field === 'lastName') && required)
      message = t(
        source,
        field === 'firstName' ? 'errorFirstNameRequired' : 'errorLastNameRequired',
      )
    else if (['firstName', 'lastName'].includes(field) && code === 'ameliastay_guest_name_too_long')
      message = t(source, 'errorNameTooLong')
    else if (field === 'email' && required) message = t(source, 'errorEmailRequired')
    else if (field === 'email' && code === 'ameliastay_guest_invalid_email')
      message = t(source, 'errorEmailInvalid')
    else if (field === 'phone' && required) message = t(source, 'errorPhoneRequired')
    else if (field === 'phone' && code === 'ameliastay_guest_invalid_phone')
      message = example
        ? t(source, 'errorPhoneInvalid', { example })
        : t(source, 'errorPhoneInvalidPlain')
    errors[field] = message
  }
  return { errors, unknown }
}

/** Keep the starting page and language, dropping reserved checkout parameters. */
export const returnPageUrl = (href: string): string => {
  const url = new URL(href)
  url.hash = ''
  for (const key of ['amst_confirmation', 'amst_return', 'amst_booking_id'])
    url.searchParams.delete(key)
  return url.href
}
