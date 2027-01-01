<template>
  <!-- Accommodation Type Form -->
  <AmForm class="amst-accommodation-type-manage-form" @submit.prevent>
    <!-- Name -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.name')"
      :error="errors.name"
      required
    >
      <AmInput
        :model-value="form.name"
        maxlength="200"
        @update:model-value="setTextField('name', $event)"
        @change="trimField('name')"
        @blur="touchField('name')"
      />
    </AmFormItem>
    <!-- /Name -->

    <!-- Code -->
    <AmFormItem :label="t('property.accommodationTypes.manage.fields.code')" :error="errors.code">
      <AmInput
        :model-value="form.code"
        maxlength="5"
        @update:model-value="setTextField('code', $event)"
        @change="normalizeCode"
        @blur="touchField('code')"
      />
    </AmFormItem>
    <!-- /Code -->

    <!-- Status -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.status')"
      :error="errors.status"
      required
    >
      <AmSelect :model-value="form.status" @update:model-value="setStatusField">
        <AmOption value="active" :label="t('property.accommodationTypes.values.active')" />
        <AmOption value="inactive" :label="t('property.accommodationTypes.values.inactive')" />
      </AmSelect>
    </AmFormItem>
    <!-- /Status -->

    <!-- Short Description -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.shortDescription')"
      :error="errors.short_description"
      class="amst-accommodation-type-manage-form__item-full"
    >
      <AmInput
        :model-value="form.short_description"
        maxlength="500"
        @update:model-value="setTextField('short_description', $event)"
        @change="trimField('short_description')"
        @blur="touchField('short_description')"
      />
    </AmFormItem>
    <!-- /Short Description -->

    <!-- Description -->
    <AmFormItem
      :label="t('property.accommodationTypes.manage.fields.description')"
      :error="errors.description"
      class="amst-accommodation-type-manage-form__item-full"
    >
      <AmInput
        :model-value="form.description"
        type="textarea"
        :rows="4"
        @update:model-value="setTextField('description', $event)"
        @blur="touchField('description')"
      />
    </AmFormItem>
    <!-- /Description -->
  </AmForm>
  <!-- /Accommodation Type Form -->
</template>

<script setup lang="ts">
import type { AccommodationTypeStatus } from '@ameliastay/shared'
import type { AccommodationTypeManageField } from '@admin/stores/pages/property/accommodationTypeManageStore'
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'

const { t } = useI18n()

const accommodationTypeManageStore = useAccommodationTypeManageStore()
const { errors, form } = storeToRefs(accommodationTypeManageStore)
const { setFieldValue, touchField } = accommodationTypeManageStore

const setTextField = (
  field: Extract<
    AccommodationTypeManageField,
    'name' | 'code' | 'short_description' | 'description'
  >,
  value: string | number | null | undefined,
) => {
  setFieldValue(field, String(value ?? ''))
}

const trimField = (field: Extract<AccommodationTypeManageField, 'name' | 'short_description'>) => {
  setFieldValue(field, form.value[field].trim())
}

const normalizeCode = () => {
  setFieldValue('code', form.value.code.trim().toUpperCase())
}

const setStatusField = (value: string | number | boolean | null | undefined) => {
  const status = value === 'inactive' ? 'inactive' : 'active'

  setFieldValue('status', status as AccommodationTypeStatus)
}
</script>
