<template>
  <AmDialog
    v-model="visible"
    :title="t('calendar.adjustBalance.title')"
    width="600"
    class="amst-adjust-balance-dialog"
    :show-close="!props.loading"
    :close-on-click-modal="!props.loading"
    :close-on-press-escape="!props.loading"
    destroy-on-close
  >
    <!-- Header -->
    <template #header>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-18">{{ t('calendar.adjustBalance.title') }}</span>
        <span class="regular-14 text-secondary">{{ subtitle }}</span>
      </div>
    </template>
    <!-- /Header -->

    <!-- Adjustment Form -->
    <AmForm
      class="amst-adjust-balance am-flex am-flex-direction-column am-gap-24"
      @submit.prevent="submit"
    >
      <!-- Summary -->
      <div
        class="amst-adjust-balance__summary am-flex am-flex-direction-column am-gap-10 am-px-16 am-py-14"
      >
        <div
          v-for="item in summary"
          :key="item.label"
          class="amst-adjust-balance__summary-row am-flex am-justify-content-between am-align-items-center am-gap-16"
          :class="{ 'amst-adjust-balance__summary-row--due': item.emphasis }"
        >
          <span :class="item.emphasis ? 'medium-14' : 'regular-14 text-secondary'">{{
            item.label
          }}</span>
          <span :class="item.emphasis ? 'medium-18' : 'medium-14'">{{ money(item.amount) }}</span>
        </div>
      </div>
      <!-- /Summary -->

      <!-- Fields -->
      <div class="am-flex am-flex-direction-column am-gap-26 am-pt-8">
        <AmFormItem
          :label="t('calendar.adjustBalance.amount')"
          required
          :error="submitted && !validAmount ? t('calendar.adjustBalance.invalidAmount') : ''"
        >
          <AmInput
            v-model="amount"
            inputmode="decimal"
            type="money"
            :money-options="{ ...moneyOptions, prefix: '', suffix: '' }"
            :disabled="props.loading"
            :aria-label="t('calendar.adjustBalance.amount')"
          >
            <template v-if="moneyOptions.prefix" #prefix
              ><span class="regular-16 text-secondary">{{ moneyOptions.prefix }}</span></template
            >
            <template v-if="moneyOptions.suffix" #suffix
              ><span class="regular-16 text-secondary">{{ moneyOptions.suffix }}</span></template
            >
          </AmInput>
        </AmFormItem>
        <AmFormItem
          :label="t('calendar.adjustBalance.reason')"
          required
          :error="submitted && !reason.trim() ? t('calendar.adjustBalance.reasonRequired') : ''"
        >
          <AmInput
            v-model="reason"
            type="textarea"
            :input-style="{ height: '96px' }"
            :maxlength="1000"
            :placeholder="t('calendar.adjustBalance.reasonPlaceholder')"
            :disabled="props.loading"
            :aria-label="t('calendar.adjustBalance.reason')"
          />
        </AmFormItem>
      </div>
      <!-- /Fields -->

      <!-- Impact -->
      <div
        class="amst-adjust-balance__result am-flex am-flex-direction-column am-gap-2 am-px-16 am-py-12"
        aria-live="polite"
      >
        <div class="am-flex am-justify-content-between am-align-items-center am-gap-16">
          <span class="medium-14">{{ t('calendar.adjustBalance.balanceDueAfter') }}</span>
          <span class="medium-18">{{ money(balanceAfter) }}</span>
        </div>
        <span class="regular-14 text-secondary">{{
          t('calendar.adjustBalance.ledgerNotice')
        }}</span>
      </div>
      <span class="regular-14 text-secondary">{{ t('calendar.adjustBalance.gatewayNotice') }}</span>
      <!-- /Impact -->

      <!-- Error -->
      <AmAlert v-if="props.error" type="error" full-width :title="props.error" />
      <!-- /Error -->
    </AmForm>
    <!-- /Adjustment Form -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
        >{{ t('common.cancel') }}</AmButtonAction
      >
      <AmButtonAction :loading="props.loading" @click="submit">{{ submitLabel }}</AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
</template>

<script setup lang="ts">
import { AmInput } from '@admin/components/form/slottedDsComponents'
import type { AdjustBalanceRequest } from '@ameliastay/shared'
import { createRequestId } from '@admin/views/finance/transactions/transactionPresentation'

/**
 * Write off part of what the guest owes with a required reason (AMST-159). Used from the
 * booking drawer header menu and from the Transactions drawer; the amount starts at the
 * whole open balance and can never exceed it.
 */
export type AdjustBalanceBooking = {
  id: number
  booking_number: string
  currency: string
  total_amount_cents: number
  net_collected_cents: number
  adjustments_cents: number
  balance_due_cents: number
}

const props = defineProps<{
  booking: AdjustBalanceBooking
  guestName: string
  propertyId: number
  /** Transaction staff started from, so its drawer activity shows the adjustment. */
  paymentId?: number
  loading: boolean
  error: string | null
}>()
const emit = defineEmits<{ save: [request: AdjustBalanceRequest] }>()
const model = defineModel<boolean>({ required: true })
const { t } = useI18n()
const { formatPrice, getCurrencyInputOptions } = utilPrice()

const balanceDue = computed(() => props.booking.balance_due_cents)
const amount = shallowRef<number | string>(balanceDue.value / 100)
const reason = shallowRef('')
const submitted = shallowRef(false)
const requestId = createRequestId()

const visible = computed({
  get: () => model.value,
  set: (value: boolean) => {
    if (!props.loading) model.value = value
  },
})
const moneyOptions = computed(() => ({
  ...getCurrencyInputOptions(props.booking.currency),
  precision: 2,
}))
const amountCents = computed(() => Math.round(Number(amount.value) * 100))
const validAmount = computed(
  () =>
    Number.isSafeInteger(amountCents.value) &&
    amountCents.value > 0 &&
    amountCents.value <= balanceDue.value,
)
const balanceAfter = computed(() =>
  Math.max(0, balanceDue.value - (Number.isFinite(amountCents.value) ? amountCents.value : 0)),
)
const submitLabel = computed(() =>
  validAmount.value
    ? t('calendar.adjustBalance.adjustAmount', { amount: money(amountCents.value) })
    : t('calendar.adjustBalance.title'),
)
const subtitle = computed(() =>
  t('calendar.adjustBalance.subtitle', {
    guest: props.guestName,
    number: props.booking.booking_number,
  }),
)
const summary = computed(() => [
  {
    label: t('calendar.adjustBalance.bookingTotal'),
    amount: props.booking.total_amount_cents,
    emphasis: false,
  },
  {
    label: t('calendar.adjustBalance.paid'),
    amount: props.booking.net_collected_cents,
    emphasis: false,
  },
  ...(props.booking.adjustments_cents > 0
    ? [
        {
          label: t('calendar.adjustBalance.adjusted'),
          amount: -props.booking.adjustments_cents,
          emphasis: false,
        },
      ]
    : []),
  { label: t('calendar.adjustBalance.outstanding'), amount: balanceDue.value, emphasis: true },
])

const money = (cents: number) => formatPrice(cents / 100, props.booking.currency, true, true, 2)
const submit = () => {
  submitted.value = true
  if (!validAmount.value || !reason.value.trim() || props.loading) return
  emit('save', {
    property_id: props.propertyId,
    amount_cents: amountCents.value,
    reason: reason.value.trim(),
    request_id: requestId,
    ...(props.paymentId ? { payment_id: props.paymentId } : {}),
  })
}
</script>

<style scoped lang="scss">
.amst-adjust-balance {
  // Summary
  &__summary {
    box-shadow: inset 0 0 0 1px var(--theme-divider);
    border-radius: 8px;
  }
  &__summary-row--due {
    border-top: 1px solid var(--theme-divider);
    padding-top: 10px;
  }
  // Result
  &__result {
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
  }
}
</style>

<style lang="scss">
.am-dialog.amst-adjust-balance-dialog {
  font-family: Roboto, sans-serif;
  color: var(--map-base-yankees-text-0);
  // Match the shared Figma close action's 40px target and 24px icon.
  .am-dialog__header__close .am-button-action {
    width: 40px;
    height: 40px;

    .am-button-action__icon-start,
    .am-icon__svg {
      width: 24px;
      height: 24px;
    }
  }
  button,
  input {
    font-family: inherit;
  }
  .am-button-action__type__border {
    padding-inline: 23px;
  }
  .el-dialog__footer {
    padding-top: 15px;
  }
}
</style>
