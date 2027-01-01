import * as z from 'zod'
import { isValidPhoneNumber, parsePhoneNumberFromString } from 'libphonenumber-js'

export const MAX_GUEST_BOOKING_HISTORY_PAGE_SIZE = 100
export const GUEST_ADDRESS_MAX_LENGTH = 255
export const isValidGuestPhone = (value: string) =>
  value === '' || (value.startsWith('+') && isValidPhoneNumber(value))
export const canDisplayGuestPhone = (value: string) =>
  !value || Boolean(parsePhoneNumberFromString(value)?.country)
/** International display format, e.g. "+381 64 123 4567"; unparseable values are returned as stored. */
export const formatGuestPhone = (value: string) =>
  parsePhoneNumberFromString(value)?.formatInternational() ?? value

export const guestGenderSchema = z.enum(['male', 'female', 'other', 'prefer_not_to_say'])

const optionalTrimmedStringSchema = z.preprocess((value) => {
  if (value === undefined || value === null) {
    return null
  }

  if (typeof value !== 'string') {
    return value
  }

  const trimmedValue = value.trim()

  return trimmedValue === '' ? null : trimmedValue
}, z.string().nullable())

const optionalCountryCodeSchema = z.preprocess(
  (value) => {
    if (value === undefined || value === null) {
      return null
    }

    if (typeof value !== 'string') {
      return value
    }

    const trimmedValue = value.trim().toUpperCase()

    return trimmedValue === '' ? null : trimmedValue
  },
  z
    .string()
    .regex(/^[A-Z]{2}$/)
    .nullable(),
)

const optionalDateOfBirthSchema = z
  .preprocess(
    (value) => {
      if (value === undefined || value === null) {
        return null
      }

      if (typeof value !== 'string') {
        return value
      }

      const trimmedValue = value.trim()

      return trimmedValue === '' ? null : trimmedValue
    },
    z
      .string()
      .regex(/^\d{4}-\d{2}-\d{2}$/)
      .nullable(),
  )
  .refine(
    (value) => {
      if (value === null) {
        return true
      }

      const [year, month, day] = value.split('-').map(Number)
      const dateOfBirth = new Date(`${value}T00:00:00.000Z`)

      if (Number.isNaN(dateOfBirth.getTime())) {
        return false
      }

      if (
        dateOfBirth.getUTCFullYear() !== year ||
        dateOfBirth.getUTCMonth() + 1 !== month ||
        dateOfBirth.getUTCDate() !== day
      ) {
        return false
      }

      const today = new Date()
      const todayUtc = new Date(
        Date.UTC(today.getUTCFullYear(), today.getUTCMonth(), today.getUTCDate()),
      )

      return dateOfBirth <= todayUtc
    },
    { message: 'Date of birth must be a valid past date.' },
  )

const optionalGenderSchema = z.preprocess((value) => {
  if (value === undefined || value === null) {
    return null
  }

  if (typeof value !== 'string') {
    return value
  }

  const trimmedValue = value.trim()

  return trimmedValue === '' ? null : trimmedValue
}, guestGenderSchema.nullable())

export const guestStatsSchema = z.object({
  property_id: z.number().int().nullable().optional(),
  total_stays: z.number().int().nonnegative(),
  total_revenue: z.number().nullable(),
  total_nights: z.number().int().nonnegative(),
  is_repeat: z.boolean(),
  first_stay_date: z.string().nullable(),
  last_stay_date: z.string().nullable(),
  cancelled_bookings: z.number().int().nonnegative(),
})

export const guestIdDocumentTypeSchema = z.enum(['national_id', 'passport', 'other'])
export const guestIdDocumentInputSchema = z.object({
  type: guestIdDocumentTypeSchema,
  number: z
    .string()
    .trim()
    .min(1)
    .refine((value) => Array.from(value).length <= 40),
  issuing_country_code: z.string().trim().toUpperCase().length(2),
})
export const guestIdDocumentSchema = z.object({
  type: guestIdDocumentTypeSchema,
  number_masked: z.string(),
  issuing_country_code: z.string(),
  updated_at: z.string(),
  number: z.string().nullable().optional(),
})
export const guestSchema = z.object({
  id_document: guestIdDocumentSchema.nullable().optional(),
  id: z.number().int().positive(),
  wp_user_id: z.number().int().positive().nullable(),
  first_name: z.string(),
  last_name: z.string(),
  email: z.string(),
  phone: z.string().nullable(),
  address_line1: z.string().nullable(),
  address_line2: z.string().nullable(),
  city: z.string().nullable(),
  residence_country_code: z.string().nullable(),
  nationality_code: z.string().nullable(),
  postal_code: z.string().nullable(),
  language_code: z.string().nullable(),
  date_of_birth: z.string().nullable(),
  gender: z.string().nullable(),
  notes: z.string().nullable(),
  created_at: z.string(),
  updated_at: z.string(),
  stats: guestStatsSchema.optional(),
})

export const guestDetailsResponseSchema = z.object({
  guest: guestSchema.omit({ stats: true }),
  stats: guestStatsSchema,
})

export const guestMutationPayloadSchema = z.object({
  id_document: guestIdDocumentInputSchema.nullable().optional(),
  first_name: z.string().trim().min(1),
  last_name: z.string().trim().min(1),
  email: z.string().trim().email(),
  phone: optionalTrimmedStringSchema
    .refine((value) => value === null || isValidGuestPhone(value))
    .transform((value) => (value === null ? null : parsePhoneNumberFromString(value)!.number)),
  nationality_code: optionalCountryCodeSchema,
  language_code: optionalTrimmedStringSchema,
  date_of_birth: optionalDateOfBirthSchema,
  gender: optionalGenderSchema,
  address_line1: optionalTrimmedStringSchema.refine(
    (value) => value === null || Array.from(value).length <= GUEST_ADDRESS_MAX_LENGTH,
  ),
  address_line2: optionalTrimmedStringSchema.refine(
    (value) => value === null || Array.from(value).length <= GUEST_ADDRESS_MAX_LENGTH,
  ),
  city: optionalTrimmedStringSchema,
  postal_code: optionalTrimmedStringSchema,
  residence_country_code: optionalCountryCodeSchema,
  notes: optionalTrimmedStringSchema,
})

export const guestUpdatePayloadSchema = guestMutationPayloadSchema.extend({
  phone: guestMutationPayloadSchema.shape.phone.optional(),
})

export const guestListPaginationSchema = z.object({
  total: z.number().int().nonnegative(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  total_pages: z.number().int().positive(),
})

export const guestListResponseSchema = z.object({
  collects_guest_id_documents: z.boolean().optional(),
  guests: z.array(guestSchema),
  pagination: guestListPaginationSchema,
})

export const guestBookingHistoryItemSchema = z.object({
  id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  property_name: z.string().nullable(),
  property_timezone: z.string().nullable().optional(),
  accommodation_type_name: z.string().nullable(),
  booking_number: z.string().nullable(),
  check_in: z.string(),
  check_out: z.string().nullable(),
  total_amount_cents: z.number().int().nonnegative(),
  display_amount_cents: z.number().int().nonnegative(),
  display_amount_label: z.enum(['retained', 'refunded', 'no_show_fee']).nullable(),
  payment_amount_cents: z.number().int().nonnegative().nullable(),
  refunded_amount_cents: z.number().int().nonnegative(),
  retained_amount_cents: z.number().int().nonnegative(),
  settlement_reason: z.string(),
  payment_condition: z.enum(['paid', 'balance_due']).nullable(),
  currency: z.string().nullable(),
  status: z.string(),
})

export const guestBookingHistoryParamsSchema = z.object({
  page: z.number().int().positive(),
  per_page: z.number().int().positive().max(MAX_GUEST_BOOKING_HISTORY_PAGE_SIZE),
})

export const guestBookingHistoryResponseSchema = z.object({
  bookings: z.array(guestBookingHistoryItemSchema),
  pagination: guestListPaginationSchema,
})

export const guestNationalityListResponseSchema = z.object({
  nationalities: z.array(z.string()),
})

export const guestQuickLookupItemSchema = z.object({
  id: z.number().int().positive(),
  first_name: z.string(),
  last_name: z.string(),
  email: z.string(),
  phone: z.string().nullable(),
  residence_country_code: z.string().nullable(),
  total_stays: z.number().int().nonnegative(),
  last_stay_date: z.string().nullable(),
})

export const guestQuickLookupResponseSchema = z.array(guestQuickLookupItemSchema)

export const guestListOrderBySchema = z.enum([
  'created_at',
  'last_name',
  'email',
  'total_stays',
  'total_nights',
  'total_revenue',
  'first_stay_date',
  'last_stay_date',
])

export const guestListOrderSchema = z.enum(['asc', 'desc'])

export const guestListParamsSchema = z.object({
  property_id: z.number().int().positive().optional(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  search: z.string().optional(),
  nationality_code: z.string().optional(),
  is_repeat: z.boolean().optional(),
  order_by: guestListOrderBySchema.optional(),
  order: guestListOrderSchema.optional(),
})
