<template>
  <!-- Amenity Form Dialog -->
  <AmDialog
    v-model="dialogVisible"
    :title="dialogTitle"
    width="475"
    show-close
    destroy-on-close
    @closed="resetForm"
  >
    <AmForm class="amst-amenity-form am-flex am-flex-direction-column am-gap-24" @submit.prevent>
      <!-- Name -->
      <AmFormItem
        :label="t('property.amenities.form.name')"
        :error="nameError || props.serverNameError"
        required
      >
        <AmInput
          v-model="form.name"
          maxlength="200"
          @update:model-value="clearNameError"
          @change="trimName"
        />
      </AmFormItem>
      <!-- /Name -->

      <!-- Category -->
      <AmFormItem :label="t('property.amenities.form.category')" :error="categoryError" required>
        <AmSelect v-model="form.category_id" filterable @update:model-value="categoryError = ''">
          <AmOption
            v-for="category in props.categories"
            :key="category.id"
            :value="category.id"
            :label="category.name"
          />
        </AmSelect>
      </AmFormItem>
      <!-- /Category -->
    </AmForm>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        :disabled="props.isSaving"
        @click="dialogVisible = false"
      >
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :loading="props.isSaving" @click="submitForm">
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Amenity Form Dialog -->
</template>

<script setup lang="ts">
import type { Amenity, AmenityCategory, AmenityMutationPayload } from '@ameliastay/shared'

interface Props {
  amenity: Amenity | null
  categories: AmenityCategory[]
  isSaving: boolean
  modelValue: boolean
  serverNameError?: string
}

const props = withDefaults(defineProps<Props>(), {
  serverNameError: '',
})

const emit = defineEmits<{
  'clear-server-error': []
  save: [payload: AmenityMutationPayload]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()

const form = reactive<{ name: string; category_id: number | null }>({
  name: '',
  category_id: null,
})
const nameError = shallowRef('')
const categoryError = shallowRef('')

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const dialogTitle = computed(() =>
  props.amenity ? t('property.amenities.form.editTitle') : t('property.amenities.form.addTitle'),
)

watch([() => props.modelValue, () => props.amenity], ([isVisible]) => {
  if (!isVisible) return

  form.name = props.amenity?.name ?? ''
  form.category_id = props.amenity?.category_id ?? null
  nameError.value = ''
  categoryError.value = ''
  emit('clear-server-error')
})

const resetForm = () => {
  form.name = ''
  form.category_id = null
  nameError.value = ''
  categoryError.value = ''
  emit('clear-server-error')
}

const trimName = () => {
  form.name = form.name.trim()
}

const clearNameError = () => {
  nameError.value = ''
  emit('clear-server-error')
}

const submitForm = () => {
  trimName()
  nameError.value = form.name ? '' : t('property.amenities.validation.nameRequired')
  if (form.name.length > 200) {
    nameError.value = t('property.amenities.validation.nameMax')
  }
  categoryError.value =
    typeof form.category_id === 'number' ? '' : t('property.amenities.validation.categoryRequired')

  if (nameError.value || categoryError.value || typeof form.category_id !== 'number') return

  emit('save', {
    name: form.name,
    category_id: form.category_id,
  })
}
</script>
