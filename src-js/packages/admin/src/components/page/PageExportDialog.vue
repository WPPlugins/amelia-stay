<template>
  <!-- Page Export Dialog -->
  <AmDialog
    v-model="localModelValue"
    :title="t('common.export')"
    width="475"
    show-close
    @open="onOpen"
  >
    <div class="am-flex am-flex-direction-column am-gap-24 am-pt-8">
      <!-- CSV Delimiter -->
      <AmFormItem :label="t('common.csvDelimiter')">
        <AmSelect v-model="delimiter">
          <AmOption value="," :label="t('common.comma')" />
          <AmOption value=";" :label="t('common.semicolon')" />
        </AmSelect>
      </AmFormItem>
      <!-- /CSV Delimiter -->

      <!-- Export Columns -->
      <div>
        <div v-for="column in exportColumns" :key="column.value" class="am-py-6 am-px-8">
          <AmCheckbox
            :model-value="column.checked"
            @update:model-value="toggleColumn(column.value, $event)"
            full-width
          >
            <span class="regular-14">{{ column.label }}</span>
          </AmCheckbox>
        </div>
      </div>
      <!-- /Export Columns -->
    </div>

    <template #footer>
      <AmButtonAction priority="secondary" @click="localModelValue = false">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :loading="isExportLoading" @click="handleExport">
        {{ t('common.export') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Page Export Dialog -->
</template>

<script setup lang="ts" generic="Field extends string">
import { AmMessage } from 'amelia-booking-ui'

const props = defineProps<{
  columns: { label: string; value: Field }[]
  exportFile: (fields: Field[], delimiter: ',' | ';') => Blob | Promise<Blob>
  fileName: string
  errorMessage: string
}>()
const localModelValue = defineModel<boolean>({ required: true })
const { t } = useI18n()
const isExportLoading = shallowRef(false)
const delimiter = shallowRef<',' | ';'>(',')
const selectedFields = shallowRef<Field[]>([])
const exportColumns = computed(() =>
  props.columns.map((column) => ({
    ...column,
    checked: selectedFields.value.includes(column.value),
  })),
)

const onOpen = () => {
  selectedFields.value = props.columns.map((column) => column.value)
}
const toggleColumn = (field: Field, checked: boolean) => {
  selectedFields.value = checked
    ? [...selectedFields.value, field]
    : selectedFields.value.filter((value) => value !== field)
}
const handleExport = async () => {
  if (isExportLoading.value) return
  const fields = props.columns
    .filter((column) => selectedFields.value.includes(column.value))
    .map((column) => column.value)
  if (!fields.length) {
    AmMessage({ message: t('common.selectColumns'), type: 'error' })
    return
  }
  isExportLoading.value = true
  try {
    const blob = await props.exportFile(fields, delimiter.value)
    const objectUrl = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = objectUrl
    link.download = props.fileName
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(objectUrl)
    localModelValue.value = false
  } catch {
    AmMessage({ message: props.errorMessage, type: 'error' })
  } finally {
    isExportLoading.value = false
  }
}
</script>
