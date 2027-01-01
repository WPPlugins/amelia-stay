<template>
  <!-- Tax Details Form -->
  <AmForm class="amst-tax-manage-form" @submit.prevent>
    <!-- Internal Name -->
    <AmFormItem :label="t('pricing.tax.form.internalName')" :error="errors.internalName" required>
      <AmInput
        :model-value="form.internalName"
        @update:model-value="setFieldValue('internalName', String($event ?? ''))"
        @blur="touchField('internalName')"
      />
    </AmFormItem>
    <!-- /Internal Name -->

    <!-- Public Title -->
    <AmFormItem :label="t('pricing.tax.form.publicTitle')" :error="errors.publicTitle" required>
      <AmInput
        :model-value="form.publicTitle"
        @update:model-value="setFieldValue('publicTitle', String($event ?? ''))"
        @blur="touchField('publicTitle')"
      />
    </AmFormItem>
    <!-- /Public Title -->

    <!-- Code -->
    <AmFormItem :label="t('pricing.tax.form.code')">
      <AmInput
        :model-value="form.code"
        @update:model-value="setFieldValue('code', String($event ?? ''))"
      />
    </AmFormItem>
    <!-- /Code -->

    <!-- Kind -->
    <AmFormItem :label="t('pricing.tax.form.kind')">
      <AmSelect :model-value="form.kind" @update:model-value="setKind(String($event))">
        <AmOption value="tax" :label="t('pricing.tax.values.tax')" />
        <AmOption value="fee" :label="t('pricing.tax.values.fee')" />
      </AmSelect>
    </AmFormItem>
    <!-- /Kind -->

    <!-- Status -->
    <AmFormItem :label="t('pricing.tax.form.status')">
      <AmSelect
        :model-value="form.isActive"
        @update:model-value="setFieldValue('isActive', Boolean($event))"
      >
        <AmOption :value="true" :label="t('pricing.tax.status.active')" />
        <AmOption :value="false" :label="t('pricing.tax.status.inactive')" />
      </AmSelect>
    </AmFormItem>
    <!-- /Status -->
  </AmForm>
  <!-- /Tax Details Form -->
</template>

<script setup lang="ts">
import type { ChargeKind } from '@ameliastay/shared'
import { useChargeManageStore } from '@admin/stores/pages/pricing/chargeManageStore'

const { t } = useI18n()

const chargeManageStore = useChargeManageStore()
const { errors, form } = storeToRefs(chargeManageStore)
const { setFieldValue, touchField } = chargeManageStore

const setKind = (value: string) => {
  const nextKind = (value === 'fee' ? 'fee' : 'tax') as ChargeKind
  setFieldValue('kind', nextKind)

  if (nextKind === 'fee') {
    setFieldValue('isInclusive', false)
    setFieldValue('isCompound', false)
  }
}
</script>
