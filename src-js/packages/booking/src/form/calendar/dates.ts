const DAY_MS = 86_400_000

export const dateValue = (date: string): number => Date.parse(`${date}T00:00:00Z`)
export const isoDate = (time: number): string => new Date(time).toISOString().slice(0, 10)
export const isDate = (date: string): boolean =>
  /^\d{4}-\d{2}-\d{2}$/.test(date) &&
  Number.isFinite(dateValue(date)) &&
  isoDate(dateValue(date)) === date
export const addDays = (date: string, count: number): string =>
  isoDate(dateValue(date) + count * DAY_MS)
export const nightsBetween = (from: string, to: string): number =>
  Math.round((dateValue(to) - dateValue(from)) / DAY_MS)
export const shiftMonth = (month: string, count: number): string => {
  const date = new Date(dateValue(`${month}-01`))
  date.setUTCMonth(date.getUTCMonth() + count)
  return isoDate(date.getTime()).slice(0, 7)
}
export const lastOfMonth = (month: string): string => addDays(`${shiftMonth(month, 1)}-01`, -1)
export const moveMonth = (date: string, count: number): string => {
  const month = shiftMonth(date.slice(0, 7), count)
  return `${month}-${String(Math.min(Number(date.slice(8)), Number(lastOfMonth(month).slice(8)))).padStart(2, '0')}`
}
