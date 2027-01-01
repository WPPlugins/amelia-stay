import type { PricingChange } from './rateCalendar'

export const RESTRICTION_FIELDS = ['min_los', 'max_los', 'cta', 'ctd', 'stop_sell'] as const
export type RestrictionField = (typeof RESTRICTION_FIELDS)[number]

export const restrictionPreviewFields = (change: Pick<PricingChange, 'before' | 'after'>) => {
  const fields = RESTRICTION_FIELDS.map((key) => {
    const empty = key === 'min_los' || key === 'max_los' ? null : false
    return { key, before: change.before?.[key] ?? empty, after: change.after?.[key] ?? empty }
  })
  return {
    changed: fields.filter((field) => field.before !== field.after),
    unchanged: fields.filter(
      (field) => field.before === field.after && field.after !== null && field.after !== false,
    ),
  }
}
