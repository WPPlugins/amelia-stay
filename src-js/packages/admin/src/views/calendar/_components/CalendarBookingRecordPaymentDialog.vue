<template>
  <AmDialog
    v-model="visible"
    :title="t('calendar.recordPayment.title')"
    width="600"
    class="amst-record-payment-dialog"
    :show-close="!props.loading"
    :close-on-click-modal="!props.loading"
    :close-on-press-escape="!props.loading"
    destroy-on-close
  >
    <!-- Header -->
    <template #header>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-18">{{ t('calendar.recordPayment.title') }}</span>
        <span class="regular-14 text-secondary">{{ subtitle }}</span>
      </div>
    </template>
    <!-- /Header -->

    <!-- Payment Form -->
    <AmForm
      class="amst-record-payment am-flex am-flex-direction-column am-gap-24"
      @submit.prevent="submit"
    >
      <!-- Summary -->
      <div
        class="amst-record-payment__summary am-flex am-flex-direction-column am-gap-10 am-px-16 am-py-14"
      >
        <div
          v-for="item in summary"
          :key="item.label"
          class="amst-record-payment__summary-row am-flex am-justify-content-between am-align-items-center am-gap-16"
          :class="{ 'amst-record-payment__summary-row--outstanding': item.emphasis }"
        >
          <span :class="item.emphasis ? 'medium-14' : 'regular-14 text-secondary'">{{
            item.label
          }}</span>
          <span :class="item.emphasis ? 'medium-18' : 'medium-14'">{{
            item.deduction
              ? t('calendar.recordPayment.deduction', { amount: money(item.amount) })
              : money(item.amount)
          }}</span>
        </div>
      </div>
      <!-- /Summary -->

      <!-- Fields -->
      <div class="am-flex am-flex-direction-column am-gap-26 am-pt-8">
        <div class="amst-record-payment__fields am-flex am-gap-16">
          <AmFormItem
            :label="t('calendar.recordPayment.amount')"
            required
            :error="submitted && !validAmount ? t('calendar.recordPayment.invalidAmount') : ''"
          >
            <AmInput
              v-model="amount"
              inputmode="decimal"
              type="money"
              :money-options="{ ...moneyOptions, prefix: '', suffix: '' }"
              :disabled="props.loading"
              :aria-label="t('calendar.recordPayment.amount')"
            >
              <template v-if="moneyOptions.prefix" #prefix
                ><span class="regular-16 text-secondary">{{ moneyOptions.prefix }}</span></template
              >
              <template v-if="moneyOptions.suffix" #suffix
                ><span class="regular-16 text-secondary">{{ moneyOptions.suffix }}</span></template
              >
            </AmInput>
          </AmFormItem>
          <AmFormItem :label="t('calendar.recordPayment.method')" required>
            <AmSelect
              v-model="method"
              full-width
              :disabled="props.loading"
              :aria-label="t('calendar.recordPayment.method')"
            >
              <AmOption value="cash" :label="t('calendar.recordPayment.cash')" />
              <AmOption
                value="external_terminal"
                :label="t('calendar.recordPayment.externalTerminal')"
              />
              <AmOption value="bank_transfer" :label="t('calendar.recordPayment.bankTransfer')" />
            </AmSelect>
          </AmFormItem>
        </div>
        <!-- Expected Transfer -->
        <div
          v-if="method === 'bank_transfer'"
          class="am-flex am-flex-direction-column am-gap-8"
          aria-live="polite"
        >
          <span v-if="transfers.loading.value" class="regular-14 text-secondary">{{
            t('calendar.recordPayment.checkingTransfers')
          }}</span>
          <template v-else-if="transfers.failed.value">
            <AmAlert type="error" full-width :title="t('calendar.recordPayment.transfersFailed')" />
            <AmButtonAction priority="secondary" @click="transfers.reload">{{
              t('calendar.recordPayment.retryTransfers')
            }}</AmButtonAction>
          </template>
          <AmFormItem
            v-else-if="transfers.transfers.value.length > 1"
            :label="t('calendar.recordPayment.expectedTransfer')"
            required
          >
            <AmSelect v-model="transfers.selectedId.value" :disabled="props.loading" full-width>
              <AmOption
                v-for="transfer in transfers.transfers.value"
                :key="transfer.id"
                :value="transfer.id"
                :label="
                  t('calendar.recordPayment.transferOption', {
                    id: transfer.id,
                    amount: money(transfer.amount_cents),
                  })
                "
              />
            </AmSelect>
          </AmFormItem>
          <AmAlert
            v-if="transfers.selected.value"
            type="info"
            full-width
            :title="
              t('calendar.recordPayment.expectedTransferNotice', {
                amount: money(transfers.selected.value.amount_cents),
              })
            "
          />
        </div>
        <!-- /Expected Transfer -->
        <div
          class="amst-record-payment__fields amst-record-payment__fields--stack-mobile am-flex am-gap-16"
        >
          <AmFormItem :label="t('calendar.recordPayment.receivedOn')" required>
            <AmDatePicker
              v-model="receivedOn"
              value-format="YYYY-MM-DD"
              :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
              :clearable="false"
              :disabled-date="receivedDate.isFutureDate"
              :disabled="props.loading"
              :aria-label="t('calendar.recordPayment.receivedOn')"
            />
          </AmFormItem>
          <AmFormItem :label="t('calendar.recordPayment.reference')">
            <AmInput
              v-model="reference"
              :maxlength="255"
              :disabled="props.loading"
              :aria-label="t('calendar.recordPayment.reference')"
            />
          </AmFormItem>
        </div>
        <!-- Note -->
        <AmFormItem :label="t('calendar.recordPayment.note')">
          <AmInput
            v-model="note"
            type="textarea"
            :input-style="{ height: '96px' }"
            :maxlength="1000"
            :disabled="props.loading"
            :aria-label="t('calendar.recordPayment.note')"
          />
        </AmFormItem>
        <!-- /Note -->
      </div>
      <!-- /Fields -->

      <!-- Preview -->
      <div
        class="amst-record-payment__result am-flex am-flex-direction-column am-gap-2 am-px-16 am-py-12"
        aria-live="polite"
      >
        <div class="am-flex am-justify-content-between am-align-items-center am-gap-16">
          <span class="medium-14">{{ t('calendar.recordPayment.balanceAfter') }}</span>
          <span class="medium-18">{{ money(balanceAfter) }}</span>
        </div>
        <span class="regular-14 text-secondary">{{ resultNotice }}</span>
      </div>
      <span class="regular-14 text-secondary">{{
        t('calendar.recordPayment.receivedNotice')
      }}</span>
      <!-- /Preview -->

      <!-- Error -->
      <AmAlert v-if="props.error" type="error" full-width :title="props.error" />
      <!-- /Error -->
    </AmForm>
    <!-- /Payment Form -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
        >{{ t('common.cancel') }}</AmButtonAction
      >
      <AmButtonAction :loading="props.loading" :disabled="!transferReady" @click="submit">{{
        submitLabel
      }}</AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
</template>

<script setup lang="ts">
import { AmInput } from '@admin/components/form/slottedDsComponents'
import type {
  CalendarBookingDrawerDetail,
  CalendarBookingPaymentSummary,
  RecordPaymentRequest,
} from '@ameliastay/shared'

/** The booking fields the form reads, so callers outside the calendar drawer can supply them. */
type RecordPaymentBooking = Pick<
  CalendarBookingDrawerDetail,
  'id' | 'booking_number' | 'currency' | 'status' | 'total_amount_cents'
> & {
  payment_summary: Pick<CalendarBookingPaymentSummary, 'balance_due_cents' | 'net_collected_cents'>
}

const props = defineProps<{
  details: RecordPaymentBooking
  guestName: string
  propertyId: number
  loading: boolean
  error: string | null
}>()
const emit = defineEmits<{ save: [request: RecordPaymentRequest] }>()
const model = defineModel<boolean>({ required: true })
const { t } = useI18n()
const { formatPrice, getCurrencyInputOptions } = utilPrice()
const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const amount = shallowRef<number | string>(props.details.payment_summary.balance_due_cents / 100)
const method = shallowRef<RecordPaymentRequest['method']>('cash')
const reference = shallowRef('')
const note = shallowRef('')
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const receivedDate = utilReceivedDate(windowSettings.value.currentProperty?.timezone ?? 'UTC')
const receivedOn = shallowRef(receivedDate.today())
const submitted = shallowRef(false)
const transfers = useRecordPaymentTransfers(() => ({
  bookingId: props.details.id,
  propertyId: props.propertyId,
  active: model.value && method.value === 'bank_transfer',
}))
const transferReady = computed(() => method.value !== 'bank_transfer' || transfers.ready.value)
const requestBytes = crypto.getRandomValues(new Uint8Array(16))
requestBytes[6] = (requestBytes[6]! & 0x0f) | 0x40
requestBytes[8] = (requestBytes[8]! & 0x3f) | 0x80
const requestId = Array.from(requestBytes, (byte) => byte.toString(16).padStart(2, '0'))
  .join('')
  .replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5')
const visible = computed({
  get: () => model.value,
  set: (value: boolean) => {
    if (!props.loading) model.value = value
  },
})
const moneyOptions = computed(() => ({
  ...getCurrencyInputOptions(props.details.currency),
  precision: 2,
}))
const amountCents = computed(() => Math.round(Number(amount.value) * 100))
const validAmount = computed(
  () =>
    Number.isSafeInteger(amountCents.value) &&
    amountCents.value > 0 &&
    amountCents.value <= props.details.payment_summary.balance_due_cents,
)
const balanceAfter = computed(() =>
  Math.max(
    0,
    props.details.payment_summary.balance_due_cents -
      (Number.isFinite(amountCents.value) ? amountCents.value : 0),
  ),
)
const resultNotice = computed(() => {
  if (validAmount.value && balanceAfter.value === 0) {
    return t(
      props.details.status === 'confirmed'
        ? 'calendar.recordPayment.settlesConfirmedNotice'
        : 'calendar.recordPayment.settlesNotice',
    )
  }
  return t(
    props.details.status === 'confirmed'
      ? 'calendar.recordPayment.confirmedNotice'
      : 'calendar.recordPayment.statusNotice',
  )
})
const submitLabel = computed(() =>
  validAmount.value
    ? t(
        method.value === 'bank_transfer' && transfers.selected.value
          ? 'calendar.recordPayment.receiveAmount'
          : 'calendar.recordPayment.recordAmount',
        { amount: money(amountCents.value) },
      )
    : t('calendar.recordPayment.title'),
)
const subtitle = computed(() =>
  t('calendar.recordPayment.subtitle', {
    guest: props.guestName,
    number: props.details.booking_number,
  }),
)
const summary = computed(() => [
  {
    label: t('calendar.recordPayment.total'),
    amount: props.details.total_amount_cents,
    emphasis: false,
    deduction: false,
  },
  {
    label: t('calendar.recordPayment.paid'),
    amount: props.details.payment_summary.net_collected_cents,
    emphasis: false,
    deduction: true,
  },
  {
    label: t('calendar.recordPayment.outstanding'),
    amount: props.details.payment_summary.balance_due_cents,
    emphasis: true,
    deduction: false,
  },
])

const money = (cents: number) => formatPrice(cents / 100, props.details.currency, true, true, 2)
const submit = () => {
  submitted.value = true
  if (!validAmount.value || props.loading || !transferReady.value) return
  emit('save', {
    property_id: props.propertyId,
    amount_cents: amountCents.value,
    currency: props.details.currency,
    method: method.value,
    ...(method.value === 'bank_transfer' && transfers.selectedId.value
      ? { pending_payment_id: transfers.selectedId.value }
      : {}),
    reference: reference.value.trim(),
    note: note.value.trim(),
    received_at: receivedDate.receivedAt(receivedOn.value),
    request_id: requestId,
  })
}
</script>

<style scoped lang="scss">
.amst-record-payment {
  // Summary
  &__summary {
    box-shadow: inset 0 0 0 1px var(--theme-divider);
    border-radius: 8px;
  }
  &__summary-row--outstanding {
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
.am-dialog.amst-record-payment-dialog {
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
