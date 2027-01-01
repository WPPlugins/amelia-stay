import type * as z from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import {
  aiSetupConfirmationSchema,
  aiSetupConsentDeclineSchema,
  aiSetupReceiptSchema,
  aiSetupRegistrationSchema,
  aiSetupReopenSchema,
  aiSetupReviewSchema,
  aiSetupSessionSchema,
  aiSetupStatusSchema,
} from '../../schemas/ai-setup'
import type {
  AiSetupError,
  AiSetupTurn,
  AiSetupUnavailableKind,
  ManualSetupPayload,
} from '../../types/ai-setup'
import { ApiValidationError, validateApiResponse } from '../validation'
import { apiErrorCode, apiErrorData, apiErrorStatus } from '../apiError'

const BASE = 'admin/ai'

const sessionPath = (sessionId: string) => `${BASE}/sessions/${encodeURIComponent(sessionId)}`

const read = <T>(schema: z.ZodType<T>, response: unknown, context: string): T =>
  validateApiResponse(apiEnvelopeSchema(schema), response, context).data

/**
 * How long the page waits for the plugin: past it the call fails as unreachable and can be tried
 * again. A chat turn waits for the model (the plugin gives the platform 45 s), registration for
 * the platform's call back to this site, the apply for the plugin's own run; anything else is a
 * short call the plugin gives up on after 15 s.
 */
export const AI_SETUP_TIMEOUT_MS = 30_000
export const AI_SETUP_MESSAGE_TIMEOUT_MS = 60_000
export const AI_SETUP_APPLY_TIMEOUT_MS = 120_000

const get = (client: ApiClient, endpoint: string) =>
  client.request(endpoint, { method: 'GET', timeoutMs: AI_SETUP_TIMEOUT_MS })

const post = (
  client: ApiClient,
  endpoint: string,
  body: unknown,
  options: { idempotencyKey?: string; timeoutMs?: number } = {},
) =>
  client.request(endpoint, {
    method: 'POST',
    body,
    ...(options.idempotencyKey ? { headers: { 'Idempotency-Key': options.idempotencyKey } } : {}),
    timeoutMs: options.timeoutMs ?? AI_SETUP_TIMEOUT_MS,
  })

/** Same key for a retry of the same user action, so the platform never repeats a model call. */
export const newAiSetupIdempotencyKey = (): string =>
  `idem_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 12)}`

export const getAiSetupStatus = async (client: ApiClient) =>
  read(aiSetupStatusSchema, await get(client, `${BASE}/status`), 'AI setup status')

export const registerAiSetup = async (client: ApiClient, termsVersion: string) =>
  read(
    aiSetupRegistrationSchema,
    await post(
      client,
      `${BASE}/register`,
      { terms_version: termsVersion },
      { timeoutMs: AI_SETUP_MESSAGE_TIMEOUT_MS },
    ),
    'AI setup registration',
  )

export const declineAiSetupConsent = async (client: ApiClient) =>
  read(
    aiSetupConsentDeclineSchema,
    await post(client, `${BASE}/consent/decline`, {}),
    'AI setup consent',
  )

export const createAiSetupSession = async (
  client: ApiClient,
  resume: boolean,
  idempotencyKey: string,
  timezone?: string | null,
) =>
  read(
    aiSetupSessionSchema,
    await post(client, `${BASE}/sessions`, timezone ? { resume, timezone } : { resume }, {
      idempotencyKey,
    }),
    'AI setup session',
  )

export const getAiSetupSession = async (client: ApiClient, sessionId: string) =>
  read(aiSetupSessionSchema, await get(client, sessionPath(sessionId)), 'AI setup session')

export const sendAiSetupMessage = async (
  client: ApiClient,
  sessionId: string,
  contextVersion: number,
  turn: AiSetupTurn,
  idempotencyKey: string,
) =>
  read(
    aiSetupSessionSchema,
    await post(
      client,
      `${sessionPath(sessionId)}/messages`,
      { context_version: contextVersion, ...turn },
      { idempotencyKey, timeoutMs: AI_SETUP_MESSAGE_TIMEOUT_MS },
    ),
    'AI setup message',
  )

export const reviewAiSetupSession = async (client: ApiClient, sessionId: string) =>
  read(
    aiSetupReviewSchema,
    await post(client, `${sessionPath(sessionId)}/review`, {}),
    'AI setup review',
  )

export const confirmAiSetupSession = async (
  client: ApiClient,
  sessionId: string,
  contextVersion: number,
  snapshotHash: string,
  idempotencyKey: string,
) =>
  read(
    aiSetupConfirmationSchema,
    await post(
      client,
      `${sessionPath(sessionId)}/confirm`,
      { context_version: contextVersion, snapshot_hash: snapshotHash },
      { idempotencyKey },
    ),
    'AI setup confirmation',
  )

/**
 * "Change something" on a confirmed setup: the plugin drops the plan it holds (refused while it is
 * being applied, or once it was), so the draft can change again.
 */
export const reopenAiSetupSession = async (client: ApiClient, sessionId: string) =>
  read(
    aiSetupReopenSchema,
    await post(client, `${sessionPath(sessionId)}/reopen`, {}),
    'AI setup reopen',
  )

/** Applies the confirmed plan the plugin kept server-side; a retry returns the stored receipt. */
export const applyAiSetupPlan = async (client: ApiClient, sessionId: string, planId: string) =>
  read(
    aiSetupReceiptSchema,
    await post(
      client,
      `${sessionPath(sessionId)}/apply`,
      { plan_id: planId },
      { timeoutMs: AI_SETUP_APPLY_TIMEOUT_MS },
    ),
    'AI setup apply',
  )

/** The manual form: the same operations as an AI plan, run by the plugin without the platform. */
export const createManualSetup = async (client: ApiClient, payload: ManualSetupPayload) =>
  read(aiSetupReceiptSchema, await client.post('admin/setup/manual', payload), 'Manual setup')

const isRecord = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value)

const positiveNumber = (value: unknown): number | null =>
  typeof value === 'number' && Number.isFinite(value) && value > 0 ? value : null

const errorMessageOf = (caught: unknown): string => {
  const body = (caught as { responseBody?: unknown } | null)?.responseBody

  if (!isRecord(body)) {
    return ''
  }

  const first = Array.isArray(body.errors) ? body.errors[0] : null
  const message = isRecord(first) ? first.message : body.message

  return typeof message === 'string' ? message : ''
}

/**
 * Any failure of an AI setup call in one shape. The plugin forwards the platform's error as the
 * envelope's first error (`code`, `message`, `data` with `details` / `retry_after`); a call that
 * never reached the site is the platform being unreachable as far as the page can tell.
 */
export const aiSetupErrorOf = (caught: unknown): AiSetupError => {
  if (caught instanceof ApiValidationError) {
    return {
      code: 'INVALID_RESPONSE',
      message: caught.message,
      status: null,
      details: {},
      retryAfter: null,
    }
  }

  const status = apiErrorStatus(caught)
  const code = apiErrorCode(caught)
  const data = apiErrorData(caught)
  const details = isRecord(data.details) ? { ...data, ...data.details } : data

  return {
    code: code ?? (status === 403 ? 'FORBIDDEN' : 'AI_UNAVAILABLE_UNREACHABLE'),
    message: errorMessageOf(caught),
    status,
    details,
    retryAfter: positiveNumber(data.retry_after) ?? positiveNumber(details.retry_after),
  }
}

/** Any of the platform's `AI_UNAVAILABLE_*` codes (budget, quota, kill switch, provider, network). */
export const isAiSetupUnavailable = (error: AiSetupError | null): boolean =>
  !!error && error.code.startsWith('AI_UNAVAILABLE_')

/**
 * The model or the network failed, or too many requests ran at once (the platform sends that as
 * `AI_UNAVAILABLE_BUDGET` with reason "concurrency" and no retry_after): worth another try. Any
 * other refusal resets only after `retryAfter` (a monthly limit), or not at all.
 */
export const aiSetupUnavailableKind = (error: AiSetupError): AiSetupUnavailableKind => {
  if (
    error.code === 'AI_UNAVAILABLE_PROVIDER' ||
    error.code === 'AI_UNAVAILABLE_UNREACHABLE' ||
    error.details.reason === 'concurrency'
  ) {
    return 'retry'
  }

  return error.retryAfter !== null ? 'wait' : 'closed'
}
