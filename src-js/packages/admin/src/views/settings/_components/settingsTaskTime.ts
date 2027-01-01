import { DateTime } from 'luxon'

type TaskTimeOptions = {
  timezone: string
  locale: string
  timeFormat: string
  convertFormat: (format: string) => string
  formatDateTime: (value: string) => string
  t: (key: string, params?: Record<string, string | number>) => string
  now?: DateTime
}
export const settingsTaskTime = (value: string | null, options: TaskTimeOptions): string => {
  const { t } = options
  if (value === null) return t('settings.tasks.never')
  const date = DateTime.fromISO(value, { zone: 'utc' })
    .setZone(options.timezone)
    .setLocale(options.locale.replace(/_/g, '-'))
  if (!date.isValid) return t('common.emptyValue')
  const now = (options.now ?? DateTime.now()).setZone(options.timezone)
  const minutes = Math.max(0, now.diff(date, 'minutes').minutes)
  if (minutes < 1) return t('settings.tasks.justNow')
  if (minutes < 60) return t('settings.tasks.minutesAgo', { n: Math.floor(minutes) })
  if (minutes < 360) return t('settings.tasks.hoursAgo', { n: Math.floor(minutes / 60) })
  if (!date.hasSame(now, 'day')) return options.formatDateTime(value)
  const time = date
    .toFormat(options.convertFormat(options.timeFormat))
    .replace(/\b(am|pm)\b/i, (meridiem) =>
      options.timeFormat.includes('a') ? meridiem.toLowerCase() : meridiem.toUpperCase(),
    )
  return t('settings.tasks.today', { time })
}
