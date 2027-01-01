<template>
  <!-- Rate Editor -->
  <AmDialog
    v-if="!restoring"
    :model-value="true"
    :title="t('pricing.editDate')"
    :subtitle="subtitle"
    width="600"
    class="amst-rate-editor-dialog"
    :class="{ 'amst-single-rate-dialog': tab === 'rates' }"
    :show-close="!mobile && !locked"
    :close-on-click-modal="false"
    :close-on-press-escape="!locked"
    @update:model-value="close"
  >
    <AmForm
      class="amst-rate-editor am-flex am-flex-direction-column am-gap-16"
      @submit.prevent="save"
    >
      <div v-if="derived && tab === 'rates'" class="regular-12 text-secondary">
        {{ t(cell.is_override ? 'pricing.overrideHint' : 'pricing.createOverrideHint') }}
      </div>
      <!-- Tabs -->
      <AmTabs v-model="tab" type="" full-width class="amst-rate-editor__tabs"
        ><AmTabPane :disabled="locked" name="rates" :label="t('pricing.rates')" /><AmTabPane
          :disabled="locked"
          name="restrictions"
          :label="t('pricing.restrictions')"
      /></AmTabs>
      <!-- /Tabs -->
      <!-- Price -->
      <template v-if="tab === 'rates'">
        <AmFormItem
          :label="
            t(
              derived
                ? cell.is_override
                  ? 'pricing.manualBase'
                  : 'pricing.overrideBase'
                : 'pricing.base',
              { currency },
            )
          "
          :tooltip="t('pricing.dowHint')"
          :error="fieldError('amount')"
          @focusout="touch('amount')"
          ><RateMoneyInput
            v-model="amount"
            :currency="currency"
            :disabled="locked"
            @keydown.enter.prevent="save"
        /></AmFormItem>
        <RatePreviewSkeleton
          v-if="previewLoading"
          :calculation="cell.current_dow_multiplier !== 1"
          :no-change="amountToCents(amount) === cell.amount_cents"
          :reuse-layout="!!lastRatePreview"
        >
          <RatePricePreview v-if="lastRatePreview" :preview="lastRatePreview" :cell="currentCell" />
        </RatePreviewSkeleton>
        <RatePricePreview
          v-if="editor.preview.value"
          :preview="editor.preview.value"
          :cell="currentCell"
        />
        <AmAlert
          v-if="hasDerivedPlans"
          type="info"
          full-width
          :description="t('pricing.derivedUpdateHint')"
        />
        <!-- Derived Reference -->
        <div v-if="cell.is_override" class="am-flex am-flex-direction-column am-gap-8">
          <span v-if="reference.loading.value" class="regular-14 text-secondary">{{
            t('pricing.loading')
          }}</span>
          <template v-else-if="reference.amount.value !== null">
            <span class="regular-14 text-secondary">{{
              t('pricing.calculatedPrice', {
                amount: formatPrice(reference.amount.value / 100, currency),
              })
            }}</span>
            <span class="regular-12 text-secondary"
              ><template v-if="reference.parent.value"
                ><RateDerivedCalculation
                  :cell="cell"
                  :parent="reference.parent.value"
                  :parent-name="parentName"
                  :currency="currency"
                  compact
                />. </template
              >{{ t('pricing.removeOverrideHint') }}</span
            >
          </template>
          <AmButtonAction
            priority="secondary"
            type="border"
            :disabled="locked"
            @click="restoring = true"
            >{{ t('pricing.removeOverride') }}</AmButtonAction
          >
        </div>
        <!-- /Derived Reference -->
      </template>
      <!-- /Price -->
      <!-- Restriction Editor -->
      <template v-else>
        <AmAlert type="info" full-width :description="t('pricing.keepHint')" />
        <AmFormItem :label="t('pricing.scope')"
          ><AmSelect v-model="scope" :disabled="locked" full-width
            ><AmOption value="plan" :label="t('pricing.scopePlan')" /><AmOption
              value="type"
              :label="t('pricing.scopeType')" /></AmSelect
        ></AmFormItem>
        <RateSharedRestrictionGuidance :values="sharedRestrictions(currentCell)" :scope="scope" />
        <fieldset :disabled="locked">
          <RateRestrictionsFields
            v-model="restrictions"
            :derived="derived"
            :inherited="scope === 'plan' ? inheritedRestrictions(currentCell) : undefined"
            :errors="{ min_los: fieldError('min_los'), max_los: fieldError('max_los') }"
            @touch="touch"
          />
        </fieldset>
        <RatePreviewSkeleton
          v-if="previewLoading"
          restrictions
          :restriction-changes="Object.keys(restrictions).length > 0"
          :reuse-layout="!!lastRestrictionPreview"
        >
          <RateRestrictionPreview
            v-if="lastRestrictionPreview"
            :preview="lastRestrictionPreview.preview"
            :scope-label="lastRestrictionPreview.scopeLabel"
            :plan-name="planName"
          />
        </RatePreviewSkeleton>
        <RateRestrictionPreview
          v-if="editor.preview.value"
          :preview="editor.preview.value"
          :scope-label="t(scope === 'plan' ? 'pricing.scopePlan' : 'pricing.scopeType')"
          :plan-name="planName"
        />
      </template>
      <!-- /Restriction Editor -->
      <AmAlert
        v-if="editor.error.value"
        :type="
          editor.uncertain.value || editor.errorCode.value === 'ameliastay_pricing_stale'
            ? 'warning'
            : 'error'
        "
        full-width
        :description="editor.error.value"
      />
    </AmForm>
    <!-- Footer -->
    <template #footer
      ><AmButtonAction priority="secondary" type="border" :disabled="locked" @click="close">{{
        t('pricing.cancel')
      }}</AmButtonAction
      ><AmButtonAction :disabled="!canSave" :loading="editor.saving.value" @click="save">{{
        t(
          editor.uncertain.value
            ? 'pricing.retry'
            : tab === 'restrictions'
              ? 'pricing.saveRestrictions'
              : derived
                ? 'pricing.saveOverride'
                : 'pricing.saveRate',
        )
      }}</AmButtonAction></template
    >
    <!-- /Footer -->
  </AmDialog>
  <RateRestoreDialog
    v-if="restoring"
    :property-id="propertyId"
    :cell="cell"
    :parent="reference.parent.value"
    :parent-name="parentName"
    :currency="currency"
    :subtitle="subtitle"
    :mobile="mobile"
    @back="restoring = false"
    @saved="emit('saved')"
    @stale="emit('stale')"
  />
  <!-- /Rate Editor -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import { AmMessage } from 'amelia-booking-ui'
import type {
  RateCalendar,
  RateCalendarCell,
  PricingPlan,
  AccommodationTypeListItem,
  PricingRestrictionEdits,
  PricingPreview,
} from '@ameliastay/shared'
import { amountToCents, type RateEditCommand } from '../rateCalendar'
import { usePricingEditor } from '../usePricingEditor'
import {
  hasRestrictionEdits,
  rateEditorErrors,
  type RateEditorField,
} from '../rateEditorValidation'
import { inheritedRestrictions, sharedRestrictions } from '../rateRestrictionGuidance'
import RateRestrictionsFields from './RateRestrictionsFields.vue'
import RateSharedRestrictionGuidance from './RateSharedRestrictionGuidance.vue'
import RatePricePreview from './RatePricePreview.vue'
import RatePreviewSkeleton from './RatePreviewSkeleton.vue'
import RateRestrictionPreview from './RateRestrictionPreview.vue'
import RateMoneyInput from './RateMoneyInput.vue'
import RateRestoreDialog from './RateRestoreDialog.vue'
import RateDerivedCalculation from './RateDerivedCalculation.vue'
import { useRateDerivedReference } from '../useRateDerivedReference'
// The dialog edits one date of one accommodation type, for its rate plan or, for availability
// rules, for every rate plan of that type.
const { t, locale } = useI18n()
const { formatPrice } = utilPrice()
const props = defineProps<{
  propertyId: number
  data: RateCalendar
  plans: PricingPlan[]
  types: AccommodationTypeListItem[]
  cell: RateCalendarCell
  mobile: boolean
}>()
const emit = defineEmits<{ close: []; saved: []; stale: [] }>()
const amount = shallowRef<number | null>(
  props.cell.amount_cents == null ? null : props.cell.amount_cents / 100,
)
const tab = shallowRef<'rates' | 'restrictions'>('rates')
const restoring = shallowRef(false)
const restrictions = ref<PricingRestrictionEdits>({})
const scope = shallowRef<'plan' | 'type'>('plan')
const touched = reactive<Partial<Record<RateEditorField, boolean>>>({})
const editor = usePricingEditor(() => props.propertyId)
const reference = useRateDerivedReference(() => ({
  propertyId: props.propertyId,
  cell: props.cell,
}))
const parentName = computed(
  () => props.plans.find((plan) => plan.id === props.cell.parent_rate_plan_id)?.name ?? '',
)
// These snapshots are only used to preserve the loading layout, never for saving.
const lastRatePreview = shallowRef<PricingPreview | null>(null)
const lastRestrictionPreview = shallowRef<{ preview: PricingPreview; scopeLabel: string } | null>(
  null,
)
const currency = computed(() => props.data.currency)
const target = computed(() => ({
  rate_plan_id: props.cell.rate_plan_id,
  accommodation_type_id: props.cell.accommodation_type_id,
  date: props.cell.date,
}))
// The calendar reloads while the dialog is open when the pricing changed elsewhere.
const currentCell = computed(
  () =>
    props.data.cells.find(
      (cell) =>
        cell.rate_plan_id === target.value.rate_plan_id &&
        cell.accommodation_type_id === target.value.accommodation_type_id &&
        cell.date === target.value.date,
    ) ?? props.cell,
)
const selectedPlan = computed(() =>
  props.plans.find((plan) => plan.id === target.value.rate_plan_id),
)
const planName = computed(() => selectedPlan.value?.name ?? '')
const derived = computed(() => !!selectedPlan.value?.parent_rate_plan_id)
const locked = computed(() => editor.saving.value || editor.uncertain.value)
const subtitle = computed(
  () =>
    `${typeName(target.value.accommodation_type_id)} · ${formattedDate(target.value.date)} · ${planName.value}`,
)
const errors = computed(() =>
  rateEditorErrors({
    amount: amount.value,
    editAmount: tab.value === 'rates',
    restrictions: tab.value === 'restrictions' ? restrictions.value : undefined,
  }),
)
const invalid = computed(() => Object.keys(errors.value).length > 0 || !selectedPlan.value)
// Saving is offered only for a reviewed change; `changed_cells` is 0 when the values stay the same.
const canSave = computed(
  () =>
    !editor.saving.value &&
    (editor.uncertain.value ||
      (!!editor.preview.value?.changed_cells &&
        !invalid.value &&
        !editor.pending.value &&
        (tab.value !== 'restrictions' || hasRestrictionEdits(restrictions.value)))),
)
const hasDerivedPlans = computed(() =>
  props.plans.some((plan) => plan.parent_rate_plan_id === target.value.rate_plan_id),
)
const command = computed<RateEditCommand | null>(() => {
  if (invalid.value) return null
  if (tab.value === 'restrictions')
    return {
      kind: 'date',
      input: {
        ...target.value,
        restrictions: { ...restrictions.value },
        restriction_scope: scope.value,
      },
    }
  const amount_cents = amountToCents(amount.value)!
  return derived.value
    ? { kind: 'override', input: { ...target.value, action: 'set_override', amount_cents } }
    : { kind: 'date', input: { ...target.value, amount_cents } }
})
const previewLoading = computed(
  () => !!command.value && !editor.preview.value && !editor.error.value,
)
let timer: ReturnType<typeof setTimeout> | undefined
watch(editor.preview, (preview) => {
  if (!preview || !command.value) return
  if (tab.value === 'rates') lastRatePreview.value = preview
  else
    lastRestrictionPreview.value = {
      preview,
      scopeLabel: t(scope.value === 'plan' ? 'pricing.scopePlan' : 'pricing.scopeType'),
    }
})
watch(
  command,
  (value) => {
    clearTimeout(timer)
    if (locked.value) return
    editor.invalidate()
    if (value)
      timer = setTimeout(() => {
        void editor.review(value)
      }, 250)
  },
  { immediate: true, deep: true },
)
onBeforeUnmount(() => {
  clearTimeout(timer)
  editor.reset()
})
const touch = (field: RateEditorField) => {
  touched[field] = true
}
const fieldError = (field: RateEditorField) =>
  touched[field] && errors.value[field] ? t(errors.value[field]!) : ''
const formattedDate = (date: string) =>
  DateTime.fromISO(date)
    .setLocale(locale.value.replace('_', '-'))
    .toLocaleString({ weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' })
const typeName = (id: number) => props.types.find((type) => type.id === id)?.name ?? `#${id}`
const close = () => {
  if (!locked.value) emit('close')
}
const save = async () => {
  for (const field of Object.keys(errors.value) as RateEditorField[]) touch(field)
  if (!canSave.value) return
  const result = await editor.commit()
  if (result === 'saved') {
    AmMessage({ message: t('pricing.saved'), type: 'success' })
    emit('saved')
  } else if (result === 'stale') emit('stale')
}
</script>
<style scoped lang="scss">
.amst-rate-editor {
  p {
    margin: 0;
  }
  fieldset {
    margin: 0;
    padding: 0;
    border: 0;
    min-width: 0;
  }
  fieldset:disabled {
    pointer-events: none;
  }
  // Floating labels reserve space above the control.
  > .am-form-item:has(.el-form-item:not(.is-static-label)) {
    margin-top: 10px;
  }
  // Tabs
  &__tabs {
    flex: none;
    :deep(.el-tabs__header) {
      margin-bottom: 0;
    }
  }
}
</style>

<style lang="scss">
.amst-single-rate-dialog.el-dialog {
  // Include the divider in the shared 72px footer height.
  .el-dialog__footer {
    padding-top: 15px;
  }
}

.amst-rate-editor-dialog.el-dialog {
  // Include the action border in desktop horizontal padding.
  .el-dialog__footer .am-button-action__type__border {
    padding-inline: 23px;
  }
  // Mobile actions share the available width, including longer labels.
  @include mobile-only {
    .el-dialog__footer .am-button-action {
      min-width: 0;
      padding-inline: 16px;
    }
  }
}
</style>
