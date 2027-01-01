import { DateTime } from 'luxon'
import type { LocationQuery } from 'vue-router'

const first = (value: LocationQuery[string]) => (Array.isArray(value) ? value[0] : value)
const positiveId = (value: unknown) => {
  const id = Number(value)
  return Number.isSafeInteger(id) && id > 0 ? id : undefined
}

export const readRateCalendarContext = (query: LocationQuery, propertyId: number) => {
  const property = first(query.property ?? query.property_id)
  const inProperty = property === undefined || positiveId(property) === propertyId
  const planId = inProperty ? positiveId(first(query.plan ?? query.rate_plan_id)) : undefined
  const types = query.accommodation_type_ids ?? query.accommodation_type_id ?? query.type
  const typeIds = inProperty
    ? [...new Set([types].flat().flatMap((value) => String(value ?? '').split(',')))]
        .map(positiveId)
        .filter((id): id is number => id !== undefined)
    : []
  const from = first(query.start_date ?? query.from)
  const startDate =
    inProperty && from && /^\d{4}-\d{2}-\d{2}$/.test(from) && DateTime.fromISO(from).isValid
      ? from
      : undefined

  return { planId, typeIds, startDate }
}
