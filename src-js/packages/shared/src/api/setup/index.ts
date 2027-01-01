import * as z from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { aiSetupReceiptSchema } from '../../schemas/ai-setup'
import { validateApiResponse } from '../validation'

const BASE = 'admin/setup'

/**
 * The demo property's setup receipt (the manual setup's, flat) with how many sample bookings came
 * with it; `bookings` is absent when the catalog was not applied.
 */
export const demoDataInstallSchema = aiSetupReceiptSchema.extend({
  bookings: z.number().default(0),
})

export type DemoDataInstall = z.infer<typeof demoDataInstallSchema>

/**
 * "Explore with demo data" on the welcome page: a sample property with rooms, prices, policies
 * and bookings, to look around before setting up one's own. Refused (409) once the site has a
 * property. Removed in one click from the dashboard.
 */
export const installDemoData = async (client: ApiClient): Promise<DemoDataInstall> =>
  validateApiResponse(
    apiEnvelopeSchema(demoDataInstallSchema),
    await client.post(`${BASE}/demo`, {}),
    'Demo data',
  ).data

// Booking page

/** The page the setup created for the booking form: a draft until it is published. */
export const bookingPageSchema = z.object({
  id: z.number(),
  status: z.string(),
  url: z.string(),
  preview_url: z.string(),
  edit_url: z.string(),
})

export type BookingPage = z.infer<typeof bookingPageSchema>

const bookingPageDataSchema = z.object({ page: bookingPageSchema.nullable() })

/** The booking page, or null when the setup has not created one yet. */
export const getBookingPage = async (client: ApiClient): Promise<BookingPage | null> =>
  validateApiResponse(
    apiEnvelopeSchema(bookingPageDataSchema),
    await client.get(`${BASE}/booking-page`),
    'Booking page',
  ).data.page

const bookingPageNoticeSchema = bookingPageDataSchema.extend({
  live: z.boolean().optional(),
  notice: z.boolean().optional(),
})

/** Whether to warn that guests cannot book: nothing published, and nobody dismissed the notice. */
export const needsBookingPageNotice = async (client: ApiClient): Promise<boolean> => {
  const { page, live, notice } = validateApiResponse(
    apiEnvelopeSchema(bookingPageNoticeSchema),
    await client.get(`${BASE}/booking-page`),
    'Booking page',
  ).data

  return notice ?? !(live ?? page?.status === 'publish')
}

/** Hides the booking page notice for every user of the site, for good. */
export const dismissBookingPageNotice = async (client: ApiClient): Promise<void> => {
  await client.post(`${BASE}/booking-page/dismiss-notice`, {})
}

const dismissAdminNoticeSchema = apiEnvelopeSchema(z.object({ dismissed: z.literal(true) }))

/** Permanently hide one admin notice for the current user. */
export const dismissAdminNotice = async (client: ApiClient, id: string): Promise<void> => {
  validateApiResponse(
    dismissAdminNoticeSchema,
    await client.post(`admin/notices/${id}/dismiss`, {}),
    'Admin notice dismissal',
  )
}

/** The booking page, created as a draft when there is none: never a second one. */
export const ensureBookingPage = async (client: ApiClient): Promise<BookingPage | null> =>
  validateApiResponse(
    apiEnvelopeSchema(bookingPageDataSchema),
    await client.post(`${BASE}/booking-page`, {}),
    'Booking page',
  ).data.page

/** Makes the booking page live. */
export const publishBookingPage = async (client: ApiClient): Promise<BookingPage | null> =>
  validateApiResponse(
    apiEnvelopeSchema(bookingPageDataSchema),
    await client.post(`${BASE}/booking-page/publish`, {}),
    'Booking page',
  ).data.page

// Demo removal

/** "Remove demo data": everything the demo made goes, and the welcome setup opens again. */
export const removeDemoData = async (client: ApiClient): Promise<void> => {
  validateApiResponse(
    apiEnvelopeSchema(z.object({ removed: z.boolean() })),
    await client.delete(`${BASE}/demo`),
    'Demo data',
  )
}
