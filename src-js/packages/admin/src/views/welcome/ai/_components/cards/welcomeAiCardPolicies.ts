import type {
  AiSetupCancellationPenalty,
  AiSetupCancellationPreset,
  AiSetupDraft,
} from '@ameliastay/shared'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import { isIntegerIn } from '@admin/utils/pages/welcome/utilWelcomeForm'

export const CANCELLATION_PRESETS: readonly AiSetupCancellationPreset[] = [
  'free_until',
  'moderate',
  'non_refundable',
]

/** What "free until" charges after the free period. */
export const CANCELLATION_PENALTIES: readonly AiSetupCancellationPenalty[] = [
  'full_stay',
  'first_night',
]

export const FREE_UNTIL_DAYS_MIN = 0
export const FREE_UNTIL_DAYS_MAX = 60

export interface WelcomeAiPoliciesForm {
  preset: AiSetupCancellationPreset
  days_before_checkin: number
  penalty: AiSetupCancellationPenalty
}

export const toPoliciesForm = (draft: AiSetupDraft): WelcomeAiPoliciesForm => ({
  preset: draft.cancellation.preset,
  days_before_checkin: draft.cancellation.days_before_checkin,
  penalty: draft.cancellation.penalty,
})

export const isFreeUntilDaysValid = (form: WelcomeAiPoliciesForm): boolean =>
  isIntegerIn(form.days_before_checkin, FREE_UNTIL_DAYS_MIN, FREE_UNTIL_DAYS_MAX)

/**
 * The policies step's patch. The days and the penalty only matter for "free until"; with another
 * preset an out-of-range value is left out, so the platform keeps its own, and the penalty is not
 * sent.
 */
export const toPoliciesPatch = (form: WelcomeAiPoliciesForm): WelcomeAiPatch | null => {
  if (!CANCELLATION_PRESETS.includes(form.preset)) {
    return null
  }

  if (!isFreeUntilDaysValid(form)) {
    return form.preset === 'free_until' ? null : { preset: form.preset }
  }

  if (form.preset !== 'free_until') {
    return { preset: form.preset, days_before_checkin: form.days_before_checkin }
  }

  return {
    preset: form.preset,
    days_before_checkin: form.days_before_checkin,
    penalty: form.penalty,
  }
}
