<template>
  <!-- Document Type -->
  <AmFormItem
    class="amst-document-start"
    :label="t('guests.idDocument.type')"
    prop="id_document_type"
    :error="errors?.id_document_type"
  >
    <AmSelect
      clearable
      :model-value="fields.id_document_type"
      @update:model-value="change('id_document_type', $event)"
      @clear="change('id_document_type', '')"
    >
      <AmOption
        v-for="type in types"
        :key="type"
        :value="type"
        :label="t('guests.idDocument.' + type)"
      />
    </AmSelect>
  </AmFormItem>
  <!-- /Document Type -->
  <!-- Document Number -->
  <AmFormItem
    :label="t('guests.idDocument.number')"
    prop="id_document_number"
    :error="errors?.id_document_number"
  >
    <AmInput
      :model-value="fields.id_document_number"
      :maxlength="40"
      autocomplete="off"
      @update:model-value="change('id_document_number', $event)"
    />
    <span v-if="unreadable && !fields.id_document_number" class="regular-12 text-secondary">{{
      t('guests.idDocument.unreadable')
    }}</span>
  </AmFormItem>
  <!-- /Document Number -->
  <!-- Issuing Country -->
  <AmFormItem
    class="amst-document-start"
    :label="t('guests.idDocument.country')"
    prop="id_document_country"
    :error="errors?.id_document_country"
  >
    <AmSelect
      filterable
      clearable
      :model-value="fields.id_document_country"
      @update:model-value="change('id_document_country', $event)"
      @clear="change('id_document_country', '')"
    >
      <AmOption
        v-for="country in countries"
        :key="country.value"
        :label="country.label"
        :value="country.value"
        :icon="country.icon ?? undefined"
        icon-category="flags"
        icon-color="var(--map-base-danube-symbol-2)"
      >
        <div class="am-flex am-flex-grow am-justify-content-between am-gap-4 am-text-cut">
          <span>{{ country.label }}</span>
        </div>
      </AmOption>
    </AmSelect>
  </AmFormItem>
  <!-- /Issuing Country -->
</template>
<script setup lang="ts">
import type { DocumentFields } from '@admin/utils/guestIdDocument'
const types = ['national_id', 'passport', 'other']
const { t } = useI18n()
const props = defineProps<{
  fields: DocumentFields
  errors?: Partial<DocumentFields>
  unreadable?: boolean
}>()
const emit = defineEmits<{ update: [field: keyof DocumentFields, value: string] }>()
const countries = computed(() =>
  utilCountry().getCountryOptions(
    useWindowSettingsStore().windowSettings.wordpress.locale.replace(/_/g, '-'),
    [props.fields.id_document_country].filter(Boolean),
  ),
)
const change = (field: keyof DocumentFields, value: unknown) =>
  emit('update', field, typeof value === 'string' ? value : '')
</script>
<style lang="scss" scoped>
// Left column
.amst-document-start {
  grid-column: 1;
}
</style>
