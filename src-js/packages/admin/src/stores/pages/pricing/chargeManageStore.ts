import { defineStore } from 'pinia'
import { computed, ref, shallowRef } from 'vue'
import {
  createApiClient,
  createChargeRule,
  getChargeRule,
  updateChargeRule,
} from '@ameliastay/shared'
import type {
  ChargeRule,
  ChargeRuleMutationPayload,
  ChargeType,
  ChargeKind,
  PercentageBase,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { useFieldFeedback } from '@admin/composables/useFieldFeedback'
import { tabsWithErrors } from '@admin/utils/global/utilFormTabErrors'
import {
  chargeDateFields,
  chargeFormErrors,
  chargeManageTabs,
  parsePositiveInteger,
} from './chargeManageValidation'
import type { ChargeManageField } from './chargeManageValidation'
import { useChargeStore } from './chargeStore'

export interface ChargeManageFormState {
  internalName: string
  publicTitle: string
  code: string
  kind: ChargeKind
  chargeType: ChargeType
  percentageBase: PercentageBase
  amount: string
  adultAmount: string
  childAmount: string
  isActive: boolean
  isInclusive: boolean
  isCompound: boolean
  appliesToAdults: boolean
  appliesToChildren: boolean
  appliesToAllAccommodationTypes: boolean
  accommodationTypeIds: number[]
  startsAt: string
  endsAt: string
  maxNightsEnabled: boolean
  maxNightsCharged: string
  exemptionEnabled: boolean
  exemptionMinNights: string
}

export interface ChargeManageErrors {
  internalName: string
  publicTitle: string
  amount: string
  adultAmount: string
  childAmount: string
  startsAt: string
  endsAt: string
  maxNightsCharged: string
  exemptionMinNights: string
}

const emptyForm = (): ChargeManageFormState => ({
  internalName: '',
  publicTitle: '',
  code: '',
  kind: 'tax',
  chargeType: 'percentage_of_accommodation',
  percentageBase: 'gross_accommodation',
  amount: '10',
  adultAmount: '2',
  childAmount: '0',
  isActive: true,
  isInclusive: false,
  isCompound: false,
  appliesToAdults: true,
  appliesToChildren: false,
  appliesToAllAccommodationTypes: true,
  accommodationTypeIds: [],
  startsAt: '',
  endsAt: '',
  maxNightsEnabled: false,
  maxNightsCharged: '',
  exemptionEnabled: false,
  exemptionMinNights: '',
})

const emptyErrors = (): ChargeManageErrors => ({
  internalName: '',
  publicTitle: '',
  amount: '',
  adultAmount: '',
  childAmount: '',
  startsAt: '',
  endsAt: '',
  maxNightsCharged: '',
  exemptionMinNights: '',
})

const chargeRuleToFormState = (chargeRule: ChargeRule): ChargeManageFormState => ({
  internalName: chargeRule.internal_name,
  publicTitle: chargeRule.public_title,
  code: chargeRule.code ?? '',
  kind: chargeRule.kind,
  chargeType: chargeRule.charge_type,
  percentageBase: chargeRule.percentage_base,
  amount:
    chargeRule.charge_type === 'percentage_of_accommodation'
      ? String(Number(chargeRule.rate_percent ?? '0'))
      : String((chargeRule.amount_cents ?? 0) / 100),
  adultAmount: String((chargeRule.adult_amount_cents ?? 0) / 100),
  childAmount: String((chargeRule.child_amount_cents ?? 0) / 100),
  isActive: chargeRule.is_active,
  isInclusive: chargeRule.is_inclusive,
  isCompound: chargeRule.is_compound,
  appliesToAdults: chargeRule.applies_to_adults,
  appliesToChildren: chargeRule.applies_to_children,
  appliesToAllAccommodationTypes: chargeRule.applies_to_all_accommodation_types,
  accommodationTypeIds: chargeRule.accommodation_type_ids,
  startsAt: chargeRule.starts_at ?? '',
  endsAt: chargeRule.ends_at ?? '',
  maxNightsEnabled: chargeRule.max_nights_charged !== null,
  maxNightsCharged:
    chargeRule.max_nights_charged === null ? '' : String(chargeRule.max_nights_charged),
  exemptionEnabled: chargeRule.exemption_min_nights !== null,
  exemptionMinNights:
    chargeRule.exemption_min_nights === null ? '' : String(chargeRule.exemption_min_nights),
})

export const useChargeManageStore = defineStore('pricingChargeManage', () => {
  const form = ref<ChargeManageFormState>(emptyForm())
  const currentCharge = ref<ChargeRule | null>(null)
  const isLoadingFetch = shallowRef(false)
  const isLoadingSave = shallowRef(false)
  const error = shallowRef<string | null>(null)

  const chargeStore = useChargeStore()

  const isEdit = computed(() => typeof currentCharge.value?.id === 'number')

  const validationErrors = computed(() => chargeFormErrors(form.value))
  const feedback = useFieldFeedback(validationErrors, [chargeDateFields])
  // A rule shows once its field was touched or Save was pressed, and then follows the value.
  const errors = computed<ChargeManageErrors>(() => ({
    ...emptyErrors(),
    ...feedback.visibleErrors.value,
  }))
  const invalidTabs = computed(() => tabsWithErrors(chargeManageTabs, feedback.visibleErrors.value))

  // Bumped by every reset, so a response for a form that was closed or replaced is dropped.
  let formGeneration = 0

  const resetCharge = () => {
    formGeneration += 1
    form.value = emptyForm()
    feedback.reset()
    currentCharge.value = null
    isLoadingFetch.value = false
    isLoadingSave.value = false
    error.value = null
  }

  const setFieldValue = <Field extends keyof ChargeManageFormState>(
    field: Field,
    value: ChargeManageFormState[Field],
  ) => {
    form.value[field] = value
  }

  /** Reveal a field's rules: blur, or a control without a typing phase changed it. */
  const touchField = (field: ChargeManageField) => {
    feedback.touch(field)
  }

  /** Hide a field's rules while typed text is not committed; blur reveals them again. */
  const holdField = (field: ChargeManageField) => {
    feedback.hold(field)
  }

  /** Reveal every rule and report whether the form can be saved. */
  const validateAllForms = (): boolean => feedback.submit()

  const buildPayload = (): ChargeRuleMutationPayload => {
    const amount = Number(form.value.amount)
    const adultAmount = Number(form.value.adultAmount)
    const childAmount = Number(form.value.childAmount)
    const isPercentage = form.value.chargeType === 'percentage_of_accommodation'
    const isPerPerson = ['flat_per_person', 'flat_per_person_per_night'].includes(
      form.value.chargeType,
    )

    return {
      kind: form.value.kind,
      internal_name: form.value.internalName.trim(),
      public_title: form.value.publicTitle.trim(),
      code: form.value.code.trim() || null,
      charge_type: form.value.chargeType,
      percentage_base:
        form.value.kind === 'tax' && isPercentage && !form.value.isInclusive
          ? form.value.percentageBase
          : 'gross_accommodation',
      rate_percent: isPercentage ? amount.toFixed(6) : null,
      amount_cents: !isPercentage && !isPerPerson ? Math.round(amount * 100) : null,
      adult_amount_cents: isPerPerson ? Math.round(adultAmount * 100) : null,
      child_amount_cents: isPerPerson ? Math.round(childAmount * 100) : null,
      is_inclusive: form.value.kind === 'tax' && isPercentage ? form.value.isInclusive : false,
      is_compound:
        form.value.kind === 'tax' && isPercentage && !form.value.isInclusive
          ? form.value.isCompound
          : false,
      applies_to_adults: isPerPerson ? form.value.appliesToAdults : true,
      applies_to_children: isPerPerson ? form.value.appliesToChildren : false,
      applies_to_all_accommodation_types: form.value.appliesToAllAccommodationTypes,
      accommodation_type_ids: !form.value.appliesToAllAccommodationTypes
        ? form.value.accommodationTypeIds
        : [],
      starts_at: form.value.startsAt || null,
      ends_at: form.value.endsAt || null,
      max_nights_charged: form.value.maxNightsEnabled
        ? parsePositiveInteger(form.value.maxNightsCharged)
        : null,
      exemption_min_nights: form.value.exemptionEnabled
        ? parsePositiveInteger(form.value.exemptionMinNights)
        : null,
      is_active: form.value.isActive,
    }
  }

  const fetchCharge = async (chargeRuleId: number) => {
    const fetchGeneration = formGeneration
    const isCurrent = () => fetchGeneration === formGeneration

    isLoadingFetch.value = true
    error.value = null

    try {
      const propertyId = chargeStore.currentPropertyId
      if (!propertyId) {
        throw new Error(translate('pricing.tax.validation.propertyRequired'))
      }

      const chargeRule = await getChargeRule(createApiClient(), propertyId, chargeRuleId)

      if (!isCurrent()) {
        return
      }

      currentCharge.value = chargeRule
      form.value = chargeRuleToFormState(chargeRule)
      feedback.reset()
    } catch (caught) {
      if (!isCurrent()) {
        return
      }

      error.value = translate('pricing.tax.messages.loadSingleFailed')
      console.error(caught)
      throw caught
    } finally {
      if (isCurrent()) {
        isLoadingFetch.value = false
      }
    }
  }

  const saveCharge = async (): Promise<ChargeRule | null> => {
    if (!validateAllForms()) {
      error.value = Object.values(errors.value).find(Boolean) || null
      return null
    }

    const saveGeneration = formGeneration
    const isCurrent = () => saveGeneration === formGeneration

    isLoadingSave.value = true
    error.value = null

    try {
      const propertyId = chargeStore.currentPropertyId
      if (!propertyId) {
        throw new Error(translate('pricing.tax.validation.propertyRequired'))
      }

      const payload = buildPayload()
      const chargeRule =
        typeof currentCharge.value?.id === 'number'
          ? await updateChargeRule(createApiClient(), propertyId, currentCharge.value.id, payload)
          : await createChargeRule(createApiClient(), propertyId, payload)

      chargeStore.syncChargeRule(chargeRule)

      // Saved, but the form it came from was closed or replaced meanwhile.
      if (!isCurrent()) {
        return chargeRule
      }

      currentCharge.value = chargeRule
      form.value = chargeRuleToFormState(chargeRule)
      feedback.reset()

      return chargeRule
    } catch (caught) {
      if (isCurrent()) {
        error.value = translate('pricing.tax.messages.saveFailed')
      }

      console.error(caught)
      throw caught
    } finally {
      if (isCurrent()) {
        isLoadingSave.value = false
      }
    }
  }

  return {
    currentCharge,
    error,
    errors,
    fetchCharge,
    form,
    holdField,
    invalidTabs,
    isEdit,
    isLoadingFetch,
    isLoadingSave,
    resetCharge,
    saveCharge,
    setFieldValue,
    touchField,
    validateAllForms,
  }
})
