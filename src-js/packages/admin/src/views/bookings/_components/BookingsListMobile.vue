<template>
  <!-- Mobile Bookings -->
  <div class="amst-bookings-mobile" :aria-busy="loading">
    <AmSkeleton v-if="loading" animated
      ><template #template
        ><div
          v-for="index in 10"
          :key="index"
          class="amst-bookings-mobile__card am-flex am-flex-direction-column am-gap-8 am-py-12 am-px-16"
        >
          <BookingCellSkeleton variant="identity" /><BookingCellSkeleton
            variant="stay"
          /><BookingCellSkeleton variant="accommodation" /><BookingCellSkeleton
            variant="status"
          /></div></template
    ></AmSkeleton>
    <section v-for="group in loading ? [] : groups" :key="group.date">
      <h3 v-if="grouped" class="amst-bookings-mobile__group medium-14 am-py-8 am-px-16">
        <span v-if="group.date === today" class="amst-bookings-mobile__dot" />{{
          groupParts(group.date, group.rows.length).title
        }}<span class="regular-12 text-secondary am-ml-8">{{
          groupParts(group.date, group.rows.length).meta
        }}</span>
      </h3>
      <article
        v-for="row in group.rows"
        :key="row.id"
        class="amst-bookings-mobile__card am-flex am-flex-direction-column am-gap-4 am-py-12 am-px-16"
        @click="emit('open', row.id)"
      >
        <div class="am-flex am-align-items-start am-justify-content-between am-gap-8">
          <button
            type="button"
            class="amst-bookings-mobile__name medium-14"
            @click.stop="emit('open', row.id)"
          >
            {{ row.guest.name || t('bookings.missingGuest') }}</button
          ><AmBadge :color="bookingStatusBadgeColor(row.status)" size="s">{{
            status(row)
          }}</AmBadge>
        </div>
        <span v-if="hint(row)" class="regular-12 text-secondary">{{ hint(row) }}</span>
        <span class="regular-12">{{ stay(row) }} · {{ nights(row) }} · {{ occupancy(row) }}</span>
        <span class="regular-12"
          >{{ row.accommodation_type_name || t('common.emptyValue') }} ·
          <span
            class="amst-bookings-mobile__unit"
            :class="{ 'is-warning': row.accommodation_id === null }"
            ><AmIcon
              v-if="row.accommodation_id === null"
              name="warning"
              type="line"
              size="xs"
              outer-size="16px"
              color="var(--map-status-warning-fill-0)"
            />{{ unit(row) }}</span
          ></span
        >
        <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
          <div class="am-flex am-align-items-center am-gap-8">
            <AmBadge
              v-if="bookingPaymentCaption(row).badge"
              :color="calendarBookingPaymentStateColors[row.payment_summary.state]"
              size="s"
              >{{
                t(calendarBookingPaymentStateTranslationKeys[row.payment_summary.state])
              }}</AmBadge
            ><span class="regular-12 text-secondary">{{ caption(row) }}</span>
          </div>
          <BookingRowActions :row="row" @action="(action) => emit('action', row, action)" />
        </div>
      </article>
    </section>
  </div>
  <!-- /Mobile Bookings -->
</template>
<script setup lang="ts">
import type { BookingListItem } from '@ameliastay/shared'
import { groupBookingArrivals, bookingPaymentCaption } from '../bookingListPresentation'
import { useBookingPresentation } from '../useBookingPresentation'
import { bookingStatusBadgeColor } from '../../bookingStatusPresentation'
import {
  calendarBookingPaymentStateColors,
  calendarBookingPaymentStateTranslationKeys,
} from '../../calendar/calendarBookingDrawerPricing'
import type { BookingRowAction } from '../bookingRowActions'
import BookingRowActions from './BookingRowActions.vue'
import BookingCellSkeleton from '../BookingCellSkeleton.vue'
const props = defineProps<{
  rows: BookingListItem[]
  timezone: string
  today: string
  grouped: boolean
  loading: boolean
}>()
const emit = defineEmits<{
  open: [id: number]
  action: [row: BookingListItem, action: BookingRowAction]
}>()
const { t } = useI18n()
const { status, stay, nights, occupancy, unit, caption, hint, groupParts } = useBookingPresentation(
  toRef(props, 'timezone'),
)
const groups = computed(() =>
  props.grouped ? groupBookingArrivals(props.rows) : [{ date: '', rows: props.rows }],
)
</script>
<style scoped lang="scss">
.amst-bookings-mobile {
  color: var(--theme-main-text-0);
  margin-inline: -16px;
  // Cards follow the shared mobile list spacing.
  &__card {
    border-bottom: 1px solid var(--theme-divider);
    overflow-wrap: anywhere;
  }
  &__name {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--theme-main-text-0);
    text-align: start;
    cursor: pointer;
    overflow-wrap: anywhere;
    min-width: 0;
  }
  &__group {
    margin: 0;
    background: var(--theme-ground-level-2-background);
    border-bottom: 1px solid var(--theme-divider);
  }
  &__dot {
    display: inline-block;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    margin-inline-end: 8px;
    background: var(--map-brand-primary-symbol-0);
  }
  &__unit {
    display: inline-flex;
    vertical-align: bottom;
    align-items: center;
    gap: 4px;
  }
  .is-warning {
    color: var(--map-status-warning-fill-0);
  }
}
</style>
