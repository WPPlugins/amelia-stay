<template>
  <!-- Room Status Action Dialog -->
  <AmDialog
    v-model="visible"
    class="amst-calendar-form-dialog"
    :title="dialogTitle"
    width="475"
    show-close
    destroy-on-close
  >
    <AmAlert type="warning" full-width :title="dialogMessage" :description="dialogDescription" />

    <!-- Footer -->
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction
        :priority="props.action === 'delete' ? 'danger' : 'primary'"
        :loading="props.loading"
        @click="emit('confirm')"
      >
        {{ confirmLabel }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Room Status Action Dialog -->
</template>

<script setup lang="ts">
import type { CalendarRoomStatusOverflowAction } from '../calendarRoomStatusDrawer'

const props = defineProps<{
  action: CalendarRoomStatusOverflowAction
  loading: boolean
  modelValue: boolean
}>()

const emit = defineEmits<{
  confirm: []
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
const dialogTitle = computed(() =>
  props.action === 'delete'
    ? t('calendar.roomStatusDrawer.overflow.deleteTitle')
    : t('calendar.roomStatusDrawer.overflow.endTitle'),
)
const dialogMessage = computed(() =>
  props.action === 'delete'
    ? t('calendar.roomStatusDrawer.overflow.deleteWarning')
    : t('calendar.roomStatusDrawer.overflow.endWarning'),
)
const dialogDescription = computed(() =>
  props.action === 'delete'
    ? t('calendar.roomStatusDrawer.overflow.deleteDescription')
    : t('calendar.roomStatusDrawer.overflow.endDescription'),
)
const confirmLabel = computed(() =>
  props.action === 'delete'
    ? t('calendar.roomStatusDrawer.actions.deletePeriod')
    : t('calendar.roomStatusDrawer.actions.endPeriod'),
)
</script>
