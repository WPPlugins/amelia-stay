<template>
  <!-- Money Input -->
  <AmInput
    v-model="amount"
    type="money"
    allow-empty
    inputmode="decimal"
    :money-options="{ ...moneyOptions, prefix: '', suffix: '' }"
  >
    <template v-if="moneyOptions.prefix" #prefix
      ><span class="regular-16 text-secondary">{{ moneyOptions.prefix }}</span></template
    >
    <template v-if="moneyOptions.suffix" #suffix
      ><span class="regular-16 text-secondary">{{ moneyOptions.suffix }}</span></template
    >
  </AmInput>
  <!-- /Money Input -->
</template>
<script setup lang="ts">
import { AmInput } from '@admin/components/form/slottedDsComponents'

const { getCurrencyInputOptions } = utilPrice()
const props = defineProps<{ currency: string }>()
const amount = defineModel<number | null>({ required: true })
const moneyOptions = computed(() => ({ ...getCurrencyInputOptions(props.currency), precision: 2 }))
</script>
