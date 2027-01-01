import { ref, shallowRef } from 'vue'
import {
  createApiClient,
  previewDatePricing,
  commitDatePricing,
  previewDerivedOverride,
  commitDerivedOverride,
} from '@ameliastay/shared'
import type { DatePricingRequest, PricingPreview, PricingPrecondition } from '@ameliastay/shared'
import { pricingError, type RateEditCommand } from './rateCalendar'
import { translate } from '@admin/config/i18n'

const previewCommand = async (propertyId: number, command: RateEditCommand) => {
  if (command.kind === 'override')
    return previewDerivedOverride(createApiClient(), propertyId, command.input)
  return previewDatePricing(createApiClient(), propertyId, command.input as DatePricingRequest)
}

const commitCommand = async (
  propertyId: number,
  command: RateEditCommand,
  precondition: PricingPrecondition,
) => {
  if (command.kind === 'override')
    return commitDerivedOverride(createApiClient(), propertyId, {
      ...command.input,
      ...precondition,
    })
  return commitDatePricing(createApiClient(), propertyId, {
    ...(command.input as DatePricingRequest),
    ...precondition,
  })
}

export const usePricingEditor = (propertyId: () => number) => {
  const preview = ref<PricingPreview | null>(null)
  const pending = shallowRef(false)
  const saving = shallowRef(false)
  const error = shallowRef('')
  const errorCode = shallowRef('')
  const uncertain = shallowRef(false)
  let generation = 0
  let reviewed: RateEditCommand | null = null
  let receipt: {
    command: RateEditCommand
    precondition: PricingPrecondition
    propertyId: number
  } | null = null
  const invalidate = () => {
    generation++
    preview.value = null
    reviewed = null
    error.value = ''
    errorCode.value = ''
    pending.value = false
  }
  const review = async (command: RateEditCommand) => {
    if (saving.value || uncertain.value) return
    const requestId = ++generation
    preview.value = null
    reviewed = null
    pending.value = true
    error.value = ''
    errorCode.value = ''
    const snapshot = JSON.parse(JSON.stringify(command)) as RateEditCommand
    try {
      const result = await previewCommand(propertyId(), snapshot)
      if (requestId !== generation) return
      preview.value = result
      reviewed = snapshot
    } catch (caught) {
      if (requestId === generation) {
        const failure = pricingError(caught)
        error.value = failure.message || translate('pricing.previewFailed')
        errorCode.value = failure.code ?? ''
      }
    } finally {
      if (requestId === generation) pending.value = false
    }
  }
  const commit = async (): Promise<'saved' | 'stale' | 'failed'> => {
    if (saving.value || (!uncertain.value && (!preview.value || !reviewed || pending.value)))
      return 'failed'
    if (!uncertain.value)
      receipt = {
        command: JSON.parse(JSON.stringify(reviewed!)) as RateEditCommand,
        precondition: {
          revision: preview.value!.revision,
          operation_id: Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) =>
            byte.toString(16).padStart(2, '0'),
          ).join(''),
        },
        propertyId: propertyId(),
      }
    if (!receipt) return 'failed'
    saving.value = true
    error.value = ''
    errorCode.value = ''
    try {
      const { command, precondition } = receipt
      await commitCommand(receipt.propertyId, command, precondition)
      uncertain.value = false
      receipt = null
      invalidate()
      return 'saved'
    } catch (caught) {
      const failure = pricingError(caught)
      if (failure.code === 'ameliastay_pricing_stale') {
        const command = receipt!.command
        uncertain.value = false
        receipt = null
        saving.value = false
        await review(command)
        if (preview.value) {
          error.value = translate('pricing.stale')
          errorCode.value = failure.code
        }
        return 'stale'
      }
      errorCode.value = failure.code ?? ''
      uncertain.value = failure.unknown
      error.value = uncertain.value
        ? translate('pricing.unknown')
        : failure.message || translate('pricing.saveFailed')
      return 'failed'
    } finally {
      saving.value = false
    }
  }
  const reset = () => {
    if (saving.value || uncertain.value) return
    receipt = null
    invalidate()
  }
  return {
    preview,
    pending,
    saving,
    error,
    errorCode,
    uncertain,
    invalidate,
    review,
    commit,
    reset,
  }
}
