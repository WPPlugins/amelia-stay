import type { Ref } from 'vue'
import { createApiClient, previewCancellationRefund } from '@ameliastay/shared'
import type { CancellationPreview } from '@ameliastay/shared'
import type { PolicyDraft } from './bookingPolicies'
import { policyPayload, suggestedDeposit } from './bookingPolicies'
export const sampleCents = (text: string): number | null => {
  const normalized = text.replace(',', '.')
  if (!/^\d+(\.\d{1,2})?$/.test(normalized)) return null
  const [whole, fraction = ''] = normalized.split('.')
  const value = Number(BigInt(whole!) * 100n + BigInt(fraction.padEnd(2, '0')))
  // Mirrors Domain/Shared/ValueObject/Money::MAX_CENTS.
  return Number.isSafeInteger(value) && value <= 9_999_999_999 ? value : null
}
export const useBookingPolicyPreview = (
  draft: Ref<PolicyDraft>,
  propertyId: Ref<number | undefined>,
  valid: Ref<boolean>,
) => {
  const samples = reactive({ total: '600.00', firstNight: '200.00', paid: '0.00', days: '10' })
  const paidDirty = ref(false)
  const result = ref<CancellationPreview | null>(null)
  const loading = ref(false)
  const failed = ref(false)
  const total = computed(() => sampleCents(samples.total))
  const first = computed(() => sampleCents(samples.firstNight))
  const paid = computed(() => sampleCents(samples.paid))
  const validSamples = computed(
    () =>
      total.value !== null &&
      total.value > 0 &&
      first.value !== null &&
      paid.value !== null &&
      /^\d+$/.test(samples.days) &&
      Number.isSafeInteger(Number(samples.days)),
  )
  let generation = 0
  let timer: ReturnType<typeof setTimeout> | undefined
  const refresh = () => {
    const current = ++generation
    clearTimeout(timer)
    result.value = null
    failed.value = false
    loading.value = false
    const property = propertyId.value
    if (!property || !valid.value || !validSamples.value) return
    loading.value = true
    const request = {
      mode: 'inline' as const,
      policy: policyPayload(draft.value),
      booking_total_cents: total.value!,
      first_night_cents: first.value!,
      paid_amount_cents: paid.value!,
      days_before_checkin: Number(samples.days),
    }
    timer = setTimeout(async () => {
      try {
        const response = await previewCancellationRefund(createApiClient(), property, request)
        if (current === generation) result.value = response
      } catch {
        if (current === generation) failed.value = true
      } finally {
        if (current === generation) loading.value = false
      }
    }, 300)
  }
  watch(
    [() => draft.value.depositType, () => draft.value.depositValue, total, first],
    () => {
      if (!paidDirty.value && total.value !== null && first.value !== null) {
        const cents = suggestedDeposit(draft.value, total.value, first.value)
        samples.paid = Number.isFinite(cents) ? (cents / 100).toFixed(2) : '0.00'
      }
    },
    { immediate: true },
  )
  watch(propertyId, () => {
    paidDirty.value = false
    samples.total = '600.00'
    samples.firstNight = '200.00'
    samples.days = '10'
    samples.paid = (suggestedDeposit(draft.value, 60000, 20000) / 100).toFixed(2)
  })
  watch([draft, propertyId, valid, () => ({ ...samples })], refresh, {
    deep: true,
    immediate: true,
    flush: 'sync',
  })
  onUnmounted(() => {
    generation++
    clearTimeout(timer)
  })
  return { samples, paidDirty, result, loading, failed, validSamples, refresh }
}
