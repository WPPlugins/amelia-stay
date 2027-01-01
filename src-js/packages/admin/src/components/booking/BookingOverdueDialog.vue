<template>
  <!-- Overdue Departures -->
  <AmDialog
    v-model="visible"
    :title="t('calendar.overdue.title')"
    width="600"
    class="amst-overdue-dialog"
    show-close
    destroy-on-close
  >
    <!-- Header -->
    <template #header>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-18">{{ t('calendar.overdue.title') }}</span>
        <span class="regular-14 text-secondary">{{
          t('calendar.overdue.subtitle', { count: props.departures.length })
        }}</span>
      </div>
    </template>
    <!-- /Header -->
    <div class="am-flex am-flex-direction-column am-gap-16">
      <!-- Empty State -->
      <span v-if="!rows.length" class="regular-14">{{ t('calendar.overdue.empty') }}</span>
      <!-- /Empty State -->
      <!-- Departures -->
      <section
        v-for="row in rows"
        :key="row.booking.id"
        class="amst-overdue-dialog__departure am-flex am-flex-direction-column am-gap-12 am-pb-16"
      >
        <div class="amst-overdue-dialog__row am-flex am-align-items-center am-gap-16">
          <!-- Room -->
          <div
            class="amst-overdue-dialog__room am-flex am-flex-direction-column am-align-items-center am-gap-2"
            :aria-label="
              row.booking.accommodation_id === null
                ? t('calendar.overdue.unassigned')
                : row.roomNumber
                  ? t('calendar.overdue.room', { number: row.roomNumber })
                  : t('calendar.overdue.unknownRoom')
            "
          >
            <span class="regular-12 text-secondary">{{ t('calendar.overdue.roomLabel') }}</span>
            <span class="medium-16">{{ row.roomNumber ?? t('common.emptyValue') }}</span>
          </div>
          <!-- /Room -->
          <!-- Guest -->
          <div class="amst-overdue-dialog__guest am-flex am-flex-direction-column am-gap-4">
            <span class="medium-16">{{ row.booking.guest_name }}</span>
            <span class="regular-12 text-secondary">{{ row.booking.booking_number }}</span>
            <span v-if="row.booking.accommodation_id === null" class="regular-12 text-secondary">
              {{ t('calendar.overdue.unassigned')
              }}<template v-if="row.roomType"> · {{ row.roomType }}</template>
            </span>
            <span class="regular-14 text-secondary">{{
              t('calendar.overdue.due', {
                date: departureDate(row.booking),
                time: props.checkOutTime.slice(0, 5),
              })
            }}</span>
          </div>
          <!-- /Guest -->
          <AmButtonAction
            class="amst-overdue-dialog__open"
            type="ghost"
            size="s"
            :aria-label="bookingActionLabel(row.booking)"
            @click="openBooking(row.booking.id)"
          >
            {{ t('calendar.overdue.openBooking') }}
          </AmButtonAction>
        </div>
        <!-- Room Risk -->
        <div
          v-if="row.roomBookings.length"
          class="amst-overdue-dialog__risk am-flex am-flex-direction-column am-gap-8"
        >
          <span class="regular-14 amst-overdue-dialog__warning">{{
            t('calendar.overdue.roomRisk')
          }}</span>
          <AmButtonAction
            v-for="booking in row.roomBookings"
            :key="booking.id"
            class="amst-overdue-dialog__related"
            priority="secondary"
            type="ghost"
            size="s"
            :aria-label="bookingActionLabel(booking)"
            @click="openBooking(booking.id)"
          >
            {{ booking.guest_name }} · {{ booking.booking_number }}
          </AmButtonAction>
        </div>
        <!-- /Room Risk -->
      </section>
      <!-- /Departures -->
      <span v-if="rows.length" class="regular-12 text-secondary">{{
        t('calendar.overdue.helper')
      }}</span>
    </div>
  </AmDialog>
  <!-- /Overdue Departures -->
</template>

<script setup lang="ts">
import { DateTime } from 'luxon'
import type { CalendarAccommodationType, CalendarBookingEvent } from '@ameliastay/shared'
import type { OverdueDeparture } from './bookingOverdue'

const { t } = useI18n()
const props = defineProps<{
  departures: OverdueDeparture[]
  accommodationTypes: CalendarAccommodationType[]
  checkOutTime: string
  locale: string
}>()
const emit = defineEmits<{ openBooking: [bookingId: number] }>()
const visible = defineModel<boolean>({ required: true })

const rows = computed(() =>
  props.departures.map((row) => {
    const type = props.accommodationTypes.find(
      (entry) => entry.id === row.booking.accommodation_type_id,
    )
    const room = type?.accommodations.find((entry) => entry.id === row.booking.accommodation_id)
    return { ...row, roomNumber: room?.accommodation_number, roomType: type?.name }
  }),
)

const departureDate = (booking: CalendarBookingEvent) =>
  DateTime.fromISO(booking.end_date).setLocale(props.locale).toLocaleString(DateTime.DATE_MED)
const bookingActionLabel = (booking: CalendarBookingEvent) =>
  t('calendar.overdue.openBookingAccessible', {
    guest: booking.guest_name,
    reference: booking.booking_number,
  })
const openBooking = (id: number) => {
  visible.value = false
  emit('openBooking', id)
}
</script>

<style scoped lang="scss">
.amst-overdue-dialog {
  font-family: Roboto, sans-serif;

  // Departures
  &__departure {
    border-bottom: 1px solid var(--theme-divider);
  }

  &__room {
    flex: 0 0 64px;
    padding-block: 10px;
    border-radius: 8px;
    background: var(--map-base-danube-fill--3);
    overflow-wrap: anywhere;
    text-align: center;
  }

  &__guest {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
  }

  &__open {
    flex-shrink: 0;
    line-height: 20px;
  }

  // Room Risk
  &__risk {
    margin-inline-start: 80px;
  }

  &__warning {
    color: var(--theme-accent-error-2);
  }

  &__related {
    align-self: flex-start;
    max-width: 100%;
    height: auto;
    min-height: 36px;
    white-space: normal;
    text-align: start;
    overflow-wrap: anywhere;
  }

  // Mobile
  @media (max-width: 599px) {
    &__row {
      flex-wrap: wrap;
    }

    &__guest {
      flex-basis: calc(100% - 80px);
    }

    &__open,
    &__risk {
      margin-inline-start: 80px;
    }
  }
}
</style>
