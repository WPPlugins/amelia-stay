import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  calendarPreferencesResponseSchema,
  calendarPreferencesUpdatePayloadSchema,
} from '@shared/schemas'
import type { CalendarPreferences } from '../../types'

const calendarPreferencesEnvelopeSchema = apiEnvelopeSchema(calendarPreferencesResponseSchema)
const endpoint = 'admin/calendar/preferences'

export const getCalendarPreferences = async (client: ApiClient): Promise<CalendarPreferences> => {
  const envelope = validateApiResponse(
    calendarPreferencesEnvelopeSchema,
    await client.get(endpoint),
    `GET ${endpoint}`,
  )

  return envelope.data.preferences
}

export const updateCalendarPreferences = async (
  client: ApiClient,
  preferences: CalendarPreferences,
): Promise<CalendarPreferences> => {
  const payload = calendarPreferencesUpdatePayloadSchema.parse({ preferences })
  const envelope = validateApiResponse(
    calendarPreferencesEnvelopeSchema,
    await client.put(endpoint, payload),
    `PUT ${endpoint}`,
  )

  return envelope.data.preferences
}
