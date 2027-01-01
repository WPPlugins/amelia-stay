/**
 * The booking form's browser storage, kept apart per WordPress site.
 *
 * `sessionStorage` is shared by every page of a host, so two installs in subfolders of one host,
 * or the sites of a subdirectory multisite, would read each other's records. Every key carries a
 * scope taken from the site's REST root, which differs per install and per network site. Until a
 * store sets the scope, storage counts as unavailable: a record is never read or written under a
 * key another site could share.
 */

const PREFIX = 'ameliastay:'
/** Written before records were scoped. They are removed, never migrated. */
const LEGACY_KEYS = ['ameliastay:payment-resume', 'ameliastay:confirmation']
const LEGACY_PREFIX = 'ameliastay:checkout:'

let scope: string | null = null

/** FNV-1a: short and stable. Sites on one host only need different values, not secret ones. */
const hash = (value: string): string => {
  let result = 0x811c9dc5
  for (let index = 0; index < value.length; index += 1) {
    result ^= value.charCodeAt(index)
    result = Math.imul(result, 0x01000193)
  }

  return (result >>> 0).toString(16).padStart(8, '0')
}

/**
 * The scope of the site whose REST root is `restUrl`: its path, plus `rest_route` when the site
 * has no pretty permalinks. The host is left out because storage is already per origin.
 */
export const siteScope = (
  restUrl: string,
  base: string = globalThis.location?.href ?? 'http://localhost/',
): string | null => {
  if (!restUrl) return null
  try {
    const url = new URL(restUrl, base)

    return hash(`${url.pathname}?${url.searchParams.get('rest_route') ?? ''}`)
  } catch {
    return null
  }
}

const dropLegacyRecords = (): void => {
  try {
    const storage = globalThis.sessionStorage
    const stale: string[] = []
    for (let index = 0; index < storage.length; index += 1) {
      const key = storage.key(index)
      if (key !== null && (LEGACY_KEYS.includes(key) || key.startsWith(LEGACY_PREFIX))) {
        stale.push(key)
      }
    }
    stale.forEach((key) => storage.removeItem(key))
  } catch {
    // Storage may be unavailable in private browsing.
  }
}

/**
 * Each store calls this with its `restUrl` before it reads or writes a record. An empty or
 * unusable URL leaves storage unavailable.
 */
export const bindSiteStorage = (restUrl: string): void => {
  scope = siteScope(restUrl)
  if (scope) dropLegacyRecords()
}

/** `ameliastay:{scope}:{name}`. */
export const siteKey = (name: string): string => `${PREFIX}${scope ?? ''}:${name}`

/** This site's session storage; null before the scope is set or when the browser denies it. */
export const siteSession = (): Storage | null => {
  if (!scope) return null
  try {
    return globalThis.sessionStorage ?? null
  } catch {
    return null
  }
}
