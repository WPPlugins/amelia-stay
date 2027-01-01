import { aiSetupErrorOf, createApiClient, createManualSetup } from '@ameliastay/shared'
import type { AiSetupPropertyType, AiSetupReceipt } from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { browserTimeZone, SUPPORTED_CURRENCIES } from '@admin/utils/pages/welcome/utilWelcomeForm'
import { timeZoneForCountry } from '@admin/utils/pages/welcome/utilWelcomeCountry'
import {
  MANUAL_LIMITS,
  MANUAL_STEPS,
  copyManualForm,
  createManualForm,
  createManualRoomType,
  firstStepWithServerError,
  isSingleUnit,
  isSuggestedRoomTypes,
  remainingServerErrors,
  serverFieldErrorsOf,
  suggestedRoomTypes,
  toManualSetupPayload,
  validateStep,
  type ManualFormDefaults,
  type ManualRoomTypeDefaults,
  type WelcomeManualField,
  type WelcomeManualForm,
  type WelcomeManualServerErrors,
  type WelcomeManualStep,
} from '@admin/views/welcome/manual/welcomeManualForm'
import {
  clearManualDraft,
  hasPendingHandOver,
  openManualDraft,
  saveManualDraft,
  type ManualDraftScope,
  type ManualDraftSource,
} from '@admin/views/welcome/manual/welcomeManualDraft'

/** What a form item shows under its control: the field's problem, when it has one. */
export interface WelcomeManualFieldInfo {
  showInfo: boolean
  infoText: string
  infoType: 'error'
}

/**
 * The manual setup wizard: the form across its steps, what each step refuses, the draft kept
 * between visits and the one save at the end (the plugin creates everything at once, so the
 * property exists only after the policy step). The shell moves between the step routes; the
 * store says which step comes next.
 */
export const useWelcomeManualStore = defineStore('welcomeManual', () => {
  const { getCountryOptions } = utilCountry()
  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  /** What the first room type is called before the owner names it. */
  const roomTypeNames = (): ManualRoomTypeDefaults => ({
    roomName: translate('welcome.manual.defaultRoomType'),
    wholePropertyName: translate('welcome.manual.defaultWholeProperty'),
  })

  /** What a fresh form starts with: the site's and the browser's suggestions. */
  const formDefaults = (): ManualFormDefaults => ({
    timezone: windowSettings.value.wordpress.timeZoneString,
    browserTimezone: browserTimeZone(),
    timeZoneCountries: windowSettings.value.timeZoneCountries,
    countryCurrencies: windowSettings.value.countryCurrencies,
    countryCodes: getCountryOptions().map((option) => option.value),
    siteName: windowSettings.value.wordpress.siteName,
    adminEmail: windowSettings.value.wordpress.adminEmail,
    roomTypeNames: roomTypeNames(),
  })

  /** The draft is the owner's on this site only. */
  const draftScope = (): ManualDraftScope => ({
    userId: windowSettings.value.currentUserId,
    siteUrl: window.ameliaStayAdmin?.restUrl,
  })

  const fresh = () => createManualForm(formDefaults())

  const form = ref<WelcomeManualForm>(fresh())
  const step = ref<WelcomeManualStep>('welcome')
  /** The steps the owner tried to leave: their errors show, and follow the form as it is fixed. */
  const attemptedSteps = ref<WelcomeManualStep[]>([])
  /** The form opened with what was typed earlier, or with the assistant's draft. */
  const draftSource = ref<ManualDraftSource | null>(null)
  const isOpened = ref(false)
  const isSaving = ref(false)
  const isAlreadySetUp = ref(false)
  const submitError = ref('')
  const receipt = ref<AiSetupReceipt | null>(null)
  /** What the server refused on the last save, by field, and the form as it was then. */
  const serverErrors = ref<WelcomeManualServerErrors>({})

  let refusedForm: WelcomeManualForm | null = null
  let hadServerFieldErrors = false

  const stepIndex = computed(() => MANUAL_STEPS.indexOf(step.value))
  const isFirstStep = computed(() => stepIndex.value <= 0)
  const isLastStep = computed(() => step.value === 'page')
  /** The policy step's Continue creates the property. */
  const isSubmitStep = computed(() => step.value === 'policy')
  const errors = computed(() => validateStep(step.value, form.value))
  const isDraftRestored = computed(() => draftSource.value !== null)
  const isFromAssistant = computed(() => draftSource.value === 'assistant')
  const singleUnit = computed(() => isSingleUnit(form.value))
  const canAddRoomType = computed(() => form.value.room_types.length < MANUAL_LIMITS.roomTypes)
  /** The steps done so far, for the indicator: everything before the current one. */
  const doneSteps = computed(() => MANUAL_STEPS.slice(0, Math.max(stepIndex.value, 0)))

  /**
   * What a field shows: its problem once the owner tried to leave the step, then as the form is
   * corrected; a field the form finds fine but the server refused shows the server's message
   * until the field is edited.
   */
  const infoFor = (field: WelcomeManualField): WelcomeManualFieldInfo => {
    const error = attemptedSteps.value.includes(step.value) ? errors.value[field] : undefined
    const infoText = error
      ? translate(error.key, error.params ?? {})
      : (serverErrors.value[field] ?? '')

    return { showInfo: !!infoText, infoText, infoType: 'error' }
  }

  /**
   * The form the page opens with: what was typed earlier, what "Continue manually" brought over
   * from the AI setup, or a fresh one. Done once per page load, and again when the assistant
   * hands a draft over after the form was already open (a typed draft still comes first).
   */
  const open = () => {
    if (isOpened.value && !hasPendingHandOver()) {
      return
    }

    isOpened.value = true

    const restored = openManualDraft(draftScope(), fresh(), {
      countryCodes: formDefaults().countryCodes,
    })

    if (restored) {
      form.value = restored.form
      draftSource.value = restored.source
      step.value = restored.step
    }
  }

  /** Apply location suggestions only when the owner picks a country, never on draft restore. */
  const setCountry = (countryCode: string) => {
    const property = form.value.property
    const currency = windowSettings.value.countryCurrencies?.[countryCode]

    property.country_code = countryCode
    property.timezone = timeZoneForCountry(
      countryCode,
      property.timezone,
      windowSettings.value.timeZoneCountries,
    )

    if (currency && SUPPORTED_CURRENCIES.includes(currency)) {
      property.currency = currency
    }
  }

  /** The step whose route the shell is on; a step past the draft's is fine, the draft follows. */
  const setStep = (next: WelcomeManualStep) => {
    step.value = next
  }

  /**
   * An edit to a refused field drops the server's error on it; once every refused field has been
   * edited, the submit error clears too. A non-field submit error clears when leaving the step.
   * What is typed is kept until the setup is done, so Back or a reload does not lose it.
   */
  watch(
    [form, step],
    ([, nextStep], [, prevStep]) => {
      if (refusedForm) {
        serverErrors.value = remainingServerErrors(serverErrors.value, refusedForm, form.value)

        if (hadServerFieldErrors && Object.keys(serverErrors.value).length === 0) {
          submitError.value = ''
          refusedForm = null
          hadServerFieldErrors = false
        }
      }

      if (nextStep !== prevStep && !hadServerFieldErrors) {
        submitError.value = ''
      }

      // A site set up meanwhile has no use for a draft: the one there was is already gone.
      if (!isAlreadySetUp.value && !receipt.value && isOpened.value) {
        saveManualDraft(draftScope(), form.value, fresh(), step.value)
      }
    },
    { deep: true },
  )

  /**
   * The kind of property. While the room types are still the suggested ones, they follow it: a
   * vacation rental is the whole place, a hotel starts with a standard room.
   */
  const setPropertyType = (type: AiSetupPropertyType) => {
    if (isSuggestedRoomTypes(form.value.room_types, roomTypeNames())) {
      form.value.room_types = suggestedRoomTypes(type, roomTypeNames())
    }

    form.value.property.type = type
  }

  /**
   * A room type's maximum guests. The guests in the base price follow it down: they can never be
   * more than the room holds.
   */
  const setMaxGuests = (index: number, value: number) => {
    const room = form.value.room_types[index]

    if (!room) {
      return
    }

    room.max_occupancy = value

    if (Number.isInteger(value) && value >= 1 && room.base_occupancy > value) {
      room.base_occupancy = value
    }
  }

  const addRoomType = () => {
    if (canAddRoomType.value) {
      form.value.room_types.push(createManualRoomType())
    }
  }

  /**
   * The server's errors are told apart by position: once a room type is removed they no longer
   * point at the row they were about, so those of the room types are dropped.
   */
  const removeRoomType = (index: number) => {
    if (form.value.room_types.length <= 1) {
      return
    }

    form.value.room_types.splice(index, 1)
    serverErrors.value = Object.fromEntries(
      Object.entries(serverErrors.value).filter(([field]) => !field.startsWith('room_types.')),
    )

    if (hadServerFieldErrors && Object.keys(serverErrors.value).length === 0) {
      submitError.value = ''
      refusedForm = null
      hadServerFieldErrors = false
    }
  }

  /** Drops the restored draft: the form as it is on a first visit, with nothing kept. */
  const startEmpty = () => {
    refusedForm = null
    hadServerFieldErrors = false
    form.value = fresh()
    clearManualDraft(draftScope())
    draftSource.value = null
    attemptedSteps.value = []
    submitError.value = ''
    serverErrors.value = {}
  }

  const submit = async (): Promise<boolean> => {
    submitError.value = ''
    serverErrors.value = {}
    refusedForm = null
    hadServerFieldErrors = false

    const payload = toManualSetupPayload(form.value)

    // Saved already (or set up elsewhere): a second save would not store these values.
    if (!payload || isSaving.value || receipt.value || isAlreadySetUp.value) {
      return false
    }

    isSaving.value = true

    // What was sent: a refusal is about these values, whatever was typed while it was on its way.
    const submitted = copyManualForm(form.value)

    try {
      const result = await createManualSetup(createApiClient(), payload)

      if (result.outcome === 'failed') {
        // Nothing was created: the draft stays, to try again.
        submitError.value = translate('welcome.receipt.failed.description')

        return false
      }

      receipt.value = result
      clearManualDraft(draftScope())

      return true
    } catch (caught) {
      const error = aiSetupErrorOf(caught)

      if (error.code === 'ALREADY_SET_UP') {
        // The site was set up meanwhile: the property exists, the page step works on it.
        isAlreadySetUp.value = true
        clearManualDraft(draftScope())

        return true
      }

      // A 422 names the fields (the message asks to correct them); any other refusal has none.
      // A field corrected while the request was on its way no longer holds the refused value.
      serverErrors.value = remainingServerErrors(serverFieldErrorsOf(error), submitted, form.value)
      hadServerFieldErrors = Object.keys(serverErrors.value).length > 0
      refusedForm = submitted
      submitError.value = error.message || translate('welcome.ai.somethingWrong')

      return false
    } finally {
      isSaving.value = false
    }
  }

  /**
   * Continue: the step after this one, or null when this one still has a problem (its errors
   * show from now on) or the save was refused. The policy step saves first; if the server
   * refuses fields on an earlier step, Continue jumps to the earliest step with an error so the
   * highlighted field is visible right away.
   */
  const next = async (): Promise<WelcomeManualStep | null> => {
    if (!attemptedSteps.value.includes(step.value)) {
      attemptedSteps.value.push(step.value)
    }

    if (Object.keys(errors.value).length) {
      return null
    }

    // The step Continue was pressed on: the route may change while the save is on its way.
    const from = stepIndex.value

    // The save needs every step: one left incomplete (an emptied form, a skipped step) is where
    // Continue goes instead, with its errors shown.
    const incomplete = isSubmitStep.value ? firstIncompleteStep() : null

    if (incomplete) {
      if (!attemptedSteps.value.includes(incomplete)) {
        attemptedSteps.value.push(incomplete)
      }

      return incomplete
    }

    if (isSubmitStep.value && !(await submit())) {
      const errorStep = firstStepWithServerError(serverErrors.value)

      return errorStep && errorStep !== step.value ? errorStep : null
    }

    return MANUAL_STEPS[from + 1] ?? null
  }

  /** The first step before this one whose fields still have a problem, or null. */
  const firstIncompleteStep = (): WelcomeManualStep | null =>
    MANUAL_STEPS.slice(0, stepIndex.value).find(
      (candidate) => Object.keys(validateStep(candidate, form.value)).length > 0,
    ) ?? null

  /** Back: the step before this one, or null on the first. */
  const previous = (): WelcomeManualStep | null =>
    isFirstStep.value ? null : (MANUAL_STEPS[stepIndex.value - 1] ?? null)

  return {
    setMaxGuests,
    form,
    step,
    stepIndex,
    doneSteps,
    isFirstStep,
    isLastStep,
    isSubmitStep,
    errors,
    isDraftRestored,
    isFromAssistant,
    isSaving,
    isAlreadySetUp,
    submitError,
    receipt,
    serverErrors,
    singleUnit,
    canAddRoomType,
    infoFor,
    open,
    setStep,
    setPropertyType,
    setCountry,
    addRoomType,
    removeRoomType,
    startEmpty,
    submit,
    next,
    previous,
  }
})
