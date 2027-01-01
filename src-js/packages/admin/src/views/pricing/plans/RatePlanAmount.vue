<template>
  <!-- Optional Amount -->
  <RateMoneyInput v-model="amount" :currency="currency" :disabled="disabled" />
  <!-- /Optional Amount -->
</template>
<script setup lang="ts">
import RateMoneyInput from '../_components/RateMoneyInput.vue'
defineProps<{ currency: string; disabled?: boolean }>()
const amount = defineModel<number | null>({ required: true })
</script>
