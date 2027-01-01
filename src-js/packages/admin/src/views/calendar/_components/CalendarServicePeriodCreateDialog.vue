<template>
  <!-- Service Period Dialog -->
  <AmDialog
    v-model="dialogVisible"
    class="amst-calendar-form-dialog"
    :title="dialogTitle"
    width="475"
    show-close
    destroy-on-close
    @closed="resetForm"
  >
    <div class="amst-calendar-service-dialog am-flex am-flex-direction-column am-gap-24">
      <!-- Calendar Selection -->
      <div
        v-if="isCalendarSelectionEntry || isAccommodationEntry"
        class="amst-calendar-service-dialog__selection am-flex am-flex-direction-column am-gap-4"
      >
        <span class="medium-14">{{ selectionRoomSummary }}</span>
        <span v-if="isCalendarSelectionEntry" class="text-secondary regular-14">
          {{ selectionDateSummary }}
        </span>
      </div>
      <!-- /Calendar Selection -->

      <!-- Global Room and Dates -->
      <div
        v-if="isGlobalCreateEntry || isAccommodationEntry"
        class="am-flex am-flex-direction-column am-gap-16"
      >
        <div v-if="isGlobalCreateEntry" class="amst-calendar-service-dialog__grid">
          <AmFormItem
            :label="t('calendar.serviceForm.accommodationType')"
            :error="errors.accommodationType"
            required
          >
            <AmSelect
              v-model="form.accommodationTypeId"
              filterable
              @update:model-value="handleAccommodationTypeChange"
            >
              <AmOption
                v-for="accommodationType in props.accommodationTypes"
                :key="accommodationType.id"
                :label="accommodationType.name"
                :value="accommodationType.id"
              />
            </AmSelect>
          </AmFormItem>

          <AmFormItem
            :label="t('calendar.serviceForm.physicalRoom')"
            :error="errors.accommodation"
            required
          >
            <AmSelect
              v-model="form.accommodationId"
              filterable
              @update:model-value="errors.accommodation = ''"
            >
              <AmOption
                v-for="accommodation in availableAccommodations"
                :key="accommodation.id"
                :label="accommodation.accommodation_number"
                :value="accommodation.id"
              />
            </AmSelect>
          </AmFormItem>
        </div>

        <div class="amst-calendar-service-dialog__grid amst-calendar-service-dialog__dates">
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
          <AmFormItem :label="t('calendar.serviceForm.endDate')" :error="errors.endDate" required>
            <AmDatePicker
              :model-value="form.endDate"
              type="date"
              value-format="YYYY-MM-DD"
              :format="dateDisplayFormat"
              :week-start="windowSettings.wordpress.startOfWeek"
              :clearable="false"
              :disabled-date="disabledEndDate"
              @update:model-value="setEndDate"
            />
          </AmFormItem>
        </div>
      </div>
      <!-- /Global Room and Dates -->

      <!-- Room Status and Impact -->
      <div
        class="am-flex am-flex-direction-column"
        :class="props.status === 'out_of_order' ? 'am-gap-24' : 'am-gap-16'"
      >
        <!-- Room Status -->
        <AmSegmented
          :model-value="props.status"
          :options="statusOptions"
          variant="d"
          @update:model-value="updateStatus"
        />
        <!-- /Room Status -->

        <!-- Operational Impact -->
        <AmAlert
          :type="impactAlertType"
          :icon-name="impactAlertIcon"
          full-width
          :title="impactTitle"
          :description="impactDescription"
        />
        <!-- /Operational Impact -->
      </div>
      <!-- /Room Status and Impact -->

      <AmForm class="am-flex am-flex-direction-column am-gap-16" @submit.prevent>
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

        <AmFormItem :label="t('calendar.serviceForm.notes')" :tooltip="notesTooltip">
          <AmInput v-model="form.notes" type="textarea" resize="none" :rows="4" />
        </AmFormItem>

        <div v-if="props.serverError" class="amst-calendar-service-dialog__error regular-14">
          {{ props.serverError }}
        </div>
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
        {{ dialogAction }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Service Period Dialog -->
</template>

<script setup lang="ts">
import type {
  CalendarAccommodationType,
  CalendarServicePeriodCreatePayload,
} from '@ameliastay/shared'
import { isCalendarServicePeriodReasonAllowed } from '@ameliastay/shared'
import { formatCalendarStayRange } from '../calendarDate'
import type { CalendarDateSelection } from '../calendarSelection'
import { DateTime } from 'luxon'

type ServicePeriodEntry = 'accommodation' | 'calendar_selection' | 'global_create'
type ServicePeriodReason = CalendarServicePeriodCreatePayload['reason']
type ServicePeriodStatus = CalendarServicePeriodCreatePayload['service_status']

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  defaultStartDate: string
  entry: ServicePeriodEntry
  isSaving: boolean
  modelValue: boolean
  propertyId: number
  selection: CalendarDateSelection | null
  serverError: string
  status: ServicePeriodStatus
}>()

const emit = defineEmits<{
  save: [payload: CalendarServicePeriodCreatePayload]
  'update:status': [value: ServicePeriodStatus]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { convertPhpToDayJsDateFormat, formatDate, getPropertyTimezone } = utilDateFormatter()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const form = reactive<{
  accommodationId: number | null
  accommodationTypeId: number | null
  endDate: string
  notes: string
  reason: ServicePeriodReason | null
  startDate: string
}>({
  accommodationId: null,
  accommodationTypeId: null,
  endDate: '',
  notes: '',
  reason: null,
  startDate: '',
})
const errors = reactive({
  accommodation: '',
  accommodationType: '',
  endDate: '',
  reason: '',
  startDate: '',
})

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isCalendarSelectionEntry = computed(() => props.entry === 'calendar_selection')
const isGlobalCreateEntry = computed(() => props.entry === 'global_create')
const isAccommodationEntry = computed(() => props.entry === 'accommodation')
const timezone = computed(() => getPropertyTimezone())
const dateDisplayFormat = computed(() =>
  convertPhpToDayJsDateFormat(windowSettings.value.wordpress.dateFormat),
)
const selectedAccommodationType = computed(() =>
  props.accommodationTypes.find(
    (accommodationType) => accommodationType.id === form.accommodationTypeId,
  ),
)
const availableAccommodations = computed(
  () => selectedAccommodationType.value?.accommodations ?? [],
)
const periodStartDate = computed(() =>
  isCalendarSelectionEntry.value ? (props.selection?.startDate ?? '') : form.startDate,
)
const periodEndDate = computed(() =>
  isCalendarSelectionEntry.value ? (props.selection?.endDate ?? '') : form.endDate,
)
const nights = computed(() => {
  const start = DateTime.fromISO(periodStartDate.value, { zone: timezone.value })
  const end = DateTime.fromISO(periodEndDate.value, { zone: timezone.value })

  return start.isValid && end.isValid && end > start ? Math.round(end.diff(start, 'days').days) : 0
})
const selectionRoomSummary = computed(() =>
  t('calendar.bookingForm.selectionRoom', {
    room: props.selection?.accommodationNumber ?? '',
    type: props.selection?.accommodationTypeName ?? '',
  }),
)
const selectionDateSummary = computed(() => {
  const range = formatCalendarStayRange(
    props.selection?.startDate ?? '',
    props.selection?.endDate ?? '',
  )

  return t('calendar.serviceForm.selectionDates', {
    nights: t('calendar.quickActions.nights', { count: nights.value }),
    range: t('calendar.dateRange', {
      start: formatDate(range.start),
      end: formatDate(range.end),
    }),
  })
})
const dialogTitle = computed(() =>
  props.status === 'out_of_order'
    ? t('calendar.serviceForm.outOfOrderTitle')
    : t('calendar.serviceForm.outOfServiceTitle'),
)
const dialogAction = computed(() =>
  props.status === 'out_of_order'
    ? t('calendar.serviceForm.outOfOrderAction')
    : t('calendar.serviceForm.outOfServiceAction'),
)
const impactAlertType = computed(() => (props.status === 'out_of_order' ? 'warning' : 'neutral'))
const impactAlertIcon = computed(() => (props.status === 'out_of_order' ? 'warning' : 'info'))
const impactTitle = computed(() =>
  props.status === 'out_of_order'
    ? t('calendar.serviceForm.outOfOrderImpactTitle')
    : t('calendar.serviceForm.outOfServiceImpactTitle'),
)
const impactDescription = computed(() =>
  props.status === 'out_of_order'
    ? t('calendar.serviceForm.outOfOrderImpactDescription')
    : t('calendar.serviceForm.outOfServiceImpactDescription'),
)
const notesTooltip = computed(() =>
  props.status === 'out_of_order'
    ? t('calendar.serviceForm.outOfOrderNotesTooltip')
    : t('calendar.serviceForm.outOfServiceNotesTooltip'),
)
const statusOptions = computed(() => [
  {
    label: t('calendar.serviceForm.statuses.outOfOrder'),
    value: 'out_of_order',
  },
  {
    label: t('calendar.serviceForm.statuses.outOfService'),
    value: 'out_of_service',
  },
])

const reasons = computed<Array<{ label: string; value: ServicePeriodReason }>>(() =>
  (
    [
      {
        value: 'owner_block',
        label: t('calendar.serviceReasons.ownerBlock'),
      },
      {
        value: 'maintenance',
        label: t('calendar.serviceReasons.maintenance'),
      },
      {
        value: 'damage',
        label: t('calendar.serviceReasons.damage'),
      },
      {
        value: 'renovation',
        label: t('calendar.serviceReasons.renovation'),
      },
      {
        value: 'other',
        label: t('calendar.serviceReasons.other'),
      },
    ] satisfies Array<{ label: string; value: ServicePeriodReason }>
  ).filter((reason) => isCalendarServicePeriodReasonAllowed(props.status, reason.value)),
)

const initializePeriod = () => {
  if ((isCalendarSelectionEntry.value || isAccommodationEntry.value) && props.selection) {
    form.accommodationTypeId = props.selection.accommodationTypeId
    form.accommodationId = props.selection.accommodationId
    form.startDate = props.selection.startDate
    form.endDate = props.selection.endDate
    return
  }

  const firstType = props.accommodationTypes[0]
  form.accommodationTypeId = firstType?.id ?? null
  form.accommodationId = firstType?.accommodations[0]?.id ?? null
  form.startDate = props.defaultStartDate
  form.endDate =
    DateTime.fromISO(props.defaultStartDate, { zone: timezone.value })
      .plus({ days: 1 })
      .toISODate() ?? props.defaultStartDate
}

watch(
  () => props.modelValue,
  (isVisible) => {
    if (isVisible) {
      initializePeriod()
    }
  },
  { immediate: true },
)

watch(
  () => props.status,
  (status) => {
    if (form.reason && !isCalendarServicePeriodReasonAllowed(status, form.reason)) {
      form.reason = null
      errors.reason = ''
    }
  },
)

const resetForm = () => {
  form.accommodationId = null
  form.accommodationTypeId = null
  form.endDate = ''
  form.notes = ''
  form.reason = null
  form.startDate = ''
  errors.accommodation = ''
  errors.accommodationType = ''
  errors.endDate = ''
  errors.reason = ''
  errors.startDate = ''
}

const updateStatus = (value: string | number) => {
  if (value === 'out_of_order' || value === 'out_of_service') {
    emit('update:status', value)
  }
}

const handleAccommodationTypeChange = () => {
  form.accommodationId = availableAccommodations.value[0]?.id ?? null
  errors.accommodationType = ''
  errors.accommodation = ''
}

const setStartDate = (value: string | number | Date | null) => {
  form.startDate = typeof value === 'string' ? value : ''
  errors.startDate = ''

  const start = DateTime.fromISO(form.startDate, { zone: timezone.value })
  const end = DateTime.fromISO(form.endDate, { zone: timezone.value })
  if (start.isValid && (!end.isValid || end <= start)) {
    form.endDate = start.plus({ days: 1 }).toISODate() ?? ''
    errors.endDate = ''
  }
}

const setEndDate = (value: string | number | Date | null) => {
  form.endDate = typeof value === 'string' ? value : ''
  errors.endDate = ''
}

const disabledEndDate = (date: Date) => {
  const start = DateTime.fromISO(form.startDate, { zone: timezone.value }).startOf('day')
  const candidate = DateTime.fromObject(
    {
      year: date.getFullYear(),
      month: date.getMonth() + 1,
      day: date.getDate(),
    },
    { zone: timezone.value },
  )

  return start.isValid && candidate <= start
}

const submitForm = () => {
  const start = DateTime.fromISO(periodStartDate.value, { zone: timezone.value })
  const end = DateTime.fromISO(periodEndDate.value, { zone: timezone.value })

  errors.accommodationType =
    !isGlobalCreateEntry.value || selectedAccommodationType.value
      ? ''
      : t('calendar.serviceForm.validation.accommodationType')
  errors.accommodation = form.accommodationId
    ? ''
    : t('calendar.serviceForm.validation.physicalRoom')
  errors.startDate = start.isValid ? '' : t('calendar.serviceForm.validation.startDate')
  errors.endDate =
    end.isValid && (!start.isValid || end > start)
      ? ''
      : t('calendar.serviceForm.validation.endDate')
  errors.reason = !form.reason
    ? t('calendar.serviceForm.validation.reason')
    : isCalendarServicePeriodReasonAllowed(props.status, form.reason)
      ? ''
      : t('calendar.serviceForm.validation.reasonForStatus')

  if (
    errors.accommodationType ||
    errors.accommodation ||
    errors.startDate ||
    errors.endDate ||
    errors.reason ||
    !form.accommodationId ||
    !form.reason
  ) {
    return
  }

  emit('save', {
    property_id: props.propertyId,
    accommodation_id: form.accommodationId,
    service_status: props.status,
    reason: form.reason,
    notes: form.notes.trim() || null,
    start_date: periodStartDate.value,
    end_date: periodEndDate.value,
  })
}
</script>

<style scoped lang="scss">
.amst-calendar-service-dialog {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  // Mobile Dates
  &__dates {
    @include mobile-only {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  &__selection {
    padding: 10px 16px;
    box-shadow: inset 0 0 0 1px var(--theme-divider);
    border-radius: 8px;
    color: var(--map-base-yankees-text-0);
  }

  &__error {
    color: var(--map-status-error-symbol-2);
  }

  // Notes
  :deep(.el-textarea__inner) {
    height: 96px;
  }
}
</style>
