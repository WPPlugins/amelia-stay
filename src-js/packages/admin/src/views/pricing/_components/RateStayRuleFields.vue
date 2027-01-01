<template>
  <!-- Check-in, Check-out and Sales Rules -->
  <AmFormItem
    v-for="field in flags"
    :key="field.key"
    class="amst-rate-stay-rule"
    :label="field.label"
    :tooltip="field.key === 'stop_sell' && props.derived ? t('pricing.stopSellHint') : undefined"
    :show-info="props.inherited?.[field.key]"
    info-type="warning"
    :info-text="
      field.key === 'stop_sell'
        ? t('pricing.inheritedStopSellHint')
        : t('pricing.inheritedArrivalHint')
    "
  >
    <AmSelect
      :model-value="model[field.key]?.action ?? 'keep'"
      full-width
      @update:model-value="setFlag(field.key, $event)"
    >
      <AmOption value="keep" :label="t('pricing.keep')" />
      <AmOption value="set" :label="field.close" />
      <AmOption value="clear" :label="field.open" />
    </AmSelect>
  </AmFormItem>
  <!-- /Check-in, Check-out and Sales Rules -->
</template>
<script setup lang="ts">
import type { PricingRestrictionEdits } from '@ameliastay/shared'
const { t } = useI18n()
const props = defineProps<{
  derived: boolean
  inherited?: Record<keyof PricingRestrictionEdits, boolean>
}>()
const model = defineModel<PricingRestrictionEdits>({ required: true })
const flags = computed(
  () =>
    [
      {
        key: 'cta',
        label: t('pricing.ctaLabel'),
        close: t('pricing.closeArrivals'),
        open: t('pricing.openArrivals'),
      },
      {
        key: 'ctd',
        label: t('pricing.ctdLabel'),
        close: t('pricing.closeDepartures'),
        open: t('pricing.openDepartures'),
      },
      {
        key: 'stop_sell',
        label: t('pricing.stop_sell'),
        close: t('pricing.closeSales'),
        open: t('pricing.openSales'),
      },
    ] as const,
)
const setFlag = (key: 'cta' | 'ctd' | 'stop_sell', action: string) => {
  model.value = { ...model.value, [key]: action === 'set' ? { action, value: true } : { action } }
}
</script>
<style scoped lang="scss">
.amst-rate-stay-rule {
  // Same space for floating labels as the editor's other fields.
  margin-top: 10px;
}
</style>
