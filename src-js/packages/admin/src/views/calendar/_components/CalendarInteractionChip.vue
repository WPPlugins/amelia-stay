<template>
  <span ref="element" class="amst-calendar-interaction-chip medium-12" :class="`is-${props.state}`">
    <slot />
  </span>
</template>

<script setup lang="ts">
import type { CalendarInteractionChipState } from '../calendarInteraction'

const props = defineProps<{
  state: CalendarInteractionChipState
}>()

const element = useTemplateRef<HTMLSpanElement>('element')

defineExpose({ element })
</script>

<style scoped lang="scss">
.amst-calendar-interaction-chip {
  width: max-content;
  max-width: 56ch;
  height: 28px;
  padding: 0 8px;
  border: 1px solid var(--map-brand-primary-stroke--2);
  border-radius: 4px;
  box-sizing: border-box;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--map-brand-primary-symbol-0);
  background: var(--theme-ground-level-1-foreground);
  box-shadow: 0 1px 3px var(--theme-bw-o20);
  white-space: nowrap;
  pointer-events: none;

  &.is-confirmation {
    border-color: var(--map-status-warning-stroke--2);
    color: var(--map-status-warning-symbol-2);
    background: var(--map-status-warning-fill--3);
  }

  &.is-invalid {
    border-color: var(--theme-accent-error-0);
    color: var(--theme-accent-error-2);
    background: var(--map-status-error-fill--3);
  }
}
</style>
