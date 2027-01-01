import { defineStore } from 'pinia'
import { ref, shallowRef } from 'vue'
import {
  createApiClient,
  getRateCalendar,
  listPricingPlans,
  listAccommodationTypesPage,
  getRateCalendarPreferences,
  updateRateCalendarPreferences,
  DEFAULT_RATE_CALENDAR_PREFERENCES,
} from '@ameliastay/shared'
import type {
  RateCalendar,
  RateCalendarParams,
  PricingPlan,
  AccommodationTypeListItem,
  RateCalendarPreferences,
} from '@ameliastay/shared'
import { pricingError } from '@admin/views/pricing/rateCalendar'
import { translate } from '@admin/config/i18n'

export const useRateStore = defineStore('rate-calendar', () => {
  const data = ref<RateCalendar | null>(null)
  const plans = ref<PricingPlan[]>([])
  const types = ref<AccommodationTypeListItem[]>([])
  const preferences = ref<RateCalendarPreferences>({ ...DEFAULT_RATE_CALENDAR_PREFERENCES })
  const loading = shallowRef(false)
  const error = shallowRef('')
  let generation = 0
  const initialize = async (propertyId: number) => {
    const request = ++generation
    plans.value = []
    types.value = []
    data.value = null
    error.value = ''
    loading.value = true
    try {
      const [availablePlans, settings] = await Promise.all([
        listPricingPlans(createApiClient(), propertyId),
        getRateCalendarPreferences(createApiClient()),
      ])
      if (request !== generation) return
      const accommodations: AccommodationTypeListItem[] = []
      for (let page = 1; ; page++) {
        const result = await listAccommodationTypesPage(createApiClient(), propertyId, {
          page,
          per_page: 100,
        })
        if (request !== generation) return
        accommodations.push(...result.items)
        if (accommodations.length >= result.total || !result.items.length) break
      }
      plans.value = availablePlans
      types.value = accommodations
      preferences.value = settings
    } catch (caught) {
      if (request === generation)
        error.value = pricingError(caught).message || translate('pricing.loadFailed')
    } finally {
      if (request === generation) loading.value = false
    }
  }
  const load = async (propertyId: number, params: RateCalendarParams): Promise<boolean> => {
    const request = ++generation
    loading.value = true
    error.value = ''
    try {
      const result = await getRateCalendar(createApiClient(), propertyId, params)
      if (request !== generation) return false
      data.value = result
      return true
    } catch (caught) {
      if (request === generation)
        error.value = pricingError(caught).message || translate('pricing.loadFailed')
      return false
    } finally {
      if (request === generation) loading.value = false
    }
  }
  const savePreferences = async (value: RateCalendarPreferences) => {
    preferences.value = await updateRateCalendarPreferences(createApiClient(), value)
  }
  return { data, plans, types, preferences, loading, error, initialize, load, savePreferences }
})
