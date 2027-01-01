import {
  createApiClient,
  listRatePlans,
  listBookingPolicies,
  listRatePlanSetups,
} from '@ameliastay/shared'
import type {
  RatePlan,
  BookingPolicy,
  RatePlanSetupSummary,
  AccommodationTypeListItem,
} from '@ameliastay/shared'
import { pricingError } from '../rateCalendar'
import { listRatePlanAccommodationTypes } from './ratePlanAccommodationTypes'

export const useRatePlans = ({ includeTypes = false } = {}) => {
  const { t } = useI18n()
  const settings = useWindowSettingsStore()
  const property = computed(() => settings.windowSettings.currentProperty)
  const plans = ref<RatePlan[]>([])
  const policies = ref<BookingPolicy[]>([])
  const setups = ref<RatePlanSetupSummary[]>([])
  const types = ref<AccommodationTypeListItem[]>([])
  const loading = ref(false)
  const error = ref('')
  let generation = 0
  const load = async () => {
    const current = ++generation
    const id = property.value?.id
    plans.value = []
    policies.value = []
    setups.value = []
    types.value = []
    error.value = ''
    if (!id) {
      loading.value = false
      return
    }
    loading.value = true
    try {
      const result = await Promise.all([
        listRatePlans(createApiClient(), id),
        listBookingPolicies(createApiClient(), id),
        listRatePlanSetups(createApiClient(), id),
        includeTypes ? listRatePlanAccommodationTypes(id) : Promise.resolve([]),
      ])
      if (current !== generation) return
      ;[plans.value, policies.value, setups.value, types.value] = result
    } catch (caught) {
      if (current === generation)
        error.value = pricingError(caught).message || t('ratePlans.loadFailed')
    } finally {
      if (current === generation) loading.value = false
    }
  }
  watch(() => property.value?.id, load, { immediate: true })
  onUnmounted(() => {
    generation++
  })
  return { property, plans, policies, setups, types, loading, error, load }
}
