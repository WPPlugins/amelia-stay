import { amountToCents, RATE_WEEKDAYS } from '../rateCalendar'
import type { PlanDraft } from './ratePlans'
import { isValidWeekdayAdjustment } from './ratePlanWeekdayAdjustment'

export const ratePlanWeekdayExample = (
  draft: Pick<PlanDraft, 'prices' | 'weekdays'>,
  typeIds: number[],
) => {
  const dayIndex = RATE_WEEKDAYS.findIndex((day) => {
    const value = draft.weekdays[day]
    return isValidWeekdayAdjustment(value) && value !== 0
  })
  if (dayIndex < 0) return null

  const typeId = typeIds.find((id) => (amountToCents(draft.prices[id] ?? null) ?? 0) > 0)
  if (typeId === undefined) return null

  const baseCents = amountToCents(draft.prices[typeId]!)!
  const percentage = draft.weekdays[RATE_WEEKDAYS[dayIndex]!]!
  const resultCents = Math.round(baseCents * (1 + percentage / 100))
  if (!Number.isSafeInteger(resultCents)) return null

  return { typeId, dayIndex, baseCents, percentage, resultCents }
}
