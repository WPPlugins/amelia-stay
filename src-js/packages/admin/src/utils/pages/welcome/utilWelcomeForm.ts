/**
 * Welcome setup — value helpers shared by the AI step cards and the manual form.
 *
 * Money is minor units on the wire (× 100, Amelia Stay's `Money`, JPY included) and major units in
 * the form, kept as the typed text so "12." or "" survive while the user types.
 */

/**
 * `CurrencyCode.php` allow list: the currencies the plugin accepts as a property's base currency.
 * Mirrored by the AI platform (`SUPPORTED_CURRENCIES`).
 */
import { SUPPORTED_CURRENCIES } from '@ameliastay/shared'
export { SUPPORTED_CURRENCIES } from '@ameliastay/shared'

/** The plugin's `CurrencyCode::DEFAULT_CURRENCY`. */
export const DEFAULT_CURRENCY = 'EUR'

export const DEFAULT_CHECK_IN = '15:00'
export const DEFAULT_CHECK_OUT = '11:00'

export interface WelcomeSelectOption {
  value: string
  label: string
}

/** Minor units (9000) to the form's major text ("90"); unknown (null) is an empty field. */
export const minorToMajor = (minor: number | null | undefined): string =>
  minor === null || minor === undefined ? '' : String(minor / 100)

const toNumber = (text: string) => Number(text.trim().replace(',', '.'))

/** Whether a typed amount is a number the platform can take: empty (unknown) or ≥ 0. */
export const isAmountText = (text: string): boolean => {
  const trimmed = text.trim()

  return trimmed === '' || (/^\d+([.,]\d*)?$/.test(trimmed) && Number.isFinite(toNumber(trimmed)))
}

export const hasTooManyDecimals = (text: string): boolean =>
  isAmountText(text) && /[.,]\d{3,}$/.test(text.trim())

export const isMoneyText = (text: string): boolean =>
  isAmountText(text) && !hasTooManyDecimals(text)

/**
 * Keeps an amount field to digits and a decimal separator: typed, pasted or dropped text with
 * anything else (letters, spaces, "e", a sign) is refused whole, so it never lands half-cleaned.
 * Leading or trailing whitespace around a pasted amount is allowed, matching `isAmountText`.
 */
export const refuseNonAmountInput = (event: InputEvent) => {
  const text = event.data || event.dataTransfer?.getData('text/plain') || ''

  if (!text) {
    return
  }

  const trimmed = text.trim()

  if (!trimmed || /[^\d.,]/.test(trimmed)) {
    event.preventDefault()
  }
}

/** The form's major text to minor units; '' is unknown (null). Call only on `isMoneyText`. */
export const majorToMinor = (text: string): number | null =>
  text.trim() === '' ? null : Math.round(toNumber(text) * 100)

/** A typed amount as a number in major units, or null when empty or not a number. */
export const amountOf = (text: string): number | null =>
  text.trim() !== '' && isAmountText(text) ? toNumber(text) : null

export const moneyOf = (text: string): number | null =>
  text.trim() !== '' && isMoneyText(text) ? toNumber(text) : null

/**
 * The design system clears a number field to its `min`, `Number.MIN_SAFE_INTEGER` when it has
 * none: a cleared field is kept as NaN (shown empty, flagged as invalid) instead.
 */
export const fromNumberField = (value: number | null | undefined): number =>
  typeof value === 'number' && value > Number.MIN_SAFE_INTEGER ? value : Number.NaN

export const isIntegerIn = (value: number | null, min: number, max: number): boolean =>
  value !== null && Number.isInteger(value) && value >= min && value <= max

/**
 * Email pattern matching Zod 4's `z.email()` (the AI platform's `admin_notify_email`) and PHP's
 * `FILTER_VALIDATE_EMAIL`, paired with RFC 5321 length limits for local part, domain labels and
 * total length.
 */
const EMAIL_PATTERN =
  /^[A-Za-z0-9_'+-]+(?:\.[A-Za-z0-9_'+-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}$/

const EMAIL_MAX_LENGTH = 254
const EMAIL_LOCAL_MAX_LENGTH = 64
const EMAIL_LABEL_MAX_LENGTH = 63

/** Blank (the default), or an email address accepted by both the plugin and the AI platform. */
export const isEmailText = (value: string): boolean => {
  const trimmed = value.trim()

  if (trimmed === '') {
    return true
  }

  if (trimmed.length > EMAIL_MAX_LENGTH || !EMAIL_PATTERN.test(trimmed)) {
    return false
  }

  const [local, domain] = trimmed.split('@')

  return (
    local.length <= EMAIL_LOCAL_MAX_LENGTH &&
    domain.split('.').every((label) => label.length <= EMAIL_LABEL_MAX_LENGTH)
  )
}

/** Check-in / check-out choices, every half hour, as the platform's `HH:MM`. */
export const timeOptions = (): WelcomeSelectOption[] =>
  Array.from({ length: 48 }, (_, index) => {
    const hours = String(Math.floor(index / 2)).padStart(2, '0')
    const value = `${hours}:${index % 2 ? '30' : '00'}`

    return { value, label: value }
  })

/** `HH:MM` (also accepts the plugin's `HH:MM:SS`), or null. */
export const toHourMinute = (value: string | null | undefined): string | null => {
  const match = /^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/.exec(value ?? '')

  return match ? `${match[1]}:${match[2]}` : null
}

const supportedTimeZones = (): string[] => {
  try {
    return Intl.supportedValuesOf('timeZone')
  } catch {
    return ['UTC']
  }
}

/**
 * A zone name the runtime can format dates in (`Europe/Belgrade`). Asked of the runtime itself
 * rather than looked up in its list: the list may be unavailable, and it leaves out the older
 * names WordPress may still report (`Europe/Kiev`).
 */
const isZoneName = (value: string): boolean => {
  if (!/^[A-Za-z_]+(?:\/[A-Za-z0-9_+-]+)+$/.test(value)) {
    return false
  }

  try {
    new Intl.DateTimeFormat('en-US', { timeZone: value })

    return true
  } catch {
    return false
  }
}

/** IANA zones only: WordPress may report a manual offset (`+02:00`), which the plugin refuses. */
export const isTimeZone = (value: string | null | undefined): boolean =>
  !!value && (value === 'UTC' || isZoneName(value))

/**
 * Zone names browsers still report under their former name (Chrome answers `Asia/Calcutta` in
 * India), mapped to the current one. The plugin and the country suggestions know the current
 * names only, so without this such a browser gets no suggestion at all.
 */
const FORMER_ZONE_NAMES: Record<string, string> = {
  'Africa/Asmera': 'Africa/Asmara',
  'America/Buenos_Aires': 'America/Argentina/Buenos_Aires',
  'America/Catamarca': 'America/Argentina/Catamarca',
  'America/Cordoba': 'America/Argentina/Cordoba',
  'America/Godthab': 'America/Nuuk',
  'America/Indianapolis': 'America/Indiana/Indianapolis',
  'America/Jujuy': 'America/Argentina/Jujuy',
  'America/Louisville': 'America/Kentucky/Louisville',
  'America/Mendoza': 'America/Argentina/Mendoza',
  'Asia/Calcutta': 'Asia/Kolkata',
  'Asia/Katmandu': 'Asia/Kathmandu',
  'Asia/Rangoon': 'Asia/Yangon',
  'Asia/Saigon': 'Asia/Ho_Chi_Minh',
  'Atlantic/Faeroe': 'Atlantic/Faroe',
  'Europe/Kiev': 'Europe/Kyiv',
  'Pacific/Enderbury': 'Pacific/Kanton',
  'Pacific/Ponape': 'Pacific/Pohnpei',
  'Pacific/Truk': 'Pacific/Chuuk',
}

/** A zone under its current name, when the runtime knows that name; otherwise as it was given. */
export const currentZoneName = (zone: string): string => {
  const current = FORMER_ZONE_NAMES[zone]

  return current && isZoneName(current) ? current : zone
}

/** The zone the browser runs in, when it places the user somewhere (UTC does not). */
export const browserTimeZone = (): string | null => {
  try {
    const zone = currentZoneName(new Intl.DateTimeFormat().resolvedOptions().timeZone)

    return zone !== 'UTC' && isZoneName(zone) ? zone : null
  } catch {
    return null
  }
}

/** The time in a zone as HH:MM, like the form's check-in times; empty when the zone is unknown. */
export const timeInZone = (zone: string, at: Date = new Date()): string => {
  try {
    return new Intl.DateTimeFormat('en-GB', {
      timeZone: zone,
      hour: '2-digit',
      minute: '2-digit',
      hourCycle: 'h23',
    }).format(at)
  } catch {
    return ''
  }
}

/** Every IANA zone, plus the current value when the runtime does not list it. */
export const timeZoneOptions = (current?: string | null): WelcomeSelectOption[] => {
  const zones = new Set(supportedTimeZones())

  if (current) {
    zones.add(current)
  }

  return [...zones].map((zone) => ({ value: zone, label: zone.replaceAll('_', ' ') }))
}

/** The plugin's currencies, labelled "EUR — Euro" in the admin's language. */
export const currencyOptions = (locale = 'en'): WelcomeSelectOption[] => {
  let names: Intl.DisplayNames | null = null

  try {
    names = new Intl.DisplayNames([locale.replace('_', '-')], { type: 'currency' })
  } catch {
    names = null
  }

  return SUPPORTED_CURRENCIES.map((code) => {
    let name: string | undefined

    try {
      name = names?.of(code)
    } catch {
      name = undefined
    }

    return { value: code, label: name && name !== code ? `${code} — ${name}` : code }
  })
}
