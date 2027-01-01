<template>
  <section class="am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <header class="am-flex am-align-items-center am-gap-8 medium-14">
      <AmIcon name="gift" type="line" color="var(--map-base-danube-symbol-2)" />
      {{ t('calendar.bookingDrawer.extras.title') }}
    </header>
    <!-- /Header -->
    <!-- Frozen lines -->
    <div
      v-for="line in details.extras"
      :key="line.id"
      class="extra-line am-flex am-align-items-center am-gap-12"
    >
      <div class="am-flex am-flex-direction-column am-gap-4 am-flex-1">
        <span class="medium-14">{{ line.name }}</span>
        <span class="regular-12 text-secondary">{{ caption(line, details.currency) }}</span>
      </div>
      <span class="medium-14">{{
        line.amount_cents
          ? formatPrice(line.amount_cents / 100, details.currency)
          : t('calendar.bookingDrawer.extras.free')
      }}</span>
      <slot name="actions" :line="line" />
    </div>
    <!-- /Frozen lines -->
    <slot />
  </section>
</template>
<script setup lang="ts">
import type { CalendarBookingDrawerDetail } from '@ameliastay/shared'
import { useExtraCaption } from '../calendarExtraCaption'
defineProps<{ details: CalendarBookingDrawerDetail }>()
const { t } = useI18n()
const { formatPrice } = utilPrice()
const caption = useExtraCaption()
</script>
<style scoped lang="scss">
// Frozen lines
.extra-line {
  overflow-wrap: anywhere;
}
.extra-line + .extra-line {
  border-top: 1px solid var(--theme-divider);
  padding-top: 12px;
}
</style>
