import { logWarning } from '../log'
import type { PhoneCountry, PhoneResult } from './details-types'
import { callingCodes, significantZeroCodes } from './phone-data'

type PhoneLibrary = typeof import('./phoneLib')
let library: PhoneLibrary | undefined
let loading: Promise<void> | undefined
const countriesByLocale = new Map<string, PhoneCountry[]>()

/** Called only when the details step opens; failure leaves the lightweight fallback usable. */
export const loadPhone = (): Promise<void> => {
  loading ??= import('./phoneLib')
    .then((loaded) => {
      library = loaded
    })
    .catch((error: unknown) => {
      logWarning('Phone validation could not load; using international number fallback.', error)
    })
  return loading
}

/** First known region of the candidates (property country, locale region), else US. */
export const defaultPhoneRegion = (candidates: readonly string[]): string =>
  candidates.map((region) => region.toUpperCase()).find((region) => callingCodes[region]) ?? 'US'

/** The system country list uses site-localized names, independent of lazy validation metadata. */
export const phoneCountries = (locale: string): PhoneCountry[] => {
  const cached = countriesByLocale.get(locale)
  if (cached) return cached
  const { names, collator } = countryNames(locale)
  const countries = Object.entries(callingCodes)
    .map(([region, callingCode]) => ({
      region,
      callingCode,
      label: `${names?.of(region) ?? region} (+${callingCode})`,
    }))
    .sort((left, right) => collator.compare(left.label, right.label))
  countriesByLocale.set(locale, countries)
  return countries
}

/** International +/00 wins over the selected region, as it does in the full parser. */
export const normalizePhone = (region: string, national: string): PhoneResult => {
  if (library) return library.normalizePhone(region, national)
  const input = national.trim()
  const digits = input.replace(/\D/g, '')
  const code = callingCodes[region.toUpperCase()]
  const number = input.startsWith('+')
    ? `+${digits}`
    : input.startsWith('00')
      ? `+${digits.slice(2)}`
      : code && digits
        ? `+${code}${significantZeroCodes.has(code) ? digits : digits.replace(/^0/, '')}`
        : ''
  const valid = /^\+[1-9]\d{6,14}$/.test(number)
  return { number: valid ? number : '', valid, example: '' }
}

const countryNames = (locale: string) => {
  let names: Intl.DisplayNames | undefined
  let collator: Intl.Collator
  try {
    names = new Intl.DisplayNames(locale, { type: 'region' })
    collator = new Intl.Collator(locale)
  } catch {
    collator = new Intl.Collator()
  }
  return { names, collator }
}

const documentsByLocale = new Map<string, { region: string; label: string }[]>()
export const idDocumentCountries = (locale: string, codes?: string[]) => {
  if (!codes) return []
  const cached = documentsByLocale.get(locale)
  if (cached) return cached
  const { names, collator } = countryNames(locale)
  const countries = codes
    .map((region) => ({ region, label: names?.of(region) ?? region }))
    .sort((a, b) => collator.compare(a.label, b.label))
  documentsByLocale.set(locale, countries)
  return countries
}
