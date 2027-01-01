import { addDays, dateValue, moveMonth, shiftMonth } from './dates'

export const moveFocus = (
  date: string,
  key: string,
  shift: boolean,
  startOfWeek: number,
): string | null => {
  const weekday = (new Date(dateValue(date)).getUTCDay() - startOfWeek + 7) % 7
  const offsets: Record<string, number> = {
    ArrowLeft: -1,
    ArrowRight: 1,
    ArrowUp: -7,
    ArrowDown: 7,
    Home: -weekday,
    End: 6 - weekday,
  }
  if (key in offsets) return addDays(date, offsets[key]!)
  if (key === 'PageUp' || key === 'PageDown')
    return moveMonth(date, (key === 'PageUp' ? -1 : 1) * (shift ? 12 : 1))
  return null
}
export const visibleMonthFor = (date: string, firstMonth: string, count: number): string => {
  const target = date.slice(0, 7)
  if (target < firstMonth) return target
  return target > shiftMonth(firstMonth, count - 1) ? shiftMonth(target, 1 - count) : firstMonth
}
