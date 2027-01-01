<template>
  <!-- Tax Preview Dialog -->
  <AmDialog
    v-model="localModelValue"
    class="amst-tax-preview-dialog"
    :title="t('pricing.tax.form.preview')"
    width="620"
    destroy-on-close
    @open="onOpen"
    @closed="onClosed"
  >
    <!-- Preview -->
    <ChargePreviewPanel
      editable
      :loading="isLoading"
      :is-loading-accommodation-types="isLoadingAccommodationTypes"
      :preview-form="previewForm"
      :result="previewResult"
      :accommodation-types="accommodationTypes"
      :show-apply-button="false"
      :show-title="false"
      @preview-field="setPreviewField"
    />
    <!-- /Preview -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="localModelValue = false">
        {{ t('common.close') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Tax Preview Dialog -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, listAllAccommodationTypes } from '@ameliastay/shared'
import type { ChargePreviewResult, AccommodationTypeListItem } from '@ameliastay/shared'
import { useChargeStore } from '@admin/stores/pages/pricing/chargeStore'
import ChargePreviewPanel from './ChargePreviewPanel.vue'

interface ChargePreviewFormState {
  accommodationSubtotal: string
  nights: number
  accommodationTypeId: number | null
  adultCount: number
  childCount: number
  startsAt: string
  endsAt: string
}

type PreviewFieldValue = string | number | null

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const chargeStore = useChargeStore()

const isLoading = shallowRef(false)
const isLoadingAccommodationTypes = shallowRef(false)
const previewResult = ref<ChargePreviewResult | null>(null)
const previewForm = ref<ChargePreviewFormState>({
  accommodationSubtotal: '100.00',
  nights: 2,
  accommodationTypeId: null,
  adultCount: 2,
  childCount: 0,
  startsAt: '',
  endsAt: '',
})
const accommodationTypes = ref<AccommodationTypeListItem[]>([])
let previewRequestId = 0
let accommodationTypesRequestId = 0
let previewRefreshTimer: number | null = null

const localModelValue = computed({
  get() {
    return props.modelValue
  },
  set(value: boolean) {
    emit('update:modelValue', value)
  },
})

const setPreviewField = (field: keyof ChargePreviewFormState, value: PreviewFieldValue) => {
  if (field === 'accommodationSubtotal') {
    previewForm.value = {
      ...previewForm.value,
      accommodationSubtotal: String(value),
    }
    return
  }

  if (field === 'startsAt' || field === 'endsAt') {
    previewForm.value = {
      ...previewForm.value,
      [field]: String(value ?? ''),
    }
    return
  }

  if (field === 'accommodationTypeId') {
    previewForm.value = {
      ...previewForm.value,
      accommodationTypeId: typeof value === 'number' ? value : null,
    }
    return
  }

  previewForm.value = {
    ...previewForm.value,
    [field]: Number(value),
  }
}

const fetchPreview = async () => {
  previewRequestId += 1
  const requestId = previewRequestId
  const payload = {
    accommodation_subtotal: previewForm.value.accommodationSubtotal,
    nights: previewForm.value.nights,
    accommodation_type_id: previewForm.value.accommodationTypeId,
    adult_count: previewForm.value.adultCount,
    child_count: previewForm.value.childCount,
    check_in: previewForm.value.startsAt || null,
    check_out: previewForm.value.endsAt || null,
  }

  try {
    isLoading.value = true
    const result = await chargeStore.fetchPreview(payload)

    if (requestId === previewRequestId) {
      previewResult.value = result
    }
  } catch (caught) {
    console.error('[Amelia Stay] Charge preview failed', {
      error: caught,
      payload,
    })

    if (requestId === previewRequestId) {
      previewResult.value = null
      AmMessage({ message: t('pricing.tax.messages.previewFailed'), type: 'error' })
    }
  } finally {
    if (requestId === previewRequestId) {
      isLoading.value = false
    }
  }
}

const fetchAccommodationTypes = async () => {
  const propertyId = chargeStore.currentPropertyId

  if (!propertyId) {
    accommodationTypes.value = []
    return
  }

  accommodationTypesRequestId += 1
  const requestId = accommodationTypesRequestId

  isLoadingAccommodationTypes.value = true

  try {
    const fetchedAccommodationTypes = await listAllAccommodationTypes(
      createApiClient(),
      propertyId,
      { order: 'asc' },
    )

    if (requestId === accommodationTypesRequestId) {
      accommodationTypes.value = fetchedAccommodationTypes
    }
  } catch (caught) {
    if (requestId === accommodationTypesRequestId) {
      accommodationTypes.value = []
    }

    console.error(caught)
  } finally {
    if (requestId === accommodationTypesRequestId) {
      isLoadingAccommodationTypes.value = false
    }
  }
}

const clearPreviewRefreshTimer = () => {
  if (previewRefreshTimer === null) {
    return
  }

  window.clearTimeout(previewRefreshTimer)
  previewRefreshTimer = null
}

watch(
  previewForm,
  (_value, _oldValue, onCleanup) => {
    if (!localModelValue.value) {
      return
    }

    clearPreviewRefreshTimer()

    previewRefreshTimer = window.setTimeout(() => {
      previewRefreshTimer = null
      void fetchPreview()
    }, 300)

    onCleanup(clearPreviewRefreshTimer)
  },
  { deep: true },
)

const onOpen = () => {
  void fetchAccommodationTypes()
  void fetchPreview()
}

const onClosed = () => {
  clearPreviewRefreshTimer()
  previewRequestId += 1
  accommodationTypesRequestId += 1
  isLoading.value = false
  isLoadingAccommodationTypes.value = false
  previewResult.value = null
  accommodationTypes.value = []
}
</script>
