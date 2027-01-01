<template>
  <section class="amst-room-status-notes">
    <!-- Internal Note -->
    <InlineEditableNote
      :key="props.detail.period.id"
      :add-label="t('calendar.roomStatusDrawer.notes.addNote')"
      :edit-label="t('calendar.roomStatusDrawer.notes.editNote')"
      :is-saving="props.isSaving"
      :label="t('calendar.roomStatusDrawer.notes.internalNote')"
      :more-actions-label="t('calendar.roomStatusDrawer.actions.moreActions')"
      :value="props.detail.period.notes"
      @save="handleSave"
    />
    <!-- /Internal Note -->
  </section>
</template>

<script setup lang="ts">
import type { CalendarServicePeriodDrawerDetail } from '@ameliastay/shared'

const props = defineProps<{
  detail: CalendarServicePeriodDrawerDetail
  isSaving: boolean
}>()

const emit = defineEmits<{
  save: [value: string, onDone: () => void]
}>()

const { t } = useI18n()

const handleSave = (value: string, onDone: () => void) => {
  emit('save', value, onDone)
}
</script>

<style scoped lang="scss">
.amst-room-status-notes {
  color: var(--map-base-yankees-text-0);
}
</style>
