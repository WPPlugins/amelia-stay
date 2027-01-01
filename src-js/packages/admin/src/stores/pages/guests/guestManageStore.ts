import {
  createApiClient,
  createGuest,
  getGuest,
  guestMutationPayloadSchema,
  guestUpdatePayloadSchema,
  canDisplayGuestPhone,
  updateGuest,
} from '@ameliastay/shared'
import {
  emptyDocumentFields,
  documentInput,
  documentError,
  type DocumentFields,
} from '@admin/utils/guestIdDocument'
import type { Guest } from '@ameliastay/shared'
import type { FormInstance } from 'amelia-booking-ui'
import { translate } from '@admin/config/i18n'

export type GuestManageField =
  | keyof DocumentFields
  | 'first_name'
  | 'last_name'
  | 'email'
  | 'phone'
  | 'nationality_code'
  | 'language_code'
  | 'date_of_birth'
  | 'gender'
  | 'address_line1'
  | 'address_line2'
  | 'city'
  | 'postal_code'
  | 'residence_country_code'
  | 'notes'

export type GuestManageFormState = Record<GuestManageField, string>
export type GuestManageErrors = Partial<Record<GuestManageField, string>>

type ApiClientError = Error & {
  responseBody?: unknown
  status?: number
}

type ApiErrorEnvelope = {
  errors?: Array<{
    code?: string
    data?: {
      field?: string
      reason?: string
    }
  }>
}

type SafeErrorMeta = {
  code?: string
  errorType: string
  status?: number
}

const defaultFormState: GuestManageFormState = {
  ...emptyDocumentFields(),
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  nationality_code: '',
  language_code: '',
  date_of_birth: '',
  gender: '',
  address_line1: '',
  address_line2: '',
  city: '',
  postal_code: '',
  residence_country_code: '',
  notes: '',
}

const isApiClientError = (caught: unknown): caught is ApiClientError =>
  caught instanceof Error && 'status' in caught

const apiErrorEnvelope = (caught: ApiClientError): ApiErrorEnvelope | null =>
  typeof caught.responseBody === 'object' && caught.responseBody !== null
    ? (caught.responseBody as ApiErrorEnvelope)
    : null

const redactError = (caught: unknown): SafeErrorMeta => {
  const envelope = isApiClientError(caught) ? apiErrorEnvelope(caught) : null
  const firstError = envelope?.errors?.[0]

  return {
    ...(isApiClientError(caught) ? { status: caught.status } : {}),
    ...(firstError?.code ? { code: firstError.code } : {}),
    errorType: caught instanceof Error ? caught.name : typeof caught,
  }
}

const logSafeError = (message: string, caught: unknown) => {
  console.error(message, redactError(caught))
}

const nullableToFormValue = (value: string | null | undefined): string => value ?? ''

const mapGuestToFormState = (guest: Guest): GuestManageFormState => ({
  id_document_type: guest.id_document?.type ?? '',
  id_document_number: guest.id_document?.number ?? '',
  id_document_country: guest.id_document?.issuing_country_code ?? '',
  first_name: guest.first_name,
  last_name: guest.last_name,
  email: guest.email,
  phone: nullableToFormValue(guest.phone),
  nationality_code: nullableToFormValue(guest.nationality_code),
  language_code: nullableToFormValue(guest.language_code),
  date_of_birth: nullableToFormValue(guest.date_of_birth),
  gender: nullableToFormValue(guest.gender),
  address_line1: nullableToFormValue(guest.address_line1),
  address_line2: nullableToFormValue(guest.address_line2),
  city: nullableToFormValue(guest.city),
  postal_code: nullableToFormValue(guest.postal_code),
  residence_country_code: nullableToFormValue(guest.residence_country_code),
  notes: nullableToFormValue(guest.notes),
})

export const useGuestManageStore = defineStore('guestManage', () => {
  const form = ref<GuestManageFormState>({ ...defaultFormState })
  const errors = ref<GuestManageErrors>({})
  const guestFormRef = ref<FormInstance>()
  const currentGuest = ref<Guest | null>(null)
  const isLoadingFetch = shallowRef(false)
  const isLoadingSave = shallowRef(false)
  const error = shallowRef<string | null>(null)

  const documentDirty = computed(() => {
    const original = currentGuest.value ? mapGuestToFormState(currentGuest.value) : defaultFormState
    return (Object.keys(emptyDocumentFields()) as (keyof DocumentFields)[]).some(
      (key) => original[key] !== form.value[key],
    )
  })
  const isEdit = computed(() => typeof currentGuest.value?.id === 'number')
  const isUnchangedLegacyPhone = computed(() => {
    const original = currentGuest.value?.phone
    return Boolean(original && !canDisplayGuestPhone(original) && form.value.phone === original)
  })

  const resetGuest = () => {
    form.value = { ...defaultFormState }
    errors.value = {}
    currentGuest.value = null
    isLoadingFetch.value = false
    isLoadingSave.value = false
    error.value = null
  }

  const setFieldValue = (field: GuestManageField, value: string | null | undefined) => {
    form.value[field] = value ?? ''

    if (field.startsWith('id_document_')) {
      for (const key of Object.keys(emptyDocumentFields()) as (keyof DocumentFields)[])
        delete errors.value[key]
    }
    if (errors.value[field]) {
      errors.value = {
        ...errors.value,
        [field]: undefined,
      }
    }
  }

  const validateAllForms = async (): Promise<boolean> =>
    new Promise<boolean>((resolve) => {
      const issue = documentDirty.value && documentError(form.value)
      if (issue) {
        errors.value.id_document_number = translate('guests.idDocument.' + issue)
        resolve(false)
        return
      }
      if (!guestFormRef.value) {
        resolve(true)
        return
      }

      void guestFormRef.value.validate((valid: boolean) => resolve(valid))
    })

  const setApiError = (caught: unknown) => {
    const envelope = isApiClientError(caught) ? apiErrorEnvelope(caught) : null
    const firstError = envelope?.errors?.[0]

    if (
      isApiClientError(caught) &&
      (caught.status === 409 ||
        firstError?.code === 'ameliastay_guest_email_exists' ||
        firstError?.data?.field === 'email')
    ) {
      errors.value = {
        ...errors.value,
        email: translate('guests.manage.validation.emailTaken'),
      }
      error.value = translate('guests.manage.messages.emailTaken')
      return
    }

    const field = firstError?.data?.field
    const documentFields: Record<string, keyof DocumentFields> = {
      'id_document.type': 'id_document_type',
      'id_document.number': 'id_document_number',
      'id_document.issuing_country_code': 'id_document_country',
    }
    if (field?.startsWith('id_document.') && documentFields[field]) {
      const message = translate(
        'guests.idDocument.' + (firstError?.data?.reason === 'too_long' ? 'tooLong' : 'incomplete'),
      )
      errors.value[documentFields[field]] = message
      error.value = message
      return
    }
    if (field === 'first_name' || field === 'last_name') {
      const key =
        firstError?.data?.reason === 'too_long'
          ? 'nameTooLong'
          : field === 'first_name'
            ? 'firstNameRequired'
            : 'lastNameRequired'
      const message = translate(`guests.manage.validation.${key}`)
      errors.value = { ...errors.value, [field]: message }
      error.value = message
      return
    }

    const contactKeys: Record<string, string> = {
      phone: 'phoneInvalid',
      address_line1: 'addressTooLong',
      address_line2: 'addressTooLong',
    }
    if (field && contactKeys[field]) {
      const message = translate(`guests.manage.validation.${contactKeys[field]}`)
      errors.value = { ...errors.value, [field]: message }
      error.value = message
      return
    }

    error.value = translate('guests.manage.messages.saveFailed')
  }

  const fetchGuest = async (guestId: number) => {
    isLoadingFetch.value = true
    error.value = null

    try {
      const guest = await getGuest(createApiClient(), guestId)
      currentGuest.value = guest
      form.value = mapGuestToFormState(guest)
      errors.value = {}
    } catch (caught) {
      error.value = translate('guests.manage.messages.loadFailed')
      logSafeError('Guest load failed', caught)
      throw caught
    } finally {
      isLoadingFetch.value = false
    }
  }

  const saveGuest = async (): Promise<Guest | null> => {
    isLoadingSave.value = true
    error.value = null

    try {
      const { phone, ...rest } = form.value
      const details = {
        ...rest,
        ...(documentDirty.value ? { id_document: documentInput(form.value) } : {}),
      }
      const guest =
        typeof currentGuest.value?.id === 'number'
          ? await updateGuest(
              createApiClient(),
              currentGuest.value.id,
              guestUpdatePayloadSchema.parse(
                isUnchangedLegacyPhone.value ? details : { ...details, phone },
              ),
            )
          : await createGuest(
              createApiClient(),
              guestMutationPayloadSchema.parse({ ...details, phone }),
            )

      currentGuest.value = guest
      form.value = mapGuestToFormState(guest)
      errors.value = {}

      return guest
    } catch (caught) {
      setApiError(caught)
      logSafeError('Guest save failed', caught)
      throw caught
    } finally {
      isLoadingSave.value = false
    }
  }

  return {
    currentGuest,
    isUnchangedLegacyPhone,
    error,
    errors,
    fetchGuest,
    form,
    guestFormRef,
    isEdit,
    isLoadingFetch,
    isLoadingSave,
    resetGuest,
    saveGuest,
    setFieldValue,
    validateAllForms,
  }
})
