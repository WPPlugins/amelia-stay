<template>
  <!-- Policy Confirmation -->
  <AmDialog
    :model-value="true"
    :title="title"
    :subtitle="subtitle"
    width="475"
    :show-close="!busy"
    :close-on-click-modal="!busy"
    :close-on-press-escape="!busy"
    @update:model-value="!busy && !$event && emit('close')"
  >
    <!-- Blocking Plans -->
    <ul
      v-if="blockers"
      class="amst-policy-blockers am-flex am-flex-direction-column am-gap-12 am-m-0 am-p-0"
    >
      <li
        v-for="plan in blockers.rate_plans"
        :key="plan.id"
        class="amst-policy-blockers__plan am-flex am-flex-direction-column am-gap-2 am-m-0 am-py-12 am-px-16"
      >
        <span class="medium-14">{{ plan.name }}</span
        ><span class="regular-12 text-secondary"
          >{{ t(`bookingPolicies.${plan.parent_rate_plan_id ? 'derived' : 'base'}`) }} ·
          {{
            plan.parent_rate_plan_name
              ? t('bookingPolicies.fromParent', { name: plan.parent_rate_plan_name })
              : t('bookingPolicies.ownPrices')
          }}
          · {{ t(`bookingPolicies.${plan.status}`) }}</span
        >
      </li>
    </ul>
    <!-- /Blocking Plans -->
    <!-- Action Error -->
    <AmAlert
      v-if="error"
      type="error"
      :title="errorTitle"
      :description="errorDescription"
      full-width
    />
    <!-- /Action Error -->
    <template #footer
      ><AmButtonAction priority="secondary" type="border" :disabled="busy" @click="emit('close')">{{
        t('bookingPolicies.cancel')
      }}</AmButtonAction
      ><AmButtonAction v-if="blockers" @click="router.push('/plans')">{{
        t('bookingPolicies.viewPlans')
      }}</AmButtonAction
      ><AmButtonAction
        v-else
        :priority="kind === 'delete' ? 'danger' : 'primary'"
        :loading="busy"
        @click="confirm"
        >{{
          t(`bookingPolicies.${error ? 'retry' : kind === 'delete' ? 'delete' : 'setDefault'}`)
        }}</AmButtonAction
      ></template
    >
  </AmDialog>
  <!-- /Policy Confirmation -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import {
  createApiClient,
  deleteBookingPolicy,
  setDefaultBookingPolicy,
  apiErrorCode,
  apiErrorStatus,
  apiErrorData,
  bookingPolicyInUseSchema,
} from '@ameliastay/shared'
import type { BookingPolicy, BookingPolicyInUse } from '@ameliastay/shared'
import { policyErrorKey } from './bookingPolicies'
const props = defineProps<{
  policy: BookingPolicy
  propertyId: number
  kind: 'delete' | 'default'
  currentDefaultName?: string
}>()
const emit = defineEmits<{ close: []; saved: []; refresh: [] }>()
const { t } = useI18n()
const router = useRouter()
const busy = ref(false)
const error = ref('')
const blockers = ref<BookingPolicyInUse | null>(null)
const title = computed(() =>
  t(
    `bookingPolicies.${blockers.value ? 'inUseTitle' : props.kind === 'delete' ? 'deleteTitle' : 'defaultTitle'}`,
    { name: props.policy.name },
  ),
)
const subtitle = computed(() =>
  t(
    `bookingPolicies.${blockers.value ? 'inUseHint' : props.kind === 'delete' ? 'deleteHint' : 'defaultHint'}`,
    { count: blockers.value?.rate_plans.length ?? 0 },
  ),
)
const errorTitle = computed(() =>
  t(
    `bookingPolicies.${error.value === 'actionFailed' ? (props.kind === 'delete' ? 'deleteFailedTitle' : 'defaultFailedTitle') : error.value}`,
    { name: props.policy.name },
  ),
)
const errorDescription = computed(() => {
  if (error.value !== 'actionFailed') return undefined
  if (props.kind === 'delete') return t('bookingPolicies.deleteFailedHint')
  return props.currentDefaultName
    ? t('bookingPolicies.defaultFailedHint', { name: props.currentDefaultName })
    : t('bookingPolicies.defaultFailedWithoutCurrentHint')
})
let generation = 0
watch([() => props.propertyId, () => props.policy.id, () => props.kind], () => {
  generation++
  error.value = ''
  blockers.value = null
  busy.value = false
})
onUnmounted(() => {
  generation++
})
const confirm = async () => {
  if (busy.value) return
  const current = generation
  const property = props.propertyId
  const policy = props.policy
  const kind = props.kind
  if (kind === 'delete' && policy.is_default) {
    error.value = 'defaultProtected'
    return
  }
  busy.value = true
  error.value = ''
  try {
    if (kind === 'delete') await deleteBookingPolicy(createApiClient(), property, policy.id)
    else await setDefaultBookingPolicy(createApiClient(), property, policy.id)
    if (current !== generation) return
    AmMessage({
      type: 'success',
      message: t(`bookingPolicies.${kind === 'delete' ? 'deleted' : 'defaultSet'}`, {
        name: policy.name,
      }),
    })
    emit('saved')
  } catch (caught) {
    if (current !== generation) return
    if (apiErrorCode(caught) === 'ameliastay_finance_policy_in_use') {
      const parsed = bookingPolicyInUseSchema.safeParse(apiErrorData(caught))
      if (parsed.success) {
        blockers.value = parsed.data
        return
      }
    }
    error.value = policyErrorKey(caught, 'actionFailed')
    if (apiErrorStatus(caught) === null) emit('refresh')
  } finally {
    if (current === generation) busy.value = false
  }
}
</script>
<style scoped lang="scss">
// Blocking plans
.amst-policy-blockers {
  list-style: none;
  max-height: 320px;
  overflow-y: auto;
  &__plan {
    border-radius: 8px;
    background: var(--map-base-danube-fill--3);
  }
}
</style>
