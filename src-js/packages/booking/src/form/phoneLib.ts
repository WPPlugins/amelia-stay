import {
  getExampleNumber,
  isSupportedCountry,
  parsePhoneNumberFromString,
} from 'libphonenumber-js/min'
import type { CountryCode } from 'libphonenumber-js/min'
import examples from 'libphonenumber-js/examples.mobile.json'
import type { PhoneResult } from './details-types'

/** This entire module, parser, min metadata and examples stay in the lazy phone.js chunk. */
export const normalizePhone = (region: string, national: string): PhoneResult => {
  const country = region.toUpperCase() as CountryCode
  const supported = isSupportedCountry(country)
  const example = supported ? (getExampleNumber(country, examples)?.formatNational() ?? '') : ''
  const input = national.trim().replace(/^00/, '+')
  const parsed = parsePhoneNumberFromString(input, {
    ...(supported ? { defaultCountry: country } : {}),
    extract: false,
  })
  const valid = parsed?.isValid() ?? false
  return { number: valid ? parsed!.number : '', valid, example }
}
