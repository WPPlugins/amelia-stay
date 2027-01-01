import { readExternalBlockError } from '@admin/components/booking/bookingExternalBlock'
import type { ICalExternalBlock } from '@ameliastay/shared'
import {
  createApiClient,
  getCalendarBookingPricePreview,
  bookingPreviewViolationSchema,
} from '@ameliastay/shared'
import type {
  BookingPreviewViolation,
  CalendarBookingPricePreview,
  CalendarBookingPricePreviewRequest,
} from '@ameliastay/shared'
import { onScopeDispose, shallowRef, toValue, watch } from 'vue'
import type { MaybeRefOrGetter } from 'vue'

export type CalendarBookingPricePreviewState = 'incomplete' | 'loading' | 'ready' | 'error'

interface CalendarPreviewApiError extends Error {
  responseBody?: {
    errors?: Array<{
      code?: string
      data?: {
        violations?: unknown
      }
      message?: string
    }>
  }
}

interface UseCalendarBookingPricePreviewOptions {
  enabled: MaybeRefOrGetter<boolean>
  request: MaybeRefOrGetter<CalendarBookingPricePreviewRequest | null>
}

const readPreviewError = (
  caught: unknown,
): {
  code: string
  message: string
  violations: BookingPreviewViolation[]
  externalBlocks: ICalExternalBlock[] | null
} => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return { code: '', message: '', violations: [], externalBlocks: null }
  }

  const apiError = caught as CalendarPreviewApiError
  const firstError = apiError.responseBody?.errors?.[0]
  const parsedViolations = bookingPreviewViolationSchema
    .array()
    .safeParse(firstError?.data?.violations)

  return {
    externalBlocks: readExternalBlockError(caught)?.blocks ?? null,
    code: firstError?.code?.trim() ?? '',
    message: firstError?.message?.trim() ?? '',
    violations: parsedViolations.success ? parsedViolations.data : [],
  }
}

export const useCalendarBookingPricePreview = ({
  enabled,
  request,
}: UseCalendarBookingPricePreviewOptions) => {
  const result = shallowRef<CalendarBookingPricePreview | null>(null)
  const state = shallowRef<CalendarBookingPricePreviewState>('incomplete')
  const errorMessage = shallowRef('')
  const errorCode = shallowRef('')
  const externalBlocks = shallowRef<ICalExternalBlock[] | null>(null)
  const violations = shallowRef<BookingPreviewViolation[]>([])
  let activeRequestId = 0
  let refreshTimer: ReturnType<typeof setTimeout> | null = null

  const clearRefreshTimer = () => {
    if (refreshTimer === null) {
      return
    }

    clearTimeout(refreshTimer)
    refreshTimer = null
  }

  const fetchPreview = async (
    payload: CalendarBookingPricePreviewRequest,
    requestId = activeRequestId,
  ) => {
    if (requestId !== activeRequestId) {
      return
    }

    externalBlocks.value = null
    state.value = 'loading'

    try {
      const response = await getCalendarBookingPricePreview(createApiClient(), payload)

      if (requestId !== activeRequestId) {
        return
      }

      result.value = response
      errorMessage.value = ''
      errorCode.value = ''
      externalBlocks.value = null
      violations.value = []
      state.value = 'ready'
    } catch (caught) {
      if (requestId !== activeRequestId) {
        return
      }

      const previewError = readPreviewError(caught)
      result.value = null
      errorMessage.value = previewError.message
      errorCode.value = previewError.code
      externalBlocks.value = previewError.externalBlocks
      violations.value = previewError.violations
      state.value = 'error'
    }
  }

  const retry = () => {
    const payload = toValue(request)
    if (!toValue(enabled) || !payload) {
      return
    }

    clearRefreshTimer()
    activeRequestId += 1
    void fetchPreview(payload, activeRequestId)
  }

  watch(
    [() => toValue(enabled), () => toValue(request)],
    ([isEnabled, payload], previous, onCleanup) => {
      activeRequestId += 1
      const requestId = activeRequestId
      clearRefreshTimer()
      result.value = null
      errorMessage.value = ''
      errorCode.value = ''
      externalBlocks.value = null
      violations.value = []

      if (!isEnabled || !payload) {
        state.value = 'incomplete'
        return
      }

      const wasEnabled = previous?.[0] ?? false
      const wasComplete = Boolean(previous?.[1])
      if (!wasEnabled || !wasComplete) {
        void fetchPreview(payload, requestId)
        return
      }

      externalBlocks.value = null
      state.value = 'loading'
      refreshTimer = setTimeout(() => {
        refreshTimer = null
        void fetchPreview(payload, requestId)
      }, 300)

      onCleanup(clearRefreshTimer)
    },
    { deep: true, immediate: true },
  )

  onScopeDispose(() => {
    activeRequestId += 1
    clearRefreshTimer()
  })

  return {
    externalBlocks,
    errorCode,
    errorMessage,
    result,
    retry,
    state,
    violations,
  }
}
