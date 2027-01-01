<template>
  <article
    class="amst-calendar-unassigned-row"
    :class="{ 'is-expanded': props.expanded, 'is-blocked': isExpandedBlocked }"
    :data-booking-id="props.booking.id"
  >
    <!-- Booking Summary -->
    <div class="amst-calendar-unassigned-row__summary am-flex am-align-items-center am-gap-16">
      <AmButtonAction
        class="amst-calendar-unassigned-row__disclosure"
        priority="secondary"
        type="ghost"
        :size="isMobile ? 'd' : 'xs'"
        icon-start="arrow-right"
        icon-start-category="arrows"
        icon-start-type="outline"
        :aria-expanded="props.expanded"
        :aria-label="disclosureLabel"
        @click="emit('toggle')"
      />

      <button
        class="amst-calendar-unassigned-row__booking"
        type="button"
        :aria-expanded="props.expanded"
        @click="emit('toggle')"
      >
        <span class="amst-calendar-unassigned-row__headline am-flex am-align-items-center am-gap-8">
          <span class="amst-calendar-unassigned-row__guest medium-14 am-text-cut">{{
            props.booking.guest.name
          }}</span>
          <AmBadge :color="urgencyColor" size="s">{{ urgencyLabel }}</AmBadge>
        </span>
        <span v-if="!isMobile" class="regular-12 text-secondary am-text-cut">{{
          bookingMetaLabel
        }}</span>
        <!-- Mobile Stay -->
        <template v-else>
          <span class="regular-12 text-secondary">{{ props.booking.accommodation_type.name }}</span>
          <span class="regular-12 text-secondary">{{ mobileStayLabel }}</span>
        </template>
        <!-- /Mobile Stay -->
      </button>
    </div>
    <!-- /Booking Summary -->

    <!-- Assignment Options -->
    <div v-if="props.expanded" class="amst-calendar-unassigned-row__details">
      <span
        v-if="isMobile"
        class="amst-calendar-unassigned-row__source regular-12 text-secondary"
        >{{ sourceLabel }}</span
      >
      <AmSkeleton
        v-if="props.loading"
        animated
        class="amst-calendar-unassigned-row__skeleton am-flex am-flex-direction-column am-gap-12"
      >
        <template #template>
          <span
            class="amst-calendar-unassigned-row__caption amst-calendar-unassigned-row__skeleton-caption regular-12"
          >
            <span>{{ rankingSummaryLabel }}</span>
            <AmSkeletonItem class="amst-calendar-unassigned-row__skeleton-caption-bar" />
          </span>
          <div class="am-flex am-flex-wrap-wrap am-gap-8">
            <AmSkeletonItem
              v-for="index in visibleOptionCount"
              :key="index"
              class="amst-calendar-unassigned-row__skeleton-unit"
            />
            <span
              v-if="optionCount > initialOptionCount"
              class="amst-calendar-unassigned-row__skeleton-more medium-12 am-px-16 am-py-8"
            >
              <span>{{ showAll ? t('calendar.unassigned.units.showLess') : showMoreLabel }}</span>
              <AmSkeletonItem class="amst-calendar-unassigned-row__skeleton-more-bar" />
            </span>
          </div>
        </template>
      </AmSkeleton>

      <template v-else-if="props.options">
        <!-- Selectable Units -->
        <template v-if="hasSelectableOptions">
          <span class="amst-calendar-unassigned-row__caption regular-12 text-secondary">
            {{ rankingSummaryLabel }}
          </span>

          <AmRadioGroup
            class="amst-calendar-unassigned-row__units am-flex-wrap-wrap am-gap-8"
            :aria-label="t('calendar.unassigned.units.title')"
            :model-value="props.selectedAccommodationId ?? undefined"
            @update:model-value="selectOption"
          >
            <AmRadio
              v-for="option in visibleOptions"
              :key="option.accommodation_id"
              class="amst-calendar-unassigned-row__unit"
              :class="{ 'is-warning-option': option.eligibility === 'warning' }"
              :title="optionNote(option)"
              :value="option.accommodation_id"
              :disabled="option.eligibility === 'blocked'"
            >
              <span class="amst-calendar-unassigned-row__unit-number medium-14">
                {{ option.accommodation_number }}
              </span>
            </AmRadio>

            <AmButtonAction
              v-if="props.options.options.length > initialOptionCount"
              type="ghost"
              size="xs"
              :aria-expanded="showAll"
              @click="showAll = !showAll"
            >
              {{ showAll ? t('calendar.unassigned.units.showLess') : showMoreLabel }}
            </AmButtonAction>
          </AmRadioGroup>
        </template>
        <!-- /Selectable Units -->

        <!-- No Unit -->
        <div v-else class="am-flex am-flex-direction-column am-gap-16">
          <AmAlert
            class="amst-calendar-unassigned-row__warning"
            type="warning"
            full-width
            :title="t('calendar.unassigned.conflict.title', { range: shortStayLabel })"
            :description="conflictDescription"
            :action="props.allowPlacement ? placeOnCalendar : undefined"
            :action-text="
              props.allowPlacement ? t('calendar.unassigned.actions.viewOnCalendar') : undefined
            "
          />
        </div>
        <!-- /No Unit -->
      </template>

      <div v-else-if="props.error" class="am-flex am-flex-direction-column am-gap-12">
        <AmAlert type="error" full-width :title="props.error" />
        <AmButtonAction priority="secondary" type="border" @click="emit('retry')">
          {{ t('calendar.actions.retry') }}
        </AmButtonAction>
      </div>
    </div>
    <!-- /Assignment Options -->

    <!-- Assignment Footer -->
    <div
      v-if="!isMobile || !isExpandedBlocked"
      class="amst-calendar-unassigned-row__decision am-flex am-align-items-center am-gap-12"
    >
      <span
        class="amst-calendar-unassigned-row__availability regular-14"
        :class="availabilityClass"
      >
        {{ availabilityLabel }}
      </span>

      <div class="amst-calendar-unassigned-row__actions am-flex am-justify-content-end am-gap-8">
        <template v-if="summaryAccommodationNumber">
          <AmButtonAction
            :size="isMobile ? 'd' : 'xs'"
            :loading="props.assigning"
            @click="assignFromSummary"
          >
            {{ summaryAssignLabel }}
          </AmButtonAction>
          <AmTooltip
            v-if="props.allowPlacement"
            :content="t('calendar.unassigned.actions.placeOnCalendar')"
            placement="top"
          >
            <AmButtonAction
              priority="secondary"
              :size="isMobile ? 'd' : 'xs'"
              icon-start="calendar-mark"
              :aria-label="placeLabel"
              :disabled="props.assigning"
              @click="placeOnCalendar"
            />
          </AmTooltip>
        </template>
      </div>
    </div>
    <!-- /Assignment Footer -->
  </article>
</template>

<script setup lang="ts">
import type {
  BookingAssignmentIssue,
  BookingAssignmentOption,
  BookingAssignmentOptionsResponse,
  UnassignedBooking,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { useMediaQuery } from '@vueuse/core'

const initialOptionCount = 8

const props = defineProps<{
  assigning: boolean
  allowPlacement: boolean
  booking: UnassignedBooking
  error: string | null
  expanded: boolean
  loading: boolean
  locale: string
  options: BookingAssignmentOptionsResponse | null
  selectedAccommodationId: number | null
  timezone: string
}>()

const emit = defineEmits<{
  assign: []
  assignRecommended: []
  place: [accommodationId: number | null]
  retry: []
  select: [accommodationId: number]
  toggle: []
}>()

const { t } = useI18n()
const isMobile = useMediaQuery('(max-width: 767px)')
const showAll = shallowRef(false)
const optionCount = computed(() => {
  const summary = props.booking.assignment_summary

  return (
    props.options?.options.length ??
    summary.assignable_count + summary.warning_count + summary.blocked_count
  )
})
const visibleOptionCount = computed(() =>
  showAll.value ? optionCount.value : Math.min(optionCount.value, initialOptionCount),
)
const visibleOptions = computed(() =>
  props.options
    ? showAll.value
      ? props.options.options
      : props.options.options.slice(0, initialOptionCount)
    : [],
)
const hasSelectableOptions = computed(() =>
  Boolean(props.options?.options.some(({ eligibility }) => eligibility !== 'blocked')),
)
const isExpandedBlocked = computed(
  () =>
    props.expanded &&
    !props.loading &&
    !!props.options &&
    !hasSelectableOptions.value &&
    !props.error,
)
const selectedOption = computed(() =>
  props.options?.options.find(
    ({ accommodation_id }) => accommodation_id === props.selectedAccommodationId,
  ),
)
const recommendedAccommodation = computed(
  () => props.booking.assignment_summary.recommended_accommodation,
)
const summaryAccommodationId = computed(() =>
  props.expanded
    ? (selectedOption.value?.accommodation_id ?? recommendedAccommodation.value?.id ?? null)
    : (recommendedAccommodation.value?.id ?? null),
)
const summaryAccommodationNumber = computed(() =>
  props.expanded
    ? (selectedOption.value?.accommodation_number ?? recommendedAccommodation.value?.number)
    : recommendedAccommodation.value?.number,
)
const daysUntilArrival = computed(() => {
  const today = DateTime.now().setZone(props.timezone).startOf('day')
  const arrival = DateTime.fromISO(props.booking.check_in, { zone: props.timezone }).startOf('day')

  return Math.round(arrival.diff(today, 'days').days)
})
const urgencyColor = computed<'orange' | 'dusk'>(() =>
  daysUntilArrival.value <= 0 ? 'orange' : 'dusk',
)
const urgencyLabel = computed(() => {
  if (daysUntilArrival.value === 0) {
    return t('calendar.unassigned.booking.arrivesToday')
  }
  if (daysUntilArrival.value < 0) {
    return t('calendar.unassigned.booking.arrivedDaysAgo', {
      count: Math.abs(daysUntilArrival.value),
    })
  }

  return t('calendar.unassigned.booking.inDays', { count: daysUntilArrival.value })
})
const sourceLabel = computed(() => {
  const keys = {
    online: 'direct',
    manual: 'manual',
    phone: 'phone',
    ical: 'ical',
  } as const

  return t(`calendar.preview.sources.${keys[props.booking.source]}`)
})
const dateRangeLabel = computed(() => {
  const start = DateTime.fromISO(props.booking.check_in).setLocale(props.locale)
  const end = DateTime.fromISO(props.booking.check_out).setLocale(props.locale)

  if (start.year !== end.year) {
    return `${start.toFormat('LLL d, yyyy')} – ${end.toFormat('LLL d, yyyy')}`
  }
  if (start.month !== end.month) {
    return `${start.toFormat('LLL d')} – ${end.toFormat('LLL d')}`
  }

  return `${start.toFormat('LLL d')} – ${end.toFormat('d')}`
})
const bookingMetaLabel = computed(() =>
  t('calendar.unassigned.booking.meta', {
    type: props.booking.accommodation_type.name,
    range: dateRangeLabel.value,
    count: props.booking.nights,
    source: sourceLabel.value,
  }),
)
const mobileStayLabel = computed(() =>
  t('calendar.unassigned.booking.mobileStay', {
    range: dateRangeLabel.value,
    count: props.booking.nights,
  }),
)
const shortStayLabel = computed(() => dateRangeLabel.value)
const availabilityClass = computed(() => ({
  'is-warning': props.booking.assignment_summary.state !== 'assignable',
}))
const availabilityLabel = computed(() => {
  const assignment = props.booking.assignment_summary
  if (assignment.assignable_count > 0) {
    return t('calendar.unassigned.booking.unitsAvailable', {
      count: assignment.assignable_count,
    })
  }
  if (assignment.warning_count > 0) {
    return t('calendar.unassigned.booking.manualReview')
  }

  return t('calendar.unassigned.booking.noUnit')
})
const summaryAssignLabel = computed(() =>
  summaryAccommodationNumber.value
    ? t('calendar.unassigned.actions.assignRoom', { room: summaryAccommodationNumber.value })
    : t('calendar.unassigned.actions.assign'),
)
const disclosureLabel = computed(() =>
  t(
    props.expanded
      ? 'calendar.unassigned.booking.collapseOptions'
      : 'calendar.unassigned.booking.expandOptions',
    { guest: props.booking.guest.name },
  ),
)
const placeLabel = computed(() =>
  t('calendar.unassigned.actions.placeBookingOnCalendar', {
    guest: props.booking.guest.name,
  }),
)
const showMoreLabel = computed(() =>
  t('calendar.unassigned.units.showMore', {
    count: optionCount.value - initialOptionCount,
  }),
)
const rankingSummaryLabel = computed(() =>
  t('calendar.unassigned.units.rankingSummary', {
    shown: visibleOptionCount.value,
    total: optionCount.value,
  }),
)
const conflictDescription = computed(() => {
  const options = props.options?.options ?? []
  const allOccupied =
    options.length > 0 &&
    options.every(({ reasons }) =>
      reasons.some(({ code }) => code === 'ameliastay_booking_assignment_conflict'),
    )

  return allOccupied
    ? t('calendar.unassigned.conflict.allOccupied', {
        count: options.length,
        type: props.booking.accommodation_type.name,
      })
    : t('calendar.unassigned.conflict.description')
})

const optionIssues = (option: BookingAssignmentOption): BookingAssignmentIssue[] =>
  option.eligibility === 'warning' ? option.warnings : option.reasons

const optionNote = (option: BookingAssignmentOption): string =>
  optionIssues(option)
    .map(({ message }) => message)
    .join(' · ')

const selectOption = (value: string | number | boolean | undefined) => {
  if (typeof value === 'number') {
    emit('select', value)
  }
}

const assignFromSummary = () => {
  if (props.expanded && selectedOption.value) {
    emit('assign')
    return
  }

  emit('assignRecommended')
}

const placeOnCalendar = () => {
  emit('place', summaryAccommodationId.value)
}

watch(
  () => props.booking.id,
  () => {
    showAll.value = false
  },
)
</script>

<style scoped lang="scss">
// Booking Row
.amst-calendar-unassigned-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 248px;
  column-gap: 16px;
  position: relative;
  box-sizing: border-box;
  border-radius: 8px;
  overflow: hidden;
  background: var(--theme-ground-level-2-foreground);

  &::after {
    position: absolute;
    inset: 0;
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: inherit;
    content: '';
    pointer-events: none;
  }

  &.is-expanded::after {
    border-color: var(--map-brand-primary-stroke-0);
  }

  // Summary
  &__summary {
    width: 100%;
    box-sizing: border-box;
    min-height: 64px;
    padding: 12px 0 12px 16px;
    background: var(--theme-ground-level-2-foreground);
    color: var(--theme-main-text-0);
  }

  &__disclosure {
    :deep(.am-button-action__icon-start) {
      transition: transform 160ms ease;
    }
  }

  &.is-expanded &__disclosure :deep(.am-button-action__icon-start) {
    transform: rotate(90deg);
  }

  &__booking {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: flex-start;
    gap: 3px;
    min-width: 0;
    padding: 0;
    border: 0;
    outline: none;
    background: transparent;
    color: var(--theme-main-text-0);
    text-align: start;
    cursor: pointer;
  }

  &__booking:focus-visible {
    border-radius: 4px;
    box-shadow: 0 0 0 2px var(--map-brand-primary-stroke-0);
  }

  &__headline {
    max-width: 100%;
  }

  &__decision {
    grid-column: 2;
    grid-row: 1;
    margin: 12px 16px 12px 0;
  }

  &__availability {
    flex: 0 0 84px;
    white-space: nowrap;
    text-align: end;
  }

  &__actions {
    flex: 0 0 136px;
  }

  // Details
  &__details {
    grid-column: 1 / -1;
    padding: 0 16px 16px;
    background: var(--theme-ground-level-2-foreground);
  }

  &__caption {
    display: block;
  }

  &__units {
    width: 100%;
    margin-block: 12px 0;
  }

  // Room Cards
  &__unit.am-radio {
    position: relative;
    box-sizing: border-box;
    flex: 0 0 auto;
    justify-content: center;
    min-width: 56px;
    height: 32px;
    padding: 6px 10px;
    border-radius: 8px;
    background: var(--theme-ground-level-2-foreground);
    box-shadow: inset 0 0 0 1px var(--map-base-danube-stroke--2);
    overflow: hidden;

    &.is-warning-option {
      background-color: var(--theme-ground-level-2-background);
      background-image: repeating-linear-gradient(
        135deg,
        transparent 0 5px,
        var(--theme-main-danube-o10) 5px 9px
      );
    }

    &.is-checked {
      background-color: var(--theme-accent-purple--4);
      box-shadow: inset 0 0 0 1px var(--map-brand-primary-stroke-0);
    }

    &.is-disabled {
      background: var(--map-base-danube-fill--4);
      opacity: 0.6;
      cursor: not-allowed;
    }

    &.is-warning-option,
    &.is-disabled {
      :deep(.el-radio__label) {
        color: var(--theme-main-text--1);
      }
    }

    &:has(input:focus-visible) {
      outline: 2px solid var(--map-brand-primary-stroke-0);
      outline-offset: 2px;
    }

    // Keep the native radio available to keyboards and assistive technology.
    :deep(.el-radio__input) {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      overflow: hidden;
      clip-path: inset(50%);
    }
  }

  // Loading
  &__skeleton-caption,
  &__skeleton-more {
    position: relative;

    > span {
      visibility: hidden;
    }
  }

  &__skeleton-caption-bar {
    position: absolute;
    inset-block-start: 2px;
    inset-inline-start: 0;
    max-width: 100%;
    width: 180px;
    height: 12px;
  }

  &__skeleton-more {
    box-sizing: border-box;
    flex: 0 0 auto;
  }

  &__skeleton-more-bar {
    position: absolute;
    inset: 0;
    height: 100%;
    border-radius: 8px;
  }

  &__skeleton-unit {
    width: 56px;
    height: 32px;
    border-radius: 8px;
  }

  .is-warning {
    color: var(--map-status-warning-symbol-0);
  }

  // Mobile
  @media (max-width: 767px) {
    display: flex;
    flex-direction: column;
    padding: 16px;
    gap: 12px;

    &__summary {
      position: relative;
      padding: 0;
      min-height: 0;
    }

    &__disclosure {
      position: absolute;
      inset-inline-end: 0;
      top: 0;
    }

    &__booking {
      gap: 4px;
      overflow-wrap: anywhere;
    }

    &__headline {
      box-sizing: border-box;
      width: 100%;
      min-height: 40px;
      padding-inline-end: 48px;
      flex-wrap: wrap;
      row-gap: 4px;
    }

    &__guest {
      white-space: normal;
      overflow: visible;
      text-overflow: clip;
    }

    &__decision {
      margin: 0;
      padding-block-start: 12px;
      border-top: 1px solid var(--theme-divider);
      gap: 8px;
    }

    &__availability {
      flex: 1 1 auto;
      text-align: start;
      color: var(--theme-main-text--1);

      &.is-warning {
        color: var(--map-status-warning-symbol-0);
      }
    }

    &__actions {
      flex: 0 0 auto;
      margin-inline-start: auto;
    }

    &__details {
      padding: 0;
    }

    &__source {
      display: block;
      margin-block-end: 12px;
    }

    // Warning
    &__warning {
      gap: 16px;

      :deep(.am-alert__title) {
        font-size: 16px;
        line-height: 22px;
      }
    }
  }
}
</style>
