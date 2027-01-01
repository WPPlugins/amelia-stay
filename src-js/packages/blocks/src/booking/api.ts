import { createApiClient } from '@shared/api/client'
import { getBookingBlockConfig } from './config'
import type { BookingBlockOptionsData } from './types'

interface BookingBlockOptionsEnvelope {
  success?: boolean
  data?: BookingBlockOptionsData
}

let cachedOptionsPromise: Promise<BookingBlockOptionsData> | null = null

export const clearBookingBlockOptionsCache = (): void => {
  cachedOptionsPromise = null
}

export const fetchBookingBlockOptions = (
  forceRefresh = false,
): Promise<BookingBlockOptionsData> => {
  if (forceRefresh) {
    cachedOptionsPromise = null
  }

  if (cachedOptionsPromise) {
    return cachedOptionsPromise
  }

  const { restUrl, nonce } = getBookingBlockConfig()
  const client = createApiClient({ restUrl, nonce })

  const request = client
    .get<BookingBlockOptionsEnvelope>('admin/booking-block/options')
    .then((response) => {
      if (!response?.success || !response.data) {
        throw new Error('Invalid booking block options response.')
      }
      return response.data
    })
    .catch((error: unknown) => {
      cachedOptionsPromise = null
      throw error
    })

  cachedOptionsPromise = request
  return request
}
