<template>
  <!-- Payments -->
  <WelcomeCard
    v-if="adminExtension.paymentsNote"
    class="amst-welcome-payments-note am-flex am-flex-direction-column am-gap-8"
  >
    <span class="medium-12 text-secondary">{{ t('welcome.paymentsNote.title') }}</span>
    <span class="regular-14">{{ t('welcome.paymentsNote.text') }}</span>
  </WelcomeCard>
  <!-- /Payments -->
</template>

<script setup lang="ts">
import { adminExtension } from '@admin/extension'
import WelcomeCard from './WelcomeCard.vue'

const { t } = useI18n()
</script>

<style scoped lang="scss">
.amst-welcome-payments-note {
  color: var(--map-base-yankees-text-0);
}
</style>
