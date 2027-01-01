<template>
  <!-- Copy Amenities Dialog -->
  <AmDialog
    v-model="dialogVisible"
    :title="t('property.accommodationTypes.manage.amenities.copyDialogTitle')"
    :subtitle="t('property.accommodationTypes.manage.amenities.copyDialogSubtitle')"
    width="475"
    show-close
    destroy-on-close
  >
    <AmSkeleton v-if="props.isLoadingSources">
      <template #template>
        <AmSkeletonItem style="height: 40px" />
      </template>
    </AmSkeleton>

    <AmForm v-else-if="props.sources.length" @submit.prevent>
      <AmFormItem :label="t('property.accommodationTypes.manage.amenities.copySource')">
        <AmSelect v-model="selectedSourceId" filterable>
          <AmOption
            v-for="source in props.sources"
            :key="source.id"
            :value="source.id"
            :label="source.name"
          />
        </AmSelect>
      </AmFormItem>
    </AmForm>

    <span v-else class="regular-14 text-secondary">
      {{ t('property.accommodationTypes.manage.amenities.noCopySources') }}
    </span>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        :disabled="props.isCopying"
        @click="dialogVisible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction
        :disabled="selectedSourceId === null || props.isLoadingSources"
        :loading="props.isCopying"
        @click="handleCopy"
      >
        {{ t('common.replace') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Copy Amenities Dialog -->
</template>

<script setup lang="ts">
import type { AccommodationTypeListItem } from '@ameliastay/shared'

interface Props {
  isCopying: boolean
  isLoadingSources: boolean
  modelValue: boolean
  sources: AccommodationTypeListItem[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  copy: [sourceId: number]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()

const selectedSourceId = shallowRef<number | null>(null)

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

watch(
  () => props.modelValue,
  (isVisible) => {
    if (isVisible) {
      selectedSourceId.value = null
    }
  },
)

const handleCopy = () => {
  if (selectedSourceId.value !== null) {
    emit('copy', selectedSourceId.value)
  }
}
</script>
