import { computed, onScopeDispose, ref, shallowRef, watch } from 'vue'
import { AmMessage } from 'amelia-booking-ui'
import {
  apiErrorStatus,
  apiErrorData,
  createApiClient,
  createPropertiesHttpApi,
  propertyGeneralDetailsSchema,
  propertyPatchSchema,
  isValidGuestPhone,
} from '@ameliastay/shared'
import type { PropertyGeneralDetails } from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { useWindowSettingsStore } from '@admin/stores/global/windowSettingsStore'
import { mapApiFieldErrors } from '@admin/utils/global/utilApiFieldErrors'
import { generalChanges, generalDraft, generalValidation } from './propertyGeneralForm'
import type { GeneralErrors, GeneralField, PropertyGeneralDraft } from './propertyGeneralForm'

const label = (key: string) => translate('property.general.' + key)

export const usePropertyGeneral = (active: () => boolean) => {
  const api = createPropertiesHttpApi(createApiClient())
  const settings = useWindowSettingsStore()
  const propertyId = computed(() => settings.windowSettings.currentProperty?.id ?? 0)
  const saved = shallowRef<PropertyGeneralDetails | null>(null)
  const draft = ref(generalDraft())
  const loading = ref(false)
  const saving = ref(false)
  const loadError = ref(false)
  const saveError = ref('')
  const submitted = ref(false)
  const validationAttempt = ref(0)
  const touched = ref(new Set<GeneralField>())
  const serverErrors = ref<GeneralErrors>({})
  const phoneKey = ref(0)
  const phoneText = ref('')
  const phoneSeed = ref('')
  const phoneValid = ref(true)
  const baseline = computed(() => generalDraft(saved.value ?? undefined))
  const validation = computed(() =>
    generalValidation(draft.value, baseline.value, phoneText.value, phoneValid.value),
  )
  // Dirty means "Save would send something": the same delta the PATCH carries, plus typed
  // phone text that is not a valid number yet and so has no value to send.
  const dirty = computed(() => {
    if (!saved.value) return false
    const phoneTyped = phoneText.value.trim() !== ''
    return (
      Object.keys(generalChanges(draft.value, baseline.value, phoneTyped)).length > 0 ||
      (phoneTyped && !phoneValid.value)
    )
  })
  const errors = computed<GeneralErrors>(() => ({
    ...Object.fromEntries(
      Object.entries(validation.value)
        .filter(([field]) => submitted.value || touched.value.has(field as GeneralField))
        .map(([field, message]) => [field, label(message)]),
    ),
    ...serverErrors.value,
  }))
  const currencyChanged = computed(
    () => !!saved.value && draft.value.base_currency !== saved.value.base_currency,
  )
  const timezoneChanged = computed(
    () => !!saved.value?.has_bookings && draft.value.timezone !== saved.value.timezone,
  )

  onScopeDispose(() => {
    generation++
  })
  let generation = 0

  const resetFeedback = () => {
    submitted.value = false
    touched.value = new Set()
    serverErrors.value = {}
    saveError.value = ''
  }
  const resetPhone = (preserveInput = false) => {
    if (preserveInput && phoneText.value.trim() && !phoneValid.value) {
      draft.value.contact_phone = phoneText.value
    }
    phoneSeed.value = draft.value.contact_phone
    phoneText.value = ''
    phoneValid.value = isValidGuestPhone(draft.value.contact_phone)
    phoneKey.value++
  }
  const discard = () => {
    draft.value = { ...baseline.value }
    resetFeedback()
    resetPhone()
  }
  const update = <K extends GeneralField>(field: K, value: PropertyGeneralDraft[K]) => {
    draft.value[field] = value
    delete serverErrors.value[field]
    saveError.value = ''
  }
  const blur = (field: GeneralField) => touched.value.add(field)

  const load = async () => {
    const id = propertyId.value
    if (!id || loading.value || saving.value) return
    const request = ++generation
    loading.value = true
    loadError.value = false
    try {
      const response = propertyGeneralDetailsSchema.parse(await api.get(id))
      if (request !== generation) return
      saved.value = response
      discard()
    } catch {
      if (request === generation) loadError.value = true
    } finally {
      if (request === generation) loading.value = false
    }
  }
  const save = async () => {
    if (saving.value || loading.value || !saved.value) return
    submitted.value = true
    serverErrors.value = {}
    if (Object.keys(validation.value).length) {
      saveError.value = label('validationFailed')
      validationAttempt.value++
      AmMessage({ type: 'error', message: saveError.value })
      return
    }
    const sent = { ...draft.value }
    const sentPhoneText = phoneText.value
    const payload = propertyPatchSchema.parse(
      generalChanges(sent, baseline.value, sentPhoneText.trim() !== ''),
    )
    const request = generation
    saving.value = true
    saveError.value = ''
    try {
      const response = propertyGeneralDetailsSchema.parse(await api.patch(saved.value.id, payload))
      if (request !== generation) return
      const current = { ...draft.value }
      const returned = generalDraft(response)
      // Only replace fields which the user has not edited since pressing Save.
      for (const field of Object.keys(current) as GeneralField[]) {
        if (current[field] !== sent[field]) Object.assign(returned, { [field]: current[field] })
      }
      saved.value = response
      draft.value = returned
      settings.setCurrentProperty(response)
      resetFeedback()
      resetPhone(phoneText.value !== sentPhoneText)
      AmMessage({ type: 'success', message: label('saved') })
    } catch (caught) {
      if (request !== generation) return
      saveError.value = label('saveFailed')
      if (apiErrorStatus(caught) === 422) {
        const resolveField = (path: string) => {
          const field = path.replace(/^settings\./, '') as GeneralField
          return Object.hasOwn(draft.value, field) ? field : null
        }
        const mapped = mapApiFieldErrors(caught, resolveField)
        // Property exceptions also use { field } without a nested message.
        const apiField = apiErrorData(caught).field
        const fallback = typeof apiField === 'string' ? resolveField(apiField) : null
        const fields = new Set([
          ...Object.keys(mapped.fieldErrors),
          ...(fallback ? [fallback] : []),
        ])
        // A field the user has already corrected must not carry the error of its old value.
        serverErrors.value = Object.fromEntries(
          [...fields]
            .filter((field) => draft.value[field as GeneralField] === sent[field as GeneralField])
            .map((field) => [field, label('invalidField')]),
        )
      }
      AmMessage({ type: 'error', message: saveError.value })
    } finally {
      if (request === generation) saving.value = false
    }
  }
  watch(
    [propertyId, active],
    ([id, enabled], [previousId]) => {
      if (id !== previousId) {
        generation++
        loading.value = false
        loadError.value = false
        saved.value = null
        draft.value = generalDraft()
      }
      if (enabled && id && !saved.value && !loadError.value) void load()
    },
    { immediate: true },
  )
  return {
    propertyId,
    validationAttempt,
    saved,
    draft,
    baseline,
    loading,
    saving,
    loadError,
    saveError,
    dirty,
    errors,
    currencyChanged,
    timezoneChanged,
    phoneKey,
    phoneText,
    phoneSeed,
    phoneValid,
    update,
    blur,
    load,
    save,
    discard,
  }
}

export type PropertyGeneralState = ReturnType<typeof usePropertyGeneral>
