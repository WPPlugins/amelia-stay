import type { PublicClient } from '../../api/publicClient'
import type { AvailabilityDay } from '../../api/types'
import { lastOfMonth, shiftMonth } from './dates'

interface MonthData {
  dates: Record<string, AvailabilityDay>
  today: string
  expires: number
}
export type TypeFilter = number[] | number | null
const idsOf = (filter: TypeFilter): number[] =>
  [...new Set(Array.isArray(filter) ? filter : filter === null ? [] : [filter])].sort(
    (a, b) => a - b,
  )
export const availabilityFilter = (filter: TypeFilter) => {
  const ids = idsOf(filter)
  return ids.length > 1
    ? { accommodation_type_ids: ids.join(',') }
    : ids.length === 1
      ? { accommodation_type_id: ids[0]! }
      : {}
}
const TTL = 5 * 60 * 1000

/** One cache per property/store; closed pickers do not cancel a request that can feed this cache. */
export const createAvailability = (api: PublicClient, propertyId: number, now = Date.now) => {
  const cache = new Map<string, MonthData>()
  const pending = new Map<string, Promise<void>>()
  const key = (month: string, type: TypeFilter) => `${idsOf(type).join('-') || 'all'}:${month}`
  const ensure = async (month: string, type: TypeFilter): Promise<void> => {
    const id = key(month, type)
    if ((cache.get(id)?.expires ?? 0) > now()) return
    if (pending.has(id)) return pending.get(id)
    const next = shiftMonth(month, 1)
    const request = api
      .availabilityCalendar({
        property_id: propertyId,
        from: `${month}-01`,
        to: lastOfMonth(next),
        ...availabilityFilter(type),
      })
      .then((answer) => {
        for (const value of [month, next]) {
          cache.set(key(value, type), {
            dates: Object.fromEntries(
              Object.entries(answer.dates).filter(([date]) => date.startsWith(value)),
            ),
            today: answer.today,
            expires: now() + TTL,
          })
        }
      })
      .finally(() => {
        for (const value of [month, next])
          if (pending.get(key(value, type)) === request) pending.delete(key(value, type))
      })
    pending.set(id, request)
    if (!pending.has(key(next, type))) pending.set(key(next, type), request)
    return request
  }
  return {
    load: async (first: string, type: TypeFilter, count = 2) => {
      // Sequential lookups avoid requesting the second month when the first request supplies it.
      for (let index = 0; index < count; index++) await ensure(shiftMonth(first, index), type)
      const months = Array.from(
        { length: count },
        (_, index) => cache.get(key(shiftMonth(first, index), type))!,
      )
      return {
        today: months[0]!.today,
        dates: Object.assign({}, ...months.map((month) => month.dates)) as Record<
          string,
          AvailabilityDay
        >,
      }
    },
  }
}
