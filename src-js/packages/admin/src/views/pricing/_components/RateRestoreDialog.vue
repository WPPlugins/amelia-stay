<template>
  <!-- Restore Confirmation -->
  <AmDialog
    :model-value="true"
    :title="t('pricing.restore')"
    :subtitle="subtitle"
    width="600"
    class="amst-rate-editor-dialog"
    :show-close="!mobile && !locked"
    :close-on-click-modal="false"
    :close-on-press-escape="!locked"
    @update:model-value="back"
  >
    <div class="am-flex am-flex-direction-column am-gap-16">
      <!-- Preview -->
      <div
        v-if="editor.preview.value"
        class="amst-rate-restore__preview am-flex am-flex-direction-column am-gap-12 am-p-16"
        aria-live="polite"
      >
        <strong class="medium-16"
          >{{ money(cell.amount_adjusted_cents) }} → {{ money(restoredAmount) }}</strong
        >
        <RateDerivedCalculation
          :cell="cell"
          :parent="parent"
          :parent-name="parentName"
          :currency="currency"
        />
      </div>
      <div
        v-else-if="editor.pending.value"
        class="amst-rate-restore__preview am-p-16"
        role="status"
        :aria-label="t('pricing.loading')"
      >
        <AmSkeleton animated :rows="2" />
      </div>
      <!-- /Preview -->
      <AmAlert
        v-if="editor.error.value"
        full-width
        :type="missingParent || editor.uncertain.value ? 'warning' : 'error'"
        :title="missingParent ? t('pricing.parentMissingTitle') : undefined"
        :description="editor.error.value"
      />
      <div v-else class="regular-14 text-secondary">{{ t('pricing.restoreDescription') }}</div>
    </div>
    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" type="border" :disabled="locked" @click="back">{{
        t('pricing.back')
      }}</AmButtonAction>
      <AmButtonAction
        :loading="editor.saving.value"
        :disabled="!editor.uncertain.value && (!editor.preview.value || editor.pending.value)"
        @click="save"
        >{{ t(editor.uncertain.value ? 'pricing.retry' : 'pricing.restoreRate') }}</AmButtonAction
      >
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Restore Confirmation -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type { RateCalendarCell } from '@ameliastay/shared'
import { usePricingEditor } from '../usePricingEditor'
import RateDerivedCalculation from './RateDerivedCalculation.vue'
const { t } = useI18n()
const { formatPrice } = utilPrice()
const props = defineProps<{
  propertyId: number
  cell: RateCalendarCell
  parent: RateCalendarCell | null
  parentName: string
  currency: string
  subtitle: string
  mobile: boolean
}>()
const emit = defineEmits<{ back: []; saved: []; stale: [] }>()
const editor = usePricingEditor(() => props.propertyId)
const locked = computed(() => editor.saving.value || editor.uncertain.value)
const missingParent = computed(() => editor.errorCode.value.endsWith('parent_rate_missing'))
const restoredAmount = computed(
  () =>
    editor.preview.value?.changes.find(
      (row) =>
        row.rate_plan_id === props.cell.rate_plan_id &&
        row.accommodation_type_id === props.cell.accommodation_type_id &&
        row.stay_date === props.cell.date,
    )?.after?.amount_adjusted_cents,
)
onMounted(() => {
  void editor.review({
    kind: 'override',
    input: {
      rate_plan_id: props.cell.rate_plan_id,
      accommodation_type_id: props.cell.accommodation_type_id,
      date: props.cell.date,
      action: 'restore',
    },
  })
})
onBeforeUnmount(() => editor.reset())
const money = (value: unknown) =>
  typeof value === 'number' ? formatPrice(value / 100, props.currency) : t('common.emptyValue')
const back = () => {
  if (!locked.value) emit('back')
}
const save = async () => {
  const result = await editor.commit()
  if (result === 'saved') {
    AmMessage({ message: t('pricing.saved'), type: 'success' })
    emit('saved')
  } else if (result === 'stale') emit('stale')
}
</script>
<style scoped lang="scss">
.amst-rate-restore__preview {
  background: var(--theme-main-yankees--4);
  border-radius: 8px;
}
</style>
