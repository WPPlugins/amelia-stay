<template>
  <section class="amst-conflict-card am-flex am-flex-direction-column am-gap-20">
    <!-- Summary -->
    <div class="amst-conflict-card__summary am-flex am-flex-direction-column am-gap-8 am-pb-20">
      <div
        class="amst-conflict-card__heading am-flex am-align-items-center am-justify-content-between am-gap-12"
      >
        <span class="medium-16">{{ title }}</span>
        <span v-if="shortageLabel" class="amst-conflict-card__shortage medium-14">{{
          shortageLabel
        }}</span>
      </div>
      <span class="regular-14 text-secondary">{{ dateLabel }}</span>
      <span v-if="props.target.kind === 'room'" class="regular-14 text-secondary">{{
        t('calendar.conflictDialog.roomHelp')
      }}</span>
    </div>
    <!-- /Summary -->
    <!-- Bookings -->
    <div class="am-flex am-flex-direction-column">
      <span class="medium-14 am-pb-4">{{
        t('calendar.conflictDialog.relatedBookings', { count: bookings.length })
      }}</span>
      <div
        v-for="booking in bookings"
        :key="booking.id"
        class="amst-conflict-card__booking am-flex am-align-items-center am-justify-content-between am-gap-16 am-py-12"
      >
        <div class="amst-conflict-card__guest am-flex am-flex-direction-column am-gap-4">
          <span class="medium-16">{{ booking.guest_name }}</span>
          <span class="regular-12 text-secondary">{{ booking.booking_number }}</span>
        </div>
        <AmButtonAction
          class="amst-conflict-card__open"
          type="ghost"
          size="s"
          :aria-label="
            t('calendar.overdue.openBookingAccessible', {
              guest: booking.guest_name,
              reference: booking.booking_number,
            })
          "
          @click="emit('openBooking', booking.id)"
          >{{ t('calendar.overdue.openBooking') }}</AmButtonAction
        >
      </div>
    </div>
    <!-- /Bookings -->
    <!-- External Blocks -->
    <div v-if="blocks.length" class="am-flex am-flex-direction-column am-gap-8">
      <AmButtonAction
        v-for="block in blocks"
        :key="block.id"
        type="ghost"
        size="s"
        @click="emit('openExternalBlock', block)"
      >
        {{ blockLabel(block) }}
      </AmButtonAction>
    </div>
    <!-- /External Blocks -->
    <!-- Actions -->
    <div class="amst-conflict-card__actions am-flex am-justify-content-end am-gap-8">
      <AmButtonAction
        v-if="hasUnassigned"
        priority="secondary"
        type="border"
        size="s"
        @click="emit('openUnassigned', props.target)"
        >{{ t('calendar.conflictDialog.reviewUnassigned') }}</AmButtonAction
      >
      <AmButtonAction size="s" @click="emit('navigate', props.target)">{{
        t('calendar.conflictDialog.viewCalendar')
      }}</AmButtonAction>
    </div>
    <!-- /Actions -->
  </section>
</template>

<script setup lang="ts">
import type {
  CalendarAccommodationType,
  CalendarTimelineEvent,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import type { CalendarConflictNavigationTarget } from '../calendarTimeline'
import {
  formatCalendarConflictDates,
  getCalendarConflictBookings,
  getCalendarConflictBlocks,
  hasCalendarConflictUnassigned,
} from '../calendarConflictReview'

const { t } = useI18n()
const props = defineProps<{
  target: CalendarConflictNavigationTarget
  accommodationTypes: CalendarAccommodationType[]
  events: CalendarTimelineEvent[]
  locale: string
  timezone: string
}>()
const emit = defineEmits<{
  navigate: [target: CalendarConflictNavigationTarget]
  openBooking: [bookingId: number]
  openExternalBlock: [block: CalendarIcalBlockEvent]
  openUnassigned: [target: CalendarConflictNavigationTarget]
}>()
const blockLabel = (block: CalendarIcalBlockEvent) => t('calendar.block.title')
const blocks = computed(() => getCalendarConflictBlocks(props.target, props.events))
const bookings = computed(() => getCalendarConflictBookings(props.target, props.events))
const hasUnassigned = computed(() => hasCalendarConflictUnassigned(props.target, bookings.value))
const title = computed(() => {
  const target = props.target
  const type = props.accommodationTypes.find((candidate) =>
    target.kind === 'availability'
      ? candidate.id === target.accommodationTypeId
      : candidate.accommodations.some((room) => room.id === target.accommodationId),
  )
  const room = type?.accommodations.find((candidate) => candidate.id === target.accommodationId)
  return [
    type?.name,
    room ? t('calendar.overdue.room', { number: room.accommodation_number }) : null,
  ]
    .filter(Boolean)
    .join(' · ')
})
const dateLabel = computed(() => {
  const range = formatCalendarConflictDates(props.target, props.locale, props.timezone)
  if (props.target.kind === 'room') return range
  return t(
    `calendar.conflictDialog.${props.target.nights.length === 1 ? 'affectedNight' : 'affectedNights'}`,
    { range, count: props.target.nights.length },
  )
})
const shortageLabel = computed(() => {
  if (props.target.kind !== 'availability' || !props.target.nights.length) return ''
  const counts = props.target.nights.map((night) => night.excess_units)
  const min = Math.min(...counts)
  const max = Math.max(...counts)
  return t(`calendar.conflictDialog.${max === 1 ? 'roomShort' : 'roomsShort'}`, {
    count: min === max ? min : `${min}–${max}`,
  })
})
</script>

<style scoped lang="scss">
.amst-conflict-card {
  // Summary
  &__summary,
  &__booking {
    border-bottom: 1px solid var(--theme-divider);
  }

  &__heading {
    flex-wrap: wrap;
    overflow-wrap: anywhere;
  }

  &__shortage {
    color: var(--theme-accent-warning-2);
  }

  // Bookings
  &__booking:last-child {
    padding-bottom: 20px;
  }

  &__guest {
    min-width: 0;
    overflow-wrap: anywhere;
  }

  &__open {
    flex-shrink: 0;
  }

  // Actions
  &__actions {
    flex-wrap: wrap;
  }

  // Mobile
  @media (max-width: 599px) {
    &__actions > * {
      flex: 1 0 100%;
      white-space: normal;
      height: auto;
      min-height: 36px;
    }
  }
}
</style>
