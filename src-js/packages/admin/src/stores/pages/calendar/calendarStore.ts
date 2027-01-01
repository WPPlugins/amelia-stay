import type { GuestIdDocumentInput } from '@ameliastay/shared'
import { readExternalBlockError } from '@admin/components/booking/bookingExternalBlock'
import { CALENDAR_UNDO_DURATION_MS } from '@admin/views/calendar/calendarNoticeLifetime'
import {
  DEFAULT_CALENDAR_PREFERENCES,
  calendarPreferencesSchema,
  createApiClient,
  createCalendarBooking,
  createCalendarServicePeriod,
  deleteCalendarServicePeriod,
  getCalendarBookingAuditLog,
  getCalendarBookingDrawerDetail,
  getCalendarServicePeriodDrawerDetail,
  getCalendarPreferences,
  getCalendarTimeline,
  getCalendarConflicts,
  listCalendarRatePlans,
  previewCalendarChange,
  commitCalendarChange,
  transitionCalendarBooking,
  recordCalendarBookingPayment,
  type RecordPaymentRequest,
  updateCalendarPreferences,
  previewCalendarBookingEdit,
  commitCalendarBookingEdit,
  updateCalendarServicePeriod,
} from '@ameliastay/shared'
import type {
  CalendarBookingAuditItem,
  CalendarBookingCreatePayload,
  CalendarBookingCreateResponse,
  CalendarBookingDrawerDetail,
  CalendarBookingLifecycleAction,
  CalendarBookingEditRequest,
  CalendarBookingEditPreview,
  CalendarBookingEditCommitResponse,
  CalendarRatePlanOption,
  CalendarServicePeriodCreatePayload,
  CalendarServicePeriodCreateResponse,
  CalendarServicePeriodDrawerDetail,
  CalendarServicePeriodUpdatePayload,
  CalendarServicePeriodUpdateResponse,
  CalendarTimelineResponse,
  CalendarConflictsResponse,
  CalendarChangeCommitRequest,
  CalendarChangeCommitResponse,
  CalendarChangePreview,
  CalendarChangePreviewRequest,
  CalendarPreferences,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { defineStore } from 'pinia'
import { ref, shallowRef } from 'vue'

type CalendarApiError = Error & {
  responseBody?: {
    errors?: Array<{ code?: string; message?: string }>
  }
}

export type CalendarStalePreviewError = Error & {
  refreshedPreview: CalendarChangePreview
}

export type CalendarConcurrentChangeError = Error & {
  concurrentChange: true
}

export type CalendarBookingEditStaleError = Error & {
  refreshedPreview: CalendarBookingEditPreview
}

export interface CalendarUndoCommand {
  bookingId: number
  currentTarget: CalendarChangeCommitRequest['target']
  eventLabel: string
  expiresAt: number
  originalTarget: CalendarChangeCommitRequest['target']
}

const calendarActionErrorMessage = (caught: unknown, fallback: string): string => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return fallback
  }

  const message = (caught as CalendarApiError).responseBody?.errors?.[0]?.message

  return typeof message === 'string' && message.trim() ? message : fallback
}

const calendarActionErrorCode = (caught: unknown): string | null => {
  if (!(caught instanceof Error) || !('responseBody' in caught)) {
    return null
  }

  return (caught as CalendarApiError).responseBody?.errors?.[0]?.code ?? null
}

const bootstrappedPersonalSettings = (): CalendarPreferences | null => {
  const parsed = calendarPreferencesSchema.safeParse(
    globalThis.window?.ameliaStayAdmin?.calendarPreferences,
  )

  return parsed.success ? parsed.data : null
}

export const useCalendarStore = defineStore('calendar', () => {
  const initialPersonalSettings = bootstrappedPersonalSettings()
  const timeline = ref<CalendarTimelineResponse | null>(null)
  const propertyConflicts = ref<CalendarConflictsResponse | null>(null)
  const propertyConflictsError = shallowRef<string | null>(null)
  const isLoadingPropertyConflicts = shallowRef(false)
  const ratePlans = ref<CalendarRatePlanOption[]>([])
  const isLoading = shallowRef(false)
  const isLoadingRatePlans = shallowRef(false)
  const isSavingAction = shallowRef(false)
  const error = shallowRef<string | null>(null)
  const actionError = shallowRef<string | null>(null)
  const externalBlockError = shallowRef<ReturnType<typeof readExternalBlockError>>(null)
  const drawerActionError = shallowRef<string | null>(null)
  const drawerBookingAudit = ref<CalendarBookingAuditItem[]>([])
  const drawerBookingDetails = ref<CalendarBookingDrawerDetail | null>(null)
  const drawerError = shallowRef<string | null>(null)
  const roomStatusDrawerDetail = ref<CalendarServicePeriodDrawerDetail | null>(null)
  const roomStatusDrawerError = shallowRef<string | null>(null)
  const isLoadingRoomStatusDrawer = shallowRef(false)
  const isUpdatingRoomStatusDrawer = shallowRef(false)
  const isLoadingDrawerBooking = shallowRef(false)
  const isUpdatingDrawerBooking = shallowRef(false)
  const isPreviewingBookingEdit = shallowRef(false)
  const personalSettings = ref<CalendarPreferences>({
    ...(initialPersonalSettings ?? DEFAULT_CALENDAR_PREFERENCES),
  })
  const arePersonalSettingsLoaded = shallowRef(initialPersonalSettings !== null)
  const isLoadingPersonalSettings = shallowRef(false)
  const isSavingPersonalSettings = shallowRef(false)
  const personalSettingsError = shallowRef<string | null>(null)
  const activeChangePreview = shallowRef<CalendarChangePreview | null>(null)
  const pendingChangeEventId = shallowRef<number | null>(null)
  const undoCommand = shallowRef<CalendarUndoCommand | null>(null)
  let changeRequestId = 0
  let drawerRequestId = 0
  let roomStatusDrawerRequestId = 0
  let editRequestId = 0
  let timelinePropertyId: number | null = null
  let requestId = 0
  let conflictsRequestId = 0
  let ratePlanPropertyId: number | null = null
  let personalSettingsRequest: Promise<boolean> | null = null

  const fetchPersonalSettings = async (options: { force?: boolean } = {}): Promise<boolean> => {
    if (arePersonalSettingsLoaded.value && !options.force) {
      return true
    }

    if (personalSettingsRequest) {
      return personalSettingsRequest
    }

    const request = (async () => {
      isLoadingPersonalSettings.value = true
      personalSettingsError.value = null

      try {
        personalSettings.value = await getCalendarPreferences(createApiClient())
        arePersonalSettingsLoaded.value = true
        return true
      } catch (caught) {
        arePersonalSettingsLoaded.value = false
        personalSettingsError.value = translate('calendar.personalSettings.messages.loadFailed')
        console.error(caught)
        return false
      } finally {
        isLoadingPersonalSettings.value = false
      }
    })()

    personalSettingsRequest = request

    try {
      return await request
    } finally {
      if (personalSettingsRequest === request) {
        personalSettingsRequest = null
      }
    }
  }

  const savePersonalSettings = async (preferences: CalendarPreferences): Promise<boolean> => {
    isSavingPersonalSettings.value = true
    personalSettingsError.value = null

    try {
      personalSettings.value = await updateCalendarPreferences(createApiClient(), preferences)
      arePersonalSettingsLoaded.value = true
      return true
    } catch (caught) {
      personalSettingsError.value = translate('calendar.personalSettings.messages.saveFailed')
      console.error(caught)
      return false
    } finally {
      isSavingPersonalSettings.value = false
    }
  }

  const selectDisplayRatePlan = async (
    propertyId: number,
    ratePlanId: number,
  ): Promise<boolean> => {
    if (
      isSavingPersonalSettings.value ||
      timelinePropertyId !== propertyId ||
      !timeline.value?.rate_plans.some((plan) => plan.id === ratePlanId)
    )
      return false

    if (
      timeline.value.base_rate_plan.status === 'resolved' &&
      timeline.value.base_rate_plan.rate_plan_id === ratePlanId
    )
      return true

    return savePersonalSettings({
      ...personalSettings.value,
      base_rate_plan_ids: {
        ...personalSettings.value.base_rate_plan_ids,
        [String(propertyId)]: ratePlanId,
      },
    })
  }

  const fetchPropertyConflicts = async (propertyId: number): Promise<boolean> => {
    if (timelinePropertyId !== propertyId) return false

    const currentRequestId = ++conflictsRequestId
    isLoadingPropertyConflicts.value = true
    propertyConflictsError.value = null

    try {
      const response = await getCalendarConflicts(createApiClient(), propertyId)
      if (conflictsRequestId !== currentRequestId) return false

      propertyConflicts.value = response
      return true
    } catch (caught) {
      if (conflictsRequestId === currentRequestId) {
        propertyConflictsError.value = translate('calendar.messages.conflictsLoadFailed')
        console.error(caught)
      }
      return false
    } finally {
      if (conflictsRequestId === currentRequestId) {
        isLoadingPropertyConflicts.value = false
      }
    }
  }

  const fetchTimeline = async (
    propertyId: number,
    from: string,
    to: string,
    options: { background?: boolean; silent?: boolean } = {},
  ): Promise<boolean> => {
    if (timelinePropertyId !== propertyId) {
      timelinePropertyId = propertyId
      propertyConflicts.value = null
      propertyConflictsError.value = null
      timeline.value = null
    }
    requestId += 1
    const currentRequestId = requestId
    isLoading.value = !options.silent
    error.value = null

    try {
      const timelineRequest = getCalendarTimeline(createApiClient(), {
        property_id: propertyId,
        rate_plan_id: personalSettings.value.base_rate_plan_ids?.[String(propertyId)],
        from,
        to,
      })
      // Each refresh invalidates older conflict reads, including reads started before a mutation.
      void fetchPropertyConflicts(propertyId)
      const response = await timelineRequest
      if (requestId !== currentRequestId) return false

      timeline.value = response
      return true
    } catch (caught) {
      if (requestId === currentRequestId) {
        if (!options.silent) {
          timeline.value = null
          error.value = translate('calendar.messages.loadFailed')
        } else if (!options.background) {
          actionError.value = translate('calendar.messages.loadFailed')
        }
        console.error(caught)
      }
      return false
    } finally {
      if (requestId === currentRequestId) {
        isLoading.value = false
      }
    }
  }

  const fetchBookingDrawer = async (
    propertyId: number,
    bookingId: number,
    options: { preserveData?: boolean } = {},
  ) => {
    drawerRequestId += 1
    const currentRequestId = drawerRequestId
    isLoadingDrawerBooking.value = true
    drawerError.value = null
    drawerActionError.value = null
    if (!options.preserveData) {
      drawerBookingDetails.value = null
      drawerBookingAudit.value = []
    }

    try {
      const client = createApiClient()
      const [details, audit] = await Promise.all([
        getCalendarBookingDrawerDetail(client, bookingId, propertyId),
        getCalendarBookingAuditLog(client, bookingId, propertyId),
      ])
      if (drawerRequestId === currentRequestId) {
        drawerBookingDetails.value = details
        drawerBookingAudit.value = audit
      }
    } catch (caught) {
      if (drawerRequestId === currentRequestId) {
        drawerError.value = translate('calendar.bookingDrawer.messages.loadFailed')
        console.error(caught)
      }
    } finally {
      if (drawerRequestId === currentRequestId) {
        isLoadingDrawerBooking.value = false
      }
    }
  }

  const clearBookingDrawer = () => {
    drawerRequestId += 1
    drawerBookingDetails.value = null
    drawerBookingAudit.value = []
    drawerError.value = null
    drawerActionError.value = null
    isLoadingDrawerBooking.value = false
    isUpdatingDrawerBooking.value = false
    isPreviewingBookingEdit.value = false
    editRequestId += 1
  }

  const fetchRoomStatusDrawer = async (
    propertyId: number,
    periodId: number,
    options: { preserveData?: boolean } = {},
  ) => {
    roomStatusDrawerRequestId += 1
    const currentRequestId = roomStatusDrawerRequestId
    isLoadingRoomStatusDrawer.value = true
    roomStatusDrawerError.value = null
    if (!options.preserveData) {
      roomStatusDrawerDetail.value = null
    }

    try {
      const detail = await getCalendarServicePeriodDrawerDetail(
        createApiClient(),
        periodId,
        propertyId,
      )
      if (roomStatusDrawerRequestId === currentRequestId) {
        roomStatusDrawerDetail.value = detail
      }
    } catch (caught) {
      if (roomStatusDrawerRequestId === currentRequestId) {
        roomStatusDrawerError.value = translate('calendar.roomStatusDrawer.messages.loadFailed')
        console.error(caught)
      }
    } finally {
      if (roomStatusDrawerRequestId === currentRequestId) {
        isLoadingRoomStatusDrawer.value = false
      }
    }
  }

  const clearRoomStatusDrawer = () => {
    roomStatusDrawerRequestId += 1
    roomStatusDrawerDetail.value = null
    roomStatusDrawerError.value = null
    isLoadingRoomStatusDrawer.value = false
    isUpdatingRoomStatusDrawer.value = false
  }

  const clear = () => {
    timelinePropertyId = null
    propertyConflicts.value = null
    propertyConflictsError.value = null
    requestId += 1
    conflictsRequestId += 1
    isLoadingPropertyConflicts.value = false
    timeline.value = null
    error.value = null
    isLoading.value = false
    clearBookingDrawer()
    clearRoomStatusDrawer()
  }

  const recordDrawerPayment = async (bookingId: number, request: RecordPaymentRequest) => {
    if (isUpdatingDrawerBooking.value) return
    isUpdatingDrawerBooking.value = true
    drawerActionError.value = null
    try {
      await recordCalendarBookingPayment(createApiClient(), bookingId, request)
      await fetchBookingDrawer(request.property_id, bookingId, { preserveData: true })
      if (drawerError.value) throw new Error(drawerError.value)
      const detail = drawerBookingDetails.value
      if (timeline.value && detail?.id === bookingId) {
        timeline.value = {
          ...timeline.value,
          events: timeline.value.events.map((event) => {
            if (event.kind !== 'booking' || event.id !== bookingId) return event
            const balance = detail.payment_summary.balance_due_cents
            return {
              ...event,
              balance_due_cents: balance,
              calendar_status:
                event.booking_status === 'confirmed'
                  ? balance > 0
                    ? 'confirmed_balance_due'
                    : 'confirmed_paid'
                  : event.calendar_status,
            }
          }),
        }
      }
    } catch (caught) {
      drawerActionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.recordPayment.saveFailed'),
      )
      throw caught
    } finally {
      isUpdatingDrawerBooking.value = false
    }
  }

  const transitionDrawerBooking = async (
    propertyId: number,
    bookingId: number,
    action: CalendarBookingLifecycleAction,
    confirmWarnings = false,
    extra?: { guestIdDocument?: GuestIdDocumentInput },
  ) => {
    isUpdatingDrawerBooking.value = true
    drawerActionError.value = null

    try {
      const result = await transitionCalendarBooking(
        createApiClient(),
        bookingId,
        propertyId,
        action,
        confirmWarnings,
        ...(extra ? [extra] : []),
      )
      const status =
        action === 'confirm'
          ? ('confirmed' as const)
          : action === 'check-in'
            ? 'checked_in'
            : 'checked_out'
      if (timeline.value) {
        timeline.value = {
          ...timeline.value,
          events: timeline.value.events.map((event) => {
            if (event.kind !== 'booking' || event.id !== bookingId) {
              return event
            }

            return {
              ...event,
              booking_status: status,
              calendar_status:
                status === 'confirmed'
                  ? event.balance_due_cents > 0
                    ? 'confirmed_balance_due'
                    : 'confirmed_paid'
                  : status,
              hold_expires_at: result.booking.hold_expires_at,
            }
          }),
        }
      }
      await fetchBookingDrawer(propertyId, bookingId, { preserveData: true })
      return result
    } catch (caught) {
      drawerActionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.bookingDrawer.messages.actionFailed'),
      )
      console.error(caught)
      throw caught
    } finally {
      isUpdatingDrawerBooking.value = false
    }
  }

  const previewBookingEdit = async (
    bookingId: number,
    request: CalendarBookingEditRequest,
  ): Promise<CalendarBookingEditPreview> => {
    editRequestId += 1
    const currentRequestId = editRequestId
    isPreviewingBookingEdit.value = true
    drawerActionError.value = null

    try {
      const preview = await previewCalendarBookingEdit(createApiClient(), bookingId, request)
      if (currentRequestId !== editRequestId) {
        throw new Error('Stale booking edit preview request')
      }
      return preview
    } catch (caught) {
      if (currentRequestId === editRequestId) {
        drawerActionError.value = calendarActionErrorMessage(
          caught,
          translate('calendar.bookingEdit.messages.previewFailed'),
        )
      }
      throw caught
    } finally {
      if (currentRequestId === editRequestId) {
        isPreviewingBookingEdit.value = false
      }
    }
  }

  const commitBookingEdit = async (
    bookingId: number,
    request: CalendarBookingEditRequest & { version_token: string },
  ): Promise<CalendarBookingEditCommitResponse> => {
    isUpdatingDrawerBooking.value = true
    drawerActionError.value = null

    try {
      const result = await commitCalendarBookingEdit(createApiClient(), bookingId, request)
      drawerBookingDetails.value = result.booking
      await fetchBookingDrawer(request.property_id, bookingId, { preserveData: true })
      return result
    } catch (caught) {
      const code = calendarActionErrorCode(caught)
      if (
        code === 'ameliastay_booking_edit_preview_expired' ||
        code === 'ameliastay_booking_edit_stale' ||
        code === 'ameliastay_booking_edit_preview_stale'
      ) {
        const refreshedPreview = await previewBookingEdit(bookingId, {
          property_id: request.property_id,
          target: request.target,
        })
        const staleError = new Error(
          translate('calendar.bookingEdit.messages.previewRefreshed'),
        ) as CalendarBookingEditStaleError
        staleError.refreshedPreview = refreshedPreview
        throw staleError
      }
      drawerActionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.bookingEdit.messages.saveFailed'),
      )
      throw caught
    } finally {
      isUpdatingDrawerBooking.value = false
    }
  }

  const changeDrawerServicePeriodToOutOfService = async (
    periodId: number,
    payload: CalendarServicePeriodUpdatePayload,
    bookingId: number,
  ): Promise<CalendarServicePeriodUpdateResponse> => {
    isUpdatingDrawerBooking.value = true
    drawerActionError.value = null

    try {
      const result = await updateCalendarServicePeriod(createApiClient(), periodId, payload)
      await fetchBookingDrawer(payload.property_id, bookingId, { preserveData: true })
      return result
    } catch (caught) {
      drawerActionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.bookingDrawer.messages.periodFailed'),
      )
      throw caught
    } finally {
      isUpdatingDrawerBooking.value = false
    }
  }

  const updateRoomStatusDrawerPeriod = async (
    periodId: number,
    payload: CalendarServicePeriodUpdatePayload,
  ): Promise<CalendarServicePeriodUpdateResponse> => {
    isUpdatingRoomStatusDrawer.value = true
    roomStatusDrawerError.value = null

    try {
      const result = await updateCalendarServicePeriod(createApiClient(), periodId, payload)
      await fetchRoomStatusDrawer(payload.property_id, periodId, { preserveData: true })
      return result
    } catch (caught) {
      roomStatusDrawerError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.roomStatusDrawer.messages.updateFailed'),
      )
      throw caught
    } finally {
      isUpdatingRoomStatusDrawer.value = false
    }
  }

  const deleteRoomStatusDrawerPeriod = async (propertyId: number, periodId: number) => {
    isUpdatingRoomStatusDrawer.value = true
    roomStatusDrawerError.value = null

    try {
      const result = await deleteCalendarServicePeriod(createApiClient(), periodId, propertyId)
      if (timeline.value) {
        timeline.value = {
          ...timeline.value,
          events: timeline.value.events.filter(
            (event) => event.kind !== 'service_period' || event.id !== periodId,
          ),
        }
      }
      return result
    } catch (caught) {
      roomStatusDrawerError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.roomStatusDrawer.messages.deleteFailed'),
      )
      throw caught
    } finally {
      isUpdatingRoomStatusDrawer.value = false
    }
  }

  const fetchRatePlans = async (propertyId: number) => {
    if (ratePlanPropertyId === propertyId && ratePlans.value.length > 0) {
      return
    }

    isLoadingRatePlans.value = true
    actionError.value = null

    try {
      ratePlans.value = await listCalendarRatePlans(createApiClient(), propertyId)
      ratePlanPropertyId = propertyId
    } catch (caught) {
      ratePlans.value = []
      ratePlanPropertyId = null
      actionError.value = translate('calendar.messages.ratePlansLoadFailed')
      console.error(caught)
    } finally {
      isLoadingRatePlans.value = false
    }
  }

  const saveBooking = async (
    payload: CalendarBookingCreatePayload,
  ): Promise<CalendarBookingCreateResponse> => {
    isSavingAction.value = true
    actionError.value = null
    externalBlockError.value = null

    try {
      return await createCalendarBooking(createApiClient(), payload)
    } catch (caught) {
      externalBlockError.value = readExternalBlockError(caught)
      actionError.value = externalBlockError.value
        ? translate('calendar.bookingPricing.alerts.externalBlockDescription')
        : calendarActionErrorMessage(caught, translate('calendar.messages.bookingSaveFailed'))
      console.error(caught)
      throw caught
    } finally {
      isSavingAction.value = false
    }
  }

  const saveServicePeriod = async (
    payload: CalendarServicePeriodCreatePayload,
  ): Promise<CalendarServicePeriodCreateResponse> => {
    isSavingAction.value = true
    actionError.value = null

    try {
      return await createCalendarServicePeriod(createApiClient(), payload)
    } catch (caught) {
      actionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.messages.servicePeriodSaveFailed'),
      )
      console.error(caught)
      throw caught
    } finally {
      isSavingAction.value = false
    }
  }

  const clearActionError = () => {
    actionError.value = null
  }

  const previewChange = async (
    kind: 'booking' | 'service_period',
    id: number,
    payload: CalendarChangePreviewRequest,
  ): Promise<CalendarChangePreview> => {
    changeRequestId += 1
    const currentRequestId = changeRequestId
    pendingChangeEventId.value = id
    actionError.value = null

    try {
      const preview = await previewCalendarChange(createApiClient(), kind, id, payload)
      if (currentRequestId === changeRequestId) {
        activeChangePreview.value = preview
      }
      return preview
    } catch (caught) {
      actionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.messages.changePreviewFailed'),
      )
      throw caught
    } finally {
      if (currentRequestId === changeRequestId) {
        pendingChangeEventId.value = null
      }
    }
  }

  const commitChange = async (
    kind: 'booking' | 'service_period',
    id: number,
    payload: CalendarChangeCommitRequest,
  ): Promise<CalendarChangeCommitResponse> => {
    pendingChangeEventId.value = id
    actionError.value = null

    try {
      const result = await commitCalendarChange(createApiClient(), kind, id, payload)
      if (timeline.value) {
        timeline.value = {
          ...timeline.value,
          events: timeline.value.events.map((event) => {
            if (event.kind !== kind || event.id !== id) {
              return event
            }

            if (event.kind === 'booking' && 'check_in' in result.event) {
              return {
                ...event,
                accommodation_id: result.event.accommodation_id,
                accommodation_type_id: result.event.accommodation_type_id,
                start_date: result.event.check_in,
                end_date: result.event.check_out,
              }
            }

            if (event.kind === 'service_period' && 'start_date' in result.event) {
              return {
                ...event,
                accommodation_id: result.event.accommodation_id,
                start_date: result.event.start_date,
                end_date: result.event.end_date,
              }
            }

            return event
          }),
        }
      }
      activeChangePreview.value = null
      return result
    } catch (caught) {
      const errorCode = calendarActionErrorCode(caught)
      if (errorCode === 'ameliastay_calendar_change_stale') {
        actionError.value = translate('calendar.messages.concurrentChange')
        const concurrentError = new Error(actionError.value) as CalendarConcurrentChangeError
        concurrentError.concurrentChange = true
        throw concurrentError
      }
      if (errorCode === 'ameliastay_calendar_preview_expired') {
        const refreshedPreview = await previewCalendarChange(createApiClient(), kind, id, {
          property_id: payload.property_id,
          target: payload.target,
        })
        activeChangePreview.value = refreshedPreview
        const staleError = new Error(
          'Calendar change preview refreshed',
        ) as CalendarStalePreviewError
        staleError.refreshedPreview = refreshedPreview
        throw staleError
      }
      actionError.value = calendarActionErrorMessage(
        caught,
        translate('calendar.messages.changeCommitFailed'),
      )
      throw caught
    } finally {
      pendingChangeEventId.value = null
    }
  }

  const clearChangePreview = () => {
    changeRequestId += 1
    activeChangePreview.value = null
    pendingChangeEventId.value = null
  }

  const offerUndo = (
    bookingId: number,
    eventLabel: string,
    originalTarget: CalendarChangeCommitRequest['target'],
    currentTarget: CalendarChangeCommitRequest['target'],
  ) => {
    undoCommand.value = {
      bookingId,
      currentTarget,
      eventLabel,
      expiresAt: Date.now() + CALENDAR_UNDO_DURATION_MS,
      originalTarget,
    }
  }

  const clearUndo = () => {
    undoCommand.value = null
  }

  return {
    propertyConflicts,
    propertyConflictsError,
    isLoadingPropertyConflicts,
    externalBlockError,
    actionError,
    activeChangePreview,
    arePersonalSettingsLoaded,
    drawerActionError,
    drawerBookingAudit,
    drawerBookingDetails,
    drawerError,
    roomStatusDrawerDetail,
    roomStatusDrawerError,
    error,
    isLoading,
    isLoadingRatePlans,
    isLoadingDrawerBooking,
    isSavingAction,
    isUpdatingDrawerBooking,
    isPreviewingBookingEdit,
    isLoadingRoomStatusDrawer,
    isLoadingPersonalSettings,
    isSavingPersonalSettings,
    isUpdatingRoomStatusDrawer,
    ratePlans,
    pendingChangeEventId,
    personalSettings,
    personalSettingsError,
    undoCommand,
    timeline,
    clear,
    clearBookingDrawer,
    clearRoomStatusDrawer,
    clearActionError,
    fetchTimeline,
    fetchPropertyConflicts,
    fetchPersonalSettings,
    fetchBookingDrawer,
    fetchRoomStatusDrawer,
    fetchRatePlans,
    saveBooking,
    saveServicePeriod,
    transitionDrawerBooking,
    recordDrawerPayment,
    previewBookingEdit,
    commitBookingEdit,
    changeDrawerServicePeriodToOutOfService,
    deleteRoomStatusDrawerPeriod,
    updateRoomStatusDrawerPeriod,
    previewChange,
    commitChange,
    clearChangePreview,
    clearUndo,
    offerUndo,
    savePersonalSettings,
    selectDisplayRatePlan,
  }
})
