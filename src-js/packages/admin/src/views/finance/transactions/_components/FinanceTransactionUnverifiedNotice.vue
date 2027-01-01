<template>
  <!-- Unverified Payments Notice -->
  <AmAlert
    v-if="props.count > 0"
    class="amst-transaction-unverified-notice"
    type="warning"
    :title="t('finance.transactions.unverified.notice', { count: props.count }, props.count)"
    :description="t('finance.transactions.unverified.noticeText')"
    :action="viewPayments"
    :action-text="t('finance.transactions.unverified.viewPayments')"
    full-width
  />
  <!-- /Unverified Payments Notice -->
</template>

<script setup lang="ts">
const props = defineProps<{
  /** Payments of the last 30 days that could not be verified. */
  count: number
}>()

const emit = defineEmits<{
  view: []
}>()

const { t } = useI18n()

const viewPayments = () => {
  emit('view')
}
</script>
