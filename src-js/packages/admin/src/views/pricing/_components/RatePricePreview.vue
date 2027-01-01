<template>
  <!-- Server Price Preview -->
  <section
    class="amst-rate-preview am-flex am-flex-direction-column am-gap-8 am-p-16"
    aria-live="polite"
  >
    <strong class="medium-14">{{ t('pricing.preview') }}</strong>
    <strong class="medium-16">{{ t('pricing.effective') }}: {{ finalPrice }}</strong>
    <p v-if="calculation" class="regular-14 text-secondary">{{ calculation }}</p>
    <!-- Preview Notes -->
    <div
      v-if="!preview.changed_cells || preview.protected_overrides.length"
      class="am-flex am-flex-direction-column am-gap-4 am-pt-8"
    >
      <p v-if="!preview.changed_cells" class="regular-12 text-secondary">
        {{ t('pricing.noChange') }}
      </p>
      <p v-if="preview.protected_overrides.length" class="regular-12 text-secondary">
        {{
          t(
            preview.protected_overrides.length === 1
              ? 'pricing.oneOverridePreserved'
              : 'pricing.protected',
            { count: preview.protected_overrides.length },
          )
        }}
      </p>
    </div>
    <!-- /Preview Notes -->
  </section>
  <!-- /Server Price Preview -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import type { PricingPreview, RateCalendarCell } from '@ameliastay/shared'
import { previewPrice, previewMultiplier } from '../ratePricePreview'

const { t, locale } = useI18n()
const { formatPrice } = utilPrice()
const props = defineProps<{
  preview: PricingPreview
  cell: RateCalendarCell
}>()
const price = computed(() => previewPrice(props.preview, props.cell))
const finalPrice = computed(() => money(price.value?.amount_adjusted_cents))
const calculation = computed(() => {
  const { date } = props.cell
  const base = money(price.value?.amount_cents)
  const multiplier = previewMultiplier(props.preview, date, price.value)
  if (multiplier === 1) return ''
  return multiplier === null
    ? `${t('pricing.baseShort')}: ${base}`
    : t('pricing.baseCalculation', {
        amount: base,
        day: DateTime.fromISO(date).setLocale(locale.value.replace('_', '-')).toFormat('cccc'),
        multiplier: new Intl.NumberFormat(locale.value.replace('_', '-'), {
          maximumFractionDigits: 4,
        }).format(multiplier),
      })
})
const money = (value: unknown) =>
  typeof value === 'number'
    ? formatPrice(value / 100, props.preview.currency)
    : t('common.emptyValue')
</script>
<style scoped lang="scss">
.amst-rate-preview {
  background: var(--theme-main-yankees--4);
  border-radius: 8px;
  min-width: 0;
  p {
    margin: 0;
  }
}
</style>
