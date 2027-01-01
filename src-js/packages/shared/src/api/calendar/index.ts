import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  calendarTimelineResponseSchema,
  calendarConflictsResponseSchema,
} from '@shared/schemas'
import type {
  CalendarTimelineParams,
  CalendarTimelineResponse,
  CalendarConflictsResponse,
} from '../../types'

const calendarTimelineEnvelopeSchema = apiEnvelopeSchema(calendarTimelineResponseSchema)

const serializeTimelineParams = (params: CalendarTimelineParams): Record<string, string> => {
  const query: Record<string, string> = {
    property_id: String(params.property_id),
    from: params.from,
    to: params.to,
  }

  if (params.rate_plan_id !== undefined) {
    query.rate_plan_id = String(params.rate_plan_id)
  }

  if (params.statuses && params.statuses.length > 0) {
    params.statuses.forEach((status, index) => {
      query[`statuses[${index}]`] = status
    })
  }

  return query
}

export const getCalendarTimeline = async (
  client: ApiClient,
  params: CalendarTimelineParams,
): Promise<CalendarTimelineResponse> => {
  const envelope = validateApiResponse(
    calendarTimelineEnvelopeSchema,
    await client.get('admin/calendar/timeline', serializeTimelineParams(params)),
    'GET admin/calendar/timeline',
  )

  return envelope.data
}

export const getCalendarConflicts = async (
  client: ApiClient,
  propertyId: number,
): Promise<CalendarConflictsResponse> => {
  const envelope = validateApiResponse(
    apiEnvelopeSchema(calendarConflictsResponseSchema),
    await client.get('admin/calendar/conflicts', { property_id: String(propertyId) }),
    'GET admin/calendar/conflicts',
  )
  return envelope.data
}
