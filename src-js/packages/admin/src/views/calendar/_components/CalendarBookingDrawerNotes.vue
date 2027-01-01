<template>
  <section class="amst-calendar-booking-notes-section am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <div class="am-flex am-align-items-center am-gap-8">
      <AmIcon name="notes-tips" type="line" color="var(--map-base-danube-symbol-2)" />
      <span class="medium-14">{{ t('calendar.bookingDrawer.notes.title') }}</span>
    </div>
    <!-- /Header -->

    <!-- Guest Request -->
    <article
      v-if="guestRequest"
      class="amst-calendar-booking-notes-section__card am-flex am-flex-direction-column am-gap-6"
    >
      <div class="am-flex am-align-items-center am-gap-6">
        <AmIcon name="chat-round-dots" type="line" color="var(--map-base-danube-symbol-2)" />
        <span class="medium-12">{{ t('calendar.bookingDrawer.notes.guestRequest') }}</span>
      </div>
      <p class="regular-14">{{ guestRequest }}</p>
    </article>
    <!-- /Guest Request -->

    <!-- Internal Note -->
    <InlineEditableNote
      :key="props.details.id"
      :add-label="t('calendar.bookingDrawer.notes.addNote')"
      :editable="canEditNote"
      :edit-label="t('calendar.bookingDrawer.notes.editNote')"
      :is-saving="props.isSaving"
      :label="t('calendar.bookingDrawer.notes.internalNote')"
      :more-actions-label="t('calendar.bookingDrawer.actions.moreActions')"
      :value="props.details.admin_notes"
      @save="handleSave"
    />
    <!-- /Internal Note -->
  </section>
</template>

<script setup lang="ts">
import type { CalendarBookingDrawerDetail } from '@ameliastay/shared'

const props = defineProps<{
  details: CalendarBookingDrawerDetail
  isSaving: boolean
}>()

const emit = defineEmits<{
  save: [value: string, onDone: () => void]
}>()

const { t } = useI18n()
const guestRequest = computed(() => props.details.special_requests?.trim() ?? '')
const canEditNote = computed(() =>
  props.details.edit_policy.editable_fields.includes('admin_notes'),
)

const handleSave = (value: string, onDone: () => void) => {
  emit('save', value, onDone)
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-notes-section {
  &__card {
    padding: 12px;
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: 8px;
    background: var(--theme-ground-level-2-foreground);
  }

  &__card p {
    margin: 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }
}
</style>
