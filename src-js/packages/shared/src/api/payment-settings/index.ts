import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { validateApiResponse } from '../validation'

const connectUrlSchema = z.object({ url: z.string().url() })
export const squareSettingsSchema = z.object({
  enabled: z.boolean(),
  currency: z.string(),
  connected: z.boolean(),
  mode: z.enum(['test', 'live']).nullable(),
  merchant_id: z.string().nullable(),
  location_id: z.string().nullable(),
  location_currency: z.string().nullable(),
  live_available: z.boolean(),
  /** False on production builds: Square sandbox sellers cannot be connected there. */
  sandbox_available: z.boolean().default(true),
  apple_pay: z.enum(['verified', 'pending', 'failed', 'unavailable']).nullable(),
})
export const squareDisconnectSchema = squareSettingsSchema.extend({
  disconnect: z.enum(['disconnected', 'not_bound']),
})
export const squareLocationSchema = z.object({
  id: z.string(),
  name: z.string(),
  currency: z.string(),
})
export const squareLocationsSchema = z.object({ locations: z.array(squareLocationSchema) })
export const squareApplePaySchema = z.object({
  apple_pay: z.enum(['verified', 'pending', 'failed', 'unavailable']),
})
export const bankTransferSettingsSchema = z.object({
  enabled: z.boolean(),
  account_holder: z.string(),
  bank_name: z.string(),
  account_number: z.string(),
  deadline_days: z.number().int().min(1).max(365),
  deadline_basis: z.enum(['before_arrival', 'after_booking']),
  instructions: z.string(),
  payment_reference: z.literal('booking_number'),
  payment_reference_example: z.string(),
})
export const paymentAtBookingSchema = z.object({
  enabled_methods: z.array(z.string()),
  policy_takes_payment_at_booking: z.boolean(),
})
export type BankTransferSettings = z.infer<typeof bankTransferSettingsSchema>
export type PaymentAtBooking = z.infer<typeof paymentAtBookingSchema>
export type SquareSettings = z.infer<typeof squareSettingsSchema>
export type SquareLocation = z.infer<typeof squareLocationSchema>
export type SquareDisconnectResult = z.infer<typeof squareDisconnectSchema>
export type SquareSettingsPayload = Partial<Pick<SquareSettings, 'enabled' | 'location_id'>>
export type BankTransferSettingsPayload = Partial<
  Omit<BankTransferSettings, 'payment_reference' | 'payment_reference_example'>
>
const endpoint = (propertyId: number, name: string) =>
  `admin/payment/properties/${propertyId}/${name}`

export const getSquareSettings = async (
  client: ApiClient,
  propertyId: number,
): Promise<SquareSettings> =>
  validateApiResponse(
    apiEnvelopeSchema(squareSettingsSchema),
    await client.get(endpoint(propertyId, 'square-settings')),
    'Square settings',
  ).data

export const updateSquareSettings = async (
  client: ApiClient,
  propertyId: number,
  payload: SquareSettingsPayload,
): Promise<SquareSettings> =>
  validateApiResponse(
    apiEnvelopeSchema(squareSettingsSchema),
    await client.put(endpoint(propertyId, 'square-settings'), payload),
    'Square settings',
  ).data

export const getSquareConnectUrl = async (
  client: ApiClient,
  propertyId: number,
  testMode: boolean,
): Promise<string> =>
  validateApiResponse(
    apiEnvelopeSchema(connectUrlSchema),
    await client.get(endpoint(propertyId, 'square-connect-url'), {
      test_mode: testMode ? '1' : '0',
    }),
    'Square connect URL',
  ).data.url

export const getSquareLocations = async (
  client: ApiClient,
  propertyId: number,
): Promise<SquareLocation[]> =>
  validateApiResponse(
    apiEnvelopeSchema(squareLocationsSchema),
    await client.get(endpoint(propertyId, 'square-locations')),
    'Square locations',
  ).data.locations

export const registerSquareApplePay = async (
  client: ApiClient,
  propertyId: number,
): Promise<SquareSettings['apple_pay']> =>
  validateApiResponse(
    apiEnvelopeSchema(squareApplePaySchema),
    await client.post(endpoint(propertyId, 'square-apple-pay')),
    'Square Apple Pay',
  ).data.apple_pay

export const disconnectSquare = async (
  client: ApiClient,
  propertyId: number,
): Promise<SquareDisconnectResult> =>
  validateApiResponse(
    apiEnvelopeSchema(squareDisconnectSchema),
    await client.delete(endpoint(propertyId, 'square-settings')),
    'Square disconnect',
  ).data

export const getBankTransferSettings = async (
  client: ApiClient,
  propertyId: number,
): Promise<BankTransferSettings> =>
  validateApiResponse(
    apiEnvelopeSchema(bankTransferSettingsSchema),
    await client.get(endpoint(propertyId, 'bank-transfer-settings')),
    'Bank transfer settings',
  ).data

export const updateBankTransferSettings = async (
  client: ApiClient,
  propertyId: number,
  payload: BankTransferSettingsPayload,
): Promise<BankTransferSettings> =>
  validateApiResponse(
    apiEnvelopeSchema(bankTransferSettingsSchema),
    await client.put(endpoint(propertyId, 'bank-transfer-settings'), payload),
    'Bank transfer settings',
  ).data

export const getPaymentAtBooking = async (
  client: ApiClient,
  propertyId: number,
): Promise<PaymentAtBooking> =>
  validateApiResponse(
    apiEnvelopeSchema(paymentAtBookingSchema),
    await client.get(endpoint(propertyId, 'payment-at-booking')),
    'Payment at booking',
  ).data
