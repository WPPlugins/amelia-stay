<template>
  <span v-if="props.source === 'ical'" class="amst-calendar-source-mark" aria-hidden="true">i</span>
</template>

<script setup lang="ts">
import type { CalendarBookingSource } from '@ameliastay/shared'

const props = defineProps<{
  source: CalendarBookingSource
}>()
</script>

<style scoped lang="scss">
.amst-calendar-source-mark {
  width: 20px;
  height: 20px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 20px;
  background: var(--theme-accent-dusk-0);
  color: var(--theme-ground-level-1-foreground);
  font-size: 12px;
  font-weight: 500;
  line-height: 16px;
}
</style>
