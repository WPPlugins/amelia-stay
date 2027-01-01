<template>
  <!-- Payments -->
  <PageEmptyState v-if="store.propertyId === null" :title="t('settings.payments.noProperty')" />
  <AmForm v-else class="am-flex am-flex-direction-column am-gap-24" @submit.prevent>
    <PaymentsSquareCard />
    <PaymentsBankTransferCard />
    <PaymentsBookingNote />
  </AmForm>
  <!-- /Payments -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import PaymentsSquareCard from './_components/PaymentsSquareCard.vue'
import PaymentsBankTransferCard from './_components/PaymentsBankTransferCard.vue'
import PaymentsBookingNote from './_components/PaymentsBookingNote.vue'
import { connectReturn } from './connectReturn'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const store = useSettingsPaymentsStore()
// The middleware sends the admin back to #/payments with the outcome of a connect.
onMounted(() => {
  const outcome = connectReturn(route.query, store.propertyId)
  if (!outcome) return
  AmMessage({ message: t(outcome.messageKey), type: outcome.type })
  void router.replace({ query: {} })
})
</script>
