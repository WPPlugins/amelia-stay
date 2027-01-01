import type { PricingRestrictionEdits, RateCalendarCell } from '@ameliastay/shared'
import { RESTRICTION_FIELDS, type RestrictionField } from './rateRestrictionPreview'

export type RestrictionValues = Pick<RateCalendarCell['restrictions'], RestrictionField>

/** Which rules of the date come from a parent rate plan. */
export const inheritedRestrictions = ({
  restrictions: { sources },
}: RateCalendarCell): Record<keyof PricingRestrictionEdits, boolean> => {
  const inherited = (field: RestrictionField) =>
    !Array.isArray(sources) &&
    !!sources[field]?.some((source) => source.scope === 'ancestor' && Boolean(source.value))
  return {
    min_los: inherited('min_los'),
    max_los: inherited('max_los'),
    cta: inherited('cta'),
    ctd: inherited('ctd'),
    stop_sell: inherited('stop_sell'),
  }
}

/** Rules of the date that apply to every rate plan of the accommodation type. */
export const sharedRestrictions = (cell: RateCalendarCell): RestrictionValues | null => {
  const rule = cell.restrictions.direct_rules.find((value) => value.scope === 'type')
  if (!rule || !RESTRICTION_FIELDS.some((field) => rule[field])) return null
  const { min_los, max_los, cta, ctd, stop_sell } = rule
  return { min_los, max_los, cta, ctd, stop_sell }
}
