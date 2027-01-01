<template>
  <!-- Conflicts Dialog -->
  <AmDialog
    v-model="visible"
    class="amst-calendar-conflicts-dialog"
    :title="t('calendar.conflictDialog.title')"
    width="640"
    show-close
    destroy-on-close
  >
    <!-- Header -->
    <template #header>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-18">{{ t('calendar.conflictDialog.title') }}</span>
        <span v-if="!props.loading && !props.error" class="regular-14 text-secondary">{{
          subtitle
        }}</span>
      </div>
    </template>
    <!-- /Header -->
    <!-- Conflict List -->
    <div class="am-flex am-flex-direction-column am-gap-24">
      <CalendarConflictStatus
        :loading="props.loading"
        :error="props.error"
        @retry="emit('retry')"
      />
      <p v-if="!props.loading && !props.error && !props.targets.length" class="regular-14">
        {{ t('calendar.conflictDialog.empty') }}
      </p>
      <CalendarConflictCard
        v-for="target in props.targets"
        :key="target.key"
        :target="target"
        :accommodation-types="props.accommodationTypes"
        :events="props.events"
        :locale="props.locale"
        :timezone="props.timezone"
        @navigate="emit('navigate', $event)"
        @open-external-block="emit('openExternalBlock', $event)"
        @open-booking="emit('openBooking', $event)"
        @open-unassigned="emit('openUnassigned', $event)"
      />
    </div>
    <!-- /Conflict List -->
  </AmDialog>
  <!-- /Conflicts Dialog -->
</template>

<script setup lang="ts">
import type {
  CalendarAccommodationType,
  CalendarTimelineEvent,
  CalendarIcalBlockEvent,
} from '@ameliastay/shared'
import type { CalendarConflictNavigationTarget } from '../calendarTimeline'
import CalendarConflictCard from './CalendarConflictCard.vue'

const { t } = useI18n()
const props = defineProps<{
  loading: boolean
  error: string | null
  targets: CalendarConflictNavigationTarget[]
  accommodationTypes: CalendarAccommodationType[]
  events: CalendarTimelineEvent[]
  locale: string
  timezone: string
}>()
const emit = defineEmits<{
  retry: []
  navigate: [target: CalendarConflictNavigationTarget]
  openBooking: [bookingId: number]
  openExternalBlock: [block: CalendarIcalBlockEvent]
  openUnassigned: [target: CalendarConflictNavigationTarget]
}>()
const visible = defineModel<boolean>({ required: true })
const subtitle = computed(() => {
  const availability =
    props.targets.length > 0 && props.targets.every((target) => target.kind === 'availability')
  const key = availability ? 'availabilityCount' : 'conflictCount'
  return t(`calendar.conflictDialog.${key}${props.targets.length === 1 ? 'One' : 'Many'}`, {
    count: props.targets.length,
  })
})
</script>

<style scoped lang="scss">
.amst-calendar-conflicts-dialog {
  font-family: Roboto, sans-serif;
}
</style>
