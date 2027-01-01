<template>
  <Teleport to="body">
    <div
      class="amst-calendar-event-drag-overlay"
      :class="[
        `is-${props.state.validity}`,
        `is-phase-${props.phase}`,
        { 'is-pending': isPending },
      ]"
      :style="overlayStyle"
    >
      <CalendarBookingBar
        v-if="props.state.event.kind === 'booking'"
        :available-width="props.state.width"
        :event="props.state.event"
        :show-stay-length="props.showStayLength"
        :show-source-icon="props.showSourceIcon"
      />
      <CalendarServicePeriodBar v-else :event="props.state.event" />
      <CalendarInteractionChip
        v-if="shouldShowChip"
        ref="chip"
        class="amst-calendar-event-drag-overlay__chip medium-12"
        :state="chipState"
        :style="chipStyle"
      >
        {{ statusLabel }}
      </CalendarInteractionChip>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import type { CalendarEventDragState } from '@admin/composables/useCalendarEventInteraction'
import { useElementBounding } from '@vueuse/core'
import {
  formatCalendarChangeDate,
  getCalendarDragChipPosition,
  getCalendarChangeNightCount,
  type CalendarEventInteractionPhase,
} from '../calendarEventInteraction'

const props = defineProps<{
  locale: string
  phase: CalendarEventInteractionPhase
  showChip: boolean
  showSourceIcon?: boolean
  showStayLength: boolean
  state: CalendarEventDragState
  timezone: string
}>()

const { t } = useI18n()
const reasonLabels: Record<string, string> = {
  booking_conflict: 'calendar.drag.bookingConflict',
  booking_warning: 'calendar.drag.bookingWarning',
  checked_in_review: 'calendar.drag.checkedInReview',
  checked_in_dates_locked: 'calendar.drag.checkedInDatesLocked',
  invalid_room: 'calendar.drag.invalidRoom',
  minimum_stay: 'calendar.drag.minimumStay',
  out_of_order: 'calendar.drag.outOfOrder',
  out_of_service_warning: 'calendar.drag.outOfServiceWarning',
  price_recalculation: 'calendar.drag.priceRecalculation',
  server_check_required: 'calendar.drag.serverCheckRequired',
  service_period_conflict: 'calendar.drag.servicePeriodConflict',
}
const chip = useTemplateRef<{ element: HTMLSpanElement | null }>('chip')
const chipElement = computed(() => chip.value?.element ?? null)
const { height: chipHeight, width: chipWidth } = useElementBounding(chipElement)
const showDelayedChecking = shallowRef(false)
let checkingTimer: ReturnType<typeof setTimeout> | null = null
const isPending = computed(() => ['previewing', 'committing', 'refreshing'].includes(props.phase))
const shouldShowChip = computed(
  () =>
    props.showChip &&
    (props.phase !== 'previewing' || showDelayedChecking.value) &&
    !props.state.isNoop,
)
const chipState = computed(() => {
  if (props.state.validity === 'invalid') {
    return 'invalid' as const
  }
  if (props.state.validity === 'confirmation_required') {
    return 'confirmation' as const
  }

  return 'valid' as const
})
const changeSummary = computed(() => {
  const nights = getCalendarChangeNightCount(props.state.target, props.timezone)
  const endDate = props.state.target.end_date
  if (nights === null || endDate === null) {
    return t('calendar.drag.openEndedSummary', {
      date: formatCalendarChangeDate(props.state.target.start_date, props.locale, props.timezone),
    })
  }

  return t('calendar.timeline.selectionHint', {
    nights: t('calendar.quickActions.nights', { count: nights }),
    date: formatCalendarChangeDate(endDate, props.locale, props.timezone, false),
  })
})
const reasonLabel = (reason: string): string => {
  if (reason === 'booking_warning' && props.state.blockingEventLabel) {
    return t('calendar.drag.bookingWarningNamed', { name: props.state.blockingEventLabel })
  }

  return t(reasonLabels[reason] ?? 'calendar.drag.reviewChange')
}
const reasons = computed(() =>
  props.state.reasons.length > 0
    ? props.state.reasons
    : props.state.reason
      ? [props.state.reason]
      : [],
)
const confirmationReason = computed(() => reasonLabel(reasons.value[0] ?? 'review_change'))
const statusLabel = computed(() => {
  if (props.phase === 'previewing') {
    return t('calendar.drag.checking')
  }
  if (props.phase === 'committing' || props.phase === 'refreshing') {
    return t('calendar.drag.saving')
  }
  if (props.state.validity === 'invalid') {
    return reasonLabel(props.state.reason ?? 'invalid_room')
  }
  if (props.state.validity === 'confirmation_required') {
    const additionalReasonCount = Math.max(0, reasons.value.length - 1)
    const more = additionalReasonCount
      ? ` · ${t('calendar.drag.moreReasons', { count: additionalReasonCount })}`
      : ''
    return `${changeSummary.value} · ${confirmationReason.value}${more}`
  }
  if (props.state.validity === 'server_check_required') {
    return `${changeSummary.value} · ${t('calendar.drag.serverCheckRequired')}`
  }

  return changeSummary.value
})
const overlayStyle = computed(() => ({
  left: `${props.state.left}px`,
  top: `${props.state.top}px`,
  width: `${props.state.width}px`,
}))
const chipStyle = computed(() => {
  const selected = getCalendarDragChipPosition({
    avoidRects: props.state.avoidRects,
    blockingRect: props.state.blockingRect,
    chipHeight: chipHeight.value,
    chipWidth: chipWidth.value,
    overlayRect: {
      bottom: props.state.top + 32,
      left: props.state.left,
      right: props.state.left + props.state.width,
      top: props.state.top,
    },
    viewportHeight: globalThis.innerHeight,
    viewportWidth: globalThis.innerWidth,
  })

  return {
    left: `${selected.left - props.state.left}px`,
    top: `${selected.top - props.state.top}px`,
  }
})

watch(
  () => props.phase,
  (phase) => {
    if (checkingTimer) {
      clearTimeout(checkingTimer)
      checkingTimer = null
    }
    showDelayedChecking.value = phase !== 'previewing'
    if (phase === 'previewing') {
      checkingTimer = setTimeout(() => {
        showDelayedChecking.value = true
      }, 300)
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (checkingTimer) {
    clearTimeout(checkingTimer)
  }
})
</script>

<style scoped lang="scss">
.amst-calendar-event-drag-overlay {
  height: 32px;
  border-radius: 6px;
  position: fixed;
  z-index: 6000;
  box-shadow: 0 0 0 2px var(--map-brand-primary-stroke-0);
  pointer-events: none;

  &.is-confirmation_required {
    box-shadow: 0 0 0 2px var(--map-status-warning-stroke--2);
  }

  &.is-invalid {
    box-shadow: 0 0 0 2px var(--theme-accent-error-0);
  }

  &.is-pending {
    opacity: 0.62;
  }

  &.is-phase-awaiting_confirmation {
    z-index: 1900;
    opacity: 0.62;
  }

  &__chip {
    position: absolute;
  }
}
</style>
