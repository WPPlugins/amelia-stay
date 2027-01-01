import { z } from 'zod'
import { PROPERTY_TYPES, SUPPORTED_CURRENCIES } from '../constants/property'

/** Fields every property reader needs; the rest of the response is kept as it is. */
export const propertyDetailsSchema = z
  .object({
    id: z.number().int().positive(),
    address_line_1: z.string().nullable(),
    address_line_2: z.string().nullable(),
    city: z.string().nullable(),
    postal_code: z.string().nullable(),
    country_code: z.string().nullable(),
    settings: z
      .object({
        contact_email: z.string().nullable().optional(),
        contact_phone: z.string().nullable().optional(),
      })
      .passthrough(),
  })
  .passthrough()

/**
 * The rule PropertySettingsValidator applies: WordPress `is_email()` plus no empty parts
 * between dots in the local part. Zod's own email check rejects addresses the server stores.
 */
export const isPropertyContactEmail = (value: string) => {
  const at = value.indexOf('@')
  if (value.length < 6 || value.indexOf('@', 1) < 0) return false
  const local = value.slice(0, at)
  const domain = value.slice(at + 1)
  if (!/^[a-zA-Z0-9!#$%&'*+/=?^_`{|}~.-]+$/.test(local)) return false
  if (local.startsWith('.') || local.endsWith('.') || local.includes('..')) return false
  const labels = domain.split('.')
  return (
    labels.length >= 2 &&
    labels.every((label) => /^[a-z0-9-]+$/i.test(label) && !/^-|-$/.test(label))
  )
}

/** Empty address/city strings clear existing values; do not coerce them to null. */
const optionalText = (max: number) => z.string().trim().max(max).nullable()
export const propertyTimeSchema = z.string().regex(/^([01]\d|2[0-3]):[0-5]\d$/, 'timeInvalid')
export const propertyTimezoneSchema = z.string().refine((zone) => {
  if (zone !== 'UTC' && !/^[A-Za-z_]+(?:\/[A-Za-z0-9_+-]+)+$/.test(zone)) return false
  try {
    new Intl.DateTimeFormat('en', { timeZone: zone })
    return true
  } catch {
    return false
  }
}, 'timezoneInvalid')

const generalFields = {
  name: z.string().trim().min(1, 'required').max(200),
  type: z.enum(PROPERTY_TYPES),
  star_rating: z.number().int().min(1).max(5).nullable(),
  description: z
    .string()
    .trim()
    .refine((value) => new TextEncoder().encode(value).length <= 65535, 'invalidField')
    .nullable(),
  address_line_1: z.string().trim().max(255),
  address_line_2: optionalText(255),
  city: z.string().trim().max(100),
  state_province: optionalText(100),
  postal_code: optionalText(20),
  country_code: z.string().regex(/^[A-Z]{2}$/, 'required'),
  timezone: propertyTimezoneSchema,
  base_currency: z
    .string()
    .refine((code) => SUPPORTED_CURRENCIES.includes(code), 'currencyInvalid'),
  check_in_time: propertyTimeSchema,
  check_out_time: propertyTimeSchema,
}

const documentModeSchema = z.enum(['off', 'optional', 'required'])
export type GuestIdDocumentBookingFormMode = z.infer<typeof documentModeSchema>
export const propertyGeneralSettingsSchema = z
  .object({
    contact_email: z
      .string()
      .trim()
      .refine(isPropertyContactEmail, 'emailInvalid')
      .nullable()
      .optional(),
    contact_phone: z.string().trim().nullable().optional(),
    website_url: z
      .string()
      .trim()
      .url('websiteInvalid')
      .refine((url) => /^https?:\/\//i.test(url), 'websiteInvalid')
      .nullable()
      .optional(),
    logo_attachment_id: z.number().int().positive().nullable().optional(),
    collect_guest_id_documents: z.boolean().optional(),
    guest_id_document_booking_form: documentModeSchema.optional(),
    auto_assign_room_on_confirmation: z.boolean().optional(),
  })
  .strict()

export const propertyGeneralInputSchema = z
  .object({
    ...generalFields,
    settings: propertyGeneralSettingsSchema,
  })
  .strict()

/** Accept legacy contact strings on read; validate them on save. */
export const propertyGeneralDetailsSchema = propertyDetailsSchema.extend({
  ...generalFields,
  timezone: z.string().trim().min(1),
  check_in_time: z.string().regex(/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/),
  check_out_time: z.string().regex(/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/),
  has_bookings: z.boolean(),
  settings: propertyDetailsSchema.shape.settings.extend({
    website_url: z.string().nullable().optional(),
    logo_attachment_id: z.number().int().positive().nullable().optional(),
    collect_guest_id_documents: z.boolean().optional(),
    guest_id_document_booking_form: documentModeSchema.optional(),
    auto_assign_room_on_confirmation: z.boolean().optional(),
  }),
})

export const propertyPatchSchema = propertyGeneralInputSchema
  .partial()
  .extend({ settings: propertyGeneralSettingsSchema.optional() })
  .strict()
