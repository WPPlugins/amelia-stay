import { timeInZone, timeZoneOptions } from './utilWelcomeForm'
import type { WelcomeSelectOption } from './utilWelcomeForm'

/** The IANA zones of a country, from the zone-to-country map the welcome page receives. */
export const timeZonesOfCountry = (
  countryCode: string,
  zoneCountries: Record<string, string> | undefined,
): string[] => {
  const country = countryCode.toUpperCase()

  return Object.entries(zoneCountries ?? {})
    .filter(([, code]) => code.toUpperCase() === country)
    .map(([zone]) => zone)
}

/** Whether every zone shows the same, known time at one instant. */
const zonesAgreeAt = (
  zones: string[],
  at: Date,
  clock: (zone: string, at: Date) => string,
): boolean => {
  const time = clock(zones[0] ?? '', at)

  return time !== '' && zones.every((zone) => clock(zone, at) === time)
}

/**
 * The time zone once the user picks a country. A zone already in that country stays, and so does
 * the zone when the country is unknown. A country with one zone, or whose zones show the same time
 * in winter and in summer (Germany: Berlin and Büsingen), brings its zone along. A country whose
 * zones differ (the United States, Spain), even only in one season (Ukraine: Kyiv and Simferopol
 * agree in July, not in January), leaves it empty: which one the property is in only the user
 * knows, and the previous country's zone would be wrong without anyone noticing. The zones are
 * compared at fixed instants (1 January and 1 July at noon UTC of `now`'s year), so the answer
 * does not depend on the day, nor on the clock turning a minute between two zones.
 */
export const timeZoneForCountry = (
  countryCode: string,
  currentZone: string,
  zoneCountries: Record<string, string> | undefined,
  clock: (zone: string, at: Date) => string = timeInZone,
  now: Date = new Date(),
): string => {
  const zones = timeZonesOfCountry(countryCode, zoneCountries)
  const [first] = zones

  if (!first || zones.includes(currentZone)) {
    return currentZone
  }

  const year = now.getUTCFullYear()
  const instants = [new Date(Date.UTC(year, 0, 1, 12)), new Date(Date.UTC(year, 6, 1, 12))]

  return instants.every((at) => zonesAgreeAt(zones, at, clock)) ? first : ''
}

/**
 * The time zone choices. While a country with zones waits for its zone, only that country's zones
 * are offered, built from the country's own list and labelled like `timeZoneOptions` labels them:
 * a runtime without `Intl.supportedValuesOf` lists only UTC, and filtering that list would leave
 * the required zone impossible to pick. Once a zone is chosen, keep all country zones alongside
 * the runtime choices and current value, so another country zone remains selectable.
 */
export const propertyZoneOptions = (
  countryCode: string,
  currentZone: string,
  zoneCountries: Record<string, string> | undefined,
): WelcomeSelectOption[] => {
  const own = timeZonesOfCountry(countryCode, zoneCountries)
  const available = currentZone || !own.length ? timeZoneOptions(currentZone) : []
  const zones = new Set([...available.map((option) => option.value), ...own])

  return [...zones].map((zone) => ({ value: zone, label: zone.replaceAll('_', ' ') }))
}
