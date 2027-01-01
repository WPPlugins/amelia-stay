<template>
  <!-- External Block Preview -->
  <div class="amst-external-preview am-flex am-flex-direction-column am-gap-8">
    <div class="am-flex am-align-items-center am-gap-10">
      <div class="amst-external-preview__identity am-flex am-flex-direction-column">
        <span class="medium-14">{{ title }}</span>
        <span v-if="subtitle" class="regular-12 text-secondary">{{ subtitle }}</span>
      </div>
    </div>
    <span class="regular-14">{{ dateRange }}</span>
    <span v-if="props.conflictSummary" class="medium-12 is-error">{{ props.conflictSummary }}</span>
    <!-- Details Action -->
    <AmButtonAction
      class="amst-external-preview__footer regular-12"
      type="ghost"
      size="xxs"
      native-type="button"
      @click.stop="emit('open', props.event)"
      >{{ t('calendar.externalBlock.preview.footer') }}</AmButtonAction
    >
    <!-- /Details Action -->
  </div>
  <!-- /External Block Preview -->
</template>
<script setup lang="ts">
import type { CalendarIcalBlockEvent } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import { getExternalBlockNights } from '../calendarExternalBlock'
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const props = defineProps<{
  event: CalendarIcalBlockEvent
  roomName: string
  typeName: string
  timezone: string
  conflictSummary?: string
}>()
const emit = defineEmits<{ open: [event: CalendarIcalBlockEvent] }>()
const locale = computed(() => windowSettings.value.wordpress.locale.replaceAll('_', '-'))
const title = computed(() => `${t('calendar.block.title')} · ${target.value}`)
const target = computed(() =>
  props.event.accommodation_id === null
    ? props.typeName
    : t('calendar.overdue.room', { number: props.roomName }),
)
const subtitle = computed(() => props.event.notes ?? '')
const dateRange = computed(() =>
  t('calendar.preview.dateRange', {
    start: DateTime.fromISO(props.event.start_date, { zone: props.timezone })
      .setLocale(locale.value)
      .toFormat('LLL d'),
    end: DateTime.fromISO(props.event.end_date, { zone: props.timezone })
      .setLocale(locale.value)
      .toFormat('LLL d'),
    nights: t(
      'calendar.preview.nights',
      { count: getExternalBlockNights(props.event) },
      getExternalBlockNights(props.event),
    ),
  }),
)
</script>
<style scoped lang="scss">
.amst-external-preview {
  padding: 12px;
  overflow-wrap: anywhere;
  // Identity
  &__identity {
    min-width: 0;
  }
  &__footer {
    align-self: flex-start;
    height: auto;
    padding: 0;
    color: var(--map-brand-primary-symbol-0);

    &:hover {
      text-decoration: underline;
    }

    &:focus-visible {
      outline: 2px solid var(--map-brand-primary-stroke-0);
      outline-offset: 2px;
    }
  }
  // Conflict
  .is-error {
    color: var(--map-status-error-symbol-1);
  }
}
</style>
