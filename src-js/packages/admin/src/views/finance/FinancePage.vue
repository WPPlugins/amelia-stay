<template>
  <!-- Finance Page -->
  <ViewPageLayout class="amst-finance">
    <FinanceTransactionsTab />
  </ViewPageLayout>
  <!-- /Finance Page -->
</template>

<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core'
import FinanceTransactionsTab from './transactions/FinanceTransactionsTab.vue'

const { t } = useI18n()
const mobile = useMediaQuery('(max-width: 767px)')

provide(
  'pageTitle',
  computed(() => t(mobile.value ? 'finance.tabs.transactions' : 'finance.title')),
)
</script>
