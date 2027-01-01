import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import { apiEnvelopeSchema } from '../../schemas/api'
import { bookingListOptionsSchema, bookingListPageSchema } from '../../schemas/bookings'
import type { BookingListParams, BookingListPage } from '../../types/bookings'

export const bookingListQuery = (params: BookingListParams): Record<string, string> => {
  const result: Record<string, string> = {}
  const aliases: Record<string, string> = {
    search: 'q',
    statuses: 'status',
    accommodation_type_ids: 'accommodation_type_id',
    date_type: 'date_field',
  }
  Object.entries(params).forEach(([inputKey, inputValue]) => {
    const key = aliases[inputKey] ?? inputKey
    const value = key === 'date_field' && inputValue === 'created_at' ? 'created' : inputValue
    if (value === undefined) return
    if (Array.isArray(value))
      value.forEach((entry, index) => {
        result[`${key}[${index}]`] = String(entry)
      })
    else result[key] = String(value)
  })
  return result
}

export const listBookings = async (
  client: ApiClient,
  params: BookingListParams,
): Promise<BookingListPage> =>
  validateApiResponse(
    apiEnvelopeSchema(bookingListPageSchema),
    await client.get('admin/bookings', bookingListQuery(params)),
    'GET admin/bookings',
  ).data

export const getBookingListOptions = async (client: ApiClient, propertyId: number) =>
  validateApiResponse(
    apiEnvelopeSchema(bookingListOptionsSchema),
    await client.get('admin/bookings/options', { property_id: String(propertyId) }),
    'GET admin/bookings/options',
  ).data
