import { aiSetupErrorOf } from '@ameliastay/shared'
import type { AiSetupError } from '@ameliastay/shared'
import type { WelcomeAiResult } from '@admin/types/welcome'

/**
 * Welcome AI setup — helpers around the plugin's `/admin/ai/*` proxy. The plugin talks to the
 * Melograno AI platform server-side; nothing here ever sees the installation token.
 */

/** One call through the proxy as `{ data, error }`: the store branches on the error code. */
export const attemptWelcomeAi = async <T>(call: () => Promise<T>): Promise<WelcomeAiResult<T>> => {
  try {
    return { data: await call(), error: null }
  } catch (caught) {
    return { data: null, error: aiSetupErrorOf(caught) }
  }
}

/**
 * The WordPress login behind the page is gone: the REST nonce expired (`rest_cookie_invalid_nonce`)
 * or the request came without a logged-in user (401). Only a reload and a new login help.
 */
export const isWelcomeAiLoggedOut = (error: AiSetupError | null): boolean =>
  !!error &&
  (error.code === 'rest_cookie_invalid_nonce' ||
    error.code === 'rest_not_logged_in' ||
    error.status === 401)

/**
 * The words for an error of a chat call. The platform's and the server's own texts are not shown:
 * they are not written for the user (and not in their language).
 */
export const welcomeAiErrorLabelKey = (error: AiSetupError): string => {
  if (isWelcomeAiLoggedOut(error)) {
    return 'welcome.ai.chat.loggedOut'
  }

  return error.code === 'SESSION_STATE_CONFLICT'
    ? 'welcome.ai.chat.sessionClosed'
    : 'welcome.ai.somethingWrong'
}

/** The platform's rule for a message: at least one letter or digit, in any script. */
export const hasWelcomeAiMessageContent = (text: string): boolean => /[\p{L}\p{N}]/u.test(text)

/** How close to the end a message's length starts to be shown. */
export const WELCOME_AI_MESSAGE_NEAR = 200

/**
 * Where a message's length stands: the input takes no more than `max` characters, so a longer
 * paste is cut there; the length is shown from a little before the limit, and at it.
 */
export const welcomeAiMessageLength = (length: number, max: number): 'short' | 'near' | 'full' => {
  if (length >= max) {
    return 'full'
  }

  return length >= max - WELCOME_AI_MESSAGE_NEAR ? 'near' : 'short'
}

/** A client id for a row added in a card; the platform keeps the id it is given. */
export const newWelcomeRowId = (prefix: string): string =>
  `${prefix}_${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`

/**
 * Whether a focus event belongs to a field the user types into (text, number, email, textarea),
 * not a select's read-only input, a checkbox or a radio: those edits are final when made.
 */
export const isTypingField = (target: EventTarget | null): boolean => {
  if (target instanceof HTMLTextAreaElement) {
    return !target.readOnly
  }

  return (
    target instanceof HTMLInputElement &&
    !target.readOnly &&
    !['checkbox', 'radio', 'button', 'submit'].includes(target.type)
  )
}
