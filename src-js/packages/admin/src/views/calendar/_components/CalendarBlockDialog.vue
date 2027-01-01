<template>
  <!-- Blocked Dates Dialog -->
  <AmDialog
    v-model="dialogVisible"
    class="amst-calendar-form-dialog"
    :title="props.block ? t('calendar.block.editTitle') : t('calendar.block.createTitle')"
    width="475"
    show-close
    destroy-on-close
  >
    <AmForm
      class="amst-calendar-block-dialog am-flex am-flex-direction-column am-gap-16"
      @submit.prevent
    >
      <!-- Scope -->
      <div class="amst-calendar-block-dialog__grid">
        <AmFormItem
          :label="t('calendar.block.accommodationType')"
          :error="errors.accommodationType"
          required
        >
          <AmSelect v-model="form.accommodationTypeId" filterable @update:model-value="changeType">
            <AmOption
              v-for="accommodationType in props.accommodationTypes"
              :key="accommodationType.id"
              :label="accommodationType.name"
              :value="accommodationType.id"
            />
          </AmSelect>
        </AmFormItem>
        <AmFormItem :label="t('calendar.block.accommodation')" required>
          <AmSelect v-model="form.accommodationId" filterable @update:model-value="resetConflicts">
            <AmOption :label="anyAccommodationLabel" :value="ANY_ACCOMMODATION" />
            <AmOption
              v-for="accommodation in accommodations"
              :key="accommodation.id"
              :label="accommodation.accommodation_number"
              :value="accommodation.id"
            />
          </AmSelect>
        </AmFormItem>
      </div>
      <span
        v-if="form.accommodationId === ANY_ACCOMMODATION && selectedType"
        class="regular-12 text-secondary"
      >
        {{ t('calendar.block.scopeHint', { type: selectedType.name }) }}
      </span>
      <!-- /Scope -->

      <!-- Dates -->
      <div class="amst-calendar-block-dialog__grid amst-calendar-block-dialog__dates">
        <AmFormItem :label="t('calendar.block.startDate')" :error="errors.startDate" required>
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
        <AmFormItem :label="t('calendar.block.endDate')" :error="errors.endDate" required>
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
      <!-- /Dates -->

      <AmFormItem :label="t('calendar.block.notes')">
        <AmInput
          v-model="form.notes"
          type="textarea"
          resize="none"
          :rows="3"
          :maxlength="1000"
          @update:model-value="resetConflicts"
        />
      </AmFormItem>

      <AmAlert
        v-if="needsConfirmation"
        type="warning"
        full-width
        :title="t('calendar.block.conflictTitle')"
        :description="t('calendar.block.conflictBody')"
      />
      <div v-if="serverError" class="amst-calendar-block-dialog__error regular-14">
        {{ serverError }}
      </div>
    </AmForm>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="isSaving"
        @click="dialogVisible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction :loading="isSaving" @click="submit">
        {{
          needsConfirmation
            ? t('calendar.block.saveAnyway')
            : props.block
              ? t('calendar.block.save')
              : t('calendar.block.createAction')
        }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Blocked Dates Dialog -->
</template>

<script setup lang="ts">
import {
  apiErrorMessage,
  createApiClient,
  createAvailabilityBlock,
  previewAvailabilityBlock,
  updateAvailabilityBlock,
} from '@ameliastay/shared'
import type {
  AvailabilityBlock,
  AvailabilityBlockPayload,
  CalendarAccommodationType,
} from '@ameliastay/shared'
import type { CalendarDateSelection } from '../calendarSelection'
import { DateTime } from 'luxon'

// The accommodation select's value for a block on the accommodation type (any unit).
const ANY_ACCOMMODATION = 0

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  block: AvailabilityBlock | null
  defaultStartDate: string
  propertyId: number
  selection: CalendarDateSelection | null
}>()
const emit = defineEmits<{ saved: [block: AvailabilityBlock] }>()
const dialogVisible = defineModel<boolean>({ required: true })

const { t } = useI18n()
const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const form = reactive({
  accommodationTypeId: null as number | null,
  accommodationId: ANY_ACCOMMODATION,
  startDate: '',
  endDate: '',
  notes: '',
})
const errors = reactive({ accommodationType: '', startDate: '', endDate: '' })
const isSaving = shallowRef(false)
const needsConfirmation = shallowRef(false)
const serverError = shallowRef('')

const dateDisplayFormat = computed(() =>
  convertPhpToDayJsDateFormat(windowSettings.value.wordpress.dateFormat),
)
const selectedType = computed(() =>
  props.accommodationTypes.find((type) => type.id === form.accommodationTypeId),
)
const accommodations = computed(() => selectedType.value?.accommodations ?? [])
const anyAccommodationLabel = computed(() =>
  t('calendar.block.anyAccommodation', { type: selectedType.value?.name ?? '' }),
)

const nextDay = (date: string) =>
  DateTime.fromISO(date, { zone: 'utc' }).plus({ days: 1 }).toISODate() ?? ''

const initialize = () => {
  needsConfirmation.value = false
  serverError.value = ''
  errors.accommodationType = ''
  errors.startDate = ''
  errors.endDate = ''
  if (props.block) {
    form.accommodationTypeId = props.block.accommodation_type_id
    form.accommodationId = props.block.accommodation_id ?? ANY_ACCOMMODATION
    form.startDate = props.block.start_date
    form.endDate = props.block.end_date
    form.notes = props.block.notes ?? ''
    return
  }
  if (props.selection) {
    form.accommodationTypeId = props.selection.accommodationTypeId
    form.accommodationId = props.selection.accommodationId
    form.startDate = props.selection.startDate
    // The selection's end date is its last night; a block ends on the day the dates open again.
    form.endDate = nextDay(props.selection.endDate)
    form.notes = ''
    return
  }
  form.accommodationTypeId = props.accommodationTypes[0]?.id ?? null
  form.accommodationId = ANY_ACCOMMODATION
  form.startDate = props.defaultStartDate
  form.endDate = nextDay(props.defaultStartDate)
  form.notes = ''
}

watch(
  dialogVisible,
  (visible) => {
    if (visible) initialize()
  },
  { immediate: true },
)

const resetConflicts = () => {
  needsConfirmation.value = false
  serverError.value = ''
}

const changeType = () => {
  form.accommodationId = ANY_ACCOMMODATION
  errors.accommodationType = ''
  resetConflicts()
}

const setStartDate = (value: string | number | Date | null) => {
  form.startDate = typeof value === 'string' ? value : ''
  errors.startDate = ''
  if (form.startDate && (!form.endDate || form.endDate <= form.startDate)) {
    form.endDate = nextDay(form.startDate)
    errors.endDate = ''
  }
  resetConflicts()
}

const setEndDate = (value: string | number | Date | null) => {
  form.endDate = typeof value === 'string' ? value : ''
  errors.endDate = ''
  resetConflicts()
}

const disabledEndDate = (date: Date) => {
  const candidate = DateTime.fromObject({
    year: date.getFullYear(),
    month: date.getMonth() + 1,
    day: date.getDate(),
  }).toISODate()

  return form.startDate !== '' && candidate !== null && candidate <= form.startDate
}

const payload = (): AvailabilityBlockPayload | null => {
  errors.accommodationType = selectedType.value
    ? ''
    : t('calendar.block.validation.accommodationType')
  errors.startDate = form.startDate ? '' : t('calendar.block.validation.startDate')
  errors.endDate =
    form.endDate && form.endDate > form.startDate ? '' : t('calendar.block.validation.endDate')
  if (errors.accommodationType || errors.startDate || errors.endDate || !selectedType.value) {
    return null
  }

  return {
    accommodation_type_id: selectedType.value.id,
    accommodation_id: form.accommodationId === ANY_ACCOMMODATION ? null : form.accommodationId,
    start_date: form.startDate,
    end_date: form.endDate,
    notes: form.notes.trim() || null,
  }
}

// Check the change first; when it leaves fewer accommodations than bookings, ask before saving.
const submit = async () => {
  const body = payload()
  if (!body || isSaving.value) return
  isSaving.value = true
  serverError.value = ''
  const client = createApiClient()
  try {
    if (!needsConfirmation.value) {
      const preview = await previewAvailabilityBlock(
        client,
        props.propertyId,
        body,
        props.block?.id ?? null,
      )
      if (preview.outcome === 'confirmation_required') {
        needsConfirmation.value = true
        return
      }
    }
    const result = props.block
      ? await updateAvailabilityBlock(
          client,
          props.propertyId,
          props.block.id,
          body,
          props.block.version,
        )
      : await createAvailabilityBlock(client, props.propertyId, body)
    dialogVisible.value = false
    emit('saved', result.block)
  } catch (caught) {
    needsConfirmation.value = false
    serverError.value = apiErrorMessage(caught) ?? t('calendar.block.messages.saveFailed')
  } finally {
    isSaving.value = false
  }
}
</script>

<style scoped lang="scss">
.amst-calendar-block-dialog {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  // Mobile
  @include mobile-only {
    &__grid {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  &__error {
    color: var(--map-status-error-symbol-2);
  }
}
</style>
