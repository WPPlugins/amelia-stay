import { computed, shallowRef, watch } from 'vue'
import { createApiClient, getRateCalendar, previewDerivedOverride } from '@ameliastay/shared'
import type { RateCalendarCell, PricingPreview } from '@ameliastay/shared'
import { pricingError } from './rateCalendar'

// Read-only reference; saving always uses the restore dialog's fresh preview and revision.
export const useRateDerivedReference = (
  selection: () => { propertyId: number; cell?: RateCalendarCell },
) => {
  const parent = shallowRef<RateCalendarCell | null>(null)
  const preview = shallowRef<PricingPreview | null>(null)
  const loading = shallowRef(false)
  const error = shallowRef('')
  const amount = computed(() => {
    const cell = selection().cell
    if (!cell) return null
    if (!cell.is_override) return cell.amount_adjusted_cents
    const change = preview.value?.changes.find(
      (row) =>
        row.rate_plan_id === cell.rate_plan_id &&
        row.accommodation_type_id === cell.accommodation_type_id &&
        row.stay_date === cell.date,
    )
    return typeof change?.after?.amount_adjusted_cents === 'number'
      ? change.after.amount_adjusted_cents
      : null
  })
  watch(
    selection,
    async ({ propertyId, cell }, _, onCleanup) => {
      let active = true
      onCleanup(() => {
        active = false
      })
      parent.value = null
      preview.value = null
      error.value = ''
      loading.value = false
      if (!cell?.parent_rate_plan_id) return
      loading.value = true
      const results = await Promise.allSettled([
        getRateCalendar(createApiClient(), propertyId, {
          start_date: cell.date,
          end_date: cell.date,
          rate_plan_ids: [cell.parent_rate_plan_id],
          accommodation_type_ids: [cell.accommodation_type_id],
          include_occupancy: false,
        }),
        cell.is_override
          ? previewDerivedOverride(createApiClient(), propertyId, {
              rate_plan_id: cell.rate_plan_id,
              accommodation_type_id: cell.accommodation_type_id,
              date: cell.date,
              action: 'restore',
            })
          : Promise.resolve(null),
      ])
      if (!active) return
      if (results[0].status === 'fulfilled') parent.value = results[0].value.cells[0] ?? null
      if (results[1].status === 'fulfilled') preview.value = results[1].value
      else error.value = pricingError(results[1].reason).message ?? ''
      loading.value = false
    },
    { immediate: true },
  )
  return { parent, preview, amount, loading, error }
}
