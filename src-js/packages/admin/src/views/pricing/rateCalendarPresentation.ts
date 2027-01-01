import type { RateCalendarCell } from '@ameliastay/shared'
import { rateRestrictionLabels } from './rateCalendar'

export const rateBaseSummary = (
  cells: Pick<RateCalendarCell, 'amount_cents'>[],
): { kind: 'fixed'; amountCents: number } | { kind: 'label'; key: string } => {
  const amounts = cells.map((cell) => cell.amount_cents)
  const prices = amounts.filter((amount): amount is number => amount !== null)
  if (!prices.length) return { kind: 'label', key: 'baseMissing' }
  if (prices.length !== amounts.length) return { kind: 'label', key: 'basePartial' }
  if (new Set(prices).size > 1) return { kind: 'label', key: 'baseVaries' }
  return { kind: 'fixed', amountCents: prices[0] }
}

export const rateCellIndicators = (cell: RateCalendarCell) => {
  const labels: { key: string; params?: { percent: string } }[] = rateRestrictionLabels(cell).map(
    (key) => ({ key }),
  )
  if (cell.source !== 'base')
    labels.push({ key: cell.source === 'override' ? 'overrideMarker' : cell.source })
  // DOW describes an applied price adjustment; a missing price has no such result yet.
  if (cell.amount_adjusted_cents !== null && cell.current_dow_multiplier !== 1)
    labels.push({
      key: 'dow',
      params: {
        percent: `${cell.current_dow_multiplier >= 1 ? '+' : ''}${Math.round((cell.current_dow_multiplier - 1) * 100)}`,
      },
    })
  return labels
}
