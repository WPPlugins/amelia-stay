<template>
  <!-- Add Accommodations Dialog -->
  <AmDialog
    v-model="dialogVisible"
    :title="t('property.accommodations.add.title')"
    width="475"
    show-close
    destroy-on-close
    @closed="resetForm"
  >
    <AmForm
      class="amst-accommodation-add am-flex am-flex-direction-column am-gap-20"
      @submit.prevent
    >
      <!-- Type and Count -->
      <div class="amst-accommodation-add__grid am-gap-row-20 am-gap-column-16">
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

        <AmFormItem :label="t('property.accommodations.add.count')" force-has-value>
          <AmInputNumber
            :model-value="form.count"
            :min="1"
            :max="ACCOMMODATION_BULK_MAX"
            :step="1"
            step-strictly
            full-width
            @update:model-value="setCount"
          />
        </AmFormItem>
      </div>
      <!-- /Type and Count -->

      <!-- Single -->
      <template v-if="form.count === 1">
        <div class="amst-accommodation-add__grid am-gap-row-20 am-gap-column-16">
          <AmFormItem
            :label="t('property.accommodations.fields.name')"
            :error="errors.name || props.serverError"
            :show-info="!errors.name && !props.serverError"
            :info-text="t('property.accommodations.form.nameHint')"
            required
          >
            <AmInput v-model="form.name" maxlength="50" @input="clearNameErrors" />
          </AmFormItem>

          <AmFormItem
            :label="t('property.accommodations.fields.floor')"
            :tooltip="t('property.accommodations.form.floorHint')"
            :error="errors.floor"
          >
            <AmInput v-model="form.floor" maxlength="20" @input="errors.floor = ''" />
          </AmFormItem>
        </div>

        <AccommodationStatusFields
          v-model:housekeeping="form.housekeeping"
          v-model:status="form.status"
        />

        <AmFormItem
          :label="t('property.accommodations.fields.notes')"
          :tooltip="t('property.accommodations.form.notesHint')"
        >
          <AmInput v-model="form.notes" type="textarea" resize="none" :rows="4" />
        </AmFormItem>
      </template>
      <!-- /Single -->

      <!-- Naming Pattern -->
      <template v-else>
        <span class="medium-14">{{ t('property.accommodations.add.namingPattern') }}</span>

        <AmRadioGroup
          v-model="form.pattern"
          class="amst-accommodation-add__patterns am-flex am-flex-direction-column am-gap-12"
          @update:model-value="clearNameErrors"
        >
          <AmRadio value="sequential">
            <span class="am-flex am-flex-direction-column am-gap-2">
              <span class="medium-16">{{ t('property.accommodations.add.sequential') }}</span>
              <span class="regular-14 text-secondary">{{ sequentialExample }}</span>
            </span>
          </AmRadio>
          <div
            v-if="form.pattern === 'sequential'"
            class="amst-accommodation-add__nested amst-accommodation-add__grid am-gap-row-20 am-gap-column-16"
          >
            <AmFormItem
              :label="t('property.accommodations.add.startFrom')"
              :error="errors.start || props.serverError"
              required
            >
              <AmInput v-model="form.start" inputmode="numeric" @input="clearNameErrors" />
            </AmFormItem>
          </div>

          <AmRadio value="prefix">
            <span class="am-flex am-flex-direction-column am-gap-2">
              <span class="medium-16">{{ t('property.accommodations.add.prefix') }}</span>
              <span class="regular-14 text-secondary">
                {{ t('property.accommodations.add.prefixExample') }}
              </span>
            </span>
          </AmRadio>
          <div
            v-if="form.pattern === 'prefix'"
            class="amst-accommodation-add__nested amst-accommodation-add__grid am-gap-row-20 am-gap-column-16"
          >
            <AmFormItem
              :label="t('property.accommodations.add.prefixField')"
              :error="errors.prefix"
              required
            >
              <AmInput v-model="form.prefix" maxlength="40" @input="clearNameErrors" />
            </AmFormItem>
            <AmFormItem
              :label="t('property.accommodations.add.startFrom')"
              :error="errors.start || props.serverError"
              required
            >
              <AmInput v-model="form.start" inputmode="numeric" @input="clearNameErrors" />
            </AmFormItem>
          </div>
        </AmRadioGroup>

        <!-- Preview -->
        <div
          v-if="previewNames.length"
          class="amst-accommodation-add__preview am-flex am-flex-direction-column am-gap-8"
        >
          <div class="am-flex am-justify-content-between am-gap-8">
            <span class="regular-12 text-secondary">{{
              t('property.accommodations.add.preview')
            }}</span>
            <span class="regular-12 text-secondary">{{ previewRange }}</span>
          </div>
          <div class="am-flex am-flex-wrap-wrap am-align-items-center am-gap-8">
            <span
              v-for="name in previewNames.slice(0, 3)"
              :key="name"
              class="amst-accommodation-add__chip medium-12"
            >
              {{ name }}
            </span>
            <span v-if="previewNames.length > 3" class="regular-14 text-secondary">
              {{ t('property.accommodations.add.more', { count: previewNames.length - 3 }) }}
            </span>
          </div>
        </div>
        <!-- /Preview -->
      </template>
      <!-- /Naming Pattern -->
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
        {{ submitLabel }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Add Accommodations Dialog -->
</template>

<script setup lang="ts">
import { ACCOMMODATION_BULK_MAX } from '@ameliastay/shared'
import type {
  Accommodation,
  AccommodationHousekeepingStatus,
  AccommodationLifecycleStatus,
} from '@ameliastay/shared'
import {
  buildAccommodationNames,
  nextSequentialStart,
  normalizeAccommodationPrefix,
  type AccommodationAddRequest,
  type AccommodationNamingPattern,
} from '../accommodationPresentation'
import AccommodationStatusFields from './AccommodationStatusFields.vue'

const props = defineProps<{
  accommodations: Accommodation[]
  defaultTypeId: number | null
  isSaving: boolean
  modelValue: boolean
  serverError: string
  types: Array<{ id: number; name: string }>
}>()

const emit = defineEmits<{
  'clear-server-error': []
  save: [request: AccommodationAddRequest]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { isMobile } = utilResponsive()

const form = reactive<{
  count: number
  floor: string
  housekeeping: AccommodationHousekeepingStatus
  name: string
  notes: string
  pattern: AccommodationNamingPattern
  prefix: string
  start: string
  status: AccommodationLifecycleStatus
  typeId: number | null
}>({
  count: 1,
  floor: '',
  housekeeping: 'clean',
  name: '',
  notes: '',
  pattern: 'sequential',
  prefix: '',
  start: '1',
  status: 'active',
  typeId: null,
})
const errors = reactive({ floor: '', name: '', prefix: '', start: '', type: '' })

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const existingNames = computed(
  () => new Set(props.accommodations.map((row) => row.accommodation_number.toLocaleLowerCase())),
)

const activePrefix = computed(() =>
  form.pattern === 'prefix' ? normalizeAccommodationPrefix(form.prefix) : '',
)
const startNumber = computed(() => (/^\d+$/.test(form.start.trim()) ? Number(form.start) : null))

const previewNames = computed(() =>
  startNumber.value === null || (form.pattern === 'prefix' && !activePrefix.value)
    ? []
    : buildAccommodationNames(activePrefix.value, startNumber.value, form.count),
)

const previewRange = computed(() => {
  const names = previewNames.value

  return names.length ? `${names[0]} – ${names[names.length - 1]}` : ''
})

const sequentialExample = computed(() => {
  const start = nextSequentialStart(props.accommodations)

  return `${buildAccommodationNames('', start, 3).join(', ')}…`
})

const submitLabel = computed(() => {
  if (isMobile.value) {
    return form.count === 1
      ? t('property.accommodations.add.submitShort')
      : t('property.accommodations.add.submitShortMany', { count: form.count })
  }

  return form.count === 1
    ? t('property.accommodations.add.submitOne')
    : t('property.accommodations.add.submitMany', { count: form.count })
})

const suggestStart = () => {
  form.start = String(nextSequentialStart(props.accommodations, activePrefix.value))
}

const initializeForm = () => {
  form.typeId = props.defaultTypeId ?? props.types[0]?.id ?? null
  form.count = 1
  form.pattern = 'sequential'
  form.prefix = ''
  form.name = String(nextSequentialStart(props.accommodations))
  suggestStart()
}

watch(
  () => props.modelValue,
  (isVisible) => {
    if (isVisible) initializeForm()
  },
  { immediate: true },
)

watch(
  () => [form.pattern, form.prefix] as const,
  () => {
    if (form.count > 1) suggestStart()
  },
)

const resetForm = () => {
  form.floor = ''
  form.housekeeping = 'clean'
  form.notes = ''
  form.status = 'active'
  Object.assign(errors, { floor: '', name: '', prefix: '', start: '', type: '' })
  emit('clear-server-error')
}

const clearNameErrors = () => {
  errors.name = ''
  errors.prefix = ''
  errors.start = ''
  emit('clear-server-error')
}

const setCount = (value: number | null | undefined) => {
  form.count = Math.min(Math.max(Math.trunc(value ?? 1), 1), ACCOMMODATION_BULK_MAX)
  clearNameErrors()
}

const validateSingle = (): boolean => {
  const name = form.name.trim()
  errors.name = !name
    ? t('property.accommodations.validation.nameRequired')
    : existingNames.value.has(name.toLocaleLowerCase())
      ? t('property.accommodations.validation.nameTaken', { name })
      : ''

  return !errors.name
}

const validateBulk = (): boolean => {
  errors.prefix =
    form.pattern === 'prefix' && !activePrefix.value
      ? t('property.accommodations.validation.prefixRequired')
      : ''
  errors.start =
    startNumber.value === null ? t('property.accommodations.validation.startInvalid') : ''

  if (!errors.prefix && !errors.start) {
    const taken = previewNames.value.filter((name) =>
      existingNames.value.has(name.toLocaleLowerCase()),
    )
    if (taken.length) {
      errors.start = t('property.accommodations.validation.namesTaken', {
        names: taken.slice(0, 3).join(', '),
      })
    }
  }

  return !errors.prefix && !errors.start
}

const submitForm = () => {
  errors.type = form.typeId ? '' : t('property.accommodations.validation.typeRequired')
  const valid = form.count === 1 ? validateSingle() : validateBulk()
  if (!valid || !form.typeId) return

  if (form.count === 1) {
    emit('save', {
      kind: 'single',
      payload: {
        accommodation_type_id: form.typeId,
        accommodation_number: form.name.trim(),
        floor: form.floor.trim() || null,
        notes: form.notes.trim() || null,
        housekeeping_status: form.housekeeping,
        status: form.status,
      },
    })
    return
  }

  const start = startNumber.value ?? 0
  emit('save', {
    kind: 'bulk',
    payload: {
      accommodation_type_id: form.typeId,
      range: { prefix: activePrefix.value, start, end: start + form.count - 1, floor: null },
    },
  })
}
</script>

<style scoped lang="scss">
// Add Accommodations
.amst-accommodation-add {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    // Mobile
    @include mobile-only {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  // Radio labels stack the pattern name over its example, like the Figma options.
  &__patterns {
    align-items: stretch;

    :deep(.el-radio) {
      align-items: flex-start;
      height: auto;
      white-space: normal;
    }

    :deep(.el-radio__input) {
      margin-top: 3px;
    }
  }

  // Naming fields sit under the radio label.
  &__nested {
    padding-inline-start: 28px;
  }

  &__preview {
    padding: 12px 16px;
    border-radius: 8px;
    background: var(--map-base-danube-fill--3);
  }

  &__chip {
    padding: 2px 8px;
    color: var(--map-brand-primary-symbol-0);
  }

  // Notes
  :deep(.el-textarea__inner) {
    height: 96px;
  }
}
</style>
