import type { AiSetupDraft, AiSetupError, AiSetupReview } from '@ameliastay/shared'

/** One line of the chat as the welcome page shows it. */
export interface WelcomeAiChatLine {
  id: number
  role: 'assistant' | 'user' | 'notice'
  /** Text from the platform (assistant) or the user. */
  text?: string
  /** i18n key of a notice the page writes itself ("Welcome back"). */
  labelKey?: string
  params?: Record<string, string | number>
}

/** Result of one call through the plugin proxy: the data, or the error in the platform's shape. */
export interface WelcomeAiResult<T> {
  data: T | null
  error: AiSetupError | null
}

/** A step patch as the platform's `patch` action takes it. */
export type WelcomeAiPatch = Record<string, unknown>

/** What every step card gets from the setup panel. */
export interface WelcomeAiCardProps {
  draft: AiSetupDraft
  stepId: string
  /** Values are suggestions until the user accepts the step. */
  suggested: boolean
  /** The review made for the current draft, when there is one. */
  review: AiSetupReview | null
}

/** Card events: the patch to send (debounced by the store) and whether the form is complete. */
export interface WelcomeAiCardEmits {
  change: [patch: WelcomeAiPatch]
  validity: [valid: boolean]
}
