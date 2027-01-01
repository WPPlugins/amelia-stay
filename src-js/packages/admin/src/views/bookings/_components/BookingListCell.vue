<template>
  <!-- Cell Content -->
  <div
    class="amst-booking-cell regular-14 am-flex am-flex-direction-column am-align-items-start am-gap-4"
  >
    <!-- Guest -->
    <template v-if="column === 'guest'">
      <button
        type="button"
        class="amst-booking-cell__guest medium-14"
        :title="row.guest.name || t('bookings.missingGuest')"
        @click.stop="emit('open', row.id)"
      >
        {{ row.guest.name || t('bookings.missingGuest') }}
      </button>
      <span class="regular-12 text-secondary">{{ row.booking_number }}</span>
    </template>
    <!-- /Guest -->
    <!-- Stay -->
    <template v-else-if="column === 'stay'"
      ><span class="medium-14">{{ stay(row) }}</span
      ><span class="regular-12 text-secondary">{{ nights(row) }}</span></template
    >
    <!-- /Stay -->
    <!-- Accommodation -->
    <template v-else-if="column === 'accommodation'">
      <span :title="row.accommodation_type_name || ''">{{
        row.accommodation_type_name || t('common.emptyValue')
      }}</span>
      <span
        class="regular-12 am-flex am-align-items-center am-gap-4"
        :class="{ 'is-warning': row.accommodation_id === null }"
        ><AmIcon
          v-if="row.accommodation_id === null"
          name="warning"
          type="line"
          size="xs"
          outer-size="16px"
          color="var(--map-status-warning-fill-0)"
        />{{ unit(row) }}</span
      >
    </template>
    <!-- /Accommodation -->
    <!-- Status -->
    <template v-else-if="column === 'status'"
      ><AmBadge :color="bookingStatusBadgeColor(row.status)" size="s">{{ status(row) }}</AmBadge
      ><span v-if="hint(row)" class="regular-12 text-secondary" :title="hint(row)">{{
        hint(row)
      }}</span></template
    >
    <!-- /Status -->
    <!-- Payment -->
    <template v-else-if="column === 'payment'"
      ><AmBadge
        v-if="bookingPaymentCaption(row).badge"
        :color="calendarBookingPaymentStateColors[row.payment_summary.state]"
        size="s"
        >{{ t(calendarBookingPaymentStateTranslationKeys[row.payment_summary.state]) }}</AmBadge
      ><span class="regular-12 text-secondary" :title="caption(row)">{{
        caption(row)
      }}</span></template
    >
    <!-- /Payment -->
    <!-- Values -->
    <span v-else-if="column === 'total'" class="medium-14">{{
      money(row.total_amount_cents, row.currency)
    }}</span>
    <span v-else-if="column === 'guests'">{{ occupancy(row) }}</span>
    <span v-else-if="column === 'source'">{{ t(`bookings.sources.${row.source}`) }}</span>
    <span v-else-if="column === 'created_at'" :title="created">{{ created }}</span>
    <!-- /Values -->
  </div>
  <!-- /Cell Content -->
</template>
<script setup lang="ts">
import type { BookingListItem } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { bookingStatusBadgeColor } from '../../bookingStatusPresentation'
import {
  calendarBookingPaymentStateColors,
  calendarBookingPaymentStateTranslationKeys,
} from '../../calendar/calendarBookingDrawerPricing'
import { bookingPaymentCaption } from '../bookingListPresentation'
import { useBookingPresentation } from '../useBookingPresentation'
const props = defineProps<{ row: BookingListItem; column: string; timezone: string }>()
const emit = defineEmits<{ open: [id: number] }>()
const { t, locale } = useI18n()
const { status, stay, nights, occupancy, unit, money, caption, hint } = useBookingPresentation(
  toRef(props, 'timezone'),
)
const created = computed(() =>
  DateTime.fromSQL(props.row.created_at, { zone: 'UTC' })
    .setZone(props.timezone)
    .setLocale(locale.value.replaceAll('_', '-'))
    .toLocaleString(DateTime.DATE_MED),
)
</script>
<style scoped lang="scss">
.amst-booking-cell {
  color: var(--theme-main-text-0);
  min-width: 0;
  width: 100%;
  // Text and badges retain their intrinsic width.
  > span,
  &__guest {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  &__guest {
    border: 0;
    padding: 0;
    background: transparent;
    color: var(--theme-main-text-0);
    text-align: start;
    cursor: pointer;
  }
  .is-warning {
    color: var(--map-status-warning-fill-0);
  }
}
</style>
