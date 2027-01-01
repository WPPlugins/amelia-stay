<template>
  <!-- Transaction Action Dialog -->
  <AmDialog
    v-model="visible"
    :title="title"
    :subtitle="subtitle"
    width="475"
    class="amst-transaction-action-dialog"
    :show-close="!props.loading"
    :close-on-click-modal="!props.loading"
    :close-on-press-escape="!props.loading"
    destroy-on-close
  >
    <AmForm class="am-flex am-flex-direction-column am-gap-16 am-pt-8" @submit.prevent="submit">
      <!-- Mark Received -->
      <template v-if="props.action === 'mark_received'">
        <AmFormItem
          :label="t('finance.transactions.dialogs.markReceived.amount')"
          required
          :error="
            submitted && !validAmount
              ? t('finance.transactions.dialogs.markReceived.amountInvalid', {
                  amount: formatMoney(balanceDue, props.detail.booking.currency),
                })
              : ''
          "
        >
          <AmInput
            v-model="received"
            inputmode="decimal"
            type="money"
            :money-options="moneyOptions"
            :disabled="props.loading"
            :aria-label="t('finance.transactions.dialogs.markReceived.amount')"
          />
        </AmFormItem>
        <AmFormItem :label="t('finance.transactions.dialogs.markReceived.receivedOn')" required>
          <AmDatePicker
            v-model="receivedOn"
            value-format="YYYY-MM-DD"
            :clearable="false"
            :disabled-date="receivedDate.isFutureDate"
            :disabled="props.loading"
            :aria-label="t('finance.transactions.dialogs.markReceived.receivedOn')"
          />
        </AmFormItem>
        <AmFormItem :label="t('finance.transactions.dialogs.markReceived.reference')">
          <AmInput v-model="reference" :maxlength="255" :disabled="props.loading" />
        </AmFormItem>
        <AmFormItem :label="t('finance.transactions.dialogs.markReceived.note')">
          <AmInput v-model="note" type="textarea" :maxlength="1000" :disabled="props.loading" />
        </AmFormItem>
      </template>
      <!-- /Mark Received -->

      <!-- Refund · Finished stay (AMST-159) -->
      <template v-else-if="props.action === 'refund' && reopenedCents > 0">
        <AmCheckbox
          v-model="adjustBalance"
          :description="
            t('calendar.adjustBalance.alsoAdjustDetails', {
              amount: formatMoney(reopenedCents, props.detail.booking.currency),
            })
          "
          :disabled="props.loading"
          full-width
        >
          {{
            t('calendar.adjustBalance.alsoAdjust', {
              amount: formatMoney(reopenedCents, props.detail.booking.currency),
            })
          }}
        </AmCheckbox>
        <AmFormItem
          v-if="adjustBalance"
          :label="t('calendar.adjustBalance.reason')"
          required
          :error="
            submitted && !adjustmentReason.trim() ? t('calendar.adjustBalance.reasonRequired') : ''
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
      </template>
      <!-- /Refund · Finished stay -->

      <!-- Void -->
      <AmFormItem
        v-else-if="props.action === 'void'"
        :label="t('finance.transactions.dialogs.void.reason')"
        required
        :error="
          submitted && !reason.trim() ? t('finance.transactions.dialogs.void.reasonRequired') : ''
        "
      >
        <AmInput v-model="reason" type="textarea" :maxlength="1000" :disabled="props.loading" />
      </AmFormItem>
      <!-- /Void -->

      <!-- Balance Impact -->
      <div
        v-if="balanceAfter !== null"
        class="amst-transaction-action-dialog__impact am-flex am-justify-content-between am-align-items-center am-gap-16 am-px-16 am-py-12"
        aria-live="polite"
      >
        <span class="medium-14">{{ t('finance.transactions.dialogs.balanceAfter') }}</span>
        <span class="medium-18">{{ balanceAfter }}</span>
      </div>
      <!-- /Balance Impact -->

      <!-- Error -->
      <AmAlert v-if="props.error" type="error" full-width :title="props.error" />
      <!-- /Error -->
    </AmForm>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction
        :priority="props.action === 'mark_received' ? 'primary' : 'danger'"
        :loading="props.loading"
        @click="submit"
      >
        {{ confirmLabel }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Transaction Action Dialog -->
</template>

<script setup lang="ts">
import type { TransactionActionKey, TransactionDetail } from '@ameliastay/shared'
import type { TransactionActionPayload } from '../transactionPresentation'
import { reopenedBalanceCents } from '../transactionPresentation'
import { useTransactionFormat } from '../useTransactionFormat'

const props = defineProps<{
  action: TransactionActionKey
  detail: TransactionDetail
  timezone: string
  loading: boolean
  error: string | null
}>()

const emit = defineEmits<{ confirm: [payload: TransactionActionPayload] }>()

const model = defineModel<boolean>({ required: true })

const { t } = useI18n()
const { formatAmount, formatMoney } = useTransactionFormat()

const { getCurrencyInputOptions } = utilPrice()
const balanceDue = props.detail.booking.balance_due_cents
const received = shallowRef<number | string>(Math.min(props.detail.amount_cents, balanceDue) / 100)
const moneyOptions = computed(() => ({
  ...getCurrencyInputOptions(props.detail.booking.currency),
  precision: 2,
}))
const receivedCents = computed(() => Math.round(Number(received.value) * 100))
/** What arrived may differ from what was expected, but never exceeds the balance due. */
const validAmount = computed(
  () =>
    Number.isSafeInteger(receivedCents.value) &&
    receivedCents.value > 0 &&
    receivedCents.value <= balanceDue,
)
const receivedDate = utilReceivedDate(props.timezone)
const receivedOn = shallowRef(receivedDate.today())
const reference = shallowRef('')
const note = shallowRef('')
const reason = shallowRef('')
const submitted = shallowRef(false)
/** A full gateway refund on a finished stay may settle the balance it reopens (AMST-159). */
const reopenedCents = computed(() =>
  props.action === 'refund' && props.detail.booking.stay_finished
    ? reopenedBalanceCents(props.detail.booking.refund_due_cents, props.detail.amount_cents)
    : 0,
)
const adjustBalance = shallowRef(false)
const adjustmentReason = shallowRef('')

const visible = computed({
  get: () => model.value,
  set: (value: boolean) => {
    if (!props.loading) model.value = value
  },
})

const amount = computed(() => formatAmount(props.detail))

/** The server states the outcome; for a received transfer it follows the amount entered. */
const balanceAfter = computed(() => {
  if (props.action === 'mark_received') {
    return validAmount.value
      ? formatMoney(Math.max(0, balanceDue - receivedCents.value), props.detail.booking.currency)
      : null
  }
  const cents = props.detail.allowed_actions[props.action].balance_due_after_cents
  if (cents === null) return null
  const adjusted = props.action === 'refund' && adjustBalance.value ? reopenedCents.value : 0

  return formatMoney(Math.max(0, cents - adjusted), props.detail.booking.currency)
})

const title = computed(() => {
  if (props.action === 'mark_received') return t('finance.transactions.dialogs.markReceived.title')
  if (props.action === 'refund') {
    return t('finance.transactions.dialogs.refund.title', { amount: amount.value })
  }
  return t('finance.transactions.dialogs.void.title')
})

const subtitle = computed(() => {
  const booking = props.detail.booking.booking_number

  if (props.action === 'mark_received') {
    return t('finance.transactions.dialogs.markReceived.subtitle', {
      amount: amount.value,
      booking,
    })
  }
  if (props.action === 'refund') {
    return t('finance.transactions.dialogs.refund.subtitle', {
      booking,
      gateway: props.detail.gateway
        ? t(`finance.transactions.gateways.${props.detail.gateway}`)
        : '',
    })
  }
  return t('finance.transactions.dialogs.void.subtitle')
})

const confirmLabel = computed(() => {
  if (props.action === 'mark_received')
    return t('finance.transactions.dialogs.markReceived.confirm')
  if (props.action === 'refund') {
    return t('finance.transactions.dialogs.refund.confirm', { amount: amount.value })
  }
  return t('finance.transactions.dialogs.void.confirm')
})

const submit = () => {
  submitted.value = true
  if (props.loading) return

  if (props.action === 'mark_received') {
    if (!receivedOn.value || !validAmount.value) return
    emit('confirm', {
      action: 'mark_received',
      amountCents: receivedCents.value,
      receivedAt: receivedDate.receivedAt(receivedOn.value),
      reference: reference.value.trim(),
      note: note.value.trim(),
    })
    return
  }

  if (props.action === 'void') {
    if (!reason.value.trim()) return
    emit('confirm', { action: 'void', reason: reason.value.trim() })
    return
  }

  if (adjustBalance.value && !adjustmentReason.value.trim()) return
  emit('confirm', {
    action: 'refund',
    adjustmentReason: adjustBalance.value ? adjustmentReason.value.trim() : null,
  })
}
</script>

<style scoped lang="scss">
// Transaction Action Dialog
.amst-transaction-action-dialog {
  // Impact
  &__impact {
    border-radius: 8px;
    background: var(--map-base-danube-fill--4);
  }
}
</style>
