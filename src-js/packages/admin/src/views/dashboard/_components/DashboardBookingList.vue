<template>
  <!-- Table -->
  <AmTable
    v-if="props.width >= 560"
    :key="`${props.inHouse}-${props.width}`"
    class="amst-dashboard-booking-table"
    :data="rows"
    :hoverable="true"
    @sort="handleSort"
    @row-click="emit('open', $event)"
  >
    <AmTableColumn
      :prop="props.inHouse ? 'accommodation' : 'time'"
      :label="t(`dashboard.bookings.columns.${props.inHouse ? 'accommodation' : 'time'}`)"
      :width="80"
      :sortable="true"
    >
      <template #default="{ row }">
        <div class="am-flex am-flex-direction-column am-gap-4">
          <span class="medium-14">{{ props.inHouse ? row.accommodation : row.time }}</span>
          <span class="regular-12 text-secondary">{{ leadingDetail(row) }}</span>
        </div>
      </template>
    </AmTableColumn>
    <AmTableColumn prop="guest" :label="t('dashboard.bookings.columns.guest')" :width="280">
      <template #default="{ row }">
        <div class="am-flex am-flex-direction-column am-gap-4">
          <button
            class="amst-dashboard-booking-list__guest medium-14"
            @click.stop="emit('open', row)"
          >
            {{ row.guest }}
          </button>
          <span class="regular-12 text-secondary">
            {{ row.bookingNumber }} · {{ t('dashboard.bookings.nights', { count: row.nights }) }}
          </span>
        </div>
      </template>
    </AmTableColumn>
    <AmTableColumn
      :prop="props.inHouse ? 'stay' : 'accommodation'"
      :label="t(`dashboard.bookings.columns.${props.inHouse ? 'stay' : 'accommodation'}`)"
      :width="120"
      :sortable="!props.inHouse"
    >
      <template #default="{ row }">
        <span class="regular-12 text-secondary">
          {{
            props.inHouse
              ? t('dashboard.bookings.nights', { count: row.nights })
              : (row.accommodation ?? row.accommodationType)
          }}
        </span>
      </template>
    </AmTableColumn>
    <AmTableColumn prop="status" :label="t('dashboard.bookings.columns.status')" :width="120">
      <template #default="{ row }">
        <AmBadge :color="badgeColor(row)" size="s">
          {{ statusLabel(row) }}
        </AmBadge>
      </template>
    </AmTableColumn>
    <!-- Booking Actions -->
    <AmTableColumn fixed="right" type="scroll">
      <template #default="{ row }">
        <AmButtonAction
          :ref="(el: unknown) => setContextMenuButtonRef(row.id, el)"
          icon-start="dots"
          type="ghost"
          priority="secondary"
          size="xs"
          :aria-label="t('dashboard.actions.bookingMenu')"
          @click.stop="openBookingActions(row)"
        />
      </template>
    </AmTableColumn>
    <!-- /Booking Actions -->
  </AmTable>
  <!-- /Table -->

  <!-- Mobile Rows -->
  <div v-else class="amst-dashboard-booking-list">
    <div
      v-for="booking in props.bookings"
      :key="booking.id"
      class="amst-dashboard-booking-list__row"
    >
      <div class="amst-dashboard-booking-list__leading am-flex am-flex-direction-column am-gap-4">
        <span class="medium-14">{{ props.inHouse ? booking.accommodation : booking.time }}</span>
        <span class="regular-12 text-secondary">{{ leadingDetail(booking) }}</span>
      </div>
      <div class="amst-dashboard-booking-list__details am-flex am-flex-direction-column am-gap-4">
        <button class="amst-dashboard-booking-list__guest medium-14" @click="emit('open', booking)">
          {{ booking.guest }}
        </button>
        <span class="regular-12 text-secondary">
          {{
            props.inHouse
              ? booking.accommodationType
              : (booking.accommodation ?? booking.accommodationType)
          }}
          · {{ t('dashboard.bookings.nights', { count: booking.nights }) }}<br />{{
            booking.bookingNumber
          }}
        </span>
      </div>
      <AmBadge class="amst-dashboard-booking-list__status" :color="badgeColor(booking)" size="s">
        {{ statusLabel(booking) }}
      </AmBadge>
      <AmButtonAction
        :ref="(el: unknown) => setContextMenuButtonRef(booking.id, el)"
        class="amst-dashboard-booking-list__action"
        icon-start="dots"
        priority="secondary"
        type="ghost"
        size="xs"
        :aria-label="t('dashboard.actions.bookingMenu')"
        @click.stop="openBookingActions(booking)"
      />
    </div>
  </div>
  <!-- /Mobile Rows -->
</template>

<script setup lang="ts">
import type { DashboardBooking, DashboardBookingSort } from '../dashboardTypes'
import type { ContextMenuAction } from '@admin/types'
import { bookingStatusBadgeColor } from '../../bookingStatusPresentation'
import {
  dashboardBookingLifecycleStatus,
  dashboardBookingStatusLabelKey,
} from '../dashboardBookingStatus'

const props = defineProps<{
  actions: ContextMenuAction[]
  bookings: DashboardBooking[]
  inHouse: boolean
  width: number
}>()
const emit = defineEmits<{
  open: [booking: DashboardBooking]
  sort: [sort: DashboardBookingSort | null]
}>()
const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()
const contextMenuButtonRefs: Record<number, unknown> = {}
const rows = computed(() => props.bookings.map((booking) => ({ ...booking })))

const leadingDetail = (booking: DashboardBooking) =>
  props.inHouse
    ? t('dashboard.bookings.nightsRemaining', { count: booking.nightsRemaining ?? 0 })
    : t(`dashboard.bookings.movements.${booking.view}`)

const badgeColor = (booking: DashboardBooking) =>
  booking.overdue
    ? 'red'
    : !booking.accommodation || booking.dueOut
      ? 'yellow'
      : bookingStatusBadgeColor(dashboardBookingLifecycleStatus(booking))

const statusLabel = (booking: DashboardBooking) => t(dashboardBookingStatusLabelKey(booking))

const setContextMenuButtonRef = (bookingId: number, value: unknown) => {
  contextMenuButtonRefs[bookingId] = value
}

const openBookingActions = (booking: DashboardBooking) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: contextMenuButtonRefs[booking.id],
    entityId: booking.id,
  })
}

const handleSort = (column: string, order: 'asc' | 'desc' | null) => {
  if (column === 'time' || column === 'accommodation') {
    emit('sort', order ? { column, order } : null)
  }
}
</script>

<style scoped lang="scss">
// Shared guest link
.amst-dashboard-booking-list__guest {
  padding: 0;
  border: 0;
  text-align: start;
  color: var(--map-brand-primary-fill-0);
  background: transparent;
  cursor: pointer;
}

// AmTable uses the Guests columns with dashboard density and a single row divider.
.amst-dashboard-booking-table {
  :deep(.am-table__holder) {
    gap: 0;
    padding-bottom: 0;
  }
  :deep(.am-table__body .am-gap-4) {
    gap: 0;
  }
  :deep(.am-table__body__cell__content > .am-gap-4) {
    gap: 4px;
  }
  :deep(.am-table__header__cell:first-of-type),
  :deep(.am-table__body__cell:first-of-type .am-table__body__cell__content) {
    padding-inline: 12px;
    border-inline: 0;
  }
  :deep(.am-table__body__cell:last-of-type .am-table__body__cell__content) {
    padding-inline: 0;
    border-inline: 0;
    justify-items: start;
  }
  :deep(.am-table__body__cell__content > .am-badge) {
    justify-self: start;
  }
}

// Mobile rows
.amst-dashboard-booking-list {
  &__row {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
    min-height: 128px;
    box-sizing: border-box;
    padding-block: 12px;
    border-bottom: 1px solid var(--theme-divider);
  }
  &__details {
    min-width: 0;
    grid-column: 2 / 4;
  }
  &__leading,
  &__details {
    align-self: start;
  }
  &__status {
    grid-column: 1 / 3;
    justify-self: start;
  }
  &__action {
    grid-column: 3;
    justify-self: end;
  }
}
</style>
