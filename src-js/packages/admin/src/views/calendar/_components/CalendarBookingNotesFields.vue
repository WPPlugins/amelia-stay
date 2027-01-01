<template>
  <!-- Notes -->
  <div class="amst-calendar-booking-notes">
    <AmFormItem
      :label="t('calendar.bookingForm.guestRequests')"
      :tooltip="t('calendar.bookingForm.guestRequestsTooltip')"
    >
      <AmInput
        v-model="specialRequests"
        :disabled="!props.specialRequestsEditable"
        type="textarea"
        resize="none"
        :rows="4"
      />
    </AmFormItem>
    <AmFormItem
      :label="t('calendar.bookingForm.internalNotes')"
      :tooltip="t('calendar.bookingForm.internalNotesTooltip')"
    >
      <AmInput
        v-model="adminNotes"
        :disabled="!props.adminNotesEditable"
        type="textarea"
        resize="none"
        :rows="4"
      />
    </AmFormItem>
  </div>
  <!-- /Notes -->
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    adminNotesEditable?: boolean
    specialRequestsEditable?: boolean
  }>(),
  {
    adminNotesEditable: true,
    specialRequestsEditable: true,
  },
)

const adminNotes = defineModel<string>('adminNotes', { required: true })
const specialRequests = defineModel<string>('specialRequests', { required: true })
const { t } = useI18n()
</script>

<style scoped lang="scss">
.amst-calendar-booking-notes {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;

  // Textareas
  :deep(.el-textarea__inner) {
    height: 96px;
  }

  // Mobile
  @media (max-width: 640px) {
    grid-template-columns: 1fr;
  }
}
</style>
