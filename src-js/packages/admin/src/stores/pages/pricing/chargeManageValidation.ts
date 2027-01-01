import {
  MANAGE_TAX_APPLICABILITY_PAGE,
  MANAGE_TAX_CALCULATION_PAGE,
  MANAGE_TAX_DETAILS_PAGE,
} from '@admin/constants/pages'
import { translate } from '@admin/config/i18n'
import type { FieldErrors } from '@admin/composables/useFieldFeedback'
import type { FormTab } from '@admin/utils/global/utilFormTabErrors'
import utilChargeApplicability from '@admin/utils/global/utilChargeApplicability'
import type { ChargeManageErrors, ChargeManageFormState } from './chargeManageStore'

export type ChargeManageField = keyof ChargeManageErrors

/** The date rule compares both bounds, so they are revealed together. */
export const chargeDateFields: readonly ChargeManageField[] = ['startsAt', 'endsAt']

/** Manage tabs in menu order, each with the fields it renders. */
export const chargeManageTabs: readonly FormTab<string>[] = [
  { key: MANAGE_TAX_DETAILS_PAGE, fields: ['internalName', 'publicTitle'] },
  { key: MANAGE_TAX_CALCULATION_PAGE, fields: ['amount', 'adultAmount', 'childAmount'] },
  {
    key: MANAGE_TAX_APPLICABILITY_PAGE,
    fields: ['startsAt', 'endsAt', 'maxNightsCharged', 'exemptionMinNights'],
  },
]

export const parsePositiveNumber = (value: string): number | null => {
  const trimmedValue = value.trim()

  if (!trimmedValue) {
    return null
  }

  const parsedValue = Number(trimmedValue)

  return Number.isFinite(parsedValue) && parsedValue > 0 ? parsedValue : Number.NaN
}

export const parsePositiveInteger = (value: string): number | null => {
  const parsedValue = parsePositiveNumber(value)

  if (parsedValue === null) {
    return null
  }

  return Number.isInteger(parsedValue) ? parsedValue : Number.NaN
}

/** A well-formed YYYY-MM-DD string that names a real calendar day. */
const isCalendarDay = (value: string): boolean => {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return false
  }

  const date = new Date(`${value}T00:00:00.000Z`)

  if (Number.isNaN(date.getTime())) {
    return false
  }

  const canonicalDate = [
    date.getUTCFullYear(),
    String(date.getUTCMonth() + 1).padStart(2, '0'),
    String(date.getUTCDate()).padStart(2, '0'),
  ].join('-')

  return canonicalDate === value
}

const isMissing = (value: number | null): boolean => value === null || Number.isNaN(value)

const chargeApplicability = utilChargeApplicability()

const amountErrors = (form: ChargeManageFormState) => {
  const isPerPerson = ['flat_per_person', 'flat_per_person_per_night'].includes(form.chargeType)
  const required = translate('pricing.tax.validation.amountRequired')

  if (isPerPerson) {
    return {
      adultAmount:
        form.appliesToAdults && isMissing(parsePositiveNumber(form.adultAmount)) && required,
      childAmount:
        form.appliesToChildren && isMissing(parsePositiveNumber(form.childAmount)) && required,
    }
  }

  const amount = parsePositiveNumber(form.amount)

  if (isMissing(amount)) {
    return { amount: required }
  }

  return {
    amount:
      form.chargeType === 'percentage_of_accommodation' &&
      amount! > 100 &&
      translate('pricing.tax.validation.percentageMax'),
  }
}

/** The applicability rules. */
const applicabilityErrors = (form: ChargeManageFormState) => {
  const hasValidStartsAt = isCalendarDay(form.startsAt)
  const hasValidEndsAt = isCalendarDay(form.endsAt)
  const positiveInteger = translate('pricing.tax.validation.positiveInteger')
  const dateInvalid = translate('pricing.tax.validation.dateInvalid')
  const isRangeReversed =
    hasValidStartsAt &&
    hasValidEndsAt &&
    !chargeApplicability.isEndsAtOnOrAfterStartsAt(form.startsAt, form.endsAt)

  return {
    maxNightsCharged:
      form.maxNightsEnabled &&
      isMissing(parsePositiveInteger(form.maxNightsCharged)) &&
      positiveInteger,
    exemptionMinNights:
      form.exemptionEnabled &&
      isMissing(parsePositiveInteger(form.exemptionMinNights)) &&
      positiveInteger,
    startsAt: !!form.startsAt && !hasValidStartsAt && dateInvalid,
    endsAt: isRangeReversed
      ? translate('pricing.tax.validation.endsAtAfterStartsAt')
      : !!form.endsAt && !hasValidEndsAt && dateInvalid,
  }
}

/** Every rule of the charge form, keyed by the field that shows the message. */
export const chargeFormErrors = (form: ChargeManageFormState): FieldErrors<ChargeManageField> => {
  const candidates: Record<string, string | false | null | undefined> = {
    internalName:
      !form.internalName.trim() && translate('pricing.tax.validation.internalNameRequired'),
    publicTitle:
      !form.publicTitle.trim() && translate('pricing.tax.validation.publicTitleRequired'),
    ...amountErrors(form),
    ...applicabilityErrors(form),
  }

  return Object.fromEntries(
    Object.entries(candidates).filter(([, message]) => !!message),
  ) as FieldErrors<ChargeManageField>
}
