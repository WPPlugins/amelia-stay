<template>
  <!-- Payment -->
  <section
    class="amst-policy-payment am-flex am-flex-direction-column am-gap-20"
    :aria-label="t('bookingPolicies.payment')"
  >
    <h2 class="medium-14 am-m-0 am-flex am-align-items-center am-gap-8">
      <AmIcon color="var(--map-base-danube-symbol-2)" name="wallet" type="line" size="l" />{{
        t('bookingPolicies.payment')
      }}
    </h2>
    <!-- Payment Fields -->
    <div
      class="amst-policy-payment-fields"
      :class="{ 'amst-policy-payment-fields--percentage': draft.depositType === 'percentage' }"
    >
      <AmFormItem
        class="amst-policy-payment-fields__type"
        :label="t('bookingPolicies.depositType')"
        force-has-value
      >
        <AmSelect
          v-model="draft.depositType"
          :disabled="disabled"
          full-width
          :aria-label="t('bookingPolicies.depositType')"
        >
          <AmOption
            v-for="mode in modes"
            :key="mode"
            :value="mode"
            :label="t(`bookingPolicies.${mode}`)"
          />
        </AmSelect>
      </AmFormItem>
      <BookingPolicyField
        v-if="draft.depositType === 'percentage'"
        v-model="draft.depositValue"
        :label="t('bookingPolicies.deposit') + ' (%)'"
        :hint="t('bookingPolicies.depositHint', { value: draft.depositValue })"
        :error="errors.deposit_value"
        :disabled="disabled"
        required
        numeric
        @blur="emit('blur', 'deposit_value')"
      />
      <BookingPolicyField
        v-if="
          (draft.depositType !== 'full_prepayment' || errors.balance_due_days_before) &&
          draft.balance !== null
        "
        v-model="draft.balance"
        :label="t('bookingPolicies.balance')"
        :unit="t('bookingPolicies.daysUnit')"
        :counter-max="4294967295"
        :hint="t('bookingPolicies.balanceHint')"
        :error="errors.balance_due_days_before"
        :disabled="disabled"
        counter
        @blur="emit('blur', 'balance_due_days_before')"
      />
    </div>
    <!-- /Payment Fields -->
    <template v-if="draft.depositType !== 'full_prepayment'"
      ><AmCheckbox
        :model-value="draft.balance === null"
        :disabled="disabled"
        @update:model-value="draft.balance = $event ? null : '14'"
        >{{ t('bookingPolicies.collectAtProperty') }}</AmCheckbox
      ></template
    >
    <!-- /Conditional Terms -->
    <AmAlert
      v-if="warning"
      type="warning"
      :title="t('bookingPolicies.noDepositWarning')"
      full-width
    />
  </section>
  <!-- /Payment -->
</template>
<script setup lang="ts">
import type { PolicyDraft } from './bookingPolicies'
import BookingPolicyField from './BookingPolicyField.vue'
const { t } = useI18n()
defineProps<{ errors: Record<string, string>; disabled: boolean }>()
const emit = defineEmits<{ blur: [string] }>()
const draft = defineModel<PolicyDraft>({ required: true })
const modes = ['none', 'percentage', 'first_night', 'full_prepayment'] as const
const warning = computed(
  () =>
    draft.value.depositType === 'none' &&
    draft.value.rules.some(
      (rule) =>
        rule.type === 'full' ||
        ((rule.type === 'nights' || rule.type === 'percentage') && Number(rule.value) > 0),
    ),
)
</script>
<style scoped lang="scss">
// The fields follow the room the section really has, not the viewport: WordPress navigation
// and the refund preview both take width away from the form column.
.amst-policy-payment {
  container-type: inline-size;
}
.amst-policy-payment-fields {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  align-items: start;
  gap: 20px 16px;
  // Deposit type on a row of its own, deposit and balance due side by side below it.
  @container (min-width: 400px) {
    &--percentage {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    &__type {
      grid-column: 1 / -1;
    }
    // A deposit with no balance field beside it takes the whole row.
    > :nth-child(2):last-child {
      grid-column: 1 / -1;
    }
  }
  // One row at the form column of a 1040px wide page (592px). The threshold leaves room for a
  // classic scrollbar, which narrows that column to about 577px; three fields still fit there.
  @container (min-width: 560px) {
    grid-auto-columns: minmax(0, 1fr);
    grid-auto-flow: column;
    grid-template-columns: none;
    &__type,
    > :nth-child(2):last-child {
      grid-column: auto;
    }
  }
}
</style>
