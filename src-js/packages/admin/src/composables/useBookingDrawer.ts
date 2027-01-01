import type { GuestIdDocumentInput } from '@ameliastay/shared'
import { readExternalBlockError } from '@admin/components/booking/bookingExternalBlock'
import {
  adjustCalendarBookingBalance,
  cancelCalendarBooking,
  commitCalendarBookingEdit,
  createApiClient,
  getCalendarBookingAuditLog,
  getCalendarBookingDrawerDetail,
  listCalendarRatePlans,
  markCalendarBookingNoShow,
  previewCalendarBookingEdit,
  recordCalendarBookingPayment,
  recordCalendarBookingRefund,
  transitionCalendarBooking,
  updateCalendarServicePeriod,
} from '@ameliastay/shared'
import type {
  AdjustBalanceRequest,
  BookingSettlementExpectation,
  CalendarBookingAuditItem,
  CalendarBookingDrawerDetail,
  CalendarBookingEditCommitResponse,
  CalendarBookingEditPreview,
  CalendarBookingEditRequest,
  CalendarBookingLifecycleAction,
  CalendarRatePlanOption,
  CalendarServicePeriodUpdatePayload,
  RecordPaymentRequest,
  RecordRefundRequest,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { shallowRef } from 'vue'

type ApiError = Error & {
  responseBody?: { errors?: Array<{ code?: string; message?: string }> }
}

type StalePreviewError = Error & { refreshedPreview: CalendarBookingEditPreview }

const errorMessage = (caught: unknown, fallback: string): string => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) return fallback
  const message = (caught as ApiError).responseBody?.errors?.[0]?.message
  return typeof message === 'string' && message.trim() ? message : fallback
}

const errorCode = (caught: unknown): string | null => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) return null
  return (caught as ApiError).responseBody?.errors?.[0]?.code ?? null
}

/** Booking detail and actions shared by Calendar, Dashboard, and future booking lists. */
export const useBookingDrawer = () => {
  const details = shallowRef<CalendarBookingDrawerDetail | null>(null)
  const audit = shallowRef<CalendarBookingAuditItem[]>([])
  const error = shallowRef<string | null>(null)
  const actionError = shallowRef<string | null>(null)
  const externalBlockError = shallowRef<ReturnType<typeof readExternalBlockError>>(null)
  const loading = shallowRef(false)
  const updating = shallowRef(false)
  const previewing = shallowRef(false)
  const ratePlans = shallowRef<CalendarRatePlanOption[]>([])
  const loadingRatePlans = shallowRef(false)
  let requestId = 0
  let mutationPending = false
  let editRequestId = 0
  let ratePlanPropertyId: number | null = null

  const load = async (
    propertyId: number,
    bookingId: number,
    preserveData = false,
  ): Promise<boolean> => {
    const currentRequestId = ++requestId
    loading.value = true
    error.value = null
    actionError.value = null
    externalBlockError.value = null
    if (!preserveData) {
      details.value = null
      audit.value = []
    }

    try {
      const client = createApiClient()
      const [booking, activity] = await Promise.allSettled([
        getCalendarBookingDrawerDetail(client, bookingId, propertyId),
        getCalendarBookingAuditLog(client, bookingId, propertyId),
      ])
      if (currentRequestId !== requestId) return false
      if (booking.status === 'rejected') throw booking.reason
      details.value = booking.value
      if (activity.status === 'rejected') {
        audit.value = []
        throw activity.reason
      }
      audit.value = activity.value
      return true
    } catch (caught) {
      if (currentRequestId === requestId) {
        error.value = errorMessage(caught, translate('calendar.bookingDrawer.messages.loadFailed'))
        console.error(caught)
      }
      return false
    } finally {
      if (currentRequestId === requestId) loading.value = false
    }
  }

  const clear = () => {
    requestId++
    editRequestId++
    details.value = null
    audit.value = []
    error.value = null
    actionError.value = null
    externalBlockError.value = null
    loading.value = false
    updating.value = false
    previewing.value = false
  }

  const mutate = async <T>(
    propertyId: number,
    bookingId: number,
    fallbackKey: string,
    command: () => Promise<T>,
  ): Promise<T> => {
    if (mutationPending) throw new Error(translate(fallbackKey))
    mutationPending = true
    const context = requestId
    updating.value = true
    actionError.value = null
    externalBlockError.value = null
    try {
      const result = await command()
      if (context === requestId) await load(propertyId, bookingId, true)
      return result
    } catch (caught) {
      if (context === requestId) actionError.value = errorMessage(caught, translate(fallbackKey))
      throw caught
    } finally {
      mutationPending = false
      updating.value = false
    }
  }

  const transition = (
    propertyId: number,
    bookingId: number,
    action: CalendarBookingLifecycleAction,
    confirmWarnings = false,
    extra?: { guestIdDocument?: GuestIdDocumentInput },
  ) =>
    mutate(propertyId, bookingId, 'calendar.bookingDrawer.messages.actionFailed', () =>
      transitionCalendarBooking(
        createApiClient(),
        bookingId,
        propertyId,
        action,
        confirmWarnings,
        ...(extra ? [extra] : []),
      ),
    )

  /** Cancel with the previewed amounts; a 409 (amounts changed) is rethrown for the dialog. */
  const cancel = (
    propertyId: number,
    bookingId: number,
    reason: string | null,
    waiveFee: boolean,
    expected: BookingSettlementExpectation,
  ) =>
    mutate(propertyId, bookingId, 'calendar.bookingDrawer.messages.cancelFailed', () =>
      cancelCalendarBooking(createApiClient(), bookingId, propertyId, reason, waiveFee, expected),
    )

  /** Mark as no-show with the previewed amounts; see {@link cancel}. */
  const markNoShow = (
    propertyId: number,
    bookingId: number,
    waiveFee: boolean,
    expected: BookingSettlementExpectation,
  ) =>
    mutate(propertyId, bookingId, 'calendar.bookingDrawer.messages.noShowFailed', () =>
      markCalendarBookingNoShow(createApiClient(), bookingId, propertyId, waiveFee, expected),
    )

  const recordPayment = (bookingId: number, request: RecordPaymentRequest) =>
    mutate(request.property_id, bookingId, 'calendar.recordPayment.saveFailed', () =>
      recordCalendarBookingPayment(createApiClient(), bookingId, request),
    )

  /** Record money already returned to the guest from a manual payment (AMST-184). */
  const recordRefund = (bookingId: number, paymentId: number, request: RecordRefundRequest) =>
    mutate(request.property_id, bookingId, 'calendar.recordRefund.saveFailed', () =>
      recordCalendarBookingRefund(createApiClient(), bookingId, paymentId, request),
    )

  /** Write off part of what the guest owes, with a reason (AMST-159). */
  const adjustBalance = (bookingId: number, request: AdjustBalanceRequest) =>
    mutate(request.property_id, bookingId, 'calendar.adjustBalance.saveFailed', () =>
      adjustCalendarBookingBalance(createApiClient(), bookingId, request),
    )

  const previewEdit = async (
    bookingId: number,
    request: CalendarBookingEditRequest,
  ): Promise<CalendarBookingEditPreview> => {
    const currentRequestId = ++editRequestId
    previewing.value = true
    actionError.value = null
    externalBlockError.value = null
    try {
      const preview = await previewCalendarBookingEdit(createApiClient(), bookingId, request)
      if (currentRequestId !== editRequestId) throw new Error('Stale booking edit preview request')
      return preview
    } catch (caught) {
      if (currentRequestId === editRequestId) {
        externalBlockError.value = readExternalBlockError(caught)
        actionError.value = externalBlockError.value
          ? translate('calendar.bookingPricing.alerts.externalBlockDescription')
          : errorMessage(caught, translate('calendar.bookingEdit.messages.previewFailed'))
      }
      throw caught
    } finally {
      if (currentRequestId === editRequestId) previewing.value = false
    }
  }

  const commitEdit = async (
    bookingId: number,
    request: CalendarBookingEditRequest & { version_token: string },
  ): Promise<CalendarBookingEditCommitResponse> => {
    try {
      return await mutate(
        request.property_id,
        bookingId,
        'calendar.bookingEdit.messages.saveFailed',
        () => commitCalendarBookingEdit(createApiClient(), bookingId, request),
      )
    } catch (caught) {
      externalBlockError.value = readExternalBlockError(caught)
      if (externalBlockError.value) {
        actionError.value = translate('calendar.bookingPricing.alerts.externalBlockDescription')
        throw caught
      }
      if (
        [
          'ameliastay_booking_edit_preview_expired',
          'ameliastay_booking_edit_stale',
          'ameliastay_booking_edit_preview_stale',
        ].includes(errorCode(caught) ?? '')
      ) {
        const saveError = actionError.value
        const context = requestId
        let refreshedPreview: CalendarBookingEditPreview
        try {
          refreshedPreview = await previewEdit(bookingId, {
            property_id: request.property_id,
            target: request.target,
          })
        } catch {
          if (context === requestId) actionError.value = saveError
          throw caught
        }
        const staleError = new Error(
          translate('calendar.bookingEdit.messages.previewRefreshed'),
        ) as StalePreviewError
        staleError.refreshedPreview = refreshedPreview
        throw staleError
      }
      throw caught
    }
  }

  const changeServicePeriod = (
    periodId: number,
    payload: CalendarServicePeriodUpdatePayload,
    bookingId: number,
  ) =>
    mutate(payload.property_id, bookingId, 'calendar.bookingDrawer.messages.periodFailed', () =>
      updateCalendarServicePeriod(createApiClient(), periodId, payload),
    )

  const fetchRatePlans = async (propertyId: number) => {
    if (ratePlanPropertyId === propertyId && ratePlans.value.length > 0) return
    loadingRatePlans.value = true
    actionError.value = null
    externalBlockError.value = null
    try {
      ratePlans.value = await listCalendarRatePlans(createApiClient(), propertyId)
      ratePlanPropertyId = propertyId
    } catch (caught) {
      ratePlans.value = []
      ratePlanPropertyId = null
      actionError.value = translate('calendar.messages.ratePlansLoadFailed')
      console.error(caught)
    } finally {
      loadingRatePlans.value = false
    }
  }

  return {
    details,
    audit,
    error,
    externalBlockError,
    actionError,
    loading,
    updating,
    previewing,
    ratePlans,
    loadingRatePlans,
    load,
    clear,
    transition,
    cancel,
    markNoShow,
    recordPayment,
    recordRefund,
    adjustBalance,
    previewEdit,
    commitEdit,
    changeServicePeriod,
    fetchRatePlans,
  }
}
