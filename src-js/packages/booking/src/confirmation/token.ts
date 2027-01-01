import { deleteReturnParams } from '../payment/return-params'
import { siteKey, siteSession } from '../storage/site'

/** An explicit confirmation URL identifies the booking shown by this page. */
export const CONFIRMATION_PARAM = 'amst_confirmation'
/** Per site, like every record of the form. */
export const confirmationStorageKey = (): string => siteKey('confirmation')

const valid = (token: string | null): token is string =>
  token !== null && token.length === 64 && /^[0-9a-f]{64}$/.test(token)

/** Retain an in-flight token for a payment return that lacks it in the URL. */
export const rememberConfirmationToken = (token: string): boolean => {
  if (!valid(token)) return false
  const storage = siteSession()
  if (!storage) return false
  try {
    storage.setItem(confirmationStorageKey(), token)

    return true
  } catch {
    return false
  }
}

/** A plain booking URL never recovers a previous confirmation from browser storage. */
export const takeConfirmationToken = (href = globalThis.location?.href): string | null => {
  if (!href) return null
  const token = new URL(href).searchParams.get(CONFIRMATION_PARAM)
  return valid(token) ? token : null
}

export const confirmationUrl = (href: string, token: string): string => {
  const url = new URL(href)
  url.searchParams.set(CONFIRMATION_PARAM, token)
  return url.toString()
}

/** Keep reload tied to this booking without adding another browser-history entry. */
export const showConfirmationToken = (token: string): void => {
  try {
    window.history.replaceState(
      window.history.state,
      '',
      confirmationUrl(window.location.href, token),
    )
  } catch {
    // Confirmation remains usable in this document when the browser denies history updates.
  }
  forgetStoredConfirmationToken()
}

/** Read the saved token without consuming or changing the current URL. */
export const storedConfirmationToken = (): string | null => {
  if (typeof window === 'undefined') return null
  try {
    const stored = siteSession()?.getItem(confirmationStorageKey()) ?? null

    return valid(stored) ? stored : null
  } catch {
    return null
  }
}

/** Clear only this site's temporary return token. */
export const forgetStoredConfirmationToken = (): void => {
  try {
    siteSession()?.removeItem(confirmationStorageKey())
  } catch {
    // Storage may be unavailable in private browsing.
  }
}

/** A new search removes the earlier confirmation and its gateway return parameters. */
export const forgetConfirmationToken = (): void => {
  forgetStoredConfirmationToken()
  try {
    const url = new URL(window.location.href)
    url.searchParams.delete(CONFIRMATION_PARAM)
    deleteReturnParams(url)
    window.history.replaceState(window.history.state, '', url.toString())
  } catch {
    // URL cleanup is independent of storage and may also be unavailable.
  }
}
