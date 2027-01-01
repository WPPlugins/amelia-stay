/** The guest's return from a payment page: `return_url` is the booking page plus its confirmation token. */

import {
  CONFIRMATION_PARAM,
  forgetStoredConfirmationToken,
  takeConfirmationToken,
} from '../confirmation/token'
import { siteKey, siteSession } from '../storage/site'
import { deleteReturnParams } from './return-params'

/** Per site, like every record of the form. */
export const resumeStorageKey = (): string => siteKey('payment-resume')

export const clearResume = (): void => {
  try {
    siteSession()?.removeItem(resumeStorageKey())
  } catch {
    // Nothing to clear.
  }
}

export const takeReturnConfirmation = (href: string): string | null => {
  let token = takeConfirmationToken(href)
  forgetStoredConfirmationToken()
  return token
}

/** The URL without the return parameters (for `history.replaceState`); `href` itself when it has none. */
export const stripReturnParams = (href: string): string => {
  const url = new URL(href)

  return deleteReturnParams(url) ? url.toString() : href
}

export const buildReturnUrl = (href: string, token?: string): string => {
  const url = new URL(stripReturnParams(href))
  url.hash = ''
  url.searchParams.delete(CONFIRMATION_PARAM)
  if (token) url.searchParams.set(CONFIRMATION_PARAM, token)

  return url.toString()
}
