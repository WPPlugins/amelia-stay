import {
  aiSetupUnavailableKind,
  applyAiSetupPlan,
  confirmAiSetupSession,
  createAiSetupSession,
  createApiClient,
  declineAiSetupConsent,
  getAiSetupSession,
  getAiSetupStatus,
  isAiSetupUnavailable,
  newAiSetupIdempotencyKey,
  registerAiSetup,
  reopenAiSetupSession,
  reviewAiSetupSession,
  sendAiSetupMessage,
} from '@ameliastay/shared'
import type {
  AiSetupConfirmation,
  AiSetupDraft,
  AiSetupError,
  AiSetupReceipt,
  AiSetupReview,
  AiSetupSession,
  AiSetupStatus,
  AiSetupStep,
  AiSetupSuggestion,
  AiSetupTranscriptLine,
  AiSetupTurn,
  AiSetupUnavailableKind,
} from '@ameliastay/shared'
import type { WelcomeAiChatLine, WelcomeAiPatch } from '@admin/types/welcome'
import {
  attemptWelcomeAi,
  hasWelcomeAiMessageContent,
} from '@admin/utils/pages/welcome/utilWelcomeAi'
import { browserTimeZone } from '@admin/utils/pages/welcome/utilWelcomeForm'

/**
 * Welcome AI setup — chat state. Every call goes through one queue so `context_version` stays in
 * order; card edits are debounced into `patch` actions so `steps[].ready` and the warnings follow
 * the form while the user types.
 */

export const WELCOME_AI_PATCH_DEBOUNCE_MS = 600

/** Free text the platform takes in one message. */
export const WELCOME_AI_MESSAGE_MAX = 2000

/** The platform keeps at most this much of a picked type's text. */
const PICK_TEXT_MAX = 500

/** setTimeout fires at once past this (about 24.8 days); a later reset is left to the next visit. */
const MAX_TIMER_MS = 2 ** 31 - 1

/** A turn that failed on the way (a hiccup): "Try again" sends it with the same idempotency key. */
interface WelcomeAiRetry {
  turn: AiSetupTurn
  key: string
  sessionId: string
  contextVersion: number
}

/** Identity of a transcript line; the transcript is capped server-side, so lines are diffed by content. */
const lineKey = (line: AiSetupTranscriptLine) => `${line.role}|${line.step}|${line.at}|${line.text}`

/** Whether the status offers the AI choice: available, or not registered yet and not declined. */
export const offersAiSetup = (status: AiSetupStatus | null): boolean =>
  !!status &&
  !status.hasProperty &&
  !status.applied &&
  (status.available || (status.eligible && !status.registered && !status.consentDeclined))

/** Status reasons of the AI service when it takes no more requests from this site for now. */
const AI_USED_UP_REASONS = ['quota_exhausted', 'budget_exhausted']

/**
 * Whether the welcome page says why the AI choice is missing: only when the AI service
 * takes no more requests for now. A site that cannot be connected, one that declined, a switched-off assistant and a
 * service that could not be reached leave the manual form on its own, without a note.
 */
export const isAiSetupUsedUp = (status: AiSetupStatus | null): boolean =>
  !!status &&
  !status.hasProperty &&
  !status.applied &&
  !offersAiSetup(status) &&
  AI_USED_UP_REASONS.includes(status.reason ?? '')

export const useWelcomeAiStore = defineStore('welcomeAi', () => {
  const client = createApiClient()

  // Status (welcome page entry + consent)
  const status = ref<AiSetupStatus | null>(null)
  const isStatusLoading = ref(false)
  const isStatusLoaded = ref(false)
  const isRegistering = ref(false)
  const registerError = ref<AiSetupError | null>(null)

  // Session
  const session = ref<AiSetupSession | null>(null)
  const isStarting = ref(false)
  const startError = ref<AiSetupError | null>(null)
  const lines = ref<WelcomeAiChatLine[]>([])
  const isBusy = ref(false)
  const isThinking = ref(false)
  const sessionExpired = ref(false)
  const lastError = ref<AiSetupError | null>(null)
  const stepBlockers = ref<string[]>([])

  // Unavailable (any AI_UNAVAILABLE_*): free text off unless it was a hiccup, cards stay editable
  const unavailableCode = ref<string | null>(null)
  const unavailableKind = ref<AiSetupUnavailableKind | null>(null)
  let unavailableTimer: ReturnType<typeof setTimeout> | null = null

  // Review + confirm
  const review = ref<AiSetupReview | null>(null)
  const isReviewing = ref(false)
  const isConfirming = ref(false)
  const confirmation = ref<AiSetupConfirmation | null>(null)

  // Apply
  const isApplying = ref(false)
  const applyReceipt = ref<AiSetupReceipt | null>(null)
  const applyError = ref<AiSetupError | null>(null)

  // Card patches
  const pendingPatchStep = ref<string | null>(null)

  /**
   * The steps whose last card edit the platform did not take. Each card then shows the saved
   * value again, so it says the edit was not saved, until that step is edited or saved again: a
   * failure on another card does not take the note away.
   */
  const failedPatchSteps = ref<string[]>([])
  /** The steps whose patch is on its way to the platform. */
  const inFlightSteps = ref<string[]>([])

  /**
   * The steps whose open form holds edits that cannot be sent (a blank row, a cleared field, a
   * value out of range). The platform does not have them: nothing moves past such a step until
   * they are fixed or removed. At the review a card and the review's extras can both hold some.
   */
  const unsavedSteps = ref<string[]>([])

  /** The step whose text field holds typing the card has not handed over yet (a number field). */
  const typingStep = ref<string | null>(null)

  /** A chip action that failed on the way: "Try again" sends it again. */
  const failedSuggestion = ref<AiSetupSuggestion | null>(null)

  // Setup panel: the step whose form is expanded (follows the current step, the user can switch)
  const openStepId = ref<string | null>(null)
  let pendingPatch: { step: string; patch: WelcomeAiPatch } | null = null
  let patchTimer: ReturnType<typeof setTimeout> | null = null
  /** The patches on their way to the platform, as one result: false when any of them failed. */
  let inFlightPatch: Promise<boolean> | null = null

  const seenLines = new Set<string>()
  let lineId = 0
  let queue: Promise<unknown> = Promise.resolve()
  let retry: WelcomeAiRetry | null = null
  /**
   * A refusal already reloaded or resumed the session on its own: the next refusal is shown
   * instead of doing it again. Cleared only by a review that succeeds or by something the user
   * does (a turn, "Start again", "Start over", "Confirm again", "Change something"); never by
   * the automatic resume itself, so a refusal that repeats cannot loop.
   */
  let reviewReloaded = false
  /** Counts the sessions: what was submitted under an earlier one is not carried into the next. */
  let generation = 0

  const showsAiChoice = computed(() => offersAiSetup(status.value))

  const showsAiUsedUp = computed(() => isAiSetupUsedUp(status.value))

  const draft = computed<AiSetupDraft | null>(() => session.value?.draft ?? null)

  const isUnavailable = computed(() => unavailableCode.value !== null)

  /** Free text is off while the assistant is unavailable, but not after a hiccup: try again. */
  const isTextBlocked = computed(() => isUnavailable.value && unavailableKind.value !== 'retry')

  const currentStep = computed<AiSetupStep | null>(
    () => session.value?.steps.find((step) => step.id === session.value?.current_step) ?? null,
  )

  /** The setup parts, without Review: once the setup is confirmed the panel badge says so. */
  const setupParts = computed(
    () => session.value?.steps.filter((step) => step.id !== 'review') ?? [],
  )

  /** A confirmed part counts while it holds: one the chat changed since needs attention again. */
  const confirmedParts = computed(
    () => setupParts.value.filter((step) => step.status === 'confirmed' && step.ready).length,
  )

  /** What the header counts: the parts, and the review once the setup is confirmed. */
  const confirmedCount = computed(() => confirmedParts.value + (confirmation.value ? 1 : 0))

  const skippedCount = computed(
    () => setupParts.value.filter((step) => step.status === 'skipped').length,
  )

  /** Every step the panel lists, the review included: the header counts what the user sees. */
  const totalCount = computed(() => session.value?.steps.length ?? 0)

  /** Parts neither confirmed nor skipped: what still keeps Confirm away. */
  const leftCount = computed(
    () => setupParts.value.length - confirmedParts.value - skippedCount.value,
  )

  const hasUnsavedEdits = computed(() => unsavedSteps.value.length > 0)

  /**
   * Something on the page the platform does not have yet: an edit waiting for its pause or for
   * the field to be left, one on its way, one that cannot be sent, a field still being typed in.
   * Leaving the page now loses it.
   */
  const hasPendingChanges = computed(
    () =>
      pendingPatchStep.value !== null ||
      inFlightSteps.value.length > 0 ||
      unsavedSteps.value.length > 0 ||
      typingStep.value !== null,
  )

  /**
   * The platform lets a confirmed session be reviewed and changed: its session view names the plan
   * a session is confirmed with (`apply_plan_id`, null when none). Today's platform sends no such
   * field and refuses messages and reviews on a confirmed session.
   */
  const canReopen = computed(
    () => session.value !== null && session.value.apply_plan_id !== undefined,
  )

  /** Once a setup is on the site, a new one would duplicate it: no "Start over" from here. */
  const isApplied = computed(
    () =>
      status.value?.applied === true ||
      (applyReceipt.value !== null && applyReceipt.value.outcome !== 'failed'),
  )

  /** A card edit is on its way: the chat's chips wait for it, and say so. */
  const isSavingEdits = computed(() => inFlightSteps.value.length > 0)

  const isStepUnsaved = (step: string) => unsavedSteps.value.includes(step)

  /** A step's edit is waiting to go or on its way: a reply must not re-sync its card meanwhile. */
  /** The last edit of this step's card was not saved. */
  const isStepPatchFailed = (step: string) => failedPatchSteps.value.includes(step)

  const isStepPatching = (step: string) =>
    pendingPatchStep.value === step || inFlightSteps.value.includes(step)

  const enqueue = <T>(task: () => Promise<T>): Promise<T> => {
    const run = queue.then(task, task)

    queue = run.catch(() => undefined)

    return run
  }

  const addLine = (line: Omit<WelcomeAiChatLine, 'id'>) => {
    const id = ++lineId

    lines.value.push({ id, ...line })

    return id
  }

  const clearUnavailable = () => {
    unavailableCode.value = null
    unavailableKind.value = null

    if (unavailableTimer) {
      clearTimeout(unavailableTimer)
      unavailableTimer = null
    }
  }

  const markUnavailable = (error: AiSetupError) => {
    clearUnavailable()

    unavailableCode.value = error.code
    unavailableKind.value = aiSetupUnavailableKind(error)

    // A limit that resets: free text comes back then.
    const delay = (error.retryAfter ?? 0) * 1000

    if (unavailableKind.value === 'wait' && delay <= MAX_TIMER_MS) {
      unavailableTimer = setTimeout(clearUnavailable, delay)
    }
  }

  const runReview = () => {
    const owner = generation

    return enqueue(async () => {
      // A review that waited in the queue while its session was replaced is not run on the new one.
      if (!session.value || generation !== owner) {
        return
      }

      isReviewing.value = true

      const sessionId = session.value.session_id
      const result = await attemptWelcomeAi(() => reviewAiSetupSession(client, sessionId))

      isReviewing.value = false

      if (result.data) {
        // A session started over meanwhile has its own review to come.
        if (generation !== owner || session.value?.session_id !== sessionId) {
          return
        }

        reviewReloaded = false
        review.value = result.data
        session.value.context_version = result.data.context_version

        return
      }

      if (!result.error || generation !== owner) {
        return
      }

      // Confirmed meanwhile (another tab; a platform that does not review a confirmed session
      // refuses): resumed, so the plugin brings the confirmed setup back with its plan. A session
      // that moved on is read again. Either once only: a refusal that does not settle is shown.
      if (!reviewReloaded && isConfirmedRefusal(result.error)) {
        reviewReloaded = true
        await openSession(true, { welcomeBack: false })

        return
      }

      if (!reviewReloaded && result.error.code === 'STALE_CONTEXT_VERSION') {
        reviewReloaded = true
        await reload()

        return
      }

      await handleError(result.error)
    })
  }

  /** A turn refused because the session is confirmed, not because it failed. */
  const isConfirmedRefusal = (error: AiSetupError) =>
    error.code === 'SESSION_STATE_CONFLICT' && error.details.status === 'confirmed'

  /** The user said or did something in a session: a resumed one picks up where they were. */
  const hasProgress = (view: AiSetupSession) =>
    view.transcript.some((line) => line.role === 'user') ||
    view.current_step !== view.steps[0]?.id ||
    view.steps.some((step) => step.status === 'confirmed' || step.status === 'skipped')

  const applyView = (
    view: AiSetupSession,
    options: { announceResume?: boolean; welcomeBack?: boolean } = {},
  ) => {
    const previousStep = session.value?.current_step

    session.value = view

    // The chat leads: a new current step shows its summary in the panel, a form opens on "Edit".
    // A form holding an edit that cannot be sent stays open: closing it would drop the edit.
    if (view.current_step !== previousStep && !isOpenFormUnsaved()) {
      openStepId.value = null
    }

    stepBlockers.value = []
    sessionExpired.value = false

    if (options.announceResume) {
      // Resumed: the conversation so far (both sides, so the last question has its context),
      // then one line saying where the user was.
      view.transcript.forEach((line) => {
        seenLines.add(lineKey(line))

        if ((line.role === 'assistant' || line.role === 'user') && line.text) {
          addLine({ role: line.role, text: line.text })
        }
      })

      if (options.welcomeBack !== false && hasProgress(view)) {
        addLine({
          role: 'notice',
          labelKey: 'welcome.ai.chat.welcomeBack',
          params: { step: currentStep.value?.label ?? view.current_step },
        })
      }
    } else {
      view.transcript.forEach((line) => {
        const key = lineKey(line)

        if (seenLines.has(key)) {
          return
        }

        seenLines.add(key)

        if (line.role === 'assistant' && line.text) {
          addLine({ role: 'assistant', text: line.text })
        }
      })
    }

    if (view.current_step !== 'review') {
      review.value = null
    } else if (
      (!review.value || review.value.context_version !== view.context_version) &&
      !confirmation.value &&
      !(view.status === 'confirmed' && view.apply_plan_id === undefined)
    ) {
      // Reaching the last step is the review: run it right away. A draft that moved since the
      // review was made is reviewed again, so rows, warnings and Confirm never show an older one.
      // Not while the setup is confirmed: the confirmed screen shows it, and a platform that does
      // not review a confirmed session would refuse.
      void runReview()
    }
  }

  /** The plan the page holds is gone: what was confirmed, left out and applied goes with it. */
  const clearConfirmation = () => {
    confirmation.value = null
    applyError.value = null
    applyReceipt.value = null
  }

  /** Keep a confirmed plan, from a confirm or brought back by a reload. */
  const holdConfirmation = (confirmed: AiSetupConfirmation) => {
    confirmation.value = confirmed

    // A platform that raises the version on confirm says so: the next message sends that one.
    if (confirmed.context_version !== undefined && session.value) {
      session.value.context_version = confirmed.context_version
    }
  }

  const reload = async () => {
    if (!session.value) {
      return
    }

    const sessionId = session.value.session_id
    const result = await attemptWelcomeAi(() => getAiSetupSession(client, sessionId))

    if (result.data) {
      applyView(result.data)
    } else if (result.error?.code === 'SESSION_EXPIRED') {
      sessionExpired.value = true
    }
  }

  /** Errors any chat call can get: unavailable, stale version, expired session, step not ready. */
  const handleError = async (error: AiSetupError): Promise<void> => {
    if (isAiSetupUnavailable(error)) {
      markUnavailable(error)

      return
    }

    switch (error.code) {
      case 'STALE_CONTEXT_VERSION':
        await reload()

        return
      case 'SESSION_EXPIRED':
        sessionExpired.value = true

        return
      case 'SESSION_STATE_CONFLICT':
        await handleClosedSession(error)

        return
      case 'DRAFT_NOT_READY': {
        const warnings = error.details.warnings

        stepBlockers.value = Array.isArray(warnings) ? warnings.map(String) : [error.message]

        return
      }
      default:
        lastError.value = error
    }
  }

  /**
   * The session is no longer open. "Start over" in another tab abandoned it: the current one is
   * loaded instead, and the chat says so once. A session confirmed or applied elsewhere is not
   * replaced (a new draft would follow a finished setup): the chat asks to reload the page.
   */
  const handleClosedSession = async (error: AiSetupError) => {
    switch (error.details.status) {
      case 'expired':
        sessionExpired.value = true

        return
      case 'abandoned':
        // Once on its own: a refusal that repeats after the resume is shown, not resumed again.
        if (reviewReloaded) {
          lastError.value = error

          return
        }

        reviewReloaded = true

        if (await openSession(true, { welcomeBack: false })) {
          addLine({ role: 'notice', labelKey: 'welcome.ai.chat.sessionReplaced' })
        }

        return
      default:
        // Confirmed or applied elsewhere (or a state this page does not know): not replaced.
        lastError.value = error
    }
  }

  /** The welcome page entry. A failure leaves `status` null: the AI choice is not offered. */
  const loadStatus = async () => {
    isStatusLoading.value = true

    const result = await attemptWelcomeAi(() => getAiSetupStatus(client))

    status.value = result.data
    isStatusLoading.value = false
    isStatusLoaded.value = true

    return result.data
  }

  const reset = () => {
    session.value = null
    lines.value = []
    seenLines.clear()
    review.value = null
    confirmation.value = null
    applyReceipt.value = null
    applyError.value = null
    lastError.value = null
    stepBlockers.value = []
    sessionExpired.value = false
    clearUnavailable()
    openStepId.value = null
    unsavedSteps.value = []

    // Card edits waiting or on their way belong to the session they were made in.
    generation++

    if (patchTimer) {
      clearTimeout(patchTimer)
      patchTimer = null
    }

    pendingPatch = null
    pendingPatchStep.value = null
    failedPatchSteps.value = []
    inFlightSteps.value = []
    inFlightPatch = null
    typingStep.value = null
    heldStep = null
    retry = null
    failedSuggestion.value = null
  }

  let startInFlight: Promise<boolean> | null = null

  /**
   * Opens or resumes the session. Concurrent calls share one request. A resumed session shows the
   * conversation so far and, once the user has done something there, says where they were. The
   * automatic resume after a refusal calls this directly: it leaves `reviewReloaded` as it is.
   */
  const openSession = (
    resume = true,
    options: { welcomeBack?: boolean } = {},
  ): Promise<boolean> => {
    if (startInFlight) {
      return startInFlight
    }

    startInFlight = (async () => {
      isStarting.value = true
      startError.value = null

      reset()

      const result = await attemptWelcomeAi(() =>
        createAiSetupSession(client, resume, newAiSetupIdempotencyKey(), browserTimeZone()),
      )

      isStarting.value = false

      if (!result.data) {
        startError.value = result.error

        if (result.error && isAiSetupUnavailable(result.error)) {
          markUnavailable(result.error)
        }

        return false
      }

      const { confirmation: confirmed, receipt, ...view } = result.data

      // A confirmed setup the plugin still holds: the confirmed screen comes back with it (and the
      // receipt of a run that failed). Held before the view lands, so no review is run for it.
      if (confirmed) {
        holdConfirmation(confirmed)
        applyReceipt.value = receipt ?? null
      }

      applyView(view, {
        announceResume: view.resumed,
        welcomeBack: options.welcomeBack,
      })

      return true
    })().finally(() => {
      startInFlight = null
    })

    return startInFlight
  }

  /** The page opens, "Start again" or "Start over": the user asked, a refusal may resume again. */
  const startSession = (resume = true, options: { welcomeBack?: boolean } = {}) => {
    reviewReloaded = false

    return openSession(resume, options)
  }

  /** "I agree, continue": consent + registration, then the chat. */
  const registerAndStart = async () => {
    if (!status.value) {
      return false
    }

    isRegistering.value = true
    registerError.value = null

    const termsVersion = status.value.termsVersion
    const result = await attemptWelcomeAi(() => registerAiSetup(client, termsVersion))

    if (!result.data) {
      isRegistering.value = false
      registerError.value = result.error

      return false
    }

    status.value = { ...status.value, registered: true, consentGiven: true, needsReauth: false }

    const started = await startSession(true)

    isRegistering.value = false

    return started
  }

  /** "Set up manually instead": remembered, so the welcome page does not offer AI again. */
  const declineConsent = async () => {
    await attemptWelcomeAi(() => declineAiSetupConsent(client))

    if (status.value) {
      status.value = { ...status.value, consentDeclined: true, available: false }
    }
  }

  /**
   * The idempotency key of a turn: the one of the same turn that failed on the way, when nothing
   * changed since. If that turn did reach the platform after all, the platform answers with the
   * reply it stored instead of refusing a stale version (or running the model twice).
   */
  const keyFor = (turn: AiSetupTurn, sessionId: string, contextVersion: number) =>
    retry &&
    retry.sessionId === sessionId &&
    retry.contextVersion === contextVersion &&
    JSON.stringify(retry.turn) === JSON.stringify(turn)
      ? retry.key
      : newAiSetupIdempotencyKey()

  const send = (turn: AiSetupTurn, userLabel?: string) => {
    const owner = generation

    reviewReloaded = false

    return enqueue(async () => {
      // A turn that waited in the queue while its session was replaced is not sent to the new one.
      if (!session.value || generation !== owner) {
        return false
      }

      // The plugin drops a confirmed plan before it forwards a change, whatever the answer.
      if (confirmation.value) {
        clearConfirmation()
      }

      const userLine = userLabel ? addLine({ role: 'user', text: userLabel }) : null
      const isFreeText = 'message' in turn
      const { session_id: sessionId, context_version: contextVersion } = session.value
      const key = keyFor(turn, sessionId, contextVersion)

      isBusy.value = true
      isThinking.value = isFreeText
      lastError.value = null
      failedSuggestion.value = null

      const result = await attemptWelcomeAi(() =>
        sendAiSetupMessage(client, sessionId, contextVersion, turn, key),
      )

      isBusy.value = false
      isThinking.value = false

      // "Start over" replaced the session while this was on its way: the reply (or its error)
      // belongs to the old one and must not land on the new one.
      if (generation !== owner || session.value?.session_id !== sessionId) {
        return false
      }

      if (result.data) {
        retry = null

        // A successful message means the model is back; any successful turn ends a hiccup.
        if (isFreeText || unavailableKind.value === 'retry') {
          clearUnavailable()
        }

        applyView(result.data)

        return true
      }

      // Not taken by the platform: the user's line leaves the chat (it was not sent); the chat
      // puts typed text back, a chip can be clicked (or tried) again.
      if (userLine !== null) {
        lines.value = lines.value.filter((line) => line.id !== userLine)
      }

      if (result.error) {
        retry =
          isAiSetupUnavailable(result.error) && aiSetupUnavailableKind(result.error) === 'retry'
            ? { turn, key, sessionId, contextVersion }
            : null

        await handleError(result.error)

        // Another tab changed the setup first: the chat now shows it, and says this turn was not
        // applied (a card edit is gone from its card too).
        if (result.error.code === 'STALE_CONTEXT_VERSION' && generation === owner) {
          addLine({ role: 'notice', labelKey: 'welcome.ai.chat.staleAction' })
        }
      }

      return false
    })
  }

  const sendText = async (text: string) => {
    // The platform takes this much; the chat shows what was sent.
    const message = text.trim().slice(0, WELCOME_AI_MESSAGE_MAX).trim()

    if (!message || !hasWelcomeAiMessageContent(message) || isTextBlocked.value) {
      return false
    }

    // Every card edit goes first, also one made while an earlier one is on its way, so the
    // platform reads the message on the values the card shows. When an edit cannot be sent the
    // message is not sent either: the chat puts it back to send again, instead of having it
    // answered on the values before the edit.
    if ((pendingPatch || inFlightPatch) && !(await drainPatches())) {
      return false
    }

    return send({ message }, message)
  }

  /**
   * "Continue" / "Skip for now" while a card holds unsent edits: either one moves the current step,
   * which closes the open card (whichever step it is) and its edits with it. Disabled meanwhile.
   */
  const isSuggestionBlocked = (suggestion: AiSetupSuggestion) =>
    hasUnsavedEdits.value &&
    (suggestion.action?.type === 'accept_step' || suggestion.action?.type === 'skip_step')

  /**
   * Sends what a card still holds and waits for every patch on its way. False when one of them
   * failed: the platform then does not have what the card shows.
   */
  const flushPatch = (): Promise<boolean> => {
    if (patchTimer) {
      clearTimeout(patchTimer)
      patchTimer = null
    }

    if (!pendingPatch) {
      return inFlightPatch ?? enqueue(async () => true)
    }

    const { step, patch } = pendingPatch
    const earlier = inFlightPatch
    const owner = generation
    const sent = send({ action: { type: 'patch', step, patch } })

    // Said on the card: a failed edit leaves the saved value there, which looks like a change
    // that silently went away.
    void sent.then((saved) => {
      if (generation !== owner) {
        return
      }

      const others = failedPatchSteps.value.filter((failed) => failed !== step)

      failedPatchSteps.value = saved ? others : [...others, step]
    })

    pendingPatch = null
    inFlightSteps.value = [...inFlightSteps.value, step]

    const result: Promise<boolean> = (
      earlier ? Promise.all([earlier, sent]).then((results) => results.every(Boolean)) : sent
    ).finally(() => {
      // The session was replaced meanwhile: the markers now are the new one's.
      if (generation !== owner) {
        return
      }

      const index = inFlightSteps.value.indexOf(step)

      inFlightSteps.value = inFlightSteps.value.filter((_, at) => at !== index)

      if (inFlightPatch === result) {
        inFlightPatch = null
      }

      if (!pendingPatch) {
        pendingPatchStep.value = null
      }
    })

    inFlightPatch = result

    return result
  }

  /**
   * Sends every card edit there is, also one made while an earlier one was on its way: a single
   * flush only takes what was waiting when it started. False as soon as one of them failed.
   */
  const drainPatches = async (): Promise<boolean> => {
    do {
      if (!(await flushPatch())) {
        return false
      }
    } while (pendingPatch || inFlightPatch)

    return true
  }

  /**
   * A chip with an action sends the action; a chip without one sends its label as a message. An
   * action waits for the card edits still on their way, so the platform never moves a step on
   * values older than the ones shown; it is not sent when one of those edits failed.
   */
  const sendSuggestion = async (suggestion: AiSetupSuggestion) => {
    if (isSuggestionBlocked(suggestion)) {
      return false
    }

    if (!suggestion.action) {
      return sendText(suggestion.label)
    }

    if (pendingPatch || inFlightPatch) {
      if (!(await flushPatch()) || isSuggestionBlocked(suggestion)) {
        return false
      }
    }

    // The picked type in the user's words: the platform keeps it in the conversation (an action
    // without text leaves no line there, so a reload would not show the click).
    const action =
      suggestion.action.type === 'pick_business' && !suggestion.action.text
        ? { ...suggestion.action, text: suggestion.label.slice(0, PICK_TEXT_MAX) }
        : suggestion.action
    const sent = await send({ action }, suggestion.label)

    failedSuggestion.value = !sent && retry ? suggestion : null

    return sent
  }

  /** "Try again" after a chip action failed on the way. */
  const retrySuggestion = () =>
    failedSuggestion.value ? sendSuggestion(failedSuggestion.value) : Promise.resolve(false)

  /** The step whose text field has focus: its edits wait until the field is left. */
  let heldStep: string | null = null

  const schedulePatch = () => {
    if (patchTimer) {
      clearTimeout(patchTimer)
      patchTimer = null
    }

    if (!pendingPatch || pendingPatch.step === heldStep) {
      return
    }

    patchTimer = setTimeout(() => {
      patchTimer = null
      void flushPatch()
    }, WELCOME_AI_PATCH_DEBOUNCE_MS)
  }

  /**
   * Card edits: the latest values of a step, sent after a short pause. An edit of another step
   * still waiting for its pause goes first, so it is not lost and the order is kept.
   */
  const patchStep = (step: string, patch: WelcomeAiPatch) => {
    if (pendingPatch && pendingPatch.step !== step) {
      void flushPatch()
    }

    pendingPatch = { step, patch }
    pendingPatchStep.value = step

    // The owner is making the edit again.
    if (failedPatchSteps.value.includes(step)) {
      failedPatchSteps.value = failedPatchSteps.value.filter((failed) => failed !== step)
    }

    schedulePatch()
  }

  /**
   * A text field of a step's card got focus: what is typed there is sent when the field is left,
   * not after every pause in typing (each send is a platform turn). Selects and steppers still
   * send after the short pause.
   */
  const holdPatches = (step: string) => {
    heldStep = step
    schedulePatch()
  }

  /**
   * Something was typed into a field of a step. A number field hands its value to the card only
   * when it is left, so until then the page holds an edit the platform cannot have yet.
   */
  const markTyping = (step: string) => {
    typingStep.value = step
  }

  /** The form closed: whatever was being typed in it is gone with it. */
  const endTyping = (step: string) => {
    if (typingStep.value === step) {
      typingStep.value = null
    }
  }

  /** The text field was left: its edit goes right away. */
  const releasePatches = (step: string) => {
    if (typingStep.value === step) {
      typingStep.value = null
    }

    if (heldStep !== step) {
      return
    }

    heldStep = null

    if (pendingPatch?.step === step) {
      void flushPatch()
    }
  }

  /**
   * A card's values turned into something the platform cannot take: an edit of that step still
   * waiting for its pause carried the last value it could take on the way there, not what the
   * user means. It is dropped; the next sendable value goes instead. A patch already on its way
   * keeps the marker: its reply must not re-sync the card over what the user is typing.
   */
  const cancelPatch = (step: string) => {
    if (pendingPatch?.step !== step) {
      return
    }

    if (patchTimer) {
      clearTimeout(patchTimer)
      patchTimer = null
    }

    pendingPatch = null

    if (!inFlightSteps.value.includes(step)) {
      pendingPatchStep.value = null
    }
  }

  /**
   * "Start over": a new session instead of resuming the current one. The platform resumes the most
   * recently updated session, so the next visit continues the new one.
   */
  const startOver = async () => {
    if (isApplying.value) {
      return false
    }

    await flushPatch()

    // The wait may have been for an apply: its result belongs to the session it was started in.
    if (isApplying.value || isApplied.value) {
      return false
    }

    return startSession(false)
  }

  /**
   * "Looks good, continue". A skipped step is confirmed without moving the current one. The card's
   * edits still waiting or on their way are sent first, so the button need not wait for them.
   */
  const acceptStep = async (step: string) => {
    if (isStepUnsaved(step)) {
      return false
    }

    // A failed patch leaves the platform with older values than the card shows: not accepted.
    if (!(await drainPatches()) || isStepUnsaved(step)) {
      return false
    }

    // The edits just sent left the step with blockers: its warnings say what is missing.
    if (session.value?.steps.find((item) => item.id === step)?.ready === false) {
      return false
    }

    return send({ action: { type: 'accept_step', step } })
  }

  /** The open form holds an edit that cannot be sent: it is lost if the form closes. */
  const isOpenFormUnsaved = () => openStepId.value !== null && isStepUnsaved(openStepId.value)

  /**
   * Setup panel: "Edit" expands a step's form (null collapses it). Not while the open form holds
   * an edit that cannot be sent: it stays open (its warning says why) until the edit is fixed or
   * removed. False when refused.
   */
  const openStep = (step: string | null) => {
    if (step !== openStepId.value && isOpenFormUnsaved()) {
      return false
    }

    openStepId.value = step

    return true
  }

  /** Step cards and the review report whether they hold edits that cannot be sent; closed, none. */
  const setStepUnsaved = (step: string, unsaved: boolean) => {
    const others = unsavedSteps.value.filter((id) => id !== step)

    unsavedSteps.value = unsaved ? [...others, step] : others
  }

  /**
   * A card edit still waiting for its debounce is sent (and reviewed) first, so the confirmed
   * snapshot has it and not the review made before it. If it cannot be sent, nothing is confirmed:
   * the platform's draft is not what the card shows.
   */
  const confirmSetup = async () => {
    if (isConfirming.value) {
      return
    }

    isConfirming.value = true

    if (!(await drainPatches())) {
      isConfirming.value = false

      return
    }

    return enqueue(async () => {
      if (!session.value || !review.value?.ready || hasUnsavedEdits.value) {
        isConfirming.value = false

        return
      }

      lastError.value = null

      const sessionId = session.value.session_id
      const { context_version: contextVersion, snapshot_hash: snapshotHash } = review.value
      const result = await attemptWelcomeAi(() =>
        confirmAiSetupSession(
          client,
          sessionId,
          contextVersion,
          snapshotHash,
          newAiSetupIdempotencyKey(),
        ),
      )

      isConfirming.value = false

      if (result.data) {
        applyReceipt.value = null
        applyError.value = null
        holdConfirmation(result.data)

        return
      }

      if (
        result.error?.code === 'SNAPSHOT_MISMATCH' ||
        result.error?.code === 'STALE_CONTEXT_VERSION'
      ) {
        // The draft moved since the review: review again, the user confirms the new snapshot. Not
        // awaited: the review is queued behind this task, which would otherwise wait on itself.
        void runReview()

        return
      }

      if (result.error) {
        await handleError(result.error)
      }
    })
  }

  /**
   * "Create my property": the plugin runs the confirmed plan and reports the outcome. "Try again"
   * after a failed run runs the same plan: the confirmed screen shows while it runs.
   */
  const applyPlan = () =>
    enqueue(async () => {
      if (!session.value || !confirmation.value) {
        return false
      }

      isApplying.value = true
      applyError.value = null

      if (applyReceipt.value?.outcome === 'failed') {
        applyReceipt.value = null
      }

      const sessionId = session.value.session_id
      const planId = confirmation.value.plan_id
      const result = await attemptWelcomeAi(() => applyAiSetupPlan(client, sessionId, planId))

      isApplying.value = false

      if (result.data) {
        applyReceipt.value = result.data

        // The run failed earlier and its plan can no longer run (it expired while the page stayed
        // open, no longer verifies, or the site's plan changed): said like the refusal it is, so the
        // page offers "Confirm again" (or only "Continue manually") instead of the same "Try again".
        const planError = result.data.plan_error

        if (planError) {
          applyError.value = {
            code: planError.code,
            message: planError.message,
            // The status the plugin refuses such a plan with when there is no receipt to return.
            status: 409,
            details: {},
            retryAfter: null,
          }

          return false
        }

        return true
      }

      applyError.value = result.error

      return false
    })

  /**
   * "Confirm again": the confirmed plan expired, is gone or no longer verifies, and the draft is
   * the one confirmed: it is confirmed again as it is (the stored snapshot, the session's current
   * version), and the platform hands back the plan, renewed when it had to be. A draft that moved
   * meanwhile is reviewed instead, and the user confirms the new one.
   */
  const reconfirm = () =>
    enqueue(async () => {
      const held = confirmation.value

      if (!session.value || !held?.snapshot_hash || isConfirming.value) {
        return false
      }

      isConfirming.value = true
      applyError.value = null
      lastError.value = null
      reviewReloaded = false

      const { session_id: sessionId, context_version: contextVersion } = session.value
      const result = await attemptWelcomeAi(() =>
        confirmAiSetupSession(
          client,
          sessionId,
          contextVersion,
          held.snapshot_hash,
          newAiSetupIdempotencyKey(),
        ),
      )

      isConfirming.value = false

      if (session.value?.session_id !== sessionId || confirmation.value !== held) {
        return false
      }

      if (result.data) {
        // A renewed plan has no run yet: a failed receipt belonged to the one it replaces.
        if (result.data.plan_id !== held.plan_id) {
          applyReceipt.value = null
        }

        holdConfirmation(result.data)

        return true
      }

      if (
        result.error?.code === 'SNAPSHOT_MISMATCH' ||
        result.error?.code === 'STALE_CONTEXT_VERSION'
      ) {
        clearConfirmation()
        // Queued behind this task, which would otherwise wait on itself.
        void runReview()

        return false
      }

      if (result.error && isAiSetupUnavailable(result.error)) {
        markUnavailable(result.error)
      }

      applyError.value = result.error

      return false
    })

  /**
   * "Change something" on the confirmed setup (a platform that reopens a confirmed session): the
   * plugin drops the plan, and the review, the cards and the chat change the draft again. Not
   * while the plan runs or once it ran.
   */
  const changeSetup = () =>
    enqueue(async () => {
      if (!session.value || !confirmation.value || !canReopen.value) {
        return false
      }

      if (isApplying.value || isApplied.value) {
        return false
      }

      reviewReloaded = false

      const sessionId = session.value.session_id
      const result = await attemptWelcomeAi(() => reopenAiSetupSession(client, sessionId))

      if (session.value?.session_id !== sessionId) {
        return false
      }

      if (!result.data) {
        applyError.value = result.error

        return false
      }

      clearConfirmation()
      // Queued behind this task, which would otherwise wait on itself.
      void runReview()

      return true
    })

  return {
    status,
    isStatusLoading,
    isStatusLoaded,
    isRegistering,
    registerError,
    session,
    draft,
    isStarting,
    startError,
    lines,
    isBusy,
    isThinking,
    sessionExpired,
    lastError,
    stepBlockers,
    unavailableCode,
    unavailableKind,
    isUnavailable,
    isTextBlocked,
    review,
    isReviewing,
    isConfirming,
    confirmation,
    isApplying,
    applyReceipt,
    applyError,
    isApplied,
    pendingPatchStep,
    unsavedSteps,
    hasUnsavedEdits,
    isStepUnsaved,
    isStepPatching,
    isStepPatchFailed,
    currentStep,
    openStepId,
    confirmedCount,
    skippedCount,
    totalCount,
    leftCount,
    showsAiChoice,
    showsAiUsedUp,
    isSavingEdits,
    hasPendingChanges,
    failedSuggestion,
    loadStatus,
    startSession,
    startOver,
    registerAndStart,
    declineConsent,
    sendText,
    sendSuggestion,
    retrySuggestion,
    isSuggestionBlocked,
    patchStep,
    cancelPatch,
    holdPatches,
    markTyping,
    endTyping,
    releasePatches,
    flushPatch,
    drainPatches,
    acceptStep,
    openStep,
    setStepUnsaved,
    runReview,
    confirmSetup,
    canReopen,
    applyPlan,
    reconfirm,
    changeSetup,
  }
})
