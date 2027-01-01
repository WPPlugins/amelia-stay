<template>
  <!-- Booking History -->
  <section class="amst-guests-drawer-history am-flex am-flex-direction-column am-gap-16">
    <!-- Header -->
    <div class="am-flex am-align-items-center am-gap-4">
      <AmIcon name="time-history" type="line" color="var(--map-base-danube-symbol-2)" />
      <span class="medium-14">{{ t('guests.drawer.bookingHistory') }}</span>
    </div>
    <!-- /Header -->

    <!-- Loading -->
    <AmSkeleton v-if="props.loading">
      <template #template>
        <div class="am-flex am-flex-direction-column am-gap-16">
          <AmSkeletonItem v-for="item in 5" :key="item" style="height: 42px" />
        </div>
      </template>
    </AmSkeleton>
    <!-- /Loading -->

    <!-- Empty -->
    <span v-else-if="props.bookings.length === 0" class="regular-14 text-secondary">
      {{ t('guests.drawer.emptyBookingHistory') }}
    </span>
    <!-- /Empty -->

    <!-- Bookings -->
    <template v-else>
      <div
        v-for="(booking, index) in props.bookings"
        :key="booking.id"
        class="amst-guests-drawer-history__row"
        role="button"
        tabindex="0"
        @click="emit('openBooking', booking)"
        @keydown.enter="emit('openBooking', booking)"
        @keydown.space.prevent="emit('openBooking', booking)"
        :class="{ 'amst-guests-drawer-history__row--last': index === props.bookings.length - 1 }"
      >
        <div class="amst-guests-drawer-history__row__info">
          <span class="regular-14 am-text-cut">
            {{ bookingTitle(booking) }}
          </span>
          <span class="regular-12 text-secondary am-text-cut">
            {{ bookingDateMeta(booking) }}
          </span>
        </div>
        <div class="amst-guests-drawer-history__row__aside">
          <!-- Amount -->
          <span class="amst-guests-drawer-history__amount am-flex am-align-items-center am-gap-4">
            <span class="amst-guests-drawer-history__amount__value medium-14">
              {{ formatBookingAmount(booking) }}
            </span>
            <span
              v-if="props.showAmountLabels && booking.display_amount_label"
              class="regular-10 text-secondary"
            >
              {{ displayAmountLabel(booking.display_amount_label) }}
            </span>
          </span>
          <!-- /Amount -->

          <!-- Status -->
          <AmBadge :color="bookingStatusBadgeColor(booking.status)" size="s">
            {{ statusLabel(booking) }}
          </AmBadge>
          <!-- /Status -->
        </div>
        <div v-if="index < props.bookings.length - 1" class="amst-guests-drawer-history__divider" />
      </div>

      <!-- View All -->
      <AmButtonAction
        v-if="showViewAll"
        class="amst-guests-drawer-history__view-all"
        priority="secondary"
        @click="emit('pageChange', 1, 10)"
      >
        {{ t('guests.drawer.viewAllBookings') }}
      </AmButtonAction>
      <!-- /View All -->
      <!-- History Pagination -->
      <AmPagination
        v-if="props.pagination && props.pagination.per_page > 5"
        :current-page="props.pagination.page"
        :page-size="props.pagination.per_page"
        :total="props.pagination.total"
        @update:current-page="emit('pageChange', $event, props.pagination.per_page)"
        @update:page-size="emit('pageChange', 1, $event)"
      />
      <!-- /History Pagination -->
    </template>
    <!-- /Bookings -->
  </section>
  <!-- /Booking History -->
</template>

<script setup lang="ts">
import { DateTime } from 'luxon'
import type { GuestBookingHistoryItem, GuestListPagination } from '@ameliastay/shared'
import { bookingStatusBadgeColor, bookingStatusLabelKey } from '../../bookingStatusPresentation'

interface Props {
  bookings: GuestBookingHistoryItem[]
  loading: boolean
  pagination: GuestListPagination | null
  showAmountLabels?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  showAmountLabels: true,
})

const emit = defineEmits<{
  openBooking: [booking: GuestBookingHistoryItem]
  pageChange: [page: number, pageSize: number]
}>()

const { formatDate } = utilDateFormatter()
const { formatPrice } = utilPrice()
const { t } = useI18n()

const showViewAll = computed(
  () => (props.pagination?.total ?? 0) > 5 && props.pagination?.per_page === 5,
)

const bookingTitle = (booking: GuestBookingHistoryItem): string => {
  const propertyName = booking.property_name || `#${booking.property_id}`
  const accommodationTypeName =
    booking.accommodation_type_name || booking.booking_number || `#${booking.id}`

  return `${propertyName} · ${accommodationTypeName}`
}

const nightsBetween = (checkIn: string, checkOut: string | null): number => {
  if (!checkOut) {
    return 0
  }

  const start = DateTime.fromISO(checkIn)
  const end = DateTime.fromISO(checkOut)

  if (!start.isValid || !end.isValid) {
    return 0
  }

  return Math.max(0, Math.round(end.diff(start, 'days').days))
}

const bookingDateMeta = (booking: GuestBookingHistoryItem): string => {
  const nights = nightsBetween(booking.check_in, booking.check_out)

  return `${formatDate(booking.check_in)} → ${formatDate(booking.check_out)} · ${t(
    'guests.drawer.nights',
    {
      count: nights,
    },
  )}`
}

const formatBookingAmount = (booking: GuestBookingHistoryItem): string => {
  return formatPrice(booking.display_amount_cents / 100, booking.currency ?? undefined)
}

const displayAmountLabel = (
  label: NonNullable<GuestBookingHistoryItem['display_amount_label']>,
) => {
  const labels: Record<NonNullable<GuestBookingHistoryItem['display_amount_label']>, string> = {
    retained: t('guests.drawer.amountLabels.retained'),
    refunded: t('guests.drawer.amountLabels.refunded'),
    no_show_fee: t('guests.drawer.amountLabels.no_show_fee'),
  }

  return labels[label]
}

const statusLabel = (booking: GuestBookingHistoryItem): string => {
  const labelKey = bookingStatusLabelKey(booking.status, booking.payment_condition)

  return labelKey ? t(`guests.statuses.${labelKey}`) : t('guests.statuses.unknown')
}
</script>

<style scoped lang="scss">
// Guests Drawer History
.amst-guests-drawer-history {
  // Row
  &__row {
    position: relative;
    cursor: pointer;

    &:focus-visible {
      outline: 2px solid var(--map-brand-primary-stroke-0);
      outline-offset: 4px;
    }
    display: flex;
    gap: 8px;
    align-items: center;
    min-width: 0;
    padding-bottom: 16px;

    &--last {
      padding-bottom: 0;
    }

    // Info
    &__info {
      display: flex;
      flex: 1 1 auto;
      flex-direction: column;
      gap: 2px;
      min-width: 0;
    }

    // Aside
    &__aside {
      display: flex;
      flex: 0 0 auto;
      flex-direction: column;
      align-items: flex-end;
      gap: 4px;
    }
  }

  // Divider
  &__divider {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    height: 1px;
    background: var(--map-base-danube-stroke--2);
  }

  // Amount
  &__amount {
    justify-content: flex-end;
    max-width: 160px;
    height: 20px;
    white-space: nowrap;

    // Value
    &__value {
      line-height: 20px;
    }
  }

  // View All
  &__view-all {
    align-self: stretch;
  }
}
</style>
