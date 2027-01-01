import { computed, shallowRef, watch } from 'vue'
import { createApiClient, previewRatePlanDraft } from '@ameliastay/shared'
import type { RatePlanDraftPreview, RatePlanPayload } from '@ameliastay/shared'
import { pricingError } from '../rateCalendar'

interface PreviewRequest {
  propertyId: number
  plan: RatePlanPayload
  date: string
  id?: number
}

export const useRatePlanDraftPreview = (request: () => PreviewRequest | null) => {
  const { t } = useI18n()
  const preview = shallowRef<RatePlanDraftPreview>()
  const loading = shallowRef(false)
  const error = shallowRef('')
  const retry = shallowRef(0)
  const requestKey = computed(() => JSON.stringify(request()))

  watch(
    [requestKey, retry],
    ([key], _previous, onCleanup) => {
      const current = JSON.parse(key) as PreviewRequest | null
      let cancelled = false
      error.value = ''
      loading.value = !!current
      if (!current) {
        preview.value = undefined
        return
      }

      const timer = setTimeout(async () => {
        try {
          const result = await previewRatePlanDraft(
            createApiClient(),
            current.propertyId,
            current.plan,
            current.date,
            current.date,
            current.id,
          )
          if (!cancelled) preview.value = result
        } catch (caught) {
          if (!cancelled) error.value = pricingError(caught).message || t('ratePlans.loadFailed')
        } finally {
          if (!cancelled) loading.value = false
        }
      }, 300)

      onCleanup(() => {
        cancelled = true
        clearTimeout(timer)
      })
    },
    { immediate: true, flush: 'sync' },
  )

  const refresh = () => {
    retry.value++
  }

  return { preview, loading, error, refresh }
}
