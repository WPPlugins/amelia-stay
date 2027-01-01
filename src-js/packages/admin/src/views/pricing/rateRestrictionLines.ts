import type { RestrictionValues } from './rateRestrictionGuidance'

/** One line per rule that is set. */
export const restrictionLines = (
  values: RestrictionValues,
  t: (key: string, params?: Record<string, unknown>) => string,
): string[] => {
  const lines: string[] = []
  for (const key of ['min_los', 'max_los'] as const)
    if (values[key] !== null)
      lines.push(`${t(`pricing.${key}`)}: ${t('pricing.selectionNights', { count: values[key] })}`)
  for (const [key, label] of [
    ['cta', 'ctaMeaning'],
    ['ctd', 'ctdMeaning'],
    ['stop_sell', 'stopSellMeaning'],
  ] as const)
    if (values[key]) lines.push(t(`pricing.${label}`))
  return lines
}
