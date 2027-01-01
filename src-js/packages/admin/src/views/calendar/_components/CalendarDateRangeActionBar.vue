<template>
  <!-- Date Range Actions -->
  <div class="amst-calendar-date-range-actions">
    <span class="amst-calendar-date-range-actions__summary medium-14">
      <slot name="summary">{{ summary }}</slot>
    </span>

    <div class="amst-calendar-date-range-actions__buttons">
      <slot name="actions">
        <AmButtonAction
          class="amst-calendar-date-range-actions__secondary-action"
          priority="white"
          @click="emit('setRoomStatus')"
        >
          {{ t('calendar.quickActions.setRoomStatus') }}
        </AmButtonAction>
        <AmButtonAction
          class="amst-calendar-date-range-actions__secondary-action"
          priority="white"
          @click="emit('blockDates')"
        >
          {{ t('calendar.block.createAction') }}
        </AmButtonAction>
        <AmButtonAction @click="emit('newBooking')">
          {{ t('calendar.quickActions.newBooking') }}
        </AmButtonAction>
      </slot>
      <AmButtonAction
        class="amst-calendar-date-range-actions__close"
        priority="white"
        type="ghost"
        size="d"
        icon-start="close"
        :aria-label="closeLabel ?? t('calendar.quickActions.clearSelection')"
        :disabled="closeDisabled"
        @click="emit('close')"
      />
    </div>
  </div>
  <!-- /Date Range Actions -->
</template>

<script setup lang="ts">
import type { CalendarDateSelection } from '../calendarSelection'
import { DateTime } from 'luxon'

const { t } = useI18n()

const props = defineProps<{
  locale: string
  selection?: CalendarDateSelection
  timezone: string
  closeLabel?: string
  closeDisabled?: boolean
}>()

const emit = defineEmits<{
  blockDates: []
  close: []
  newBooking: []
  setRoomStatus: []
}>()

const nights = computed(() =>
  props.selection ? props.selection.endIndex - props.selection.startIndex + 1 : 0,
)

const formatShortDate = (value: string): string => {
  const date = DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale)

  return date.isValid ? date.toFormat('LLL d') : value
}

const summary = computed(() =>
  props.selection
    ? t('calendar.quickActions.summary', {
        room: props.selection.accommodationNumber,
        start: formatShortDate(props.selection.startDate),
        end: formatShortDate(props.selection.endDate),
        nights: t('calendar.quickActions.nights', { count: nights.value }),
      })
    : '',
)
</script>

<style scoped lang="scss">
.amst-calendar-date-range-actions {
  // The floating surface contrasts with the surrounding page theme.
  --amst-calendar-action-background: var(--theme-main-yankees-4);
  --amst-calendar-action-text: var(--theme-main-yankees--4);
  --amst-calendar-action-secondary-text: var(--theme-main-yankees-1);

  width: min(960px, calc(100vw - 32px));
  min-height: 64px;
  padding: 12px 16px 12px 20px;
  border-radius: 12px;
  box-sizing: border-box;
  position: fixed;
  z-index: 30;
  bottom: 20px;
  left: 50%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  color: var(--amst-calendar-action-text);
  background: var(--amst-calendar-action-background);
  box-shadow: 0 12px 32px color-mix(in srgb, var(--primitive-black) 20%, transparent);
  transform: translateX(-50%);

  &__summary {
    min-width: 0;
    flex: 0 1 auto;
    color: var(--amst-calendar-action-text);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__buttons {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  &__secondary-action {
    color: var(--amst-calendar-action-secondary-text);

    :deep(*) {
      color: var(--amst-calendar-action-secondary-text);
    }
  }

  &__close {
    color: var(--amst-calendar-action-text);

    :deep(.am-button-action__icon-start) {
      fill: var(--amst-calendar-action-text);
      stroke: var(--amst-calendar-action-text);
    }
  }
}

// The action bar is teleported to body, outside the page's scoped root.
:global(.am-theme-dark .amst-calendar-date-range-actions) {
  --amst-calendar-action-text: var(--theme-main-yankees--4);
  --amst-calendar-action-secondary-text: var(--theme-main-yankees--1);
}

// White secondary actions also need an edge on the light inverse surface.
:global(
  .am-theme-dark
    .amst-calendar-date-range-actions
    .am-button-action__priority__white:not(.am-button-action__type__ghost)
) {
  box-shadow: inset 0 0 0 1px var(--amst-calendar-action-text);
}

.amst-calendar-date-range-actions-enter-active {
  transition:
    opacity 220ms ease-out,
    transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.amst-calendar-date-range-actions-leave-active {
  transition:
    opacity 160ms ease-in,
    transform 160ms ease-in;
}

.amst-calendar-date-range-actions-enter-from,
.amst-calendar-date-range-actions-leave-to {
  opacity: 0;
  transform: translate(-50%, 16px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .amst-calendar-date-range-actions-enter-active,
  .amst-calendar-date-range-actions-leave-active {
    transition-duration: 1ms;
  }
}
</style>
