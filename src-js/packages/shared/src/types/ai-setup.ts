import type * as z from 'zod'
import type {
  aiSetupActionSchema,
  aiSetupApplyOutcomeSchema,
  aiSetupBedSchema,
  aiSetupBedTypeSchema,
  aiSetupCancellationPenaltySchema,
  aiSetupCancellationPresetSchema,
  aiSetupChargeKindSchema,
  aiSetupChargeSchema,
  aiSetupChargeTypeSchema,
  aiSetupConfirmationSchema,
  aiSetupConsentDeclineSchema,
  aiSetupDraftSchema,
  aiSetupPlanOperationSchema,
  aiSetupPropertyTypeSchema,
  aiSetupReceiptSchema,
  aiSetupRegistrationSchema,
  aiSetupReviewSchema,
  aiSetupRoomTypeSchema,
  aiSetupSessionSchema,
  aiSetupStatusSchema,
  aiSetupStepSchema,
  aiSetupStepStatusSchema,
  aiSetupSuggestionSchema,
  aiSetupTranscriptLineSchema,
  aiSetupWarningSchema,
  manualSetupPayloadSchema,
  manualSetupPolicySchema,
} from '../schemas/ai-setup'

export type AiSetupStatus = z.infer<typeof aiSetupStatusSchema>
export type AiSetupRegistration = z.infer<typeof aiSetupRegistrationSchema>
export type AiSetupConsentDecline = z.infer<typeof aiSetupConsentDeclineSchema>

export type AiSetupPropertyType = z.infer<typeof aiSetupPropertyTypeSchema>
export type AiSetupBedType = z.infer<typeof aiSetupBedTypeSchema>
export type AiSetupBed = z.infer<typeof aiSetupBedSchema>
export type AiSetupCancellationPreset = z.infer<typeof aiSetupCancellationPresetSchema>
export type AiSetupCancellationPenalty = z.infer<typeof aiSetupCancellationPenaltySchema>
export type AiSetupChargeKind = z.infer<typeof aiSetupChargeKindSchema>
export type AiSetupChargeType = z.infer<typeof aiSetupChargeTypeSchema>
export type AiSetupRoomType = z.infer<typeof aiSetupRoomTypeSchema>
export type AiSetupCharge = z.infer<typeof aiSetupChargeSchema>
export type AiSetupDraft = z.infer<typeof aiSetupDraftSchema>

export type AiSetupStepStatus = z.infer<typeof aiSetupStepStatusSchema>
export type AiSetupStep = z.infer<typeof aiSetupStepSchema>
export type AiSetupAction = z.infer<typeof aiSetupActionSchema>
export type AiSetupSuggestion = z.infer<typeof aiSetupSuggestionSchema>
export type AiSetupTranscriptLine = z.infer<typeof aiSetupTranscriptLineSchema>
export type AiSetupSession = z.infer<typeof aiSetupSessionSchema>

export type AiSetupWarning = z.infer<typeof aiSetupWarningSchema>
export type AiSetupReview = z.infer<typeof aiSetupReviewSchema>
export type AiSetupPlanOperation = z.infer<typeof aiSetupPlanOperationSchema>
export type AiSetupConfirmation = z.infer<typeof aiSetupConfirmationSchema>
export type AiSetupApplyOutcome = z.infer<typeof aiSetupApplyOutcomeSchema>
export type AiSetupReceipt = z.infer<typeof aiSetupReceiptSchema>

export type ManualSetupPayload = z.infer<typeof manualSetupPayloadSchema>
export type ManualSetupPolicy = z.infer<typeof manualSetupPolicySchema>

/** One chat turn: free text or a structured action, always with the version the page saw. */
export type AiSetupTurn = { message: string } | { action: AiSetupAction }

/** A failed call, in the platform's error shape whatever produced it (platform, plugin, network). */
export interface AiSetupError {
  code: string
  message: string
  /** HTTP status of the plugin's answer; null when the site itself could not be reached. */
  status: number | null
  details: Record<string, unknown>
  /** Seconds until a limit resets (`AI_UNAVAILABLE_*` with a reset), when the platform says. */
  retryAfter: number | null
}

/**
 * Why the assistant refused a turn (any `AI_UNAVAILABLE_*`): `retry` a hiccup (model, network,
 * too many requests at once); `wait` a limit that resets after `retryAfter`; `closed` nothing
 * resets it (lifetime quota, kill switch, disabled).
 */
export type AiSetupUnavailableKind = 'retry' | 'wait' | 'closed'
