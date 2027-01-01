import {
  apiErrorCode,
  apiErrorMessage,
  apiErrorStatus,
  createApiClient,
  getSquareSettings,
  updateSquareSettings,
  getSquareConnectUrl,
  getSquareLocations,
  disconnectSquare as disconnectSquareAccount,
  registerSquareApplePay,
  getBankTransferSettings,
  updateBankTransferSettings,
  getPaymentAtBooking,
} from '@ameliastay/shared'
import type {
  SquareSettings,
  SquareLocation,
  SquareDisconnectResult,
  BankTransferSettings,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { mapApiFieldErrors } from '@admin/utils/global/utilApiFieldErrors'
import { keepEdits, logSafeError } from './settingsStoreHelpers'

export type PaymentGateway = 'square' | 'bankTransfer'
export type PaymentsSaveOutcome =
  | 'unchanged'
  | {
      saved: PaymentGateway[]
      invalid: PaymentGateway[]
      failed: PaymentGateway[]
    }
type SquareForm = {
  enabled: boolean
  // Environment the next Connect asks for; the connected seller's environment is read-only.
  testMode: boolean
  locationId: string
}
type BankTransferForm = {
  enabled: boolean
  accountHolder: string
  bankName: string
  accountNumber: string
  deadlineDays: number
  deadlineBasis: BankTransferSettings['deadline_basis']
  instructions: string
}
type PaymentForms = {
  square: SquareForm
  bankTransfer: BankTransferForm
}
type PaymentErrors = {
  [Gateway in PaymentGateway]: Partial<Record<keyof PaymentForms[Gateway], string>>
}
const gatewayOrder: PaymentGateway[] = ['square', 'bankTransfer']
const fieldMaps = {
  square: { enabled: 'enabled', locationId: 'location_id' },
  bankTransfer: {
    enabled: 'enabled',
    accountHolder: 'account_holder',
    bankName: 'bank_name',
    accountNumber: 'account_number',
    deadlineDays: 'deadline_days',
    deadlineBasis: 'deadline_basis',
    instructions: 'instructions',
  },
} as const
const squareForm = (data: SquareSettings): SquareForm => ({
  enabled: data.enabled,
  testMode: data.mode === 'test',
  locationId: data.location_id ?? '',
})
const bankTransferForm = (data: BankTransferSettings): BankTransferForm => ({
  enabled: data.enabled,
  accountHolder: data.account_holder,
  bankName: data.bank_name,
  accountNumber: data.account_number,
  deadlineDays: data.deadline_days,
  deadlineBasis: data.deadline_basis,
  instructions: data.instructions,
})

export const useSettingsPaymentsStore = defineStore('settingsPayments', () => {
  const windowStore = useWindowSettingsStore()
  const forms = ref<PaymentForms>({
    square: { enabled: false, testMode: false, locationId: '' },
    bankTransfer: {
      enabled: false,
      accountHolder: '',
      bankName: '',
      accountNumber: '',
      deadlineDays: 7,
      deadlineBasis: 'after_booking',
      instructions: '',
    },
  })
  const saved = ref<{
    square: SquareSettings | null
    bankTransfer: BankTransferSettings | null
  }>({
    square: null,
    bankTransfer: null,
  })
  const errors = ref<PaymentErrors>({
    square: {},
    bankTransfer: {},
  })
  const gatewayErrors = ref<Record<PaymentGateway, string | null>>({
    square: null,
    bankTransfer: null,
  })
  const paymentAtBooking = shallowRef<{
    enabledMethods: string[]
    policyTakesPayment: boolean
  } | null>(null)
  const isLoaded = shallowRef(false)
  const isLoadingFetch = shallowRef(false)
  const loadError = shallowRef<string | null>(null)
  const isSaving = shallowRef(false)
  const isConnectingSquare = shallowRef(false)
  const isDisconnectingSquare = shallowRef(false)
  const squareLocations = shallowRef<SquareLocation[]>([])
  const isLoadingSquareLocations = shallowRef(false)
  const isRegisteringApplePay = shallowRef(false)
  const propertyId = computed(() => windowStore.windowSettings.currentProperty?.id ?? null)
  const squareConnected = computed(() => saved.value.square?.connected === true)
  const squareMode = computed(() => saved.value.square?.mode ?? null)
  const squareLiveAvailable = computed(() => saved.value.square?.live_available !== false)
  const squareSandboxAvailable = computed(() => saved.value.square?.sandbox_available !== false)
  // Square charges only in the location's currency, which must be the property currency.
  const squareCurrencyMismatch = computed(() => {
    const square = saved.value.square
    if (!square?.connected) return false
    const chosen = squareLocations.value.find(
      (location) => location.id === forms.value.square.locationId,
    )
    const currency = chosen?.currency ?? square.location_currency
    return currency !== null && currency !== square.currency
  })
  const noPaymentGateways = computed<Exclude<PaymentGateway, 'bankTransfer'> | 'several' | null>(
    () => {
      const status = paymentAtBooking.value
      if (!status || status.policyTakesPayment) return null
      const online = gatewayOrder.filter(
        (method) => method !== 'bankTransfer' && status.enabledMethods.includes(method),
      ) as Exclude<PaymentGateway, 'bankTransfer'>[]
      if (online.length > 1) return 'several'
      return online[0] ?? null
    },
  )
  const canSave = computed(() => !isSaving.value)
  const changedGateways = computed(() =>
    gatewayOrder.filter((gateway) => {
      const baseline: Record<string, unknown> | null = saved.value[gateway]
      if (!baseline) return false
      // Square has no switch: the location alone decides whether it takes payments.
      if (gateway === 'square')
        return forms.value.square.locationId !== (baseline.location_id ?? '')
      if (!forms.value[gateway].enabled) return baseline.enabled === true
      const form: Record<string, unknown> = forms.value[gateway]
      return Object.entries(fieldMaps[gateway]).some(([key, apiKey]) => {
        return !Object.is(form[key], baseline[apiKey])
      })
    }),
  )

  const refreshPaymentAtBooking = async (id: number) => {
    try {
      const status = await getPaymentAtBooking(createApiClient(), id)
      paymentAtBooking.value = {
        enabledMethods: status.enabled_methods,
        policyTakesPayment: status.policy_takes_payment_at_booking,
      }
    } catch (caught) {
      logSafeError('Payment at booking status load failed', caught)
    }
  }
  const load = async () => {
    const id = propertyId.value
    if (id === null || isLoadingFetch.value) return
    isLoadingFetch.value = true
    loadError.value = null
    try {
      const client = createApiClient()
      const [square, bankTransfer, ,] = await Promise.all([
        getSquareSettings(client, id),
        getBankTransferSettings(client, id),
        refreshPaymentAtBooking(id),
      ])
      saved.value = {
        square,
        bankTransfer,
      }
      forms.value = {
        square: squareForm(square),
        bankTransfer: bankTransferForm(bankTransfer),
      }
      errors.value = {
        square: {},
        bankTransfer: {},
      }
      gatewayErrors.value = {
        square: null,
        bankTransfer: null,
      }
      isLoaded.value = true
      squareLocations.value = []
      if (square.connected) void loadSquareLocations(id)
    } catch (caught) {
      loadError.value = translate('settings.loadFailed')
      logSafeError('Payment settings load failed', caught)
    } finally {
      isLoadingFetch.value = false
    }
  }
  const setField = <Gateway extends PaymentGateway, Key extends keyof PaymentForms[Gateway]>(
    gateway: Gateway,
    key: Key,
    value: PaymentForms[Gateway][Key],
  ) => {
    forms.value[gateway][key] = value
    Reflect.deleteProperty(errors.value[gateway], key)
    gatewayErrors.value[gateway] = null
  }
  // Locations are read from Square, so they load apart from the settings and may fail alone.
  const loadSquareLocations = async (id: number) => {
    isLoadingSquareLocations.value = true
    try {
      squareLocations.value = await getSquareLocations(createApiClient(), id)
    } catch (caught) {
      gatewayErrors.value.square = translate('settings.payments.square.locationsFailed')
      logSafeError('Square locations load failed', caught)
    } finally {
      isLoadingSquareLocations.value = false
    }
  }
  const saveSquare = async (id: number) => {
    const sent = { ...forms.value.square }
    // The server switches Square on when the location charges in the property currency.
    const response = await updateSquareSettings(createApiClient(), id, {
      location_id: sent.locationId,
    })
    saved.value.square = response
    // A location chosen while the request was out stays as the next change.
    forms.value.square = keepEdits(
      { ...squareForm(response), testMode: sent.testMode },
      sent,
      forms.value.square,
    )
  }
  // Leaves the page for the middleware; the admin comes back to #/payments with the outcome.
  const connectSquare = async () => {
    const id = propertyId.value
    if (id === null || isConnectingSquare.value) return
    isConnectingSquare.value = true
    gatewayErrors.value.square = null
    try {
      window.location.href = await getSquareConnectUrl(
        createApiClient(),
        id,
        forms.value.square.testMode,
      )
    } catch (caught) {
      isConnectingSquare.value = false
      // The server says what to do when the site has no HTTPS.
      gatewayErrors.value.square =
        (apiErrorCode(caught) === 'ameliastay_square_https_required' && apiErrorMessage(caught)) ||
        translate('settings.payments.square.connectFailed')
      logSafeError('Square connect start failed', caught)
    }
  }
  // Square and Apple check the domain again; the result replaces the saved status.
  const registerApplePay = async () => {
    const id = propertyId.value
    if (id === null || isRegisteringApplePay.value || !saved.value.square) return
    isRegisteringApplePay.value = true
    gatewayErrors.value.square = null
    try {
      const status = await registerSquareApplePay(createApiClient(), id)
      saved.value.square = { ...saved.value.square, apple_pay: status }
    } catch (caught) {
      gatewayErrors.value.square = translate('settings.payments.square.applePayFailed')
      logSafeError('Square Apple Pay registration failed', caught)
    } finally {
      isRegisteringApplePay.value = false
    }
  }
  const resetSquareConnecting = () => {
    isConnectingSquare.value = false
  }
  const disconnectSquare = async (): Promise<SquareDisconnectResult['disconnect'] | null> => {
    const id = propertyId.value
    if (id === null || isDisconnectingSquare.value) return null
    isDisconnectingSquare.value = true
    gatewayErrors.value.square = null
    try {
      const { disconnect, ...settings } = await disconnectSquareAccount(createApiClient(), id)
      saved.value.square = settings
      forms.value.square = { ...squareForm(settings), testMode: forms.value.square.testMode }
      errors.value.square = {}
      squareLocations.value = []
      await refreshPaymentAtBooking(id)
      return disconnect
    } catch (caught) {
      gatewayErrors.value.square = translate('settings.payments.square.disconnectFailed')
      logSafeError('Square disconnect failed', caught)
      return null
    } finally {
      isDisconnectingSquare.value = false
    }
  }
  const saveBankTransfer = async (id: number) => {
    const sent = { ...forms.value.bankTransfer }
    const response = await updateBankTransferSettings(
      createApiClient(),
      id,
      sent.enabled
        ? {
            enabled: true,
            account_holder: sent.accountHolder,
            bank_name: sent.bankName,
            account_number: sent.accountNumber,
            deadline_days: sent.deadlineDays,
            deadline_basis: sent.deadlineBasis,
            instructions: sent.instructions,
          }
        : { enabled: false },
    )
    saved.value.bankTransfer = response
    forms.value.bankTransfer = sent.enabled
      ? keepEdits(bankTransferForm(response), sent, forms.value.bankTransfer)
      : bankTransferForm(response)
  }
  const save = async (): Promise<PaymentsSaveOutcome | undefined> => {
    const id = propertyId.value
    if (!canSave.value || id === null || !isLoaded.value) return
    const changed = [...changedGateways.value]
    if (changed.length === 0) return 'unchanged'
    isSaving.value = true
    const outcome = {
      saved: [] as PaymentGateway[],
      invalid: [] as PaymentGateway[],
      failed: [] as PaymentGateway[],
    }
    const saveGateway = {
      square: saveSquare,
      bankTransfer: saveBankTransfer,
    }
    for (const gateway of changed) {
      errors.value[gateway] = {}
      gatewayErrors.value[gateway] = null
    }
    try {
      // All endpoints write the same property row, so these requests must stay sequential.
      for (const gateway of changed) {
        try {
          const write = saveGateway[gateway]
          await write(id)
          outcome.saved.push(gateway)
        } catch (caught) {
          if (apiErrorStatus(caught) === 422) {
            const mapped = mapApiFieldErrors(
              caught,
              (apiKey) =>
                Object.entries(fieldMaps[gateway]).find(([, value]) => value === apiKey)?.[0] ??
                null,
            )
            errors.value[gateway] = mapped.fieldErrors
            gatewayErrors.value[gateway] =
              mapped.unmapped.map((error) => error.message).join(' ') || null
            if (Object.keys(mapped.fieldErrors).length === 0 && !gatewayErrors.value[gateway]) {
              gatewayErrors.value[gateway] = translate('settings.payments.gatewayNotSaved')
            }
            outcome.invalid.push(gateway)
          } else {
            gatewayErrors.value[gateway] = translate('settings.payments.gatewayNotSaved')
            logSafeError('Payment settings save failed', caught)
            outcome.failed.push(gateway)
          }
        }
      }
      if (outcome.saved.length > 0) await refreshPaymentAtBooking(id)
      return outcome
    } finally {
      isSaving.value = false
    }
  }

  return {
    forms,
    saved,
    errors,
    gatewayErrors,
    paymentAtBooking,
    isLoaded,
    isLoadingFetch,
    loadError,
    isSaving,
    isConnectingSquare,
    isDisconnectingSquare,
    squareLocations,
    isLoadingSquareLocations,
    isRegisteringApplePay,
    propertyId,
    changedGateways,
    squareConnected,
    squareMode,
    squareLiveAvailable,
    squareSandboxAvailable,
    squareCurrencyMismatch,
    noPaymentGateways,
    canSave,
    load,
    setField,
    connectSquare,
    resetSquareConnecting,
    registerApplePay,
    disconnectSquare,
    save,
  }
})
