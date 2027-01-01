<template>
  <!-- Booking Action Dialog -->
  <AmDialog
    v-model="visible"
    class="amst-calendar-form-dialog amst-calendar-booking-overflow-dialog"
    :title="dialogTitle"
    width="600"
    show-close
    destroy-on-close
    @closed="reset"
  >
    <div class="am-flex am-flex-direction-column am-gap-16">
      <AmAlert type="warning" full-width :title="dialogMessage" :description="dialogDescription" />

      <!-- Amounts Changed -->
      <AmAlert
        v-if="preview.changed.value"
        type="warning"
        full-width
        data-testid="settlement-changed"
        :title="t('calendar.settlementPreview.changed.title')"
        :description="t('calendar.settlementPreview.changed.body')"
      />
      <!-- /Amounts Changed -->

      <!-- Calculation Error -->
      <AmAlert
        v-if="preview.state.value === 'error'"
        type="error"
        full-width
        data-testid="settlement-error"
        :title="t('calendar.settlementPreview.error.title')"
        :description="t('calendar.settlementPreview.error.body')"
        :action="retry"
        :action-text="t('calendar.settlementPreview.error.retry')"
      />
      <!-- /Calculation Error -->

      <!-- No Booking Policy -->
      <AmAlert
        v-if="preview.snapshotMissing.value"
        type="neutral"
        full-width
        data-testid="settlement-no-policy"
        :title="t('calendar.settlementPreview.noPolicy.title')"
        :description="noPolicyBody"
      />
      <!-- /No Booking Policy -->

      <!-- Financial Summary -->
      <template v-if="showSummary">
        <BookingSettlementSummary
          :action="settlementAction"
          :loading="preview.state.value === 'loading'"
          :presentation="presentation"
        />
        <template v-if="presentation && preview.state.value === 'ready'">
          <AmAlert
            v-for="note in presentation.notes"
            :key="note.key"
            class="amst-settlement-note"
            :type="note.type"
            full-width
            :show-icon="false"
            :description="note.text"
            :data-testid="`settlement-note-${note.key}`"
          />
        </template>
      </template>
      <!-- /Financial Summary -->

      <!-- Fee Choice -->
      <AmCheckbox
        v-if="showFeeChoice"
        :model-value="preview.waiveFee.value"
        full-width
        data-testid="settlement-waive"
        @update:model-value="toggleWaiveFee"
      >
        <span class="regular-14">{{ waiveLabel }}</span>
      </AmCheckbox>
      <!-- /Fee Choice -->

      <!-- Cancellation Reason -->
      <AmInput
        v-if="props.action === 'cancel'"
        v-model="reason"
        type="textarea"
        resize="vertical"
        :rows="3"
        :placeholder="t('calendar.bookingDrawer.overflow.cancelReason')"
      />
      <!-- /Cancellation Reason -->
    </div>

    <!-- Footer -->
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
        priority="danger"
        data-testid="settlement-confirm"
        :disabled="!preview.canConfirm.value || isChecking"
        :loading="props.loading"
        @click="confirm"
      >
        {{ confirmLabel }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Booking Action Dialog -->
</template>

<script setup lang="ts">
import type { BookingSettlementAction } from '@ameliastay/shared'
import BookingSettlementSummary from '@admin/components/booking/settlement/BookingSettlementSummary.vue'
import { presentSettlement } from '@admin/components/booking/settlement/bookingSettlementPresentation'
import { useBookingSettlementPreview } from '@admin/components/booking/settlement/useBookingSettlementPreview'
import type { SettlementCommitPayload } from '@admin/components/booking/settlement/useBookingSettlementPreview'

type OverflowAction = 'cancel' | 'no-show'

const props = defineProps<{
  action: OverflowAction
  bookingId: number | null
  loading: boolean
  modelValue: boolean
  propertyId: number
}>()

const emit = defineEmits<{
  confirm: [payload: SettlementCommitPayload]
  'update:modelValue': [value: boolean]
}>()

const { t, locale } = useI18n()
const { formatPrice } = utilPrice()

const reason = shallowRef('')
const isChecking = shallowRef(false)

const settlementAction = computed<BookingSettlementAction>(() =>
  props.action === 'cancel' ? 'cancel' : 'no_show',
)
const preview = useBookingSettlementPreview({
  bookingId: () => props.bookingId,
  propertyId: () => props.propertyId,
  action: () => settlementAction.value,
})

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
const isCancel = computed(() => props.action === 'cancel')
const showFeeChoice = computed(
  () =>
    !isCancel.value ||
    preview.snapshotMissing.value ||
    preview.waiveFee.value ||
    (preview.unwaivedPenaltyCents.value ?? 0) > 0,
)
const dialogTitle = computed(() =>
  isCancel.value
    ? t('calendar.bookingDrawer.overflow.cancelTitle')
    : t('calendar.bookingDrawer.overflow.noShowTitle'),
)
const dialogMessage = computed(() =>
  isCancel.value
    ? t('calendar.bookingDrawer.overflow.cancelWarning')
    : t('calendar.bookingDrawer.overflow.noShowWarning'),
)
const dialogDescription = computed(() =>
  isCancel.value
    ? t('calendar.bookingDrawer.overflow.cancelDescription')
    : t('calendar.bookingDrawer.overflow.noShowDescription'),
)
const confirmLabel = computed(() =>
  isCancel.value
    ? t('calendar.bookingDrawer.actions.cancelBooking')
    : t('calendar.bookingDrawer.actions.markNoShow'),
)
const noPolicyBody = computed(() =>
  isCancel.value
    ? t('calendar.settlementPreview.noPolicy.cancelBody')
    : t('calendar.settlementPreview.noPolicy.noShowBody'),
)
const waiveLabel = computed(() => {
  if (preview.snapshotMissing.value) {
    return isCancel.value
      ? t('calendar.settlementPreview.noPolicy.cancelOption')
      : t('calendar.settlementPreview.noPolicy.noShowOption')
  }

  return isCancel.value
    ? t('calendar.bookingDrawer.overflow.waiveFee')
    : t('calendar.settlementPreview.waiveNoShowFee')
})
const presentation = computed(() =>
  preview.settlement.value
    ? presentSettlement(preview.settlement.value, settlementAction.value, {
        t: (key, named, plural) =>
          plural === undefined ? t(key, named ?? {}) : t(key, named ?? {}, plural),
        money: (cents, currency) => formatPrice(cents / 100, currency, true, true, 2),
        locale: locale.value.replace(/_/g, '-'),
      })
    : null,
)
/** The summary shows while loading or with amounts; it is hidden on error and before the no-fee choice. */
const showSummary = computed(
  () =>
    preview.state.value === 'loading' ||
    (preview.state.value === 'ready' && preview.settlement.value !== null),
)

watch(
  () => props.modelValue,
  (open) => {
    if (open) void preview.open()
  },
  { immediate: true },
)

const toggleWaiveFee = (value: boolean | string | number) => {
  void preview.setWaiveFee(value === true)
}

const retry = () => {
  void preview.load()
}

const confirm = async () => {
  isChecking.value = true
  try {
    if (!(await preview.ensureFresh())) return
  } finally {
    isChecking.value = false
  }

  const expected = preview.expectation()
  if (!expected) return

  preview.acknowledgeChange()
  emit('confirm', {
    reason: isCancel.value ? reason.value.trim() || null : null,
    waiveFee: preview.waiveFee.value,
    expected,
  })
}

/** Called by the opener when the commit fails; true when it was a 409 and new amounts are shown. */
const handleCommitError = (caught: unknown): boolean => preview.applyCommitError(caught)

const reset = () => {
  reason.value = ''
  isChecking.value = false
  preview.reset()
}

defineExpose({ handleCommitError })
</script>

<style scoped lang="scss">
// Cancellation Reason
.amst-calendar-booking-overflow-dialog :deep(.el-textarea__inner) {
  height: 96px;
}

// Amount Due and Manual Refund Notes
.amst-settlement-note.am-alert__type__warning :deep(.am-alert__desc) {
  color: var(--map-status-warning-symbol-1);
}
</style>
