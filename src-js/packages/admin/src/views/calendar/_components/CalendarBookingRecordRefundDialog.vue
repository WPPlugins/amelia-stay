<template>
  <AmDialog
    v-model="visible"
    :title="t('calendar.recordRefund.title')"
    width="600"
    class="amst-record-refund-dialog"
    :show-close="!props.loading"
    :close-on-click-modal="!props.loading"
    :close-on-press-escape="!props.loading"
    destroy-on-close
  >
    <!-- Header -->
    <template #header>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-18">{{ t('calendar.recordRefund.title') }}</span>
        <span class="regular-14 text-secondary">{{ subtitle }}</span>
      </div>
    </template>
    <!-- /Header -->

    <!-- Refund Form -->
    <AmForm
      class="amst-record-refund am-flex am-flex-direction-column am-gap-24"
      @submit.prevent="submit"
    >
      <!-- Summary -->
      <div
        class="amst-record-refund__summary am-flex am-flex-direction-column am-gap-10 am-px-16 am-py-14"
      >
        <div
          v-for="item in summary"
          :key="item.label"
          class="amst-record-refund__summary-row am-flex am-justify-content-between am-align-items-center am-gap-16"
          :class="{ 'amst-record-refund__summary-row--due': item.emphasis }"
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
        <!-- Payment -->
        <AmFormItem
          v-if="props.payments.length > 1"
          :label="t('calendar.recordRefund.payment')"
          required
        >
          <AmSelect
            v-model="paymentId"
            full-width
            :disabled="props.loading"
            :aria-label="t('calendar.recordRefund.payment')"
          >
            <AmOption
              v-for="payment in props.payments"
              :key="payment.id"
              :value="payment.id"
              :label="
                t('calendar.recordRefund.paymentOption', {
                  method: methodLabel(payment.method),
                  amount: money(payment.amount_cents),
                  date: formatSettingsDate(payment.received_at.slice(0, 10)),
                })
              "
            />
          </AmSelect>
        </AmFormItem>
        <!-- /Payment -->
        <div class="amst-record-refund__fields am-flex am-gap-16">
          <AmFormItem
            :label="t('calendar.recordRefund.amount')"
            required
            :error="validAmount ? '' : t('calendar.recordRefund.invalidAmount')"
          >
            <AmInput
              v-model="amount"
              inputmode="decimal"
              type="money"
              :money-options="{ ...moneyOptions, prefix: '', suffix: '' }"
              :disabled="props.loading"
              :aria-label="t('calendar.recordRefund.amount')"
            >
              <template v-if="moneyOptions.prefix" #prefix
                ><span class="regular-16 text-secondary">{{ moneyOptions.prefix }}</span></template
              >
              <template v-if="moneyOptions.suffix" #suffix
                ><span class="regular-16 text-secondary">{{ moneyOptions.suffix }}</span></template
              >
            </AmInput>
          </AmFormItem>
          <AmFormItem :label="t('calendar.recordRefund.method')" required>
            <AmSelect
              v-model="method"
              full-width
              :disabled="props.loading"
              :aria-label="t('calendar.recordRefund.method')"
            >
              <AmOption value="cash" :label="t('calendar.recordRefund.cash')" />
              <AmOption
                value="external_terminal"
                :label="t('calendar.recordRefund.externalTerminal')"
              />
              <AmOption value="bank_transfer" :label="t('calendar.recordRefund.bankTransfer')" />
            </AmSelect>
          </AmFormItem>
        </div>
        <div
          class="amst-record-refund__fields amst-record-refund__fields--stack-mobile am-flex am-gap-16"
        >
          <AmFormItem :label="t('calendar.recordRefund.refundedOn')" required>
            <AmDatePicker
              v-model="refundedOn"
              value-format="YYYY-MM-DD"
              :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
              :clearable="false"
              :disabled-date="refundedDate.isFutureDate"
              :disabled="props.loading"
              :aria-label="t('calendar.recordRefund.refundedOn')"
            />
          </AmFormItem>
          <AmFormItem :label="t('calendar.recordRefund.reference')">
            <AmInput
              v-model="reference"
              :maxlength="255"
              :disabled="props.loading"
              :aria-label="t('calendar.recordRefund.reference')"
            />
          </AmFormItem>
        </div>
        <!-- Note -->
        <AmFormItem :label="t('calendar.recordRefund.note')">
          <AmInput
            v-model="note"
            type="textarea"
            :input-style="{ height: '96px' }"
            :maxlength="1000"
            :disabled="props.loading"
            :aria-label="t('calendar.recordRefund.note')"
          />
        </AmFormItem>
        <!-- /Note -->
        <!-- Extra fields (AMST-159: balance adjustment checkbox and reason) -->
        <slot name="extra" :amount-cents="amountCents" :valid-amount="validAmount">
          <!-- Balance Adjustment -->
          <template v-if="reopenedCents > 0">
            <AmCheckbox
              v-model="adjustBalance"
              :description="
                t('calendar.adjustBalance.alsoAdjustDetails', { amount: money(reopenedCents) })
              "
              :disabled="props.loading"
              full-width
            >
              {{ t('calendar.adjustBalance.alsoAdjust', { amount: money(reopenedCents) }) }}
            </AmCheckbox>
            <!-- Adjustment Reason -->
            <AmFormItem
              v-if="adjustBalance"
              :label="t('calendar.adjustBalance.reason')"
              required
              :error="
                submitted && !adjustmentReason.trim()
                  ? t('calendar.adjustBalance.reasonRequired')
                  : ''
              "
            >
              <AmInput
                v-model="adjustmentReason"
                type="textarea"
                :input-style="{ height: '96px' }"
                :maxlength="1000"
                :placeholder="t('calendar.adjustBalance.reasonPlaceholder')"
                :disabled="props.loading"
                :aria-label="t('calendar.adjustBalance.reason')"
              />
            </AmFormItem>
            <!-- /Adjustment Reason -->
          </template>
          <!-- /Balance Adjustment -->
        </slot>
        <!-- /Extra fields -->
      </div>
      <!-- /Fields -->

      <!-- Impact -->
      <slot name="impact" :amount-cents="amountCents" :valid-amount="validAmount">
        <div
          class="amst-record-refund__result am-flex am-flex-direction-column am-gap-2 am-px-16 am-py-12"
          aria-live="polite"
        >
          <div class="am-flex am-justify-content-between am-align-items-center am-gap-16">
            <span class="medium-14">{{ impact.label }}</span>
            <span class="medium-18">{{ impact.amount === null ? '—' : money(impact.amount) }}</span>
          </div>
          <span class="regular-14 text-secondary">{{ impact.notice }}</span>
        </div>
      </slot>
      <span class="regular-14 text-secondary">{{ t('calendar.recordRefund.gatewayNotice') }}</span>
      <!-- /Impact -->

      <!-- Error -->
      <AmAlert v-if="props.error" type="error" full-width :title="props.error" />
      <!-- /Error -->
    </AmForm>
    <!-- /Refund Form -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
        >{{ t('common.cancel') }}</AmButtonAction
      >
      <AmButtonAction
        :loading="props.loading"
        :disabled="!selectedPayment || !validAmount"
        @click="submit"
        >{{ submitLabel }}</AmButtonAction
      >
    </template>
    <!-- /Footer -->
  </AmDialog>
</template>

<script setup lang="ts">
import { AmInput } from '@admin/components/form/slottedDsComponents'
import type { RecordRefundRequest, RefundablePayment } from '@ameliastay/shared'
import {
  createRequestId,
  reopenedBalanceCents,
} from '@admin/views/finance/transactions/transactionPresentation'

/**
 * Money already returned to the guest by hand (AMST-184). Used from the booking drawer
 * (one or more refundable payments) and the Transactions page (the selected payment).
 * On a finished stay the `extra` slot's default content offers to settle the balance the
 * refund reopens with an adjustment (AMST-159); consumers may still override both slots.
 */
export type RecordRefundBooking = {
  id: number
  booking_number: string
  currency: string
  balance_due_cents: number
  refund_due_cents: number
}

const props = defineProps<{
  booking: RecordRefundBooking
  /** Completed manual payments with money left; the first one is preselected. */
  payments: RefundablePayment[]
  guestName: string
  propertyId: number
  /** The stay is over, so the refund may settle the balance it reopens (AMST-159). */
  stayFinished?: boolean
  loading: boolean
  error: string | null
}>()
const emit = defineEmits<{ save: [paymentId: number, request: RecordRefundRequest] }>()
const model = defineModel<boolean>({ required: true })
const { t } = useI18n()
const { formatPrice, getCurrencyInputOptions } = utilPrice()
const { convertPhpToDayJsDateFormat, formatDate: formatSettingsDate } = utilDateFormatter()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const refundedDate = utilReceivedDate(windowSettings.value.currentProperty?.timezone ?? 'UTC')

const paymentId = shallowRef<number | null>(props.payments[0]?.id ?? null)
const selectedPayment = computed(
  () => props.payments.find((payment) => payment.id === paymentId.value) ?? null,
)
const refundable = computed(() => selectedPayment.value?.refundable_cents ?? 0)
const refundDue = computed(() => props.booking.refund_due_cents)
/** What the guest is owed, never more than this payment still holds; with nothing owed, the whole payment. */
const limit = computed(() =>
  refundDue.value > 0 ? Math.min(refundable.value, refundDue.value) : refundable.value,
)

const amount = shallowRef<number | string>(limit.value / 100)
const method = shallowRef<RecordRefundRequest['method']>(selectedPayment.value?.method ?? 'cash')
const reference = shallowRef('')
const note = shallowRef('')
const refundedOn = shallowRef(refundedDate.today())
const submitted = shallowRef(false)
const requestId = createRequestId()
const adjustBalance = shallowRef(false)
const adjustmentReason = shallowRef('')

watch(selectedPayment, (payment) => {
  if (!payment) return
  amount.value = limit.value / 100
  method.value = payment.method
})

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
    amountCents.value <= limit.value,
)
/** Only a valid amount drives the impact strip and the adjustment offer. */
const safeAmount = computed(() => (validAmount.value ? amountCents.value : 0))
/** Balance this refund reopens on a finished stay; the checkbox writes exactly that off (AMST-159). */
const reopenedCents = computed(() =>
  props.stayFinished ? reopenedBalanceCents(refundDue.value, safeAmount.value) : 0,
)

/** Refund due after, or, when nothing is owed, the balance the refund reopens (or settles, with the adjustment). */
const impact = computed<{ label: string; amount: number | null; notice: string }>(() => {
  if (!validAmount.value) {
    return {
      label: t(
        refundDue.value > 0
          ? 'calendar.recordRefund.refundDueAfter'
          : 'calendar.recordRefund.balanceDueAfter',
      ),
      amount: null,
      notice: t('calendar.recordRefund.enterAmountNotice'),
    }
  }
  if (refundDue.value > 0 && !(adjustBalance.value && reopenedCents.value > 0)) {
    const after = Math.max(0, refundDue.value - safeAmount.value)

    return {
      label: t('calendar.recordRefund.refundDueAfter'),
      amount: after,
      notice:
        after === 0
          ? t('calendar.recordRefund.settlesNotice')
          : t('calendar.recordRefund.remainingNotice', { amount: money(after) }),
    }
  }
  const reopened = Math.max(0, safeAmount.value - refundDue.value)
  const balance =
    props.booking.balance_due_cents + reopened - (adjustBalance.value ? reopenedCents.value : 0)

  return {
    label: t('calendar.recordRefund.balanceDueAfter'),
    amount: balance,
    notice:
      adjustBalance.value && reopenedCents.value > 0
        ? t('calendar.adjustBalance.adjustedNotice')
        : t('calendar.recordRefund.reopensNotice', { amount: money(balance) }),
  }
})

const submitLabel = computed(() =>
  validAmount.value
    ? t('calendar.recordRefund.recordAmount', { amount: money(amountCents.value) })
    : t('calendar.recordRefund.title'),
)
const subtitle = computed(() =>
  t('calendar.recordRefund.subtitle', {
    guest: props.guestName,
    number: props.booking.booking_number,
  }),
)
const summary = computed(() => [
  {
    label: t('calendar.recordRefund.paid'),
    amount: selectedPayment.value?.amount_cents ?? 0,
    emphasis: false,
  },
  {
    label: t('calendar.recordRefund.refundable'),
    amount: refundable.value,
    emphasis: false,
  },
  {
    label: t('calendar.recordRefund.refundDue'),
    amount: refundDue.value,
    emphasis: true,
  },
])

const methodLabels: Record<RefundablePayment['method'], string> = {
  cash: 'calendar.recordRefund.cash',
  external_terminal: 'calendar.recordRefund.externalTerminal',
  bank_transfer: 'calendar.recordRefund.bankTransfer',
}
const methodLabel = (value: RefundablePayment['method']) => t(methodLabels[value])
const money = (cents: number) => formatPrice(cents / 100, props.booking.currency, true, true, 2)
const submit = () => {
  submitted.value = true
  if (!validAmount.value || props.loading || !selectedPayment.value) return
  const adjusting = adjustBalance.value && reopenedCents.value > 0
  if (adjusting && !adjustmentReason.value.trim()) return
  emit('save', selectedPayment.value.id, {
    property_id: props.propertyId,
    amount_cents: amountCents.value,
    method: method.value,
    refunded_at: refundedDate.receivedAt(refundedOn.value),
    reference: reference.value.trim(),
    note: note.value.trim(),
    request_id: requestId,
    ...(adjusting
      ? { adjust_balance: true, adjustment_reason: adjustmentReason.value.trim() }
      : {}),
  })
}
</script>

<style scoped lang="scss">
.amst-record-refund {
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
  // Fields
  &__fields > * {
    flex: 1;
    min-width: 0;
  }
  // Mobile
  @media (max-width: 480px) {
    &__fields--stack-mobile {
      flex-direction: column;
    }
    &__fields--stack-mobile > * {
      width: 100%;
    }
  }
}
</style>

<style lang="scss">
.am-dialog.amst-record-refund-dialog {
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
  // Native form controls inherit the dialog typography.
  button,
  input {
    font-family: inherit;
  }
  .am-button-action__type__border {
    padding-inline: 23px;
  }
  // Include the divider in the 72px footer height.
  .el-dialog__footer {
    padding-top: 15px;
  }
}
</style>
