<template>
  <!-- Payment At Booking -->
  <AmAlert
    v-if="store.noPaymentGateways"
    type="warning"
    :title="t('settings.payments.noPaymentTitle')"
    :description="t(`settings.payments.noPayment.${store.noPaymentGateways}`)"
    :action="openPolicies"
    :action-text="t('settings.payments.openPolicies')"
    full-width
  />
  <AmAlert
    v-else
    :title="t('settings.payments.bookingNoteTitle')"
    :description="t('settings.payments.bookingNote')"
    full-width
  />
  <!-- /Payment At Booking -->
</template>
<script setup lang="ts">
const { t } = useI18n()
const store = useSettingsPaymentsStore()
const { redirectToWordPressAdminPage } = utilRedirect()

const openPolicies = () => redirectToWordPressAdminPage(WP_AMELIA_STAY_PRICING_PAGE, '/policies')
</script>
