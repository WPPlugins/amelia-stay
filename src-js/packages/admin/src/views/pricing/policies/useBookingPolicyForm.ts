import { onBeforeRouteLeave, onBeforeRouteUpdate } from 'vue-router'
import { AmMessage } from 'amelia-booking-ui'
import {
  createApiClient,
  getBookingPolicy,
  createBookingPolicy,
  updateBookingPolicy,
  apiErrorCode,
  apiErrorData,
} from '@ameliastay/shared'
import { useBookingPolicies } from './useBookingPolicies'
import { policyDraft, policyPayload, validatePolicy, policyErrorKey } from './bookingPolicies'
export const useBookingPolicyForm = () => {
  const data = useBookingPolicies()
  const route = useRoute()
  const router = useRouter()
  const { t } = useI18n()
  const draft = ref(policyDraft())
  const fixedKey = ref<string>()
  const touched = ref(new Set<string>())
  const submitted = ref(false)
  const serverErrors = ref<Record<string, string>>({})
  const loading = ref(false)
  const busy = ref(false)
  const loadError = ref('')
  const error = ref('')
  const editId = computed(() => (route.params.id ? Number(route.params.id) : null))
  const validation = computed(() => validatePolicy(draft.value, fixedKey.value))
  const duplicateDays = (days: number) => t('bookingPolicies.duplicateDays', { days }, days)
  const ruleDays = (field: string) =>
    Number(
      draft.value.rules.find((rule) => field === `rules.${rule.key}.days_before_checkin`)?.days,
    )
  const errors = computed(() =>
    Object.fromEntries(
      Object.entries(validation.value)
        .filter(
          ([key, value]) => submitted.value || touched.value.has(key) || value === 'duplicateDays',
        )
        .map(([key, value]) => [
          key,
          value === 'duplicateDays' ? duplicateDays(ruleDays(key)) : t(`bookingPolicies.${value}`),
        ])
        .concat(Object.entries(serverErrors.value)),
    ),
  )
  const valid = computed(
    () =>
      Object.keys(validation.value).length === 0 && Object.keys(serverErrors.value).length === 0,
  )
  const duplicate = computed(() => Object.values(validation.value).includes('duplicateDays'))
  let generation = 0
  const load = async () => {
    const current = ++generation
    const property = data.property.value?.id
    const id = editId.value
    draft.value = policyDraft()
    touched.value = new Set()
    submitted.value = false
    serverErrors.value = {}
    error.value = ''
    loadError.value = ''
    busy.value = false
    loading.value = false
    fixedKey.value = draft.value.rules[0]?.key
    if (!property || !id || !data.canManage) return
    loading.value = true
    try {
      const policy = await getBookingPolicy(createApiClient(), property, id)
      if (current !== generation) return
      draft.value = policyDraft(policy)
      fixedKey.value = draft.value.rules.find((rule) => rule.days === '0')?.key
    } catch (caught) {
      if (current === generation)
        loadError.value = t(`bookingPolicies.${policyErrorKey(caught, 'loadFailed')}`)
    } finally {
      if (current === generation) loading.value = false
    }
  }
  const save = async () => {
    submitted.value = true
    const property = data.property.value?.id
    if (busy.value || !property || !data.canManage || Object.keys(validation.value).length) return
    serverErrors.value = {}
    error.value = ''
    busy.value = true
    const current = generation
    const id = editId.value
    const keys = draft.value.rules.map((rule) => rule.key)
    const payload = policyPayload(draft.value)
    try {
      if (id) await updateBookingPolicy(createApiClient(), property, id, payload)
      else await createBookingPolicy(createApiClient(), property, payload)
      if (current !== generation) return
      busy.value = false
      AmMessage({ type: 'success', message: t(`bookingPolicies.${id ? 'saved' : 'created'}`) })
      await router.push('/policies')
    } catch (caught) {
      if (current !== generation) return
      error.value = t(`bookingPolicies.${policyErrorKey(caught, 'saveFailed')}`)
      const field = apiErrorData(caught).field
      if (typeof field === 'string') {
        const match = /^rules\.(\d+)\.(.+)$/.exec(field)
        const key =
          match && keys[Number(match[1])] ? `rules.${keys[Number(match[1])]}.${match[2]}` : field
        const days = apiErrorData(caught).days_before_checkin
        serverErrors.value[key] =
          apiErrorCode(caught) === 'ameliastay_finance_duplicate_rule_days'
            ? duplicateDays(typeof days === 'number' ? days : ruleDays(key))
            : t('bookingPolicies.invalidField')
      }
    } finally {
      if (current === generation) busy.value = false
    }
  }
  const blur = (field: string) => touched.value.add(field)
  const leave = () => !busy.value
  const beforeUnload = (event: BeforeUnloadEvent) => {
    if (busy.value) {
      event.preventDefault()
      event.returnValue = ''
    }
  }
  watch([() => data.property.value?.id, editId], load, { immediate: true, flush: 'sync' })
  watch(
    draft,
    () => {
      serverErrors.value = {}
      error.value = ''
    },
    { deep: true },
  )
  onBeforeRouteLeave(leave)
  onBeforeRouteUpdate(leave)
  onMounted(() => window.addEventListener('beforeunload', beforeUnload))
  onUnmounted(() => {
    generation++
    window.removeEventListener('beforeunload', beforeUnload)
  })
  return {
    ...data,
    listError: data.error,
    draft,
    editId,
    fixedKey,
    loadingForm: loading,
    busy,
    loadError,
    error,
    errors,
    valid,
    duplicate,
    save,
    blur,
    reload: load,
  }
}
