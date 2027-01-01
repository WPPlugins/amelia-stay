<template>
  <!-- External Block -->
  <div
    class="amst-calendar-external-bar medium-12"
    :class="[`is-${props.state}`, `is-label-${labelMode}`]"
    role="button"
    tabindex="0"
    :aria-label="accessibleLabel"
    @click.stop="emit('open', props.event)"
    @keydown.enter.prevent.stop="emit('open', props.event)"
    @keydown.space.prevent.stop="emit('open', props.event)"
  >
    <!-- Full Label -->
    <template v-if="labelMode === 'full'">
      <AmIcon
        v-if="props.state !== 'normal'"
        :name="'warning'"
        type="line"
        size="xs"
        outer-size="16px"
        :color="
          props.state === 'conflict'
            ? 'var(--map-status-error-symbol-1)'
            : 'var(--map-base-danube-symbol-2)'
        "
      />
      <span class="amst-calendar-external-bar__label">{{ label }}</span>
    </template>
    <!-- /Full Label -->
    <!-- Compact Label -->
    <span v-else-if="labelMode === 'compact'">{{ nightsLabel }}</span>
    <!-- /Compact Label -->
  </div>
  <!-- /External Block -->
</template>
<script setup lang="ts">
import type { CalendarIcalBlockEvent } from '@ameliastay/shared'
import { getExternalBlockNights, type ExternalBlockState } from '../calendarExternalBlock'
import { getCalendarBookingBarLabelMode } from '../calendarTimeline'
const { t } = useI18n()
const props = defineProps<{
  event: CalendarIcalBlockEvent
  state: ExternalBlockState
  availableWidth?: number
  showSourceIcon: boolean
}>()
const emit = defineEmits<{ open: [event: CalendarIcalBlockEvent] }>()
const labelMode = computed(() => getCalendarBookingBarLabelMode(props.availableWidth))
const nightsLabel = computed(() =>
  t('calendar.timeline.nightsAbbreviation', { count: getExternalBlockNights(props.event) }),
)
// Dates staff blocked read "Blocked dates".
const label = computed(() =>
  t('calendar.externalBlock.bar.label', {
    provider: t('calendar.block.title'),
    nights: nightsLabel.value,
  }),
)
const accessibleLabel = computed(() =>
  [label.value, props.state === 'normal' ? '' : t('calendar.externalBlock.bar.conflict')]
    .filter(Boolean)
    .join(' · '),
)
</script>
<style scoped lang="scss">
.amst-calendar-external-bar {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 100%;
  height: 32px;
  padding: 0 8px;
  box-sizing: border-box;
  border: 1px solid var(--map-base-danube-stroke--2);
  border-radius: 6px;
  color: var(--map-base-yankees-text-0);
  background: var(--theme-ground-level-2-background);
  overflow: hidden;
  cursor: pointer;
  white-space: nowrap;
  // State
  &__label {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  // Compact
  &.is-label-compact {
    padding: 0 4px;
    justify-content: center;
  }
  &.is-label-hidden {
    padding: 0;
  }
}
</style>
