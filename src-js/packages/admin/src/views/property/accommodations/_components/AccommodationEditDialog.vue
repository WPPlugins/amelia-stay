<template>
  <!-- Edit Accommodation Dialog -->
  <AmDialog
    v-model="dialogVisible"
    :title="t('property.accommodations.edit.title')"
    :subtitle="subtitle"
    width="475"
    show-close
    destroy-on-close
    @closed="resetForm"
  >
    <AmForm
      class="amst-accommodation-edit am-flex am-flex-direction-column am-gap-20"
      @submit.prevent
    >
      <!-- Accommodation Type -->
      <AmFormItem
        :label="t('property.accommodations.fields.accommodationType')"
        :error="errors.type"
        required
      >
        <AmSelect v-model="form.typeId" filterable @update:model-value="errors.type = ''">
          <AmOption
            v-for="type in props.types"
            :key="type.id"
            :label="type.name"
            :value="type.id"
          />
        </AmSelect>
      </AmFormItem>
      <!-- /Accommodation Type -->

      <!-- Type Change Warning -->
      <AmAlert
        v-if="showTypeWarning"
        type="warning"
        full-width
        :title="
          t(
            'property.accommodations.edit.typeChangeTitle',
            { count: upcomingCount, name: props.accommodation?.accommodation_number ?? '' },
            upcomingCount,
          )
        "
        :description="
          t('property.accommodations.edit.typeChangeDescription', {
            name: props.accommodation?.accommodation_number ?? '',
            type: selectedTypeName,
          })
        "
      />
      <!-- /Type Change Warning -->

      <!-- Name and Floor -->
      <div class="amst-accommodation-edit__grid am-gap-row-20 am-gap-column-16">
        <AmFormItem
          :label="t('property.accommodations.fields.name')"
          :error="errors.name || props.serverError"
          required
        >
          <AmInput v-model="form.name" maxlength="50" @input="clearNameError" />
        </AmFormItem>
        <AmFormItem
          :label="t('property.accommodations.fields.floor')"
          :tooltip="t('property.accommodations.form.floorHint')"
        >
          <AmInput v-model="form.floor" maxlength="20" />
        </AmFormItem>
      </div>
      <!-- /Name and Floor -->

      <AccommodationStatusFields
        v-model:housekeeping="form.housekeeping"
        v-model:status="form.status"
      />

      <!-- Inactive Warning -->
      <AmAlert
        v-if="showInactiveWarning"
        type="warning"
        full-width
        :title="
          t(
            'property.accommodations.edit.typeChangeTitle',
            { count: upcomingCount, name: props.accommodation?.accommodation_number ?? '' },
            upcomingCount,
          )
        "
        :description="
          t('property.accommodations.edit.inactiveDescription', {
            name: props.accommodation?.accommodation_number ?? '',
          })
        "
      />
      <!-- /Inactive Warning -->

      <!-- Notes -->
      <AmFormItem
        :label="t('property.accommodations.fields.notes')"
        :tooltip="t('property.accommodations.form.notesHint')"
      >
        <AmInput v-model="form.notes" type="textarea" resize="none" :rows="4" />
      </AmFormItem>
      <!-- /Notes -->
    </AmForm>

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
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Edit Accommodation Dialog -->
</template>

<script setup lang="ts">
import type {
  Accommodation,
  AccommodationHousekeepingStatus,
  AccommodationLifecycleStatus,
  AccommodationPatchPayload,
} from '@ameliastay/shared'
import AccommodationStatusFields from './AccommodationStatusFields.vue'

const props = defineProps<{
  accommodation: Accommodation | null
  accommodations: Accommodation[]
  isSaving: boolean
  modelValue: boolean
  serverError: string
  types: Array<{ id: number; name: string }>
}>()

const emit = defineEmits<{
  'clear-server-error': []
  save: [payload: AccommodationPatchPayload]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()

const form = reactive<{
  floor: string
  housekeeping: AccommodationHousekeepingStatus
  name: string
  notes: string
  status: AccommodationLifecycleStatus
  typeId: number | null
}>({
  floor: '',
  housekeeping: 'clean',
  name: '',
  notes: '',
  status: 'active',
  typeId: null,
})
const errors = reactive({ name: '', type: '' })

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const typeName = (typeId: number | null) =>
  props.types.find((type) => type.id === typeId)?.name ?? ''

const subtitle = computed(() =>
  props.accommodation
    ? `${props.accommodation.accommodation_number} · ${
        props.accommodation.accommodation_type_name ||
        typeName(props.accommodation.accommodation_type_id)
      }`
    : '',
)
const selectedTypeName = computed(() => typeName(form.typeId))
const upcomingCount = computed(() => props.accommodation?.upcoming_booking_count ?? 0)
const showTypeWarning = computed(
  () =>
    upcomingCount.value > 0 &&
    form.typeId !== null &&
    form.typeId !== props.accommodation?.accommodation_type_id,
)
const showInactiveWarning = computed(
  () =>
    upcomingCount.value > 0 &&
    form.status === 'inactive' &&
    props.accommodation?.status !== 'inactive',
)

const initializeForm = () => {
  form.typeId = props.accommodation?.accommodation_type_id ?? null
  form.name = props.accommodation?.accommodation_number ?? ''
  form.floor = props.accommodation?.floor ?? ''
  form.notes = props.accommodation?.notes ?? ''
  form.housekeeping = props.accommodation?.housekeeping_status ?? 'clean'
  form.status = props.accommodation?.status ?? 'active'
}

watch(
  () => props.modelValue,
  (isVisible) => {
    if (isVisible) initializeForm()
  },
  { immediate: true },
)

const resetForm = () => {
  errors.name = ''
  errors.type = ''
  emit('clear-server-error')
}

const clearNameError = () => {
  errors.name = ''
  emit('clear-server-error')
}

const submitForm = () => {
  const name = form.name.trim()
  const taken = props.accommodations.some(
    (row) =>
      row.id !== props.accommodation?.id &&
      row.accommodation_number.toLocaleLowerCase() === name.toLocaleLowerCase(),
  )

  errors.type = form.typeId ? '' : t('property.accommodations.validation.typeRequired')
  errors.name = !name
    ? t('property.accommodations.validation.nameRequired')
    : taken
      ? t('property.accommodations.validation.nameTaken', { name })
      : ''
  if (errors.type || errors.name || !form.typeId) return

  emit('save', {
    accommodation_type_id: form.typeId,
    accommodation_number: name,
    floor: form.floor.trim() || null,
    notes: form.notes.trim() || null,
    housekeeping_status: form.housekeeping,
    status: form.status,
  })
}
</script>

<style scoped lang="scss">
// Edit Accommodation
.amst-accommodation-edit {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    // Mobile
    @include mobile-only {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  // Notes
  :deep(.el-textarea__inner) {
    height: 96px;
  }
}
</style>
