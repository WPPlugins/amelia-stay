<template>
  <!-- Bank Transfer -->
  <SettingsCard
    class="amst-payments-bank"
    :title="t('settings.payments.bankTransfer.title')"
    :description="t('settings.payments.bankTransfer.description')"
    actions-top
  >
    <template #actions>
      <AmFormItem :error="store.errors.bankTransfer.enabled">
        <AmSwitch
          :model-value="form.enabled"
          :aria-label="t('settings.payments.bankTransfer.title')"
          @update:model-value="store.setField('bankTransfer', 'enabled', $event)"
        />
      </AmFormItem>
    </template>
    <!-- Save Error -->
    <AmAlert
      v-if="store.gatewayErrors.bankTransfer"
      type="error"
      :title="store.gatewayErrors.bankTransfer"
      full-width
    />
    <!-- /Save Error -->
    <!-- Bank Details -->
    <template v-if="form.enabled">
      <div class="amst-payments-bank__row">
        <AmFormItem
          :label="t('settings.payments.bankTransfer.accountHolder')"
          :error="store.errors.bankTransfer.accountHolder"
          required
        >
          <AmInput
            :model-value="form.accountHolder"
            :maxlength="100"
            @update:model-value="store.setField('bankTransfer', 'accountHolder', $event)"
          />
        </AmFormItem>
        <AmFormItem
          :label="t('settings.payments.bankTransfer.bankName')"
          :error="store.errors.bankTransfer.bankName"
        >
          <AmInput
            :model-value="form.bankName"
            :maxlength="100"
            @update:model-value="store.setField('bankTransfer', 'bankName', $event)"
          />
        </AmFormItem>
      </div>
      <AmFormItem
        :label="t('settings.payments.bankTransfer.accountNumber')"
        :error="store.errors.bankTransfer.accountNumber"
        required
      >
        <AmInput
          :model-value="form.accountNumber"
          :maxlength="64"
          @update:model-value="store.setField('bankTransfer', 'accountNumber', $event)"
        />
      </AmFormItem>
      <div class="amst-payments-bank__row amst-payments-bank__row--deadline">
        <AmFormItem
          :label="t('settings.payments.bankTransfer.deadlineDays')"
          :error="store.errors.bankTransfer.deadlineDays"
        >
          <AmInputNumber
            :model-value="form.deadlineDays"
            :min="1"
            :max="365"
            :precision="0"
            :step="1"
            full-width
            @update:model-value="store.setField('bankTransfer', 'deadlineDays', $event)"
          />
        </AmFormItem>
        <AmFormItem :error="store.errors.bankTransfer.deadlineBasis">
          <AmSegmented
            :model-value="form.deadlineBasis"
            :options="basisOptions"
            variant="d"
            full-width
            :aria-label="t('settings.payments.bankTransfer.deadlineBasis')"
            @update:model-value="store.setField('bankTransfer', 'deadlineBasis', $event)"
          />
        </AmFormItem>
      </div>
      <!-- Payment Reference -->
      <div class="am-flex am-flex-direction-column am-gap-4">
        <span class="medium-14">{{ t('settings.payments.bankTransfer.paymentReference') }}</span>
        <span class="amst-payments-bank__reference regular-14 text-secondary">{{
          t('settings.payments.bankTransfer.referenceExample', {
            example: store.saved.bankTransfer?.payment_reference_example ?? '',
          })
        }}</span>
      </div>
      <!-- /Payment Reference -->
      <AmFormItem
        :label="t('settings.payments.bankTransfer.instructions')"
        :error="store.errors.bankTransfer.instructions"
      >
        <AmInput
          :model-value="form.instructions"
          class="amst-payments-bank__instructions"
          type="textarea"
          :rows="3"
          resize="none"
          :maxlength="1000"
          @update:model-value="store.setField('bankTransfer', 'instructions', $event)"
        />
      </AmFormItem>
    </template>
    <!-- /Bank Details -->
  </SettingsCard>
  <!-- /Bank Transfer -->
</template>
<script setup lang="ts">
import SettingsCard from '../../../_components/SettingsCard.vue'

const { t } = useI18n()
const store = useSettingsPaymentsStore()
const form = computed(() => store.forms.bankTransfer)
const basisOptions = computed(() => [
  { label: t('settings.payments.bankTransfer.beforeArrival'), value: 'before_arrival' },
  { label: t('settings.payments.bankTransfer.afterBooking'), value: 'after_booking' },
])
</script>
<style scoped lang="scss">
.amst-payments-bank {
  container-type: inline-size;
  // Rows
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px 12px;
  }
  // Payment Reference
  &__reference {
    overflow-wrap: anywhere;
  }
  // Instructions
  &__instructions :deep(textarea) {
    height: 96px;
  }
  // Wide Content
  @container (min-width: 440px) {
    &__row {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    // Deadline
    &__row--deadline {
      grid-template-columns: minmax(0, 1fr) max-content;
    }
  }
}
</style>
