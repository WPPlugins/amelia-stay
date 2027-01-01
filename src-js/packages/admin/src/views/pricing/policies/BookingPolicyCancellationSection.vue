<template>
  <!-- Cancellation -->
  <section
    ref="root"
    class="am-flex am-flex-direction-column am-gap-16"
    :aria-label="t('bookingPolicies.cancellation')"
  >
    <h2 class="medium-14 am-m-0 am-flex am-align-items-center am-gap-8">
      <AmIcon
        color="var(--map-base-danube-symbol-2)"
        name="calendar-minimalistic"
        type="line"
        size="l"
      />
      {{ t('bookingPolicies.cancellation') }}
    </h2>
    <p class="regular-14 text-secondary am-m-0">{{ t('bookingPolicies.feeExplanation') }}</p>
    <!-- Rules Table -->
    <div class="amst-policy-rules-table">
      <div class="amst-policy-rules-table__header regular-12 text-secondary am-px-12 am-py-8">
        <span :id="daysHeaderId"
          >{{ t('bookingPolicies.days') }}
          <span class="amst-policy-rules-table__required" aria-hidden="true">*</span></span
        >
        <span :id="feeHeaderId"
          >{{ t('bookingPolicies.fee') }}
          <span class="amst-policy-rules-table__required" aria-hidden="true">*</span></span
        >
      </div>
      <!-- Rules -->
      <div
        v-for="rule in sorted"
        :key="rule.key"
        :data-rule-key="rule.key"
        :class="{ 'is-moved': highlighted === rule.key }"
        class="amst-policy-rule am-p-12 am-flex am-flex-direction-column am-gap-12"
      >
        <div
          class="amst-policy-rule__fields"
          @beforeinput.capture="typeDays(rule.key, $event)"
          @input.capture="typeDays(rule.key, $event)"
        >
          <AmFormItem
            class="amst-policy-rule__days"
            :label="t('bookingPolicies.days')"
            :error="errors[`rules.${rule.key}.days_before_checkin`]"
            required
            force-has-value
          >
            <AmInputNumber
              v-rule-header="daysHeaderId"
              :model-value="rule.days === '' ? Number.NaN : Number(rule.days)"
              :min="rule.key === fixedKey || rule.key === typedKey ? 0 : 1"
              :max="4294967295"
              :precision="0"
              :step="1"
              :disabled="disabled || rule.key === fixedKey"
              :aria-label="t('bookingPolicies.days')"
              aria-required="true"
              :aria-invalid="!!errors[`rules.${rule.key}.days_before_checkin`]"
              full-width
              @update:model-value="rule.days = $event == null ? '' : String($event)"
              @blur="blurDays(rule.key)"
            />
          </AmFormItem>
          <AmFormItem
            :label="t('bookingPolicies.fee')"
            class="amst-policy-rule__fee"
            :error="errors[`rules.${rule.key}.penalty_type`]"
            required
            ><AmSelect
              v-rule-header="feeHeaderId"
              v-model="rule.type"
              :disabled="disabled"
              full-width
              :aria-label="t('bookingPolicies.fee')"
              aria-required="true"
              @blur="emit('blur', `rules.${rule.key}.penalty_type`)"
              ><AmOption
                v-for="type in types"
                :key="type"
                :value="type"
                :label="t(`bookingPolicies.fee_${type}`)"
            /></AmSelect>
            <span
              v-if="!rule.type"
              class="amst-policy-rule__fee-placeholder regular-16 text-secondary"
              aria-hidden="true"
              >{{ t('bookingPolicies.fee') }}</span
            >
          </AmFormItem>
          <BookingPolicyField
            v-if="rule.type === 'percentage' || rule.type === 'nights'"
            v-model="rule.value"
            class="amst-policy-rule__value"
            :labelled-by="feeHeaderId"
            :unit="rule.type === 'percentage' ? '%' : t('bookingPolicies.nightsUnit')"
            :label="
              t(
                rule.type === 'percentage'
                  ? 'bookingPolicies.feePercentage'
                  : 'bookingPolicies.fee_nights',
              )
            "
            :error="errors[`rules.${rule.key}.penalty_value`]"
            :disabled="disabled"
            required
            numeric
            @blur="emit('blur', `rules.${rule.key}.penalty_value`)"
          />
          <!-- Rule Action -->
          <div
            class="amst-policy-rule__action am-flex am-align-items-center am-justify-content-center"
          >
            <AmButtonAction
              v-if="rule.key !== fixedKey"
              icon-start="trash-bin"
              type="ghost"
              priority="secondary"
              :disabled="disabled || draft.rules.length === 1"
              :aria-label="t('bookingPolicies.removeRule')"
              @click="remove(rule.key)"
            />
          </div>
          <!-- /Rule Action -->
        </div>
        <!-- Inline Errors -->
        <div
          v-if="rowErrors(rule.key).length"
          class="amst-policy-rule__errors regular-12"
          role="alert"
        >
          <AmFormItem v-for="message in rowErrors(rule.key)" :key="message" :error="message" />
        </div>
        <!-- /Inline Errors -->
        <p v-if="rule.days === ''" class="regular-12 text-secondary am-m-0">
          {{ t('bookingPolicies.newRuleHint') }}
        </p>
        <div
          v-else-if="validWindows"
          class="am-flex am-flex-wrap-wrap am-align-items-center am-gap-8"
        >
          <span class="regular-12 text-secondary">{{
            t('bookingPolicies.ruleWindow', {
              window: windows.find((item) => item.days === Number(rule.days))?.inline ?? '',
            })
          }}</span>
          <AmBadge v-if="matchedDays === Number(rule.days)" color="purple" size="s">{{
            t('bookingPolicies.usedInPreview')
          }}</AmBadge>
        </div>
        <span v-if="rule.key === fixedKey" class="regular-12 text-secondary">{{
          t('bookingPolicies.fixedRule')
        }}</span>
      </div>
      <!-- /Rules -->
      <span v-if="errors.rules" role="alert">{{ errors.rules }}</span>
      <div class="amst-policy-rules-table__footer am-p-12">
        <AmButtonAction
          type="border"
          priority="secondary"
          icon-start="plus"
          :disabled="disabled"
          @click="add"
          >{{ t('bookingPolicies.addRule') }}</AmButtonAction
        >
      </div>
    </div>
    <!-- /Rules Table -->
  </section>
  <!-- /Cancellation -->
</template>
<script setup lang="ts">
import type { Directive, DirectiveBinding } from 'vue'
import type { PolicyDraft } from './bookingPolicies'
import { ruleDraft, policyPayload, validatePolicy } from './bookingPolicies'
import { policyDetailRules } from './bookingPolicyDetails'
import { useBookingPolicyRuleOrder } from './useBookingPolicyRuleOrder'
import BookingPolicyField from './BookingPolicyField.vue'
// These DS controls forward unknown ARIA attributes to their wrapper, not the input.
const labelRuleInput = (element: HTMLElement, { value }: DirectiveBinding<string>) => {
  const input = element.matches('input, select') ? element : element.querySelector('input, select')
  input?.setAttribute('aria-labelledby', value)
  input?.setAttribute('aria-required', 'true')
}
const vRuleHeader: Directive<HTMLElement, string> = {
  mounted: labelRuleInput,
  updated: labelRuleInput,
}
const { t } = useI18n()
const daysHeaderId = useId()
const feeHeaderId = useId()
const props = defineProps<{
  errors: Record<string, string>
  disabled: boolean
  fixedKey?: string
  matchedDays?: number
}>()
const emit = defineEmits<{ blur: [string] }>()
const draft = defineModel<PolicyDraft>({ required: true })
const root = useTemplateRef('root')
const types = ['none', 'percentage', 'nights', 'full'] as const
const {
  rows: sorted,
  highlighted,
  sortOnBlur,
} = useBookingPolicyRuleOrder(draft, () => props.fixedKey)
const placedDraft = computed(() => ({
  ...draft.value,
  rules: draft.value.rules.filter((rule) => rule.days !== ''),
}))
const windows = computed(() => policyDetailRules(policyPayload(placedDraft.value), t))
const validWindows = computed(
  () =>
    !Object.keys(validatePolicy(placedDraft.value, props.fixedKey)).some((key) =>
      key.endsWith('days_before_checkin'),
    ),
)
const rowErrors = (key: string) => [
  ...new Set(
    ['days_before_checkin', 'penalty_type', 'penalty_value'].flatMap((field) =>
      props.errors[`rules.${key}.${field}`] ? [props.errors[`rules.${key}.${field}`]!] : [],
    ),
  ),
]
// The stepper stops at 1 on editable rows, but a typed 0 has to reach the draft to be reported:
// the lower bound opens while the user types and closes again on blur.
const typedKey = ref<string>()
const typeDays = (key: string, event: Event) => {
  if ((event.target as Element).closest('.amst-policy-rule__days')) typedKey.value = key
}
const blurDays = (key: string) => {
  typedKey.value = undefined
  emit('blur', `rules.${key}.days_before_checkin`)
  sortOnBlur(key)
}
const add = async () => {
  const row = ruleDraft()
  row.days = ''
  const fixedIndex = draft.value.rules.findIndex((rule) => rule.key === props.fixedKey)
  draft.value.rules.splice(fixedIndex < 0 ? draft.value.rules.length : fixedIndex, 0, row)
  await nextTick()
  root.value
    ?.querySelector<HTMLInputElement>(`[data-rule-key="${row.key}"] .amst-policy-rule__days input`)
    ?.focus()
}
const remove = (key: string) => {
  if (draft.value.rules.length > 1)
    draft.value.rules = draft.value.rules.filter((rule) => rule.key !== key)
}
</script>
<style scoped lang="scss">
// Bordered rule table
.amst-policy-rules-table {
  container-type: inline-size;
  border: 1px solid var(--theme-divider);
  border-radius: 8px;
  min-width: 0;
  &__header {
    display: none;
    border-bottom: 1px solid var(--theme-divider);
    white-space: normal;
    overflow-wrap: anywhere;
  }
  &__required {
    color: var(--map-status-error-symbol-1);
  }
}

.amst-policy-rule {
  border-bottom: 1px solid var(--theme-divider);
  &.is-moved {
    animation: policy-rule-moved 1200ms ease-out;
  }
  &__errors {
    display: none;
    gap: 8px;
    :deep(.el-form-item__error) {
      position: static;
      box-sizing: border-box;
      width: 100%;
      color: var(--map-status-error-symbol-2);
    }
  }
}
@keyframes policy-rule-moved {
  from {
    background: var(--theme-main-danube-o10);
  }
  to {
    background: transparent;
  }
}
@media (prefers-reduced-motion: reduce) {
  .amst-policy-rule.is-moved {
    animation: none;
    background: var(--theme-main-danube-o10);
  }
}
.amst-policy-rule__fields {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 40px;
  align-items: start;
  gap: 12px;
}
.amst-policy-rule__days,
.amst-policy-rule__fee,
.amst-policy-rule__value {
  min-width: 0;
  grid-column: 1;
}
.amst-policy-rule__action {
  grid-column: 2;
  grid-row: 1;
  width: 40px;
  height: 40px;
}
.amst-policy-rule__fee-placeholder {
  display: none;
  position: absolute;
  inset-inline-start: 16px;
  top: 20px;
  transform: translateY(-50%);
  pointer-events: none;
}
.amst-policy-rule__value :deep(.el-input__suffix) {
  display: none;
}
// Inline at tablet and wide desktop, stacked beside the compact preview.
@media (min-width: 768px) and (max-width: 863px), (min-width: 1040px) {
  // Column headings replace floating labels only while the table is inline.
  @container (min-width: 573px) {
    .amst-policy-rule__days,
    .amst-policy-rule__fee,
    .amst-policy-rule__value {
      :deep(.el-form-item__label) {
        display: none;
      }
      :deep(.el-form-item::before) {
        display: none !important;
      }
    }
    .amst-policy-rule__fee-placeholder {
      display: block;
    }
    .amst-policy-rule__value :deep(.el-input__suffix) {
      display: inline-flex;
    }
  }
  .amst-policy-rules-table__header {
    display: grid;
    grid-template-columns: 152px 1fr;
    gap: 12px;
  }
  .amst-policy-rule__fields {
    display: flex;
    gap: 12px;
  }
  .amst-policy-rule__days {
    flex: 0 0 152px;
  }
  .amst-policy-rule__fee {
    flex: 0 0 200px;
  }
  .amst-policy-rule__value {
    flex: 0 0 120px;
  }
  .amst-policy-rule__action {
    flex: 0 0 40px;
    margin-inline-start: auto;
  }
  .amst-policy-rule__errors {
    display: grid;
  }
  .amst-policy-rule__fields :deep(.el-form-item__error),
  .amst-policy-rule__fields :deep(.amst-policy-field-error) {
    display: none;
  }
}
// WordPress may reserve extra width for its expanded admin navigation.
@container (max-width: 572px) {
  .amst-policy-rules-table__header {
    display: none;
  }
  .amst-policy-rule__fields {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 40px;
  }
  .amst-policy-rule__days,
  .amst-policy-rule__fee,
  .amst-policy-rule__value {
    grid-column: 1;
    grid-row: auto;
  }
  .amst-policy-rule__action {
    grid-column: 2;
    grid-row: 1;
  }
  .amst-policy-rule__errors {
    display: none;
  }
  .amst-policy-rule__fields :deep(.el-form-item__error) {
    display: flex;
  }
  .amst-policy-rule__fields :deep(.amst-policy-field-error) {
    display: block;
  }
}
</style>
