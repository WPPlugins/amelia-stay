import { getContext, getElement, store } from '@wordpress/interactivity'
import { createPublicClient, PublicApiError } from '../api/publicClient'
import type { ConfirmRefusal } from '../checkout/contract'
import { PAYMENT_NAMESPACE } from '../payment/state'
import { clearResume } from '../payment/redirect'
import type { PaymentStore } from '../payment/store'
import type { PaymentState } from '../payment/state'
import { createAnnouncementExpiry } from './announcer'
import { createHoldTimer } from './hold'
import { buildConfirmationView } from './confirmation'
import { createConfirmationFlow, takeFormConfirmation } from './confirmation-flow'
import { fill, label } from '../payment/labels'
import { buildConfirmPayload, CHECKOUT_NAMESPACE } from '../checkout/contract'
import { logError, logWarning } from '../log'
import { availabilityFilter, createAvailability } from './calendar/availability'
import { addDays, lastOfMonth, nightsBetween, shiftMonth } from './calendar/dates'
import { moveFocus, visibleMonthFor } from './calendar/keyboard'
import { minimumNights, monthGrid, pickDate } from './calendar/model'
import { createDialog, datePresentation } from './dialog'
import { toErrorView } from './errors'
import {
  canApplyDates,
  canSearch,
  canVisit,
  clampGuests,
  fittingTypeIds,
  guestLimitNote,
  guestLimits,
  viewForMode,
} from './flow'
import {
  dateLong,
  formatCents,
  dateShort,
  guestsLabel,
  propertyToday,
  rangeShort,
  weekdays,
} from './format'
import { createFormHistory } from './history'
import { plural, t } from './labels'
import { clearForm, loadForm, restoreCheckout, saveDraft, storageKey } from './persist'
import { bindSiteStorage } from '../storage/site'
import { initialClientState } from './state'
import { buildSearchModel, heldOnly } from './search'
import { buildRoomModel, defaultRatePlan } from './room'
import { buildRoomPage } from './page'
import { emptyCalendar } from './state'
import type { RoomModelInput } from './room-types'
import type { EmptyState, RoomCard } from './search-types'
import type { CalendarId, CalendarRequest, FormState, StayQuery } from './state'
import { withSyncEvent } from './sync'
import { acceptQuote, initiateBody, requote as refreshQuote } from './quote'
import type { BookSelection } from './quote'
import type { BookArea, GuestField } from './state'
import { buildDetailsModel } from './details-model'
import { firstInvalidField, validateDetails, serverFieldErrors, returnPageUrl } from './details'
import {
  defaultPhoneRegion,
  loadPhone,
  normalizePhone,
  phoneCountries,
  idDocumentCountries,
} from './phone'
import { dueNowKey, priceChangedKey } from './pay-notice'

interface FormContext {
  field?: GuestField
  country?: { region: string }
  bookArea?: BookArea
  room?: RoomCard
  rate?: { id: number }
  photo?: { index: number }
  calendar?: CalendarId
  day?: { date: string; blank?: boolean }
  phase?: 'checkIn' | 'checkOut'
  guest?: 'adults' | 'children'
  delta?: number
}
const context = (): FormContext => getContext<FormContext>()
const calendarId = (): CalendarId => context().calendar ?? 'search'

export const registerCheckoutStore = () => {
  let state: FormState
  let root: HTMLElement | null = null
  let availability: ReturnType<typeof createAvailability>
  let api: ReturnType<typeof createPublicClient>
  let history: ReturnType<typeof createFormHistory>
  let holdAnnounce = false
  let holdTimer: ReturnType<typeof createHoldTimer> | null = null
  const expireAnnouncement = createAnnouncementExpiry(
    () => state.announcement,
    () => {
      state.announcement = ''
    },
  )
  const payment = () => store(PAYMENT_NAMESPACE).state as PaymentState
  const paymentInProgress = () => !!payment().booking || !!payment().confirmUnresolved
  let confirmationFlow: ReturnType<typeof createConfirmationFlow> | null = null
  const confirmationModel = () =>
    buildConfirmationView(
      state,
      state.confirmation,
      confirmationFlow?.hasRecord() ?? false,
      state.now,
      confirmationFlow?.canPayAgain(),
    )
  // The seeded stay "Start a new search" restored; saving it unchanged would bring the record back.
  let resetDraft: StayQuery | null = null
  let recordKey = ''
  let persistTimer: ReturnType<typeof setTimeout> | undefined
  const dialog = createDialog()
  const roomDialog = createDialog()
  const summaryDialog = createDialog()
  const galleryDialog = createDialog()
  let pageSearchTimer: ReturnType<typeof setTimeout> | undefined
  let pageSearchKey = ''
  // The stay the accommodation page last searched, so its watch never repeats a search begun elsewhere.
  const stayKey = (stay: StayQuery) =>
    JSON.stringify([stay.checkIn, stay.checkOut, stay.adults, stay.children])
  let guestsOpener: HTMLElement | null = null
  const modeView = (view: FormState['view']) => viewForMode(view, state.mode)
  const visibleElement = (selector: string) =>
    Array.from(root?.querySelectorAll<HTMLElement>(selector) ?? []).find((element) => {
      for (let parent: HTMLElement | null = element; parent; parent = parent.parentElement) {
        const style = getComputedStyle(parent)
        if (
          parent.hidden ||
          style.display === 'none' ||
          style.visibility === 'hidden' ||
          (parent instanceof HTMLDialogElement && !parent.open)
        )
          return false
      }
      return true
    }) ?? null
  const galleryElement = () =>
    root?.querySelector<HTMLDialogElement>('.amst-dialog--gallery') ?? null
  const closeGallery = (restoreFocus = true) => {
    state.galleryOpen = false
    galleryDialog.close(
      galleryElement(),
      root?.querySelector('[data-amst-page-title]') ?? null,
      undefined,
      restoreFocus,
    )
  }
  let closingRoomOverlay = false
  let detailsAfterPop = false
  let retryDetails: (() => unknown) | null = null
  let retryBook: (() => Promise<void>) | null = null
  const summaryElement = () =>
    root?.querySelector<HTMLDialogElement>('.amst-dialog--summary') ?? null
  // About 50 bindings read the summary, so build it once per quote. The quote is replaced on every
  // initiate and the catalog, labels and formats are seeded once, so identity is a safe key.
  let detailsCache: { key: unknown[]; model: ReturnType<typeof buildDetailsModel> } | null = null
  const detailsModel = () => {
    const methodCount =
      (store('ameliastay/payment').state as { methods?: unknown[] }).methods?.length ?? 0
    const key = [
      state.quote,
      state.catalog,
      state.labels,
      state.plurals,
      state.pluralIndex,
      state.pluralEnglish,
      state.locale,
      state.priceFormat,
      state.preferredRatePlanId,
      state.propertyId,
      methodCount,
    ]
    if (detailsCache?.key.every((value, index) => value === key[index])) return detailsCache.model
    const model = buildDetailsModel(state, methodCount)
    detailsCache = { key, model }
    return model
  }
  const clearBookError = () => {
    state.bookError = null
    state.bookNotice = ''
    retryBook = null
  }
  const preparePhone = () => {
    if (!state.phone.region) state.phone.region = defaultPhoneRegion(state.phoneRegions)
    void loadPhone().then(() => {
      state.phoneReady = true
      state.guest.phone = normalizePhone(state.phone.region, state.phone.national).number
    })
  }
  // Only the details step shows the country lists, and opening it sets the phone region. Until then
  // they stay empty: the page is printed without their options, so hydration must not expect any.
  const showsCountries = () => state.phone.region !== ''
  let pickSequence = 0
  let pickController: AbortController | null = null
  let retryRoom: (() => Promise<void>) | null = null
  const sequences = { search: 0, room: 0, page: 0 }
  const departures = { search: 0, room: 0, page: 0 }
  const clearedCheckOut = { search: 0, room: 0, page: 0 }
  // The popover closes on a picked check-out; while checkout-options still runs it waits for the answer.
  let closeOnDeparture = false
  // How the date picker was opened (showModal or show), and whether it is being switched.
  let datesModal = false
  let switchingDates = false
  let searchSequence = 0
  let searchController: AbortController | null = null
  let retrySearch: (() => Promise<unknown>) | null = null
  const retries = new Map<`${CalendarId}:${CalendarRequest}`, () => Promise<void>>()
  const roomElement = () => root?.querySelector<HTMLDialogElement>('.amst-dialog--room') ?? null
  const roomInput = (): RoomModelInput => ({
    labels: state.labels,
    plurals: state.plurals,
    pluralIndex: state.pluralIndex,
    pluralEnglish: state.pluralEnglish,
    catalog: state.catalog,
    room: state.room,
    preferredRatePlanId: state.preferredRatePlanId,
    locale: state.locale,
    priceFormat: state.priceFormat,
    response: state.results.response,
    calendar: state.calendars[state.mode === 'single' ? 'page' : 'room'],
    paymentMethodCount:
      (store('ameliastay/payment').state as { methods?: unknown[] }).methods?.length ?? 0,
  })
  const roomModel = () => buildRoomModel(roomInput())
  const dateDialog = () => root?.querySelector<HTMLDialogElement>('.amst-dialog--dates') ?? null
  const limits = () => guestLimits(state.catalog, state.typeIds)
  const searchTypes = () => fittingTypeIds(state.catalog, state.typeIds, state.draft)
  const key = () => recordKey || storageKey(state.propertyId, state.typeIds, state.mode)
  const calendar = () => state.calendars[calendarId()]
  // Minimum-stay copy exists only while its calendar is on screen, so closed views keep no stale text.
  const minimumLegendShown = () =>
    (calendarId() === 'page' ||
      (calendarId() === 'room' && state.room.open && state.room.mode === 'dates')) &&
    (calendar().minNights ?? 0) > 1 &&
    !calendar().checkingMinimum
  const minimumHintShown = () =>
    calendarId() === 'search' &&
    calendar().open &&
    calendar().phase === 'checkOut' &&
    (calendar().minNights ?? 0) > 1 &&
    !calendar().checkingMinimum
  // A check-in no check-out can follow (PR 15): the calendar closes such days, but its answer can be
  // older than the booking that made the next night sold out, or a rule it does not check can apply.
  const noDepartureShown = () => {
    const current = calendar()
    const options = Object.values(current.departures ?? {})
    return (
      calendarId() === 'search' &&
      current.open &&
      current.phase === 'checkOut' &&
      !current.checkingMinimum &&
      options.length > 0 &&
      options.every((option) => !option.valid)
    )
  }
  const today = () => state.calendars.search.today || propertyToday(state.catalog.property.timezone)
  const selectedDates = () => (state.calendars.search.open ? state.calendars.search : state.draft)
  const summaryStay = (): StayQuery | null => {
    const response = state.results.response
    return response && state.results.status !== 'loading'
      ? {
          checkIn: response.check_in,
          checkOut: response.check_out,
          adults: response.adults,
          children: response.children,
        }
      : state.query
  }
  const dateLabel = (value: string) =>
    value ? dateShort(value, state.locale) : t(state, 'selectDate')
  const save = (token = state.sessionToken) => {
    clearTimeout(persistTimer)
    if (
      (state.view === 'confirmation' &&
        confirmationFlow?.isFinal() &&
        confirmationFlow.ownsRecord()) ||
      (resetDraft &&
        !state.quote &&
        !state.query &&
        state.draft.checkIn === resetDraft.checkIn &&
        state.draft.checkOut === resetDraft.checkOut &&
        state.draft.adults === resetDraft.adults &&
        state.draft.children === resetDraft.children)
    ) {
      clearForm(key())
      return
    }
    resetDraft = null
    saveDraft(key(), { ...state.draft }, Date.now(), undefined, {
      view:
        state.view === 'confirmation'
          ? 'confirmation'
          : state.view === 'details'
            ? 'details'
            : state.view === 'results'
              ? 'results'
              : state.view === 'room'
                ? 'room'
                : 'search',
      query: state.query ? { ...state.query } : null,
      room: { typeId: state.room.typeId, ratePlanId: state.room.ratePlanId },
      guest: {
        firstName: state.guest.firstName,
        lastName: state.guest.lastName,
        email: state.guest.email,
        phoneRegion: state.phone.region,
        phoneNational: state.phone.national,
        specialRequests: state.specialRequests,
        idDocument: state.idDocument,
      },
      selectedMethod: payment().selectedMethod ?? null,
      sent: state.sent,
      confirmedToken: state.quote ? state.confirmedToken : null,
      quote: state.quote
        ? { ...state.quote, sessionToken: token, idempotencyKey: state.idempotencyKey }
        : null,
    })
  }
  const resultModel = (markHiddenNames = false) => {
    const response = state.results.response
    if (!response) return null
    return buildSearchModel({
      labels: state.labels,
      plurals: markHiddenNames
        ? {
            ...state.plurals,
            hiddenRooms:
              state.plurals.hiddenRooms?.map((form) =>
                form.replace('{names}', '\u0000{names}\u0000'),
              ) ?? [],
          }
        : state.plurals,
      pluralIndex: state.pluralIndex,
      pluralEnglish: state.pluralEnglish,
      catalog: state.catalog,
      locale: state.locale,
      priceFormat: state.priceFormat,
      response,
      query: {
        checkIn: response.check_in,
        checkOut: response.check_out,
        adults: response.adults,
        children: response.children,
      },
      typeId: null,
      typeIds: state.typeIds,
    })
  }
  const pageModel = () => buildRoomPage(state, roomModel(), resultModel())
  const emptyState = (): EmptyState =>
    resultModel()?.empty ?? {
      kind: 'none',
      title: '',
      text: '',
      iconHref: '',
      action: 'dates',
      actionLabel: '',
      minimumLabel: '',
      suggestionLabel: '',
      suggestedCheckOut: '',
    }
  const focusView = () =>
    requestAnimationFrame(() => {
      Array.from(
        root?.querySelectorAll<HTMLElement>(
          state.view === 'confirmation'
            ? '[data-amst-confirmation-title]'
            : state.view === 'details'
              ? '[data-amst-details-title]'
              : state.view === 'results'
                ? '[data-amst-results-title]'
                : state.view === 'room'
                  ? '[data-amst-page-title]'
                  : '.amst-step--search',
        ) ?? [],
      )
        .find((element) => !element.closest('[hidden]'))
        ?.focus()
    })
  const cancelSearch = () => {
    ++searchSequence
    searchController?.abort()
    state.busy.search = false
    if (state.results.status === 'loading')
      state.results.status = state.results.response ? 'ready' : 'idle'
  }
  const runSearch = async (query: StayQuery, push = true) => {
    if (state.mode === 'single') pageSearchKey = stayKey(query)
    clearBookError()
    searchController?.abort()
    const controller = new AbortController()
    searchController = controller
    const sequence = ++searchSequence
    const submitted = { ...query }
    state.query = submitted
    state.busy.search = true
    state.results.status = 'loading'
    state.searchError = null
    state.searchNotice = ''
    state.searchExpanded = false
    if (state.mode === 'flow') state.guestsOpen = false
    const nextView = modeView('results')
    const changedView = state.view !== nextView
    state.view = nextView
    if (changedView && push) history.push(nextView)
    state.announcement = t(state, 'resultsLoading')
    if (changedView) focusView()
    save()
    try {
      const answer = await api.searchResults(
        {
          property_id: state.propertyId,
          check_in: submitted.checkIn,
          check_out: submitted.checkOut,
          adults: submitted.adults,
          children: submitted.children,
        },
        { signal: controller.signal },
      )
      if (sequence !== searchSequence) return
      state.results = { status: 'ready', response: answer }
      if (state.mode === 'single') {
        state.room.typeId = state.typeIds[0]!
        state.room.mode = 'rates'
        state.roomJustBooked = false
        state.room.ratePlanId = defaultRatePlan({
          ...roomInput(),
          preferredRatePlanId: state.room.ratePlanId ?? state.preferredRatePlanId,
        })
        syncPageCalendar(true)
      }
      const model = resultModel()
      state.announcement = model?.empty.title || model?.title || ''
      if (changedView) focusView()
      retrySearch = null
      return true
    } catch (error) {
      if (sequence !== searchSequence) return
      logError('Search request failed.', error)
      if (
        error instanceof PublicApiError &&
        error.code === 'ameliastay_availability_invalid_dates'
      ) {
        const rejectedDraft =
          state.draft.checkIn === submitted.checkIn && state.draft.checkOut === submitted.checkOut
        state.query = null
        state.results.status = 'idle'
        state.view = modeView('search')
        state.searchExpanded = true
        history.replace(modeView('search'))
        if (rejectedDraft) {
          state.draft.checkIn = ''
          state.draft.checkOut = ''
          state.searchNotice = t(state, 'datesInPast')
          openDates()
        }
        save()
        return
      }
      if (
        error instanceof PublicApiError &&
        error.code === 'ameliastay_availability_range_too_large'
      ) {
        state.searchNotice = t(state, 'rangeTooLong', { nights: plural(state, 'nights', 90) })
        state.searchExpanded = true
        state.results.status = state.results.response ? 'ready' : 'idle'
        openDates('checkOut')
        return
      }
      const now = Date.now()
      state.now = now
      const view = toErrorView(error, 'results', state, now)
      if (!view) {
        state.results.status = state.results.response ? 'ready' : 'idle'
        return
      }
      state.results.status = 'error'
      state.searchError = view
      state.announcement = view.message
      retrySearch = () => runSearch(submitted, false)
      if (view.retryAt > now)
        setTimeout(
          () => {
            state.now = Date.now()
          },
          view.retryAt - now + 10,
        )
    } finally {
      if (sequence === searchSequence) state.busy.search = false
    }
  }
  const sameStay = (left: StayQuery | null, right: StayQuery): boolean =>
    !!left &&
    left.checkIn === right.checkIn &&
    left.checkOut === right.checkOut &&
    left.adults === right.adults &&
    left.children === right.children
  /**
   * After a 409 from Book: fetch the booked stay's rows again while they are still the rows shown
   * and no other search runs. The query, the search card, the view and history stay as they are;
   * any search the guest starts meanwhile wins.
   */
  const refreshResults = async (stay: StayQuery) => {
    if (state.busy.search || state.results.status !== 'ready' || !sameStay(summaryStay(), stay))
      return
    searchController?.abort()
    const controller = new AbortController()
    searchController = controller
    const sequence = ++searchSequence
    try {
      const answer = await api.searchResults(
        {
          property_id: state.propertyId,
          check_in: stay.checkIn,
          check_out: stay.checkOut,
          adults: stay.adults,
          children: stay.children,
        },
        { signal: controller.signal },
      )
      if (
        sequence !== searchSequence ||
        state.results.status !== 'ready' ||
        !sameStay(summaryStay(), stay)
      )
        return
      state.results = { status: 'ready', response: answer }
      // A room reopened before this answer landed still shows its old rates: warn there instead.
      const row = answer.accommodation_types.find(
        (type) => type.accommodation_type_id === state.room.typeId,
      )
      if (
        state.room.open &&
        state.room.mode === 'rates' &&
        !state.roomJustBooked &&
        row &&
        !row.bookable
      ) {
        state.roomJustBooked = true
        state.bookErrorArea = 'room'
        state.bookNotice = t(state, heldOnly(row) ? 'roomJustHeld' : 'roomJustBooked')
        state.announcement = state.bookNotice
      }
    } catch (error) {
      if (sequence === searchSequence) logError('Results refresh failed.', error)
    }
  }
  const fail = (
    id: CalendarId,
    request: CalendarRequest,
    error: unknown,
    retry: () => Promise<void>,
  ) => {
    const now = Date.now()
    state.now = now
    const view = toErrorView(error, 'calendar', state, now)
    if (!view) return
    logError('Calendar request failed.', error)
    state.errors[id][request] = view
    retries.set(`${id}:${request}`, retry)
    if (view.retryAt > now)
      setTimeout(
        () => {
          state.now = Date.now()
        },
        view.retryAt - now + 10,
      )
  }
  const cancelRoomPick = () => {
    ++pickSequence
    pickController?.abort()
    pickController = null
    state.busy.pick = false
    state.room.pick = { status: 'idle', response: null }
    state.roomError = null
    retryRoom = null
  }
  const pickedStay = (): StayQuery | null => {
    const shown = state.results.response
    const current = state.calendars.room
    if (!shown || !current.checkIn || !current.checkOut) return null
    return {
      checkIn: current.checkIn,
      checkOut: current.checkOut,
      adults: shown.adults,
      children: shown.children,
    }
  }
  const runRoomPick = async (stay: StayQuery) => {
    if (!state.room.open || state.room.mode !== 'dates') return
    pickController?.abort()
    const controller = new AbortController()
    pickController = controller
    const sequence = ++pickSequence
    const typeId = state.room.typeId
    const submitted = { ...stay }
    state.busy.pick = true
    state.room.pick = { status: 'loading', response: null }
    state.roomError = null
    try {
      const answer = await api.searchResults(
        {
          property_id: state.propertyId,
          check_in: submitted.checkIn,
          check_out: submitted.checkOut,
          adults: submitted.adults,
          children: submitted.children,
        },
        { signal: controller.signal },
      )
      if (sequence !== pickSequence || !state.room.open || state.room.typeId !== typeId) return
      state.room.pick = { status: 'ready', response: answer }
      retryRoom = null
    } catch (error) {
      if (sequence !== pickSequence || !state.room.open || state.room.typeId !== typeId) return
      const now = Date.now()
      state.now = now
      const view = toErrorView(error, 'checkDates', state, now)
      if (!view) {
        state.room.pick = { status: 'idle', response: null }
        return
      }
      logError('Room price request failed.', error)
      state.room.pick = { status: 'error', response: null }
      state.roomError = view
      retryRoom = () => runRoomPick(submitted)
      if (view.retryAt > now)
        setTimeout(
          () => {
            state.now = Date.now()
          },
          view.retryAt - now + 10,
        )
    } finally {
      if (sequence === pickSequence) state.busy.pick = false
    }
  }
  const closeRoom = ({ fromHistory = false, restoreFocus = true } = {}) => {
    state.room.open = false
    Object.assign(state.calendars.room, { open: false, loading: false, checkingMinimum: false })
    ++sequences.room
    ++departures.room
    cancelRoomPick()
    roomDialog.close(
      roomElement(),
      Array.from(root?.querySelectorAll<HTMLElement>('[data-amst-results-title]') ?? []).find(
        (element) => !element.closest('[hidden]'),
      ) ?? null,
      undefined,
      restoreFocus,
    )
    if (!fromHistory && history.current()?.overlay === 'room') {
      closingRoomOverlay = true
      history.closeOverlay('room')
    }
  }
  const openRoom = (
    chosenType = context().room?.id,
    chosenRate: number | null = null,
    opener: HTMLElement | null = null,
  ) => {
    if (state.busy.book) return
    const typeId = chosenType
    const element = roomElement()
    const result = state.results.response?.accommodation_types.find(
      (row) => row.accommodation_type_id === typeId,
    )
    if (!typeId || !element || !result || state.results.status === 'loading') return
    const from = opener ?? (getElement().ref as HTMLElement | null)
    clearBookError()
    state.roomJustBooked = false
    cancelRoomPick()
    ++sequences.room
    ++departures.room
    state.errors.room = {}
    retries.delete('room:months')
    retries.delete('room:departures')
    state.room = {
      open: true,
      typeId,
      ratePlanId: null,
      mode: result.bookable ? 'rates' : 'dates',
      pick: { status: 'idle', response: null },
      photo: 0,
    }
    state.room.ratePlanId = defaultRatePlan({
      ...roomInput(),
      preferredRatePlanId: chosenRate ?? state.preferredRatePlanId,
    })
    state.guestsOpen = false
    const date = state.results.response!.check_in
    const current = state.calendars.room
    Object.assign(current, emptyCalendar(), {
      open: state.room.mode === 'dates',
      typeId,
      firstMonth: date.slice(0, 7),
      today: today(),
      focusDate: date,
      visibleMonths: 1,
    })
    roomDialog.open(
      element,
      from ?? (document.activeElement as HTMLElement | null),
      true,
      element.querySelector<HTMLElement>('[data-amst-room-title]'),
    )
    if (window.matchMedia('(max-width: 639px)').matches && history.current()?.overlay !== 'room')
      history.push(state.view, 'room')
    if (state.room.mode === 'dates') void loadMonths('room')
    requestAnimationFrame(() => {
      if (!state.room.open) return
      element.querySelector<HTMLElement>('[data-amst-room-title]')?.focus({ preventScroll: true })
      if (from?.classList.contains('amst-room-card__choose'))
        element
          .querySelector<HTMLElement>('[data-amst-room-rates]')
          ?.scrollIntoView({ block: 'nearest' })
    })
  }
  const closeSummary = (fromHistory = false, restoreFocus = true) => {
    state.summaryOpen = false
    summaryDialog.close(
      summaryElement(),
      root?.querySelector<HTMLElement>('[data-amst-details-title]') ?? null,
      undefined,
      restoreFocus,
    )
    if (!fromHistory) history.closeOverlay('summary')
  }
  const showSummary = (opener: HTMLElement | null, push: boolean) => {
    const element = summaryElement()
    if (!element) return
    state.summaryOpen = true
    summaryDialog.open(element, opener, true, element.querySelector('[data-amst-summary-title]'))
    if (push && window.matchMedia('(max-width: 639px)').matches) history.push(state.view, 'summary')
  }
  const enterDetails = () => {
    const overlay = history.current()?.overlay
    const wasDetails = state.view === 'details'
    if (state.galleryOpen) closeGallery(false)
    if (state.room.open) closeRoom({ fromHistory: true, restoreFocus: false })
    if (state.calendars.search.open) closeDates({ fromHistory: true, restoreFocus: false })
    if (state.summaryOpen) closeSummary(true, false)
    state.guestsOpen = false
    cancelSearch()
    clearBookError()
    state.view = 'details'
    state.announcement = t(state, 'completeBooking')
    if (closingRoomOverlay) detailsAfterPop = true
    // An overlay over details already sits on a details entry: consume it instead of adding one.
    else if (overlay && wasDetails) history.closeOverlay(overlay)
    else if (overlay) history.replace('details')
    else if (history.current()?.view !== 'details') history.push('details')
    preparePhone()
    save()
    focusView()
  }
  /** §5.4: no new hold while a booking or an unanswered confirm exists. */
  const refuseBook = () => {
    if (state.quote) {
      enterDetails()
      state.bookingInProgress = true
    } else {
      // A resumed payment without its checkout record has no details to return to.
      state.bookErrorArea =
        state.room.open || state.view === 'room'
          ? 'room'
          : state.view === 'search'
            ? 'search'
            : 'results'
      state.bookNotice = t(state, 'bookingInProgress')
    }
    state.announcement = t(state, 'bookingInProgress')
  }
  const runBook = async (selection: BookSelection, body = initiateBody(state, selection)) => {
    if (paymentInProgress()) {
      refuseBook()
      return
    }
    if (state.busy.book || state.busy.recheck) return
    state.busy.book = true
    clearBookError()
    try {
      const answer = await api.initiate(body)
      acceptQuote(state, selection, answer, save)
      state.room.ratePlanId = answer.rate_plan_id
      // A new hold starts a new payment: an earlier validation error or failure must not show on it.
      // Book is refused while a booking or an unanswered confirm exists, so nothing live is reset.
      ;(store(PAYMENT_NAMESPACE) as PaymentStore).actions.resetBooking()
      enterDetails()
    } catch (error) {
      logError('Room hold request failed.', error)
      const area =
        state.room.open || state.view === 'room'
          ? 'room'
          : state.view === 'details'
            ? 'details'
            : state.view === 'search'
              ? 'search'
              : 'results'
      state.bookErrorArea = area
      if (
        error instanceof PublicApiError &&
        error.status === 409 &&
        error.code === 'ameliastay_booking_unavailable'
      ) {
        state.bookNotice = t(state, error.data.held === true ? 'roomJustHeld' : 'roomJustBooked')
        state.roomJustBooked = true
        state.announcement = state.bookNotice
        void refreshResults(selection)
      } else {
        const now = Date.now()
        state.now = now
        state.bookError = toErrorView(error, 'room', state, now)
        state.announcement = state.bookError?.message ?? ''
        retryBook = () => runBook(selection, body)
        const retryAt = state.bookError?.retryAt ?? 0
        if (retryAt > now)
          setTimeout(
            () => {
              state.now = Date.now()
            },
            retryAt - now + 10,
          )
      }
    } finally {
      state.busy.book = false
    }
  }
  const book = () => {
    if (paymentInProgress()) {
      refuseBook()
      return
    }
    const stay = summaryStay()
    if (
      state.busy.book ||
      (state.mode === 'single' && !pageModel().available) ||
      state.roomJustBooked ||
      !stay ||
      !state.room.typeId ||
      !state.room.ratePlanId ||
      !roomModel().rates.some((rate) => rate.selected)
    )
      return
    return runBook({
      ...stay,
      accommodationTypeId: state.room.typeId,
      ratePlanId: state.room.ratePlanId,
    })
  }
  const editStay = () => {
    if (paymentInProgress() || state.busy.recheck) return
    state.priceChange = null
    state.bookingInProgress = false
    const fromSummary = history.current()?.overlay === 'summary'
    if (state.summaryOpen) closeSummary(true, false)
    clearBookError()
    state.view = modeView('results')
    if (fromSummary) history.replace(state.view)
    else history.push(state.view)
    save()
    focusView()
  }
  const changeRate = async () => {
    if (state.busy.book || state.busy.recheck || paymentInProgress() || !state.quote) return
    const selection = { ...state.quote.stay }
    const opener = root?.querySelector<HTMLElement>('[data-amst-results-title]') ?? null
    clearBookError()
    const shown = state.results.response
    const matches =
      shown &&
      shown.check_in === selection.checkIn &&
      shown.check_out === selection.checkOut &&
      shown.adults === selection.adults &&
      shown.children === selection.children
    editStay()
    if (!matches) {
      state.draft = {
        checkIn: selection.checkIn,
        checkOut: selection.checkOut,
        adults: selection.adults,
        children: selection.children,
      }
      const ready = await runSearch(state.draft, false)
      if (!ready || state.view !== modeView('results') || state.busy.book) return
    }
    if (state.mode === 'single') {
      state.room.ratePlanId = selection.ratePlanId
      requestAnimationFrame(() => {
        const rates = visibleElement('[data-amst-page-rates]')
        const selected = rates?.querySelector<HTMLInputElement>('input:checked')
        ;(selected ?? rates)?.focus({ preventScroll: true })
        ;(selected?.closest('.amst-rate-card') ?? rates)?.scrollIntoView({ block: 'nearest' })
      })
    } else openRoom(selection.accommodationTypeId, selection.ratePlanId, opener)
  }
  const validate = () => {
    if (state.sent?.idempotencyKey === state.idempotencyKey && paymentInProgress()) {
      save()
      return true
    }
    const phone = normalizePhone(state.phone.region, state.phone.national)
    state.guest.phone = phone.number
    state.fieldErrors = validateDetails(state, phone)
    const first = firstInvalidField(state.fieldErrors)
    if (!first) {
      const method =
        state.amountDueNowCents === 0 || payment().methods.length === 0
          ? null
          : payment().selectedMethod
      state.sent = {
        idempotencyKey: state.idempotencyKey,
        firstName: state.guest.firstName.trim(),
        lastName: state.guest.lastName.trim(),
        email: state.guest.email.trim(),
        phone: state.guest.phone,
        specialRequests: state.specialRequests.trim(),
        ...(state.idDocument ? { idDocument: { ...state.idDocument } } : {}),
        method,
      }
      state.priceChange = null
      state.bookingInProgress = false
      save()
      return true
    }
    state.announcement = t(state, 'errorFixFields')
    root?.querySelector<HTMLElement>(`#amst-${first}`)?.focus()
    return false
  }
  const focusNotice = (selector: string) =>
    requestAnimationFrame(() => root?.querySelector<HTMLElement>(selector)?.focus())
  const requote = async () => {
    if (paymentInProgress() || !state.quote || state.busy.book || state.busy.recheck) return
    holdAnnounce = true
    await refreshQuote(state, api, save)
    retryDetails = state.detailsError ? requote : null
    if (state.roomSold) focusNotice('[data-amst-room-sold-notice]')
    else if (priceChangeShown()) {
      state.announcement = priceChangeMessage()
      focusNotice('[data-amst-price-change-notice]')
    }
    const retryAt = state.detailsError?.retryAt ?? 0
    if (retryAt > Date.now())
      setTimeout(
        () => {
          state.now = Date.now()
        },
        retryAt - Date.now() + 10,
      )
    holdTimer?.watch()
  }
  const seeAvailableRooms = () => {
    if (!state.roomSold || !state.quote || state.busy.search || paymentInProgress()) return
    const { checkIn, checkOut, adults, children } = state.quote.stay
    state.draft = { checkIn, checkOut, adults, children }
    state.quote = null
    state.sessionToken = ''
    state.idempotencyKey = ''
    state.sent = null
    state.holdExpired = false
    state.roomSold = false
    state.roomSoldHeld = false
    state.priceChange = null
    return runSearch(state.draft)
  }
  const handleConfirmError = (refusal: ConfirmRefusal) => {
    if (
      [400, 422, 429].includes(refusal.status) ||
      (refusal.status === 409 &&
        [
          'ameliastay_booking_lock_expired',
          'ameliastay_booking_lock_mismatch',
          'ameliastay_booking_unavailable',
          'ameliastay_booking_price_changed',
        ].includes(refusal.code))
    ) {
      state.sent = null
      save()
    }
    // Nothing was booked: quote the stay again and let the price notice show the new total.
    if (['ameliastay_booking_price_changed', 'ameliastay_unsupported_field'].includes(refusal.code))
      return { handled: true, requote: true }
    if (
      (refusal.status === 422 && refusal.code === 'ameliastay_guest_id_document_invalid') ||
      (refusal.status === 400 &&
        ['rest_invalid_param', 'rest_missing_callback_param'].includes(refusal.code))
    ) {
      const mapped = serverFieldErrors(
        refusal,
        state,
        normalizePhone(state.phone.region, state.phone.national).example,
      )
      state.fieldErrors = mapped.errors
      state.detailsError = mapped.unknown
        ? { kind: 'server', message: t(state, 'errorFieldGeneric'), retryAt: 0 }
        : null
      const first = firstInvalidField(state.fieldErrors)
      if (mapped.unknown) {
        retryDetails = () => (store(PAYMENT_NAMESPACE) as PaymentStore).actions.submit()
        if (!first) focusNotice('[data-amst-details-error]')
      }
      state.announcement = t(state, 'errorFixFields')
      if (first) root?.querySelector<HTMLElement>(`#amst-${first}`)?.focus()
      return { handled: true, requote: false }
    }
    if (
      refusal.status === 409 &&
      ['ameliastay_booking_lock_expired', 'ameliastay_booking_lock_mismatch'].includes(refusal.code)
    ) {
      holdAnnounce = true
      state.holdExpired = true
      state.announcement = t(state, 'holdExpired')
      focusNotice('[data-amst-hold-notice]')
      return { handled: true, requote: false }
    }
    if (refusal.status === 409 && refusal.code === 'ameliastay_booking_unavailable') {
      state.roomSold = true
      state.roomSoldHeld = refusal.data.held === true
      state.announcement = t(state, state.roomSoldHeld ? 'roomHeld' : 'roomSold')
      focusNotice('[data-amst-room-sold-notice]')
      return { handled: true, requote: false }
    }
    return { handled: false, requote: ![400, 422, 429].includes(refusal.status) }
  }
  const priceChangeShown = () => !!state.priceChange && !state.holdExpired && !state.roomSold
  /** Copy exists only while a requote really changed the price, so the hidden notice stays empty. */
  const priceChangeMessage = () => {
    if (!priceChangeShown()) return ''
    const money = (cents: number) => formatCents(cents, state.currency, state.priceFormat)
    const key = priceChangedKey(state.amountDueNowCents, state.totalCents, payment().methods.length)
    return t(state, key, { total: money(state.totalCents), dueNow: money(state.amountDueNowCents) })
  }
  const dueNowNotice = () => {
    const terms = state.quote?.response.payment_terms
    if (!terms) return ''
    const money = (cents: number) => formatCents(cents, state.currency, state.priceFormat)
    return fill(label(payment().labels, dueNowKey(terms, payment().methods.length)), {
      now: money(terms.deposit_amount_cents),
      rest: money(terms.remaining_balance_cents),
      total: money(state.totalCents),
      date: terms.balance_due_date ? dateLong(terms.balance_due_date, state.locale) : '',
    })
  }
  const usePickedDates = () => {
    const picked = roomModel().pick
    const answer = state.room.pick.response
    if (
      !state.room.open ||
      state.room.mode !== 'dates' ||
      !picked.canUse ||
      !picked.stay ||
      !answer
    )
      return
    cancelSearch()
    state.draft = { ...picked.stay }
    state.query = { ...picked.stay }
    state.results = { status: 'ready', response: answer }
    state.searchError = null
    state.searchNotice = ''
    retrySearch = null
    state.room.mode = 'rates'
    state.room.ratePlanId = defaultRatePlan(roomInput())
    state.calendars.room.open = false
    ++sequences.room
    ++departures.room
    cancelRoomPick()
    save()
    state.announcement = resultModel()?.title ?? ''
    requestAnimationFrame(() => {
      if (!state.room.open) return
      const rates = roomElement()?.querySelector<HTMLElement>('[data-amst-room-rates]')
      rates?.focus({ preventScroll: true })
      rates?.scrollIntoView({ block: 'nearest' })
    })
  }
  const loadMonths = async (id: CalendarId) => {
    const current = state.calendars[id]
    const first = current.firstMonth
    const sequence = ++sequences[id]
    current.loading = true
    delete state.errors[id].months
    try {
      const answer = await availability.load(
        first,
        id === 'search' ? searchTypes() : current.typeId,
        current.visibleMonths,
      )
      if (sequence !== sequences[id] || (id === 'search' && !current.open)) return
      current.dates = answer.dates
      current.today = answer.today
      if (current.focusDate < answer.today) {
        current.focusDate = answer.today
        current.focusPending = true
        current.firstMonth = visibleMonthFor(
          current.focusDate,
          current.firstMonth,
          current.visibleMonths,
        )
        if (current.firstMonth !== first) void loadMonths(id)
      }
      if (clearedCheckOut[id] !== sequence) state.announcement = t(state, 'calendarLoaded')
      clearedCheckOut[id] = 0
    } catch (error) {
      if (sequence === sequences[id] && (id !== 'search' || current.open)) {
        current.dates = {}
        fail(id, 'months', error, () => loadMonths(id))
      }
    } finally {
      if (sequence === sequences[id]) current.loading = false
    }
  }
  const loadDepartures = async (id: CalendarId) => {
    const current = state.calendars[id]
    const checkIn = current.checkIn
    const sequence = ++departures[id]
    current.checkingMinimum = true
    delete state.errors[id].departures
    try {
      const answer = await api.checkoutOptions({
        property_id: state.propertyId,
        check_in: checkIn,
        max_nights: 90,
        ...availabilityFilter(id === 'search' ? searchTypes() : current.typeId),
      })
      if (
        sequence !== departures[id] ||
        current.checkIn !== checkIn ||
        (id === 'search' && !current.open)
      )
        return
      current.departures = answer.checkout_options
      current.minNights = minimumNights(checkIn, answer.checkout_options)
      if (current.departures[current.checkOut]?.valid === false) {
        if (
          (id === 'search' || (id === 'page' && !sameStay(state.query, state.draft))) &&
          state.draft.checkIn === checkIn &&
          state.draft.checkOut === current.checkOut
        )
          state.draft.checkOut = ''
        current.checkOut = ''
        if (id === 'room') cancelRoomPick()
        current.phase = 'checkOut'
        clearedCheckOut[id] = current.loading ? sequences[id] : 0
        state.announcement = t(state, 'checkOutCleared')
      }
      if (id === 'search') closePickedDates()
    } catch (error) {
      if (sequence === departures[id] && (id !== 'search' || current.open)) {
        current.departures = null
        current.minNights = null
        fail(id, 'departures', error, () => loadDepartures(id))
        // Keep the picker open so its error and retry remain visible after a failed request.
        // The guest can still apply the dates explicitly; search validates the stay.
      }
    } finally {
      if (sequence === departures[id]) current.checkingMinimum = false
    }
  }
  const closeGuests = () => {
    state.guestsOpen = false
    ;(guestsOpener ?? visibleElement('[data-amst-guests-trigger]'))?.focus()
  }
  // Every pick is already in `draft`, so closing never discards anything.
  const closeDates = ({
    fromHistory = false,
    applied = false,
    picked = false,
    restoreFocus = true,
  } = {}) => {
    closeOnDeparture = false
    state.guestsOpen = false
    Object.assign(state.calendars.search, { open: false, checkingMinimum: false, loading: false })
    ++sequences.search
    ++departures.search
    const next = picked
      ? (visibleElement('[data-amst-guests-trigger]') ??
        visibleElement('[data-amst-checkout-trigger]'))
      : applied
        ? visibleElement('[data-amst-checkout-trigger]')
        : undefined
    dialog.close(
      dateDialog(),
      root?.querySelector<HTMLElement>('.amst-step') ?? null,
      next,
      restoreFocus,
    )
    if (!fromHistory) history.closeOverlay('dates')
    if (state.mode === 'single') syncPageCalendar()
  }
  const closePickedDates = () => {
    const current = state.calendars.search
    if (!closeOnDeparture || !current.open) return
    closeOnDeparture = false
    if (current.checkOut) closeDates({ picked: true })
  }
  const openDates = (phase: 'checkIn' | 'checkOut' = 'checkIn') => {
    const element = dateDialog()
    if (!element) return
    state.guestsOpen = false
    const current = state.calendars.search
    if (current.open) {
      current.phase = phase === 'checkOut' && current.checkIn ? 'checkOut' : 'checkIn'
      return
    }
    delete state.errors.search.departures
    retries.delete('search:departures')
    clearedCheckOut.search = 0
    closeOnDeparture = false
    const presentation = datePresentation(element)
    const focusDate =
      (phase === 'checkOut' ? state.draft.checkOut || state.draft.checkIn : state.draft.checkIn) ||
      today()
    Object.assign(current, {
      ...state.draft,
      phase: state.draft.checkIn ? phase : 'checkIn',
      open: true,
      firstMonth: visibleMonthFor(
        focusDate,
        (state.draft.checkIn || today()).slice(0, 7),
        presentation.months,
      ),
      focusDate,
      checkingMinimum: false,
      loading: false,
      focusPending: true,
      departures: null,
      minNights: null,
      visibleMonths: presentation.months,
      typeId: state.typeIds.length === 1 ? state.typeIds[0]! : null,
    })
    datesModal = presentation.modal
    dialog.open(element, document.activeElement as HTMLElement | null, presentation.modal)
    if (presentation.modal && window.matchMedia('(max-width: 639px)').matches)
      history.push(state.view, 'dates')
    if (!presentation.modal) revealPopover(element)
    void loadMonths('search')
    if (current.checkIn) void loadDepartures('search')
  }
  // Bottom edge of a fixed or sticky bar over the top of the page (a theme header, the admin bar),
  // leaving out one that holds the popover itself.
  const topInset = (element: HTMLDialogElement): number => {
    let node = document.elementFromPoint?.(window.innerWidth / 2, 0) ?? null
    for (; node && node !== document.body; node = node.parentElement) {
      const { position } = getComputedStyle(node)
      if ((position === 'fixed' || position === 'sticky') && !node.contains(element))
        return Math.max(0, node.getBoundingClientRect().bottom)
    }
    return 0
  }
  // A popover under a search card near the bottom of the screen is scrolled fully into view. One
  // taller than the screen (a phone in landscape) shows its top, with the month titles and Prev/Next,
  // under any bar at the top of the page (PR 17).
  const revealPopover = (element: HTMLDialogElement) =>
    requestAnimationFrame(() => {
      const inset = topInset(element)
      element.style.scrollMarginTop = `${inset}px`
      element.scrollIntoView({
        block:
          element.getBoundingClientRect().height > window.innerHeight - inset ? 'start' : 'nearest',
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      })
    })
  /**
   * The picker keeps the way it was opened, while its layout follows the form's width. When a
   * rotated phone or a resized window moves the form across its breakpoint with the picker open,
   * reopen it as the layout now presents it: modal sheet or popover, one month or two. The picks
   * stay, and focus returns to the focused day when it was in the picker.
   */
  const syncDatePresentation = () => {
    const element = dateDialog()
    const current = state.calendars.search
    if (!element?.open || !current.open) return
    const presentation = datePresentation(element)
    if (presentation.modal !== datesModal) {
      const hadFocus = element.contains(document.activeElement)
      datesModal = presentation.modal
      switchingDates = true
      try {
        dialog.reopen(element, presentation.modal)
      } finally {
        switchingDates = false
      }
      // A sheet stays open after a check-out and only Apply closes it (PR 8): a popover's pending
      // close-on-answer must not close it.
      if (presentation.modal) closeOnDeparture = false
      if (!presentation.modal) revealPopover(element)
      if (hadFocus) current.focusPending = true
    }
    // A modal picker on a phone-sized screen is a sheet with its own Back entry, also when it was a
    // centred dialog until the screen narrowed.
    if (
      datesModal &&
      window.matchMedia('(max-width: 639px)').matches &&
      history.current()?.overlay !== 'dates'
    )
      history.push(state.view, 'dates')
    if (presentation.months !== current.visibleMonths) {
      current.visibleMonths = presentation.months
      current.firstMonth = visibleMonthFor(
        current.focusDate,
        current.firstMonth,
        presentation.months,
      )
      void loadMonths('search')
    }
  }
  const pick = (id: CalendarId, date: string) => {
    const current = state.calendars[id]
    clearedCheckOut[id] = 0
    const result = pickDate(current, date)
    // The search and page calendars write every pick to `draft`; there is no separate Apply step.
    if ((id === 'page' || id === 'search') && result) {
      state.draft = { ...state.draft, checkIn: current.checkIn, checkOut: current.checkOut }
      // A complete stay answers the "select your dates" notice whether or not the picker closes.
      if (canSearch(state.draft, today())) state.searchNotice = ''
      save()
    }
    if (id === 'search') closeOnDeparture = false
    if (id === 'room' && result) {
      cancelRoomPick()
      const stay = pickedStay()
      if (result === 'departure' && stay) void runRoomPick(stay)
    }
    if (result === 'arrival') {
      state.announcement = t(state, 'announceCheckIn', { date: dateShort(date, state.locale) })
      void loadDepartures(id)
    } else if (result === 'departure')
      state.announcement = t(state, 'announceDates', {
        from: dateShort(current.checkIn, state.locale),
        to: dateShort(date, state.locale),
      })
    const picker = id === 'search' && result === 'departure' ? dateDialog() : null
    if (picker && !datePresentation(picker).modal) {
      closeOnDeparture = true
      if (!current.checkingMinimum) closePickedDates()
    }
  }
  const syncPageCalendar = (fromResults = false) => {
    if (state.mode !== 'single') return
    const current = state.calendars.page
    const unavailable = fromResults && pageModel().unavailable
    const minimum = unavailable && emptyState().kind === 'minStay'
    const checkIn = unavailable && !minimum ? '' : state.draft.checkIn
    const checkOut = unavailable ? '' : state.draft.checkOut
    const firstMonth = (checkIn || state.draft.checkIn || today()).slice(0, 7)
    const reload = current.firstMonth !== firstMonth || !Object.keys(current.dates).length
    Object.assign(current, {
      typeId: state.typeIds[0]!,
      open: true,
      checkIn,
      checkOut,
      phase: checkIn ? 'checkOut' : 'checkIn',
      firstMonth,
      focusDate: checkIn || state.draft.checkIn || today(),
      departures: null,
      minNights: null,
    })
    if (reload) void loadMonths('page')
    if (checkIn) void loadDepartures('page')
    else {
      ++departures.page
      current.checkingMinimum = false
    }
  }
  const checkPageAvailability = () => {
    if (!canSearch(state.draft, today())) {
      openDates()
      return
    }
    clearTimeout(pageSearchTimer)
    pageSearchKey = stayKey(state.draft)
    void runSearch(state.draft, false)
  }
  const navigate = (delta: number) => {
    const id = calendarId()
    const current = state.calendars[id]
    const next = shiftMonth(current.firstMonth, delta)
    if (
      next < today().slice(0, 7) ||
      shiftMonth(next, current.visibleMonths - 1) > shiftMonth(today().slice(0, 7), 18)
    )
      return
    current.firstMonth = next
    current.focusDate = next === today().slice(0, 7) ? today() : `${next}-01`
    void loadMonths(id)
  }
  const definition = {
    state: {
      ...initialClientState(),
      hydrated: true,
      get confirmationView() {
        return confirmationModel()
      },
      get confirmationBadge() {
        return confirmationModel().badge ?? { label: '', tone: 'neutral', icon: '' }
      },
      get confirmationStatusIcons() {
        const icon = confirmationModel().icon
        return icon ? [icon] : []
      },
      get confirmationBadgeIcons() {
        const icon = confirmationModel().badge?.icon ?? ''
        return icon ? [icon] : []
      },
      get confirmationErrorMessage() {
        return state.confirmationError?.message ?? ''
      },
      get confirmationLoading() {
        return state.confirmation?.status === 'loading' && !state.confirmationError
      },
      get confirmationBusy() {
        return state.busy.confirmation || state.busy.recheck
      },
      get confirmationRetryDisabled() {
        return (
          state.busy.confirmation ||
          state.busy.recheck ||
          (state.confirmationError?.retryAt ?? 0) > state.now
        )
      },
      get confirmPayload() {
        const sent = state.sent?.idempotencyKey === state.idempotencyKey ? state.sent : null
        return buildConfirmPayload(
          state,
          sent
            ? {
                firstName: sent.firstName,
                lastName: sent.lastName,
                email: sent.email,
                phone: sent.phone,
              }
            : state.guest,
          sent?.specialRequests ?? state.specialRequests,
          sent ? (sent.idDocument ?? null) : undefined,
          sent ? (sent.fields ?? {}) : undefined,
        )
      },
      get submitBlocked() {
        return (
          !state.quote ||
          state.holdExpired ||
          state.roomSold ||
          state.busy.book ||
          state.busy.recheck
        )
      },
      get hasFieldErrors() {
        return firstInvalidField(state.fieldErrors) !== null
      },
      get showHoldExpired() {
        return state.holdExpired && !state.roomSold
      },
      get holdNoticeRole() {
        return state.holdExpired && holdAnnounce ? 'alert' : null
      },
      get roomSoldText() {
        return t(state, state.roomSoldHeld ? 'roomHeld' : 'roomSold')
      },
      get showRoomSold() {
        return state.roomSold
      },
      get showPriceChange() {
        return priceChangeShown()
      },
      get priceChangeMessage() {
        return priceChangeMessage()
      },
      get dueNowNotice() {
        return dueNowNotice()
      },
      get showBookingInProgress() {
        return state.bookingInProgress
      },
      get editStayDisabled() {
        return paymentInProgress() || state.busy.recheck
      },
      get changeRateDisabled() {
        return paymentInProgress() || state.busy.book || state.busy.recheck
      },
      get detailsErrorVisible() {
        return !!state.detailsError
      },
      get detailsErrorMessage() {
        return state.detailsError?.message ?? ''
      },
      get detailsRetryDisabled() {
        return state.busy.recheck || (state.detailsError?.retryAt ?? 0) > state.now
      },
      get hideSearch() {
        return !['search', 'results'].includes(state.view)
      },
      get showSearch() {
        return state.view === 'search'
      },
      get hideRoomPage() {
        return state.view !== 'room'
      },
      get showRoomPage() {
        return state.view === 'room'
      },
      get showResults() {
        return state.view === 'results'
      },
      get hideResults() {
        return state.view !== 'results'
      },
      get summary() {
        return detailsModel().summary
      },
      get summaryPhoto() {
        // WordPress 6.5 does not short-circuit directive paths through a null photo.
        const photo = detailsModel().summary.photo
        return {
          url: photo?.url ?? null,
          srcset: photo?.srcset ?? null,
          alt: photo?.alt ?? '',
          width: photo?.width ?? null,
          height: photo?.height ?? null,
        }
      },
      get checkInLine() {
        return detailsModel().checkInLine
      },
      get cancellationNotice() {
        return detailsModel().cancellationNotice
      },
      get noAccountNote() {
        return detailsModel().noAccountNote
      },
      get fieldError() {
        return state.fieldErrors[context().field ?? 'firstName'] ?? ''
      },
      get fieldInvalid() {
        return !!state.fieldErrors[context().field ?? 'firstName']
      },
      get fieldValue() {
        const field = context().field ?? 'firstName'
        return field === 'specialRequests'
          ? state.specialRequests
          : field === 'phone'
            ? state.phone.national
            : state.guest[field as keyof typeof state.guest]
      },
      get idDocumentCountries() {
        return showsCountries()
          ? idDocumentCountries(state.locale, state.idDocumentCountryCodes)
          : []
      },
      get idDocumentCountrySelected() {
        return context().country?.region === state.idDocument?.country
      },
      get phoneCountries() {
        return showsCountries() ? phoneCountries(state.locale) : []
      },
      get phoneCallingCode() {
        const code = phoneCountries(state.locale).find(
          (country) => country.region === state.phone.region,
        )?.callingCode
        return code ? `+${code}` : ''
      },
      get phoneCountrySelected() {
        return context().country?.region === state.phone.region
      },
      get bookErrorFor() {
        const visible = context().bookArea === state.bookErrorArea
        return {
          visible: visible && !!state.bookError,
          warning: visible && !!state.bookNotice,
          message: state.bookError?.message ?? '',
          notice: state.bookNotice,
          retryDisabled: state.busy.book || (state.bookError?.retryAt ?? 0) > state.now,
        }
      },
      get showDetails() {
        return state.view === 'details'
      },
      get hideDetails() {
        return state.view !== 'details'
      },
      get showConfirmation() {
        return state.view === 'confirmation'
      },
      get hideConfirmation() {
        return state.view !== 'confirmation'
      },
      get checkInLabel() {
        return dateLabel(selectedDates().checkIn)
      },
      get checkOutLabel() {
        return dateLabel(selectedDates().checkOut)
      },
      get guestsLabel() {
        return guestsLabel(state, state.draft.adults, state.draft.children, limits().children > 0)
      },
      get minimumStayWarning() {
        const response = state.results.response
        return (
          state.results.status !== 'loading' &&
          emptyState().kind === 'minStay' &&
          response?.check_in === state.draft.checkIn &&
          response?.check_out === state.draft.checkOut
        )
      },
      get hasNights() {
        const stay = selectedDates()
        return !!(stay.checkIn && stay.checkOut)
      },
      get nightsLabel() {
        const stay = selectedDates()
        return stay.checkIn && stay.checkOut
          ? plural(state, 'nights', nightsBetween(stay.checkIn, stay.checkOut))
          : ''
      },
      get canSearch() {
        return canSearch(state.draft, today())
      },
      get searchButtonLabel() {
        return t(state, state.view === 'results' ? 'update' : 'checkAvailability')
      },
      get searchCollapsed() {
        return state.view === 'results' && !state.searchExpanded
      },
      get searchSummaryDates() {
        const stay = summaryStay()
        return stay ? rangeShort(state, stay.checkIn, stay.checkOut, state.locale) : ''
      },
      get searchSummaryMeta() {
        const query = summaryStay()
        return query
          ? `${plural(state, 'nights', nightsBetween(query.checkIn, query.checkOut))} · ${guestsLabel(state, query.adults, query.children)}`
          : ''
      },
      get hasSearchNotice() {
        return !!state.searchNotice
      },
      get searchErrorVisible() {
        return !!state.searchError
      },
      get searchErrorText() {
        return state.searchError?.message ?? ''
      },
      get canRetrySearch() {
        return !state.busy.search && (state.searchError?.retryAt ?? 0) <= state.now
      },
      get resultsLoading() {
        return state.results.status === 'loading'
      },
      get resultsRowsVisible() {
        return !!state.results.response && state.results.status !== 'loading'
      },
      get resultsTitle() {
        return state.results.status === 'loading'
          ? t(state, 'resultsLoading')
          : (resultModel()?.title ?? t(state, 'errorAreaSearch'))
      },
      get resultsSubtitle() {
        if (state.results.response && state.results.status !== 'loading')
          return resultModel()?.subtitle ?? ''
        const query = state.query
        // Without prices it is not known yet whether taxes are included or added on top.
        return query
          ? t(state, 'resultsSubtitleStay', {
              nights: plural(state, 'nights', nightsBetween(query.checkIn, query.checkOut)),
              guests: guestsLabel(state, query.adults, query.children),
            })
          : ''
      },
      get availableRooms() {
        return resultModel()?.available ?? []
      },
      get unavailableRooms() {
        return resultModel()?.unavailable ?? []
      },
      get hiddenRoomsNotice() {
        // Delimit the translated placeholder before interpolation, so its position is locale-owned.
        const [prefix = '', names = '', suffix = ''] = (
          resultModel(true)?.hiddenNotice ?? ''
        ).split('\u0000')
        return { prefix, names, suffix }
      },
      get showHiddenRooms() {
        return !!resultModel()?.hiddenNotice
      },
      get showUnavailableGroup() {
        const model = resultModel()
        return !!model?.available.length && !!model?.unavailable.length
      },
      get showRoomsAt() {
        return emptyState().kind === 'soldOut'
      },
      get roomsAtTitle() {
        return resultModel()?.roomsAt ?? ''
      },
      get emptyState() {
        return emptyState()
      },
      get emptyStateIcons() {
        const icon = emptyState().iconHref
        return icon ? [icon] : []
      },
      get hasEmptyState() {
        return emptyState().kind !== 'none'
      },
      get emptyUsesGuests() {
        return emptyState().action === 'guests'
      },
      get showResultsHeader() {
        return state.results.status === 'loading' || emptyState().kind === 'none'
      },
      get showUnavailableRooms() {
        return (
          !!resultModel()?.unavailable.length && ['none', 'soldOut'].includes(emptyState().kind)
        )
      },
      get emptySoldOut() {
        return emptyState().kind === 'soldOut'
      },
      get emptyMinStay() {
        return emptyState().kind === 'minStay'
      },
      get emptyReason() {
        return !['none', 'soldOut', 'minStay'].includes(emptyState().kind)
      },
      get pageBeforeDates() {
        return pageModel().beforeDates
      },
      get pageHasDates() {
        return pageModel().hasDates
      },
      get pageAvailable() {
        return pageModel().available
      },
      get pageUnavailable() {
        return pageModel().unavailable
      },
      get pageLoading() {
        return pageModel().loading
      },
      get pagePriceLine() {
        return pageModel().priceLine
      },
      get pageDateLabel() {
        return pageModel().dateLabel
      },
      get pageDateSubline() {
        return pageModel().dateSubline
      },
      get pageStickyTitle() {
        return pageModel().stickyTitle
      },
      get pageStickySubline() {
        return pageModel().stickySubline
      },
      get pageStickyAction() {
        return pageModel().stickyAction
      },
      get pageBookLabel() {
        return pageModel().bookLabel
      },
      get pageStatusTitle() {
        return pageModel().statusTitle
      },
      get pageStatusText() {
        return pageModel().statusText
      },
      get pageStatusIcon() {
        return pageModel().statusIcon
      },
      // A one-item list: WordPress skips directives inside <svg> on the server, so the icon renders client-side.
      get pageStatusIcons() {
        const icon = pageModel().statusIcon
        return icon ? [icon] : []
      },
      get pageShowAllPhotos() {
        return pageModel().showAllPhotos
      },
      get pageGalleryPhotos() {
        return roomModel().photos.slice(0, 3)
      },
      get pageHasMosaic() {
        return roomModel().photos.length >= 3
      },
      get roomTitle() {
        return roomModel().title
      },
      get roomDescription() {
        return roomModel().description
      },
      get roomPhotos() {
        return roomModel().photos
      },
      get roomThumbnails() {
        return roomModel().thumbnails
      },
      get roomPhotoCounter() {
        return roomModel().photoCounter
      },
      get roomFacts() {
        return roomModel().facts
      },
      get roomAmenities() {
        return roomModel().amenities
      },
      get roomRates() {
        return roomModel().rates
      },
      get roomBreakdown() {
        return roomModel().breakdown
      },
      get roomTotal() {
        return roomModel().total
      },
      get roomTotalLabel() {
        return roomModel().totalLabel
      },
      get roomPaySplit() {
        return roomModel().paySplit
      },
      get bookLabel() {
        return roomModel().bookLabel
      },
      get roomCaption() {
        return roomModel().caption
      },
      get roomUnitsLine() {
        return roomModel().unitsLine
      },
      get roomUnavailableBadge() {
        return roomModel().unavailableBadge
      },
      get roomUnavailableLead() {
        return roomModel().unavailableLead
      },
      get roomUnavailableReason() {
        return roomModel().unavailableReason
      },
      get roomCheckInLine() {
        return roomModel().checkInLine
      },
      get roomCancellation() {
        if (state.mode === 'single' && !pageModel().available) return ''
        return roomModel().cancellation
      },
      get roomStickySubline() {
        return roomModel().stickySubline
      },
      get roomPick() {
        return roomModel().pick
      },
      get roomMainPhoto() {
        return roomModel().photo ?? { url: '', srcset: '', width: null, height: null, alt: '' }
      },
      get roomHasMainPhoto() {
        return !!roomModel().photo
      },
      get roomHasThumbnails() {
        return roomModel().photos.length > 1
      },
      get roomHasMultiplePhotos() {
        return roomModel().photos.length > 1
      },
      get roomDatesMode() {
        return state.room.mode === 'dates'
      },
      get roomRatesMode() {
        return state.room.mode === 'rates' && !state.roomJustBooked
      },
      get roomErrorVisible() {
        return !!state.roomError
      },
      get roomErrorMessage() {
        return state.roomError?.message ?? ''
      },
      get roomRetryDisabled() {
        return state.busy.pick || (state.roomError?.retryAt ?? 0) > state.now
      },
      get calendarLegend() {
        return t(state, calendarId() === 'room' ? 'legendNewDates' : 'legendYourDates')
      },
      get roomMinimumLegend() {
        if (!minimumLegendShown()) return ''
        return t(state, calendarId() === 'page' ? 'minStayLegend' : 'minNightsShort', {
          nights: plural(state, 'nights', calendar().minNights ?? 0),
        })
      },
      get showRoomMinimumLegend() {
        return minimumLegendShown()
      },
      get roomPhoto() {
        const photo = context().room?.photo
        return photo
          ? { ...photo, alt: photo.alt ?? '' }
          : { url: '', width: null, height: null, srcset: '', alt: '', caption: '' }
      },
      get roomHasPhoto() {
        return !!context().room?.photo
      },
      get datesOpen() {
        return state.calendars.search.open
      },
      get choosingCheckIn() {
        return state.calendars.search.open && state.calendars.search.phase === 'checkIn'
      },
      get choosingCheckOut() {
        return state.calendars.search.open && state.calendars.search.phase === 'checkOut'
      },
      get checkInEmpty() {
        return !selectedDates().checkIn
      },
      get checkOutEmpty() {
        return !selectedDates().checkOut
      },
      get showChildren() {
        return limits().children > 0
      },
      get canDecAdults() {
        return state.draft.adults > 1
      },
      get canIncAdults() {
        return (
          state.draft.adults < limits().adults &&
          state.draft.adults + state.draft.children < limits().total
        )
      },
      get guestsLimitNote() {
        return guestLimitNote(state, state.draft, limits())
      },
      get canDecChildren() {
        return state.draft.children > 0
      },
      get canIncChildren() {
        return (
          state.draft.children < limits().children &&
          state.draft.adults + state.draft.children < limits().total
        )
      },
      get months() {
        const current = calendar()
        if (!current.firstMonth) return []
        return Array.from({ length: current.visibleMonths }, (_, index) => ({
          ...monthGrid(
            shiftMonth(current.firstMonth, index),
            current,
            state,
            state.locale,
            state.startOfWeek,
          ),
          titleId: `amst-${calendarId()}-month-${index}`,
          first: index === 0,
          last: index === current.visibleMonths - 1,
        }))
      },
      get weekdayHeaders() {
        return weekdays(state.locale, state.startOfWeek)
      },
      get canGoPrev() {
        return calendar().firstMonth > today().slice(0, 7)
      },
      get canGoNext() {
        return (
          shiftMonth(calendar().firstMonth || today().slice(0, 7), calendar().visibleMonths) <=
          shiftMonth(today().slice(0, 7), 18)
        )
      },
      get isLoading() {
        return calendar().loading
      },
      get checkingMinimum() {
        return calendar().checkingMinimum
      },
      get hintVisible() {
        return minimumHintShown() || noDepartureShown()
      },
      get hintTitle() {
        if (noDepartureShown()) return t(state, 'noCheckOutTitle')
        if (!minimumHintShown()) return ''
        return t(state, 'minStayTitle', {
          nights: plural(state, 'nights', calendar().minNights ?? 0),
        })
      },
      get hint() {
        const current = calendar()
        if (noDepartureShown())
          return t(state, 'noCheckOutHint', { date: dateShort(current.checkIn, state.locale) })
        return minimumHintShown() && current.checkIn && current.minNights
          ? t(state, 'minStayHint', {
              date: dateShort(current.checkIn, state.locale),
              firstValid: dateShort(addDays(current.checkIn, current.minNights), state.locale),
            })
          : ''
      },
      get canApply() {
        return canApplyDates(calendar(), state.draft, today())
      },
      get footerText() {
        const current = calendar()
        if (!current.checkIn) return t(state, 'selectCheckIn')
        if (!current.checkOut)
          return t(state, 'selectCheckOutAfter', { date: dateShort(current.checkIn, state.locale) })
        return t(state, 'datesSelected', {
          from: dateShort(current.checkIn, state.locale),
          to: dateShort(current.checkOut, state.locale),
          nights: plural(state, 'nights', nightsBetween(current.checkIn, current.checkOut)),
        })
      },
      get errorFor() {
        const errors = state.errors[calendarId()]
        const error = errors.months ?? errors.departures
        return {
          visible: !!error,
          message: error?.message ?? '',
          retryDisabled: (error?.retryAt ?? 0) > state.now,
        }
      },
    },
    actions: {
      requote,
      startNewSearch: () => confirmationFlow?.startNewSearch(),
      payAgain: () => confirmationFlow?.payAgain(),
      chooseAnotherMethod: () => confirmationFlow?.chooseAnotherMethod(),
      checkConfirmation: () => confirmationFlow?.refresh(),
      retryConfirmation: () => confirmationFlow?.retry(),
      copyReference: () => confirmationFlow?.copyReference(),
      addToCalendar: () => confirmationFlow?.addToCalendar(),
      handleConfirmError,
      discardUnsentConfirm: () => {
        state.sent = null
        save()
      },
      bindConfirmation: (token: string) => {
        if (!state.quote || state.sent?.idempotencyKey !== state.idempotencyKey) return
        state.confirmedToken = token
        save()
      },
      recheck: () => {
        if (
          state.holdExpired &&
          !state.roomSold &&
          (state.detailsError?.retryAt ?? 0) <= Date.now()
        )
          return requote()
      },
      retryDetails: () => {
        if (!state.busy.recheck && (state.detailsError?.retryAt ?? 0) <= Date.now())
          return retryDetails?.()
      },
      seeAvailableRooms,
      validate,
      book,
      retryBook: () => {
        if (!state.busy.book && (state.bookError?.retryAt ?? 0) <= Date.now()) void retryBook?.()
      },
      editStay,
      changeRate,
      updateGuestField: (event: Event) => {
        const field = context().field
        const input = event.target as HTMLInputElement | HTMLTextAreaElement
        if (!field) return
        if (field === 'specialRequests') state.specialRequests = input.value
        else if (field === 'phone') {
          state.phone.national = input.value
          state.guest.phone = normalizePhone(state.phone.region, input.value).number
        } else state.guest[field as keyof typeof state.guest] = input.value
        delete state.fieldErrors[field]
      },
      updateIdDocumentField: (event: Event) => {
        const field = context().field
        if (!state.idDocument || !field) return
        const key =
          field === 'id_document_type'
            ? 'type'
            : field === 'id_document_number'
              ? 'number'
              : 'country'
        state.idDocument[key] = (event.target as HTMLInputElement).value
        delete state.fieldErrors[field]
      },
      updatePhoneRegion: (event: Event) => {
        state.phone.region = (event.target as HTMLSelectElement).value
        state.guest.phone = normalizePhone(state.phone.region, state.phone.national).number
        delete state.fieldErrors.phone
      },
      openSummary: () => showSummary(getElement().ref as HTMLElement | null, true),
      closeSummary: () => closeSummary(),
      cancelSummary: withSyncEvent((event: Event) => {
        event.preventDefault()
        closeSummary()
      }),
      summaryBackdrop: (event: MouseEvent) => {
        const element = summaryElement()
        if (!element || event.target !== element) return
        const bounds = element.getBoundingClientRect()
        if (
          event.clientX < bounds.left ||
          event.clientX > bounds.right ||
          event.clientY < bounds.top ||
          event.clientY > bounds.bottom
        )
          closeSummary()
      },
      checkPageAvailability,
      pagePrimary: () => {
        const page = pageModel()
        if (page.available) return book()
        // Chosen dates without an answer yet: search them now instead of reopening the picker.
        if (page.hasDates && !page.unavailable) {
          if (!state.busy.search) checkPageAvailability()
          return
        }
        openDates()
      },
      openGallery: () => {
        const element = galleryElement()
        if (!element || !roomModel().photos.length) return
        state.galleryOpen = true
        galleryDialog.open(
          element,
          getElement().ref as HTMLElement | null,
          true,
          element.querySelector('[data-amst-gallery-title]'),
        )
      },
      closeGallery: () => closeGallery(),
      cancelGallery: withSyncEvent((event: Event) => {
        event.preventDefault()
        closeGallery()
      }),
      galleryKeydown: withSyncEvent((event: KeyboardEvent) => {
        if (event.key === 'Tab') {
          const buttons = Array.from(
            galleryElement()?.querySelectorAll<HTMLButtonElement>('button:not(:disabled)') ?? [],
          )
          const first = buttons[0]
          const last = buttons.at(-1)
          const active = document.activeElement
          if (
            first &&
            last &&
            ((event.shiftKey &&
              (active === first || !buttons.includes(active as HTMLButtonElement))) ||
              (!event.shiftKey && active === last))
          ) {
            event.preventDefault()
            ;(event.shiftKey ? last : first).focus()
          }
          return
        }
        const count = roomModel().photos.length
        if (!count || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return
        event.preventDefault()
        state.room.photo = (state.room.photo + count + (event.key === 'ArrowLeft' ? -1 : 1)) % count
      }),
      openRoom: () => openRoom(),
      closeRoom: () => closeRoom(),
      cancelRoom: withSyncEvent((event: Event) => {
        event.preventDefault()
        closeRoom()
      }),
      selectRate: () => {
        const id = context().rate?.id
        if (
          !state.busy.book &&
          (state.room.open || (state.view === 'room' && pageModel().available)) &&
          state.room.mode === 'rates' &&
          roomModel().rates.some((rate) => rate.id === id)
        )
          state.room.ratePlanId = id!
      },
      usePickedDates,
      selectRoomPhoto: () => {
        const index = context().photo?.index
        if (index !== undefined && roomModel().photos.some((photo) => photo.index === index))
          state.room.photo = index
      },
      previousRoomPhoto: () => {
        const count = roomModel().photos.length
        if (count) state.room.photo = (state.room.photo + count - 1) % count
      },
      nextRoomPhoto: () => {
        const count = roomModel().photos.length
        if (count) state.room.photo = (state.room.photo + 1) % count
      },
      retryRoom: () => {
        if (!state.busy.pick && (state.roomError?.retryAt ?? 0) <= Date.now()) void retryRoom?.()
      },
      openDates: () => openDates(context().phase),
      closeDates: () => closeDates(),
      cancelDates: withSyncEvent((event: Event) => {
        event.preventDefault()
        closeDates()
      }),
      choosePhase: () => {
        state.calendars.search.phase =
          context().phase === 'checkOut' && state.calendars.search.checkIn ? 'checkOut' : 'checkIn'
      },
      pickDay: () => {
        const date = context().day?.date
        if (date) pick(calendarId(), date)
      },
      previousMonth: () => navigate(-1),
      nextMonth: () => navigate(1),
      clearDates: () => {
        const current = calendar()
        clearedCheckOut[calendarId()] = 0
        ++departures[calendarId()]
        delete state.errors[calendarId()].departures
        retries.delete(`${calendarId()}:departures`)
        Object.assign(current, {
          checkIn: '',
          checkOut: '',
          phase: 'checkIn',
          departures: null,
          minNights: null,
          checkingMinimum: false,
        })
        if (calendarId() === 'search') closeOnDeparture = false
        if (calendarId() === 'page' || calendarId() === 'search')
          state.draft = { ...state.draft, checkIn: '', checkOut: '' }
      },
      // The sheet and the small dialog keep a button that closes them; the popover has none.
      applyDates: () => {
        const current = calendar()
        const draft = { ...state.draft, checkIn: current.checkIn, checkOut: current.checkOut }
        if (!canApplyDates(current, state.draft, today())) return
        state.draft = draft
        save()
        closeDates({ applied: true })
      },
      submitSearch: () => {
        if (state.busy.search) return
        if (!canSearch(state.draft, today())) {
          state.searchNotice = t(state, 'selectStayDates')
          // A kept check-in without a check-out continues where the guest left the picker.
          openDates(
            state.draft.checkIn >= today() && !state.draft.checkOut ? 'checkOut' : 'checkIn',
          )
          return
        }
        void runSearch(state.draft)
      },
      retrySearch: () => {
        if (!state.busy.search && (state.searchError?.retryAt ?? 0) <= Date.now())
          void retrySearch?.()
      },
      editSearch: () => {
        state.searchExpanded = true
        requestAnimationFrame(() =>
          root?.querySelector<HTMLElement>('.amst-search__dates button')?.focus(),
        )
      },
      changeResultsDates: () => {
        state.searchExpanded = true
        requestAnimationFrame(() => openDates())
      },
      changeResultsGuests: () => {
        state.searchExpanded = true
        state.guestsOpen = true
        requestAnimationFrame(() =>
          (guestsOpener ?? visibleElement('[data-amst-guests-trigger]'))?.focus(),
        )
      },
      searchMinimumStay: () => {
        const checkOut = emptyState().suggestedCheckOut
        const response = state.results.response
        if (!checkOut || !response || state.busy.search) return
        state.draft = {
          checkIn: response.check_in,
          checkOut,
          adults: response.adults,
          children: response.children,
        }
        void runSearch(state.draft)
      },
      toggleGuests: () => {
        if (state.calendars.search.open && state.mode !== 'single') closeDates()
        guestsOpener = getElement().ref as HTMLElement | null
        state.guestsOpen = !state.guestsOpen
      },
      closeGuests,
      changeGuests: () => {
        const { guest, delta } = context()
        if (!guest || !delta) return
        const draft = { ...state.draft, [guest]: state.draft[guest] + delta }
        const bounded = clampGuests(draft, limits())
        if (bounded.adults === draft.adults && bounded.children === draft.children)
          state.draft = bounded
      },
      retry: () => {
        const id = calendarId()
        const request = state.errors[id].months ? 'months' : 'departures'
        const error = state.errors[id][request]
        if (error && error.retryAt <= Date.now()) {
          delete state.errors[id][request]
          void retries.get(`${id}:${request}`)?.()
        }
      },
      calendarKey: withSyncEvent((event: KeyboardEvent) => {
        const id = calendarId()
        const current = state.calendars[id]
        const date = context().day?.date || current.focusDate
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault()
          pick(id, date)
          return
        }
        const next = moveFocus(date, event.key, event.shiftKey, state.startOfWeek)
        if (!next) return
        event.preventDefault()
        const earliest = `${today().slice(0, 7)}-01`
        const bounded =
          next < earliest
            ? earliest
            : next > lastOfMonth(shiftMonth(today().slice(0, 7), 18))
              ? lastOfMonth(shiftMonth(today().slice(0, 7), 18))
              : next
        const first = visibleMonthFor(bounded, current.firstMonth, current.visibleMonths)
        const changed = first !== current.firstMonth
        current.firstMonth = first
        current.focusDate = bounded
        current.focusPending = true
        if (changed) void loadMonths(id)
      }),
    },
    callbacks: {
      init: () => {
        const element = getElement().ref as HTMLElement | null
        if (!element || root === element) return
        if (root) {
          element.hidden = true
          logWarning('Only one booking form per page is supported.')
          return
        }
        root = element
        bindSiteStorage(state.restUrl)
        recordKey = key()
        const initialConfirmation = takeFormConfirmation(payment())
        if (!initialConfirmation.resume) {
          clearForm(key())
          clearResume()
        }
        const seeded = {
          accommodationTypeId: state.accommodationTypeId,
          ratePlanId: state.ratePlanId,
          checkIn: state.checkIn || '',
          checkOut: state.checkOut || '',
          adults: state.adults ?? 2,
          children: state.children ?? 0,
          amountDueNowCents: 0,
          amountAtArrivalCents: 0,
          totalCents: 0,
          sessionToken: '',
          idempotencyKey: '',
        }
        state.returnPageUrl = returnPageUrl(window.location.href)
        api = createPublicClient({ restUrl: state.restUrl })
        availability = createAvailability(api, state.propertyId)
        const date = propertyToday(state.catalog.property.timezone)
        for (const current of Object.values(state.calendars)) {
          current.today = date
          current.firstMonth = date.slice(0, 7)
          current.focusDate = date
        }
        const restored = loadForm(key(), date)
        if (restored) {
          restoreCheckout(state, restored)
          payment().selectedMethod =
            restored.sent?.method ?? restored.selectedMethod ?? payment().selectedMethod
          if (restored.sent) payment().selectedMethod = restored.sent.method
          payment().confirmUnresolved = !!restored.sent
        }
        state.draft = clampGuests(restored?.draft ?? state.draft, limits())
        if (restored?.pastDates) state.searchNotice = t(state, 'datesInPast')
        history = createFormHistory((entry) => {
          closingRoomOverlay = false
          if (detailsAfterPop) {
            detailsAfterPop = false
            enterDetails()
            return
          }
          if (state.galleryOpen) closeGallery()
          if (state.summaryOpen) closeSummary(true)
          if (state.room.open) closeRoom({ fromHistory: true })
          if (state.calendars.search.open) closeDates({ fromHistory: true })
          if (state.guestsOpen) closeGuests()
          // Forward onto the summary sheet's entry shows the sheet again, so no entry stays without it.
          if (
            entry?.overlay === 'summary' &&
            entry.view === 'details' &&
            state.view === 'details' &&
            state.quote
          ) {
            showSummary(null, false)
            return
          }
          if (entry?.view === state.view) return
          if (state.view === 'confirmation' && confirmationFlow?.isFinal()) {
            confirmationFlow.startNewSearch()
            return
          }
          if (entry && !canVisit(entry.view, !!state.quote, confirmationFlow?.hasToken() ?? false))
            return
          if (entry?.view === 'confirmation') {
            void confirmationFlow?.enter()
            return
          }
          confirmationFlow?.stop()
          clearBookError()
          state.priceChange = null
          state.bookingInProgress = false
          if (entry?.view === 'details' && state.quote) {
            cancelSearch()
            state.view = 'details'
            state.announcement = t(state, 'completeBooking')
            preparePhone()
            save()
            focusView()
            return
          }
          if (
            (entry?.view === 'results' || entry?.view === 'room') &&
            state.query &&
            canSearch(state.query, today())
          ) {
            void runSearch(state.query, false)
            return
          }
          cancelSearch()
          state.view = modeView('search')
          state.searchExpanded = true
          if (entry?.view !== modeView('search')) history.replace(modeView('search'))
          save()
          focusView()
        })
        history.followView(() => state.view)
        if (restored?.query) state.query = clampGuests(restored.query, limits())
        const currentView = history.current()?.view
        const restoreView =
          currentView === 'search' || currentView === 'results' || currentView === 'room'
            ? currentView
            : restored?.view
        state.view = modeView(
          restoreView === 'details' && state.quote
            ? 'details'
            : restoreView === 'results' && state.query
              ? 'results'
              : 'search',
        )
        if (state.mode === 'single') {
          state.room.typeId = state.typeIds[0]!
          const selected =
            restored?.room?.typeId === state.room.typeId
              ? restored.room.ratePlanId
              : restored?.quote?.stay.accommodationTypeId === state.room.typeId
                ? restored.quote.stay.ratePlanId
                : null
          state.room.ratePlanId =
            Number.isInteger(selected) &&
            state.catalog.rate_plans.some((plan) => plan.id === selected)
              ? selected!
              : null
        }
        history.replace(state.view)
        confirmationFlow = createConfirmationFlow({
          state,
          api,
          payment,
          key,
          save,
          enterDetails,
          focus: focusView,
          root,
          initial: initialConfirmation,
          resetPayment: () => (store(PAYMENT_NAMESPACE) as PaymentStore).actions.resetBooking(),
          enterView: () => {
            cancelSearch()
            if (state.galleryOpen) closeGallery(false)
            if (state.room.open) closeRoom({ fromHistory: true, restoreFocus: false })
            if (state.summaryOpen) closeSummary(true, false)
            if (state.calendars.search.open) closeDates({ fromHistory: true, restoreFocus: false })
            state.guestsOpen = false
            state.view = 'confirmation'
            history.replace('confirmation')
          },
          clearCheckout: () => {
            clearTimeout(persistTimer)
            cancelSearch()
            Object.assign(state, seeded)
            state.quote = null
            state.sent = null
            state.confirmedToken = null
            state.query = null
            state.draft = clampGuests(
              {
                checkIn: seeded.checkIn,
                checkOut: seeded.checkOut,
                adults: seeded.adults,
                children: seeded.children,
              },
              limits(),
            )
            resetDraft = { ...state.draft }
            state.results = { status: 'idle', response: null }
            state.holdExpired = false
            state.roomSold = false
            state.roomSoldHeld = false
            state.priceChange = null
            state.bookingInProgress = false
            state.detailsError = null
            state.searchError = null
            state.searchNotice = ''
            // The live region must not repeat a step 05 message (e.g. "not found") on the new search.
            state.announcement = ''
            state.fieldErrors = {}
            clearBookError()
            state.room = initialClientState().room
            if (state.mode === 'single') {
              state.room.typeId = state.typeIds[0]!
              pageSearchKey = ''
              syncPageCalendar()
            }
            state.view = modeView('search')
            state.searchExpanded = false
            history.replace(modeView('search'))
            focusView()
          },
        })
        confirmationFlow.initialize()
        if (state.view === 'details') preparePhone()
        holdTimer = createHoldTimer({
          getQuote: () => state.quote,
          isExpired: () => state.holdExpired,
          isPaymentInProgress: paymentInProgress,
          expire: () => {
            holdAnnounce = true
            state.holdExpired = true
            state.announcement = t(state, 'holdExpired')
          },
        })
        holdTimer.watch()
        if (state.mode === 'single') syncPageCalendar()
        if (state.view === modeView('results') && state.query) {
          pageSearchKey = stayKey(state.query)
          void runSearch(state.query, false)
        }
        const outside = (event: Event) => {
          if (!(event.target instanceof Node)) return
          const picker = dateDialog()
          const bounds = picker?.getBoundingClientRect()
          const backdrop =
            event.target === picker &&
            event instanceof PointerEvent &&
            bounds &&
            (event.clientX < bounds.left ||
              event.clientX > bounds.right ||
              event.clientY < bounds.top ||
              event.clientY > bounds.bottom)
          if (
            state.calendars.search.open &&
            picker &&
            (!picker.contains(event.target) || backdrop) &&
            !(
              event.target instanceof Element &&
              event.target.closest('.amst-search__dates, [data-amst-page-dates]')
            )
          )
            closeDates({ restoreFocus: false })
          if (
            state.guestsOpen &&
            !(event.target instanceof Element && event.target.closest('.amst-search__guests'))
          )
            state.guestsOpen = false
        }
        document.addEventListener('pointerdown', outside)
        document.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            if (state.calendars.search.open) {
              event.preventDefault()
              closeDates()
            } else if (state.guestsOpen) {
              event.preventDefault()
              closeGuests()
            }
          }
        })
        document.addEventListener('focusin', (event) => {
          const picker = dateDialog()
          if (
            !switchingDates &&
            picker?.open &&
            !datePresentation(picker).modal &&
            event.target instanceof Node &&
            !picker.contains(event.target) &&
            !(
              event.target instanceof Element &&
              event.target.closest('.amst-search__dates, [data-amst-page-dates]')
            )
          )
            closeDates({ restoreFocus: false })
        })
        // The form's width decides the picker's presentation (container query), so watch the form;
        // the screen's width decides sheet or centred dialog, which a fixed-width form never reports.
        if (root) new ResizeObserver(syncDatePresentation).observe(root)
        window.matchMedia('(max-width: 639px)').addEventListener?.('change', syncDatePresentation)
      },
      initPageCalendar: () => {
        const element = getElement().ref as HTMLElement | null
        if (!element || state.mode !== 'single') return
        const resize = () => {
          const months =
            getComputedStyle(element).getPropertyValue('--amst-calendar-months').trim() === '1'
              ? 1
              : 2
          if (state.calendars.page.visibleMonths === months) return
          state.calendars.page.visibleMonths = months
          if (root) void loadMonths('page')
        }
        resize()
        const observer = new ResizeObserver(resize)
        observer.observe(element)
        return () => observer.disconnect()
      },
      watchPageSearch: () => {
        const draft = { ...state.draft }
        const view = state.view
        clearTimeout(pageSearchTimer)
        if (!root || state.mode !== 'single' || view !== 'room') return
        const next = stayKey(draft)
        if (next === pageSearchKey) return
        if (!sameStay(state.query, draft)) {
          cancelSearch()
          // A failed Book belongs to the stay it tried; Retry must never send it for other dates.
          clearBookError()
          pageSearchKey = ''
        }
        if (!canSearch(draft, today())) {
          pageSearchKey = ''
          return
        }
        pageSearchTimer = setTimeout(() => {
          if (state.view !== 'room') return
          pageSearchKey = next
          void runSearch(draft, false)
        }, 300)
      },
      watchPayment: () => {
        void payment().status
        void payment().verifying
        void payment().confirmationToken
        void payment().booking
        confirmationFlow?.watchPayment()
      },
      expireAnnouncement: () => expireAnnouncement(),
      watchHold: () => {
        void state.quote
        void state.holdExpired
        void payment().booking
        void payment().confirmUnresolved
        holdTimer?.watch()
      },
      persist: () => {
        // Read watched fields synchronously; persist the latest quote when the debounce fires.
        JSON.stringify([
          state.draft,
          state.room.typeId,
          state.room.ratePlanId,
          state.query,
          state.view,
          state.quote,
          state.idempotencyKey,
          state.sessionToken,
          state.guest,
          state.phone,
          state.specialRequests,
          state.idDocument,
          payment().selectedMethod,
          payment().status,
          state.sent,
          null,
          '',
        ])
        if (!root) return
        clearTimeout(persistTimer)
        persistTimer = setTimeout(() => save(), 250)
      },
      focusDay: () => {
        const current = calendar()
        if (current.focusPending && context().day?.date === current.focusDate) {
          const element = getElement().ref as HTMLElement | null
          if (element && current.open && !context().day?.blank) {
            element.focus()
            current.focusPending = false
          }
        }
      },
    },
  }
  const registered = store(CHECKOUT_NAMESPACE, definition)
  state = registered.state as unknown as FormState
  return registered
}
