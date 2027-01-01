<template>
  <!-- Derived Pricing -->
  <div class="amst-plan-derived am-flex am-flex-direction-column am-gap-24">
    <!-- Parent plan -->
    <AmFormItem :label="t('ratePlans.parent')" :error="errors.parent" required>
      <AmSelect
        v-model="draft.parent"
        full-width
        :disabled="disabled"
        @change="emit('touch', 'parent')"
      >
        <AmOption v-for="plan in parents" :key="plan.id" :value="plan.id" :label="plan.name">
          <span class="am-flex-1 am-text-cut" :title="plan.name">{{ plan.name }}</span>
          <AmBadge
            class="am-flex-shrink-0"
            :color="plan.parent_rate_plan_id ? 'ocean' : 'purple'"
            size="s"
          >
            {{ t(plan.parent_rate_plan_id ? 'ratePlans.derived' : 'ratePlans.base') }}
          </AmBadge>
        </AmOption>
      </AmSelect>
    </AmFormItem>
    <!-- /Parent plan -->
    <AmAlert v-if="!parents.length" type="info" :title="t('ratePlans.noParent')" full-width />
    <div class="amst-plan-adjustment">
      <AmSegmented
        v-model="draft.direction"
        @update:model-value="emit('touch', 'adjustment')"
        full-width
        :options="[
          { value: 'decrease', label: t('ratePlans.decrease') },
          { value: 'increase', label: t('ratePlans.increase') },
        ]"
        variant="d"
        :disabled="disabled"
      />
      <AmFormItem
        :key="draft.adjustmentType"
        :label="t('ratePlans.adjustment')"
        :error="errors.adjustment"
        required
        ><AmInputNumber
          v-if="draft.adjustmentType === 'percentage'"
          :model-value="draft.adjustment ?? 0"
          @update:model-value="setAdjustment"
          @change="emit('touch', 'adjustment')"
          @blur="emit('touch', 'adjustment')"
          :min="0"
          :precision="2"
          :disabled="disabled"
          full-width
        />
        <RatePlanAmount
          v-else
          :model-value="draft.adjustment"
          :currency="currency"
          :disabled="disabled"
          @update:model-value="setAdjustment"
          @blur="emit('touch', 'adjustment')"
        />
      </AmFormItem>
      <AmSegmented
        v-model="draft.adjustmentType"
        @update:model-value="emit('touch', 'adjustment')"
        full-width
        :options="[
          { value: 'percentage', label: '%' },
          { value: 'fixed', label: currency },
        ]"
        variant="d"
        :disabled="disabled"
      />
    </div>
    <!-- Effective Preview -->
    <div class="am-flex am-flex-direction-column am-gap-16">
      <div class="am-flex am-flex-direction-column am-gap-2">
        <div class="am-flex am-align-items-center am-justify-content-between">
          <h3 class="am-m-0 medium-14">{{ t('ratePlans.preview') }}</h3>
          <AmButtonAction
            v-if="error"
            size="xs"
            priority="secondary"
            :loading="loading"
            :disabled="disabled || !draft.parent"
            @click="refresh"
            >{{ t('ratePlans.retry') }}</AmButtonAction
          >
        </div>
        <p class="am-m-0 regular-12 text-secondary">{{ t('ratePlans.previewDayHint') }}</p>
      </div>
      <AmFormItem :label="t('ratePlans.previewDate')">
        <AmDatePicker
          v-model="from"
          value-format="YYYY-MM-DD"
          format="ddd, MMM D, YYYY"
          :clearable="false"
          :aria-label="t('ratePlans.previewDate')"
          :disabled="disabled"
        />
      </AmFormItem>
      <AmAlert v-if="error" type="error" :title="error" full-width />
      <!-- Selected night -->
      <div v-if="draft.parent && !error" class="am-flex am-flex-direction-column am-gap-16">
        <RatePlanPriceComparison :groups="comparisonGroups" :loading="loading" />
        <p
          v-if="!loading && preview && !selectedCells.length"
          class="am-m-0 regular-12 text-secondary"
        >
          {{ t('ratePlans.previewMissing') }}
        </p>
        <p v-if="!loading && floorApplied" class="am-m-0 regular-12 text-secondary">
          * {{ t('ratePlans.floorApplied') }}
        </p>
      </div>
      <!-- /Selected night -->
      <p class="am-m-0 regular-12 text-secondary">{{ t('ratePlans.previewHint') }}</p>
    </div>
    <!-- /Effective Preview -->
    <!-- Cost floor -->
    <AmFormItem
      :label="t('ratePlans.floor')"
      :tooltip="t('ratePlans.floorHint')"
      :error="errors.floor"
    >
      <RatePlanAmount
        :model-value="draft.floor"
        :currency="currency"
        :disabled="disabled"
        @update:model-value="setFloor"
        @blur="emit('touch', 'floor')"
      />
    </AmFormItem>
    <!-- /Cost floor -->
    <!-- Close with parent plan -->
    <AmSwitch
      v-model="draft.cascade"
      :disabled="disabled"
      :title="t('ratePlans.cascade')"
      :description="t('ratePlans.cascadeHint')"
    />
    <!-- /Close with parent plan -->
  </div>
  <!-- /Derived Pricing -->
</template>
<script setup lang="ts">
import { AmSwitch } from 'amelia-booking-ui'
import type { RatePlan, AccommodationTypeListItem } from '@ameliastay/shared'
import { planPayload } from './ratePlans'
import type { PlanDraft } from './ratePlans'
import { useRatePlanDraftPreview } from './useRatePlanDraftPreview'
import RatePlanAmount from './RatePlanAmount.vue'
import RatePlanPriceComparison from './RatePlanPriceComparison.vue'
const { t } = useI18n()
const props = defineProps<{
  propertyId: number
  parents: RatePlan[]
  original?: RatePlan
  duplicateSource?: RatePlan
  types: AccommodationTypeListItem[]
  currency: string
  errors: Record<string, string>
  disabled: boolean
}>()
const draft = defineModel<PlanDraft>({ required: true })
const emit = defineEmits<{ touch: [field: string]; hold: [field: string] }>()
const from = ref(draft.value.from)
const { preview, loading, error, refresh } = useRatePlanDraftPreview(() =>
  draft.value.parent && from.value
    ? {
        propertyId: props.propertyId,
        plan: {
          ...planPayload(draft.value, props.original ?? props.duplicateSource),
          name: draft.value.name || t('ratePlans.derived'),
        },
        date: from.value,
        id: props.original?.id,
      }
    : null,
)
const selectedCells = computed(
  () => preview.value?.cells.filter((item) => item.date === from.value) ?? [],
)
const floorApplied = computed(() => selectedCells.value.some((item) => item.floor_applied))
const comparisonGroups = computed(() => {
  const cells = new Map(selectedCells.value.map((item) => [item.accommodation_type_id, item]))
  return [
    {
      key: from.value,
      label: '',
      rows: props.types.map((type) => {
        const cell = cells.get(type.id)
        return {
          id: type.id,
          name: type.name,
          parent: cell ? money(cell.parent_amount_cents) : t('common.emptyValue'),
          price: cell
            ? `${money(cell.amount_cents)}${cell.floor_applied ? '*' : ''}`
            : t('common.emptyValue'),
          priceHint: cell?.floor_applied ? t('ratePlans.floorApplied') : undefined,
        }
      }),
    },
  ]
})

const { formatPrice } = utilPrice()
const money = (amount: number) => formatPrice(amount / 100, props.currency)
// Typed amounts are held back until the field is left.
const setAdjustment = (value: number | null) => {
  draft.value.adjustment = value
  emit('hold', 'adjustment')
}
const setFloor = (value: number | null) => {
  draft.value.floor = value
  emit('hold', 'floor')
}
</script>
<style scoped lang="scss">
// Adjustment controls
.amst-plan-adjustment {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  align-items: start;
  > * {
    min-width: 0;
  }
  // Give translated direction labels the full form width
  > :first-child {
    grid-column: 1 / -1;
  }
}
</style>
