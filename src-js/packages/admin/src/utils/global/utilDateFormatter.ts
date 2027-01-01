import { DateTime } from 'luxon'
import { translate } from '@admin/config/i18n'

const DATE_ONLY_PATTERN = /^\d{4}-\d{2}-\d{2}$/
const MERIDIEM_PATTERN = /\b(am|pm)\b/i

const utilDateFormatter = () => {
  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const getTimezone = (): string => {
    const timeZoneString = windowSettings.value.wordpress.timeZoneString?.trim()

    if (timeZoneString) {
      return timeZoneString
    }

    const gmtOffset = Number(windowSettings.value.wordpress.gmtOffset)

    if (Number.isNaN(gmtOffset) || 0 === gmtOffset) {
      return 'UTC'
    }

    const sign = gmtOffset >= 0 ? '+' : '-'
    const absoluteOffset = Math.abs(gmtOffset)
    const hours = Math.floor(absoluteOffset)
    const minutes = Math.round((absoluteOffset - hours) * 60)
    const paddedHours = String(hours).padStart(2, '0')
    const paddedMinutes = String(minutes).padStart(2, '0')

    return `UTC${sign}${paddedHours}:${paddedMinutes}`
  }

  const getPropertyTimezone = (): string => {
    const propertyTimezone = windowSettings.value.currentProperty?.timezone?.trim()

    return propertyTimezone || getTimezone()
  }

  const convertPhpToLuxonDateFormat = (phpFormat: string): string => {
    const formatMap: Record<string, string> = {
      d: 'dd',
      D: 'ccc',
      j: 'd',
      l: 'cccc',
      N: 'E',
      w: 'c',
      W: 'W',
      F: 'LLLL',
      m: 'MM',
      M: 'LLL',
      n: 'L',
      o: 'yyyy',
      Y: 'yyyy',
      y: 'yy',
      a: 'a',
      A: 'a',
      g: 'h',
      G: 'H',
      h: 'hh',
      H: 'HH',
      i: 'mm',
      s: 'ss',
      O: 'ZZ',
      P: 'ZZ',
      c: "yyyy-MM-dd'T'HH:mm:ssZZ",
      r: 'EEE, dd MMM yyyy HH:mm:ss ZZ',
      U: 'X',
      T: 'ZZZZ',
      S: "'__amst_ordinal__'",
    }

    let luxonFormat = ''
    let escapeNext = false

    phpFormat.split('').forEach((char) => {
      if (escapeNext) {
        luxonFormat += `'${char}'`
        escapeNext = false
        return
      }

      if (char === '\\') {
        escapeNext = true
        return
      }

      luxonFormat += formatMap[char] || char
    })

    return luxonFormat
  }

  const convertPhpToDayJsDateFormat = (phpFormat: string): string => {
    const formatMap: Record<string, string> = {
      d: 'DD',
      D: 'ddd',
      j: 'D',
      l: 'dddd',
      N: 'E',
      w: 'd',
      W: 'W',
      F: 'MMMM',
      m: 'MM',
      M: 'MMM',
      n: 'M',
      o: 'YYYY',
      Y: 'YYYY',
      y: 'YY',
      a: 'a',
      A: 'A',
      g: 'h',
      G: 'H',
      h: 'hh',
      H: 'HH',
      i: 'mm',
      s: 'ss',
      O: 'ZZ',
      P: 'Z',
      c: 'YYYY-MM-DD[T]HH:mm:ssZ',
      r: 'ddd, DD MMM YYYY HH:mm:ss ZZ',
      U: 'X',
    }

    let dayJsFormat = ''
    let literal = ''
    let escapeNext = false

    const appendLiteral = () => {
      if (!literal) {
        return
      }

      dayJsFormat += `[${literal.replaceAll(']', '\\]')}]`
      literal = ''
    }

    phpFormat
      .replace(/jS/g, 'j')
      .split('')
      .forEach((char) => {
        if (escapeNext) {
          literal += char
          escapeNext = false
          return
        }

        if (char === '\\') {
          escapeNext = true
          return
        }

        appendLiteral()
        dayJsFormat += formatMap[char] || char
      })

    appendLiteral()

    return dayJsFormat
  }

  const formatDate = (value: string | null | undefined): string => {
    if (!value) {
      return translate('common.emptyValue')
    }

    const timezone = getTimezone()
    const dateTime = DATE_ONLY_PATTERN.test(value)
      ? DateTime.fromISO(value, { zone: timezone })
      : DateTime.fromISO(value, { zone: 'utc' }).setZone(timezone, {
          keepLocalTime: false,
        })

    if (!dateTime.isValid) {
      return value
    }

    const luxonDateFormat = convertPhpToLuxonDateFormat(windowSettings.value.wordpress.dateFormat)
    const locale = windowSettings.value.wordpress.locale.replace(/_/g, '-')

    return dateTime
      .setLocale(locale)
      .toFormat(luxonDateFormat)
      .replaceAll('__amst_ordinal__', getOrdinalSuffix(dateTime.day))
  }

  const formatDateTime = (value: string | null | undefined): string => {
    if (!value) {
      return translate('common.emptyValue')
    }

    const timezone = getTimezone()
    const locale = windowSettings.value.wordpress.locale.replace(/_/g, '-')
    const dateFormat = convertPhpToLuxonDateFormat(windowSettings.value.wordpress.dateFormat)
    const timeFormat = convertPhpToLuxonDateFormat(windowSettings.value.wordpress.timeFormat)
    const outputFormat = `${dateFormat} ${timeFormat}`.trim()

    const dateTime = DateTime.fromISO(value, { zone: 'utc' }).setZone(timezone)

    if (!dateTime.isValid) {
      return value
    }

    const formatted = dateTime.setLocale(locale).toFormat(outputFormat)
    const withOrdinals = formatted.replaceAll('__amst_ordinal__', getOrdinalSuffix(dateTime.day))

    if (windowSettings.value.wordpress.timeFormat.includes('a')) {
      return withOrdinals.replace(MERIDIEM_PATTERN, (meridiem) => meridiem.toLowerCase())
    }

    if (windowSettings.value.wordpress.timeFormat.includes('A')) {
      return withOrdinals.replace(MERIDIEM_PATTERN, (meridiem) => meridiem.toUpperCase())
    }

    return withOrdinals
  }

  const getOrdinalSuffix = (day: number): string => {
    const modulo100 = day % 100
    if (modulo100 >= 11 && modulo100 <= 13) {
      return 'th'
    }

    switch (day % 10) {
      case 1:
        return 'st'
      case 2:
        return 'nd'
      case 3:
        return 'rd'
      default:
        return 'th'
    }
  }

  return {
    convertPhpToLuxonDateFormat,
    convertPhpToDayJsDateFormat,
    formatDate,
    formatDateTime,
    getPropertyTimezone,
    getTimezone,
  }
}

export default utilDateFormatter
