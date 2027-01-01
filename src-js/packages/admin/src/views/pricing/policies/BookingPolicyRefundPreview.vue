<template>
  <!-- Refund Preview -->
  <aside
    class="amst-policy-preview"
    :class="compact ? 'am-p-16' : 'am-p-20'"
    :aria-label="t('bookingPolicies.preview')"
  >
    <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
      <h2 class="medium-14 am-m-0">{{ t('bookingPolicies.preview') }}</h2>
      <div class="am-flex am-align-items-center am-gap-8">
        <AmBadge size="s" color="purple">{{ t('bookingPolicies.simulation') }}</AmBadge>
        <AmButtonAction
          v-if="compact"
          size="xs"
          type="ghost"
          priority="secondary"
          icon-start-category="arrows"
          icon-start-type="outline"
          :icon-start="expanded ? 'arrow-up' : 'arrow-down'"
          :aria-label="t('bookingPolicies.previewToggle')"
          :aria-expanded="expanded"
          @click="expanded = !expanded"
        />
      </div>
    </div>
    <div v-if="!compact || expanded" class="am-flex am-flex-direction-column am-gap-16 am-mt-16">
      <p class="regular-12 text-secondary am-m-0">{{ t('bookingPolicies.simulationHint') }}</p>
      <!-- Sample Inputs -->
      <div class="amst-policy-preview__inputs">
        <BookingPolicyField
          v-for="field in fields"
          :key="field.key"
          v-model="samples[field.key]"
          :label="t(`bookingPolicies.${field.label}`)"
          :input-label="
            t(`bookingPolicies.${field.label}`) + (field.key === 'days' ? '' : ` (${currency})`)
          "
          :prefix="field.key === 'days' ? undefined : currencySymbol"
          numeric
          :counter="field.key === 'days'"
          :counter-max="Number.MAX_SAFE_INTEGER"
          :hint="field.key === 'paid' ? t('bookingPolicies.paidHint') : undefined"
          @update:model-value="field.key === 'paid' && (paidDirty = true)"
        />
      </div>
      <!-- /Sample Inputs -->
      <!-- Result State -->
      <div aria-live="polite" class="amst-policy-preview__result regular-14">
        <p v-if="!valid" class="regular-12 text-secondary am-m-0">{{ waitingMessage }}</p>
        <p v-else-if="!validSamples" class="regular-12 text-secondary am-m-0">
          {{ t('bookingPolicies.previewInvalid') }}
        </p>
        <p v-else-if="loading" class="regular-12 text-secondary am-m-0">
          {{ t('bookingPolicies.calculating') }}
        </p>
        <div v-else-if="failed">
          <AmAlert
            type="error"
            :title="t('bookingPolicies.previewFailed')"
            full-width
          /><AmButtonAction priority="secondary" @click="refresh">{{
            t('bookingPolicies.retry')
          }}</AmButtonAction>
        </div>
        <dl v-else-if="result" class="am-m-0 am-flex am-flex-direction-column am-gap-12">
          <div v-if="matchedRule" class="am-flex am-flex-direction-column am-gap-2">
            <dt class="regular-12 text-secondary">{{ t('bookingPolicies.matchedRule') }}</dt>
            <dd class="am-m-0 medium-14">{{ matchedRule }}</dd>
          </div>
          <div
            v-for="line in amounts"
            :key="line.key"
            class="am-flex am-justify-content-between am-gap-8"
          >
            <dt class="text-secondary">{{ t(`bookingPolicies.${line.label}`) }}</dt>
            <dd
              class="am-m-0"
              :class="[
                line.key === 'penalty_cents' ? 'medium-14' : 'medium-16',
                {
                  'amst-policy-preview__amount-due':
                    line.key === 'amount_due_cents' && result.amount_due_cents > 0,
                },
              ]"
            >
              {{ money(result[line.key]) }}
            </dd>
          </div>
        </dl>
        <AmAlert
          v-if="result && result.amount_due_cents > 0"
          class="am-mt-16"
          type="warning"
          :show-icon="false"
          :description="
            t('bookingPolicies.amountDueNotice', { amount: money(result.amount_due_cents) })
          "
          full-width
        />
      </div>
      <!-- /Result State -->
    </div>
  </aside>
  <!-- /Refund Preview -->
</template>
<script setup lang="ts">
import { currencyLabel } from '@ameliastay/shared'
import { useMediaQuery } from '@vueuse/core'
import type { PolicyDraft } from './bookingPolicies'
import { policyPayload } from './bookingPolicies'
import { policyDetailRules } from './bookingPolicyDetails'
import { useBookingPolicyPreview } from './useBookingPolicyPreview'
import BookingPolicyField from './BookingPolicyField.vue'
const props = defineProps<{
  draft: PolicyDraft
  propertyId: number | undefined
  valid: boolean
  hasErrors?: boolean
  currency: string
}>()
const emit = defineEmits<{ matched: [number | undefined] }>()
const { t } = useI18n()
const { formatPrice } = utilPrice()
const compact = useMediaQuery('(max-width: 863px)')
const expanded = ref(true)
const { samples, paidDirty, result, loading, failed, validSamples, refresh } =
  useBookingPolicyPreview(toRef(props, 'draft'), toRef(props, 'propertyId'), toRef(props, 'valid'))
const fields = [
  { key: 'total', label: 'total' },
  { key: 'firstNight', label: 'firstNight' },
  { key: 'paid', label: 'paid' },
  { key: 'days', label: 'days' },
] as const
const currencySymbol = computed(() => currencyLabel(props.currency))
const waitingMessage = computed(() =>
  t(
    `bookingPolicies.${
      props.hasErrors
        ? 'previewFixErrors'
        : props.draft.rules.some((rule) => !rule.type)
          ? 'previewChooseFee'
          : 'previewWaiting'
    }`,
  ),
)
const matchedRule = computed(() => {
  const matched = result.value?.matched_rule
  if (!matched) return ''
  const rule = policyDetailRules(policyPayload(props.draft), t).find(
    (item) => item.days === matched.days_before_checkin,
  )
  if (!rule) return ''
  return t('bookingPolicies.matchedRuleSummary', {
    window: t('bookingPolicies.ruleWindow', { window: rule.inline }),
    fee: rule.fee,
  })
})
watch(
  () => result.value?.matched_rule?.days_before_checkin,
  (days) => emit('matched', days),
  { immediate: true },
)
const amounts = [
  { key: 'penalty_cents', label: 'penalty' },
  { key: 'refund_cents', label: 'refund' },
  { key: 'amount_due_cents', label: 'amountDue' },
] as const
const money = (cents: number) => formatPrice(cents / 100, props.currency)
</script>
<style scoped lang="scss">
.amst-policy-preview {
  border-radius: 12px;
  background: var(--map-base-danube-fill--4);
  align-self: start;
  min-width: 0;
  // Result
  &__result {
    border-top: 1px solid var(--theme-divider);
    padding-top: 16px;
  }
  &__amount-due {
    color: var(--map-status-warning-symbol-1);
  }
  // Inputs
  &__inputs {
    display: grid;
    gap: 16px;
  }
  // Tablet preview
  @media (min-width: 768px) and (max-width: 863px) {
    &__inputs {
      grid-template-columns: 1fr 1fr;
    }
  }
  // Desktop preview
  @media (min-width: 864px) {
    position: sticky;
    top: 16px;
  }
}
</style>
