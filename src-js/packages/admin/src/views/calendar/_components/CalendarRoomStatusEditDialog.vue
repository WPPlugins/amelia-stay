<template>
  <!-- Edit Room Status -->
  <AmDialog
    v-model="dialogVisible"
    class="amst-calendar-form-dialog"
    :title="t('calendar.roomStatusDrawer.editTitle')"
    width="475"
    show-close
    destroy-on-close
    @closed="resetForm"
  >
    <div class="amst-room-status-edit am-flex am-flex-direction-column am-gap-24">
      <div class="amst-room-status-edit__room am-flex am-flex-direction-column am-gap-4">
        <span class="medium-14">{{ props.roomName }} · {{ props.accommodationTypeName }}</span>
        <span class="regular-12 text-secondary">SP-{{ props.detail.period.id }}</span>
      </div>

      <!-- Status -->
      <AmSegmented
        :model-value="form.status"
        :options="statusOptions"
        variant="d"
        @update:model-value="updateStatus"
      />
      <!-- /Status -->

      <AmForm class="am-flex am-flex-direction-column am-gap-16" @submit.prevent>
        <!-- Dates -->
        <div class="amst-room-status-edit__grid">
          <AmFormItem
            :label="t('calendar.serviceForm.startDate')"
            :error="errors.startDate"
            required
          >
            <AmDatePicker
              :model-value="form.startDate"
              type="date"
              value-format="YYYY-MM-DD"
              :format="dateDisplayFormat"
              :week-start="windowSettings.wordpress.startOfWeek"
              :clearable="false"
              @update:model-value="setStartDate"
            />
          </AmFormItem>
          <AmFormItem
            :label="t('calendar.serviceForm.endDate')"
            :error="errors.endDate"
            :required="!form.untilCleared"
          >
            <AmDatePicker
              :model-value="form.endDate"
              type="date"
              value-format="YYYY-MM-DD"
              :format="dateDisplayFormat"
              :week-start="windowSettings.wordpress.startOfWeek"
              :clearable="false"
              :disabled="form.untilCleared"
              :disabled-date="disabledEndDate"
              @update:model-value="setEndDate"
            />
          </AmFormItem>
        </div>
        <AmCheckbox v-model="form.untilCleared" full-width>
          {{ t('calendar.roomStatusDrawer.untilCleared') }}
        </AmCheckbox>
        <!-- /Dates -->

        <AmFormItem :label="t('calendar.serviceForm.reason')" :error="errors.reason" required>
          <AmSelect v-model="form.reason" @update:model-value="errors.reason = ''">
            <AmOption
              v-for="reason in reasons"
              :key="reason.value"
              :label="reason.label"
              :value="reason.value"
            />
          </AmSelect>
        </AmFormItem>

        <AmFormItem :label="t('calendar.serviceForm.notes')">
          <AmInput v-model="form.notes" type="textarea" resize="none" :rows="4" />
        </AmFormItem>

        <span v-if="props.serverError" class="regular-14 amst-room-status-edit__error">
          {{ props.serverError }}
        </span>
      </AmForm>
    </div>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.isSaving"
        @click="dialogVisible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction :loading="props.isSaving" @click="submitForm">
        {{ t('calendar.roomStatusDrawer.actions.saveChanges') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Edit Room Status -->
</template>

<script setup lang="ts">
import type {
  CalendarServicePeriodDrawerDetail,
  CalendarServicePeriodUpdatePayload,
} from '@ameliastay/shared'
import { isCalendarServicePeriodReasonAllowed } from '@ameliastay/shared'
import { DateTime } from 'luxon'

type ServicePeriodReason = CalendarServicePeriodUpdatePayload['reason']
type ServicePeriodStatus = CalendarServicePeriodUpdatePayload['service_status']

const props = defineProps<{
  accommodationTypeName: string
  detail: CalendarServicePeriodDrawerDetail
  isSaving: boolean
  modelValue: boolean
  propertyId: number
  roomName: string
  serverError: string
  timezone: string
}>()

const emit = defineEmits<{
  save: [payload: CalendarServicePeriodUpdatePayload]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const form = reactive<{
  endDate: string
  notes: string
  reason: ServicePeriodReason
  startDate: string
  status: ServicePeriodStatus
  untilCleared: boolean
}>({
  endDate: '',
  notes: '',
  reason: 'maintenance',
  startDate: '',
  status: 'out_of_order',
  untilCleared: false,
})
const errors = reactive({ endDate: '', reason: '', startDate: '' })

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
const dateDisplayFormat = computed(() =>
  convertPhpToDayJsDateFormat(windowSettings.value.wordpress.dateFormat),
)
const statusOptions = computed(() => [
  { label: t('calendar.serviceForm.statuses.outOfOrder'), value: 'out_of_order' },
  { label: t('calendar.serviceForm.statuses.outOfService'), value: 'out_of_service' },
])
const reasons = computed<Array<{ label: string; value: ServicePeriodReason }>>(() =>
  (
    [
      { value: 'owner_block', label: t('calendar.serviceReasons.ownerBlock') },
      { value: 'maintenance', label: t('calendar.serviceReasons.maintenance') },
      { value: 'damage', label: t('calendar.serviceReasons.damage') },
      { value: 'renovation', label: t('calendar.serviceReasons.renovation') },
      { value: 'other', label: t('calendar.serviceReasons.other') },
    ] satisfies Array<{ label: string; value: ServicePeriodReason }>
  ).filter((reason) => isCalendarServicePeriodReasonAllowed(form.status, reason.value)),
)

const initializeForm = () => {
  form.startDate = props.detail.period.start_date
  form.endDate = props.detail.period.end_date ?? ''
  form.untilCleared = props.detail.period.end_date === null
  form.status = props.detail.period.service_status
  form.reason = props.detail.period.reason
  form.notes = props.detail.period.notes ?? ''
}

watch(
  () => props.modelValue,
  (isVisible) => {
    if (isVisible) {
      initializeForm()
    }
  },
  { immediate: true },
)

watch(
  () => form.untilCleared,
  (untilCleared) => {
    if (!untilCleared && !form.endDate) {
      form.endDate =
        DateTime.fromISO(form.startDate, { zone: props.timezone }).plus({ days: 1 }).toISODate() ??
        ''
    }
    errors.endDate = ''
  },
)

const resetForm = () => {
  errors.startDate = ''
  errors.endDate = ''
  errors.reason = ''
}

const updateStatus = (value: string | number) => {
  if (value !== 'out_of_order' && value !== 'out_of_service') {
    return
  }
  form.status = value
  if (!isCalendarServicePeriodReasonAllowed(value, form.reason)) {
    form.reason = 'maintenance'
  }
}

const setStartDate = (value: string | number | Date | null) => {
  form.startDate = typeof value === 'string' ? value : ''
  errors.startDate = ''
  const start = DateTime.fromISO(form.startDate, { zone: props.timezone })
  const end = DateTime.fromISO(form.endDate, { zone: props.timezone })
  if (!form.untilCleared && start.isValid && (!end.isValid || end <= start)) {
    form.endDate = start.plus({ days: 1 }).toISODate() ?? ''
  }
}

const setEndDate = (value: string | number | Date | null) => {
  form.endDate = typeof value === 'string' ? value : ''
  errors.endDate = ''
}

const disabledEndDate = (date: Date) => {
  const start = DateTime.fromISO(form.startDate, { zone: props.timezone }).startOf('day')
  const candidate = DateTime.fromObject(
    { year: date.getFullYear(), month: date.getMonth() + 1, day: date.getDate() },
    { zone: props.timezone },
  )
  return start.isValid && candidate <= start
}

const submitForm = () => {
  const start = DateTime.fromISO(form.startDate, { zone: props.timezone })
  const end = DateTime.fromISO(form.endDate, { zone: props.timezone })
  errors.startDate = start.isValid ? '' : t('calendar.serviceForm.validation.startDate')
  errors.endDate =
    form.untilCleared || (end.isValid && (!start.isValid || end > start))
      ? ''
      : t('calendar.serviceForm.validation.endDate')
  errors.reason = isCalendarServicePeriodReasonAllowed(form.status, form.reason)
    ? ''
    : t('calendar.serviceForm.validation.reasonForStatus')
  if (errors.startDate || errors.endDate || errors.reason) {
    return
  }

  emit('save', {
    property_id: props.propertyId,
    service_status: form.status,
    reason: form.reason,
    notes: form.notes.trim() || null,
    start_date: form.startDate,
    end_date: form.untilCleared ? null : form.endDate,
  })
}
</script>

<style scoped lang="scss">
.amst-room-status-edit {
  &__room {
    padding: 10px 16px;
    border: 1px solid var(--theme-divider);
    border-radius: 8px;
  }

  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;

    // Mobile Dates
    @include mobile-only {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  &__error {
    color: var(--map-status-error-symbol-2);
  }
}
</style>
