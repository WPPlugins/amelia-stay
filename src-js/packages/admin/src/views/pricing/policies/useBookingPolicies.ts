import { createApiClient, listBookingPolicies } from '@ameliastay/shared'
import type { BookingPolicy } from '@ameliastay/shared'
import { policyErrorKey } from './bookingPolicies'
export const useBookingPolicies = () => {
  const { t } = useI18n()
  const settings = useWindowSettingsStore()
  const property = computed(() => settings.windowSettings.currentProperty)
  const permissions = window.ameliaStayAdmin?.bookingPolicyPermissions
  const canRead = permissions?.canRead ?? false
  const canManage = permissions?.canManage ?? false
  const policies = ref<BookingPolicy[]>([])
  const loading = ref(false)
  const error = ref('')
  let generation = 0
  const load = async () => {
    const current = ++generation
    const id = property.value?.id
    policies.value = []
    error.value = ''
    loading.value = false
    if (!id || !canRead) return
    loading.value = true
    try {
      const rows = await listBookingPolicies(createApiClient(), id)
      if (current === generation) policies.value = rows
    } catch (caught) {
      if (current === generation)
        error.value = t(`bookingPolicies.${policyErrorKey(caught, 'loadFailed')}`)
    } finally {
      if (current === generation) loading.value = false
    }
  }
  watch(() => property.value?.id, load, { immediate: true, flush: 'sync' })
  onUnmounted(() => {
    generation++
  })
  return { property, policies, loading, error, load, canRead, canManage }
}
