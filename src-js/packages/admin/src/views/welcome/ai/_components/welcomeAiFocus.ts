/**
 * Where keyboard focus goes in the AI setup when what had it goes away. Only the decision lives
 * here; the components make the one DOM call.
 *
 * - `opened`: a step's form was opened ("Edit" here or in the review).
 * - `closed`: "Done editing" closed the form it was in.
 * - `settled`: the wizard stopped waiting (a reply arrived, a step was accepted, a chip was used,
 *   the session started again).
 */
export type WelcomeAiFocusCause = 'opened' | 'closed' | 'settled'

/** The opened form, the row of the step it belongs to, or the chat input. */
export type WelcomeAiFocusTarget = 'card' | 'row' | 'chat' | null

export interface WelcomeAiFocusState {
  /** Focus fell out of what is on screen (see `isFocusLost`). */
  lost: boolean
  /** Focus is on the row of the step that was opened: the disclosure keeps it. */
  onOwnRow?: boolean
  /**
   * What last had focus is still in an open step form (its "Done editing" spinner): the form puts
   * focus back itself once it closes.
   */
  inOpenForm?: boolean
}

/**
 * Whether keyboard focus was lost: nothing has it, the page has it, or the element that has it was
 * removed or disabled (a chip while the reply loads, a button that was replaced). Focus somewhere
 * else on purpose (a card field someone is typing in, the admin menu) is not lost.
 */
export const isFocusLost = (active: Element | null, body: Element | null): boolean =>
  !active || active === body || !active.isConnected || active.matches(':disabled')

/** The id of a step's form in the setup panel (also its `aria-controls`). */
export const welcomeAiStepFormId = (stepId: string) => `amst-welcome-ai-step-${stepId}`

/**
 * Whether an element is in the form of the step that is open now. A form that was closed stays in
 * the page while it animates out: an element in it is not in an open form.
 */
export const isInOpenForm = (element: Element | null, openStepId: string | null): boolean =>
  !!element?.isConnected &&
  !!openStepId &&
  !!element.closest(`#${CSS.escape(welcomeAiStepFormId(openStepId))}`)

export const welcomeAiFocusTarget = (
  cause: WelcomeAiFocusCause,
  state: WelcomeAiFocusState,
): WelcomeAiFocusTarget => {
  switch (cause) {
    case 'opened':
      // Opened from its own row (a disclosure): focus stays there; from elsewhere it follows.
      return state.onOwnRow ? null : 'card'
    case 'closed':
      return state.lost ? 'row' : null
    default:
      // Never taken from someone who is typing in a card field when a reply arrives.
      return state.lost && !state.inOpenForm ? 'chat' : null
  }
}
