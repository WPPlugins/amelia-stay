import { PublicApiError } from '../api/publicClient'
import type { PublicClient } from '../api/publicClient'
import type { ConfirmRequest, ConfirmResponse } from '../api/types'

/** An unanswered confirm must retain its session and key, including after the last send. */
export const confirmOutcomeUnknown = (error: unknown): boolean =>
  error instanceof PublicApiError &&
  (error.status === 0 ||
    error.code === 'ameliastay_booking_confirm_in_progress' ||
    error.code === 'ameliastay_internal_error' ||
    (error.code === 'ameliastay_http_error' &&
      (error.status >= 500 || (error.status >= 200 && error.status < 300))))

/** Resend the same body at most five times, without re-tokenizing or re-quoting. */
export const confirmWithRetry = async (
  api: PublicClient,
  body: ConfirmRequest,
): Promise<ConfirmResponse> => {
  for (let attempt = 1; ; attempt++) {
    try {
      return await api.confirm(body)
    } catch (error) {
      if (!confirmOutcomeUnknown(error) || attempt >= 5 || !(error instanceof PublicApiError))
        throw error
      const retryAfter = Number(error.data.retry_after ?? 2)
      const seconds = Number.isFinite(retryAfter) && retryAfter > 0 ? retryAfter : 2
      await new Promise<void>((resolve) => setTimeout(resolve, seconds * 1000))
    }
  }
}
