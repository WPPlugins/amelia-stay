import { readExternalBlockError } from '@admin/components/booking/bookingExternalBlock'
import { createApiClient, createCalendarBooking, listCalendarRatePlans } from '@ameliastay/shared'
import type { CalendarBookingCreatePayload, CalendarRatePlanOption } from '@ameliastay/shared'
import type { WindowSettings } from '@admin/types'
import { AmMessage } from 'amelia-booking-ui'
import { onScopeDispose, shallowRef, watch } from 'vue'
import type { Ref } from 'vue'

type ApiError = Error & {
  responseBody?: { errors?: Array<{ message?: string }> }
}

const errorMessage = (caught: unknown, fallback: string): string => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) return fallback
  const message = (caught as ApiError).responseBody?.errors?.[0]?.message
  return typeof message === 'string' && message.trim() ? message : fallback
}

/** Page-independent create-booking state for Dashboard and future booking entry points. */
export const useBookingCreate = (
  property: Ref<WindowSettings['currentProperty']>,
  t: (key: string) => string,
  onCreated: () => void | Promise<void>,
) => {
  const visible = shallowRef(false)
  const mode = shallowRef<'confirmed' | 'tentative'>('confirmed')
  const ratePlans = shallowRef<CalendarRatePlanOption[]>([])
  const loadingRatePlans = shallowRef(false)
  const saving = shallowRef(false)
  const serverError = shallowRef('')
  const externalBlockError = shallowRef<ReturnType<typeof readExternalBlockError>>(null)
  let ratePlanRequest = 0
  let createRequest = 0

  const open = async () => {
    const propertyId = property.value?.id
    if (!propertyId) return

    visible.value = true
    mode.value = 'confirmed'
    serverError.value = ''
    externalBlockError.value = null
    ratePlans.value = []
    loadingRatePlans.value = true
    const request = ++ratePlanRequest

    try {
      const plans = await listCalendarRatePlans(createApiClient(), propertyId)
      if (request === ratePlanRequest) ratePlans.value = plans
    } catch (caught) {
      if (request === ratePlanRequest) {
        serverError.value = t('calendar.messages.ratePlansLoadFailed')
        console.error(caught)
      }
    } finally {
      if (request === ratePlanRequest) loadingRatePlans.value = false
    }
  }

  const save = async (payload: CalendarBookingCreatePayload) => {
    if (saving.value) return

    const request = ++createRequest
    saving.value = true
    serverError.value = ''
    externalBlockError.value = null
    try {
      const result = await createCalendarBooking(createApiClient(), payload)
      if (request !== createRequest) return
      visible.value = false
      AmMessage({
        message:
          payload.status === 'tentative'
            ? t('calendar.messages.tentativeSaved')
            : t('calendar.messages.bookingSaved'),
        type: result.warnings.length > 0 ? 'warning' : 'success',
      })
      try {
        await onCreated()
      } catch (refreshError) {
        if (request !== createRequest) return
        AmMessage({ message: t('calendar.messages.bookingRefreshFailed'), type: 'warning' })
        console.error(refreshError)
      }
    } catch (caught) {
      if (request !== createRequest) return
      externalBlockError.value = readExternalBlockError(caught)
      serverError.value = externalBlockError.value
        ? t('calendar.bookingPricing.alerts.externalBlockDescription')
        : errorMessage(caught, t('calendar.messages.bookingSaveFailed'))
      console.error(caught)
    } finally {
      if (request === createRequest) saving.value = false
    }
  }

  watch(
    () => property.value?.id,
    () => {
      ratePlanRequest++
      createRequest++
      saving.value = false
      visible.value = false
      ratePlans.value = []
      loadingRatePlans.value = false
      serverError.value = ''
      externalBlockError.value = null
    },
  )
  onScopeDispose(() => {
    ratePlanRequest++
    createRequest++
  })

  return {
    externalBlockError,
    visible,
    mode,
    ratePlans,
    loadingRatePlans,
    saving,
    serverError,
    open,
    save,
  }
}
