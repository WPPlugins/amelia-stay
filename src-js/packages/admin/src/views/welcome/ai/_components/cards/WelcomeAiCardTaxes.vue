<template>
  <div class="amst-welcome-ai-taxes">
    <!-- Empty -->
    <span v-if="!local.length" class="text-secondary regular-14">
      {{ t('welcome.ai.card.noTaxes') }}
    </span>
    <!-- /Empty -->

    <!-- Rule -->
    <div v-for="(row, index) in local" :key="row.id" class="amst-welcome-ai-taxes__item">
      <!-- Name -->
      <div class="amst-welcome-ai-taxes__head">
        <AmFormItem
          class="amst-welcome-ai-taxes__grow"
          :label="t('welcome.fields.taxName')"
          :show-info="!row.name.trim()"
          :info-text="t('welcome.validation.required')"
          info-type="error"
        >
          <AmInput
            v-model="row.name"
            :maxlength="CHARGE_NAME_MAX"
            :aria-invalid="!row.name.trim() || undefined"
            :aria-describedby="row.name.trim() ? undefined : `${fieldId}-${row.id}-name`"
          />
          <WelcomeAiFieldError
            v-if="!row.name.trim()"
            :id="`${fieldId}-${row.id}-name`"
            :text="t('welcome.validation.required')"
          />
        </AmFormItem>
        <AmButtonAction
          icon-start="trash-bin"
          icon-only
          priority="secondary"
          type="ghost"
          size="xs"
          :aria-label="t('welcome.ai.card.removeTax', { name: row.name })"
          @click="local.splice(index, 1)"
        />
      </div>
      <!-- /Name -->

      <!-- Calculation -->
      <div class="amst-welcome-ai-taxes__grid">
        <AmFormItem :label="t('welcome.fields.chargeKind')">
          <AmSelect v-model="row.kind">
            <AmOption
              v-for="kind in CHARGE_KINDS"
              :key="kind"
              :value="kind"
              :label="t(`welcome.chargeKinds.${kind}`)"
            />
          </AmSelect>
        </AmFormItem>
        <AmFormItem
          :label="valueLabel(row)"
          :show-info="isValueWrong(row)"
          :info-text="valueInfo(row)"
          info-type="error"
        >
          <AmInput
            v-model="row.value"
            inputmode="decimal"
            :aria-invalid="isValueWrong(row) || undefined"
            :aria-describedby="isValueWrong(row) ? `${fieldId}-${row.id}-value` : undefined"
          />
          <WelcomeAiFieldError
            v-if="isValueWrong(row)"
            :id="`${fieldId}-${row.id}-value`"
            :text="valueInfo(row)"
          />
        </AmFormItem>
        <AmFormItem class="amst-welcome-ai-taxes__wide" :label="t('welcome.fields.chargeType')">
          <AmSelect v-model="row.charge_type">
            <AmOption
              v-for="type in CHARGE_TYPES"
              :key="type"
              :value="type"
              :label="t(`welcome.chargeTypes.${type}`)"
            />
          </AmSelect>
        </AmFormItem>
      </div>
      <AmSwitch
        v-if="isPercentageCharge(row)"
        v-model="row.inclusive"
        :title="t('welcome.ai.card.inclusive')"
        :aria-label="t('welcome.ai.card.inclusive')"
        text-size="small"
      />
      <!-- /Calculation -->
    </div>
    <!-- /Rule -->

    <!-- Add Rule -->
    <AmButtonAction
      v-if="local.length < CHARGES_MAX"
      class="amst-welcome-ai-taxes__add"
      type="ghost"
      size="xs"
      icon-start="plus"
      @click="local.push(newChargeRow(newWelcomeRowId('ch')))"
    >
      {{ t('welcome.ai.card.addTax') }}
    </AmButtonAction>
    <!-- /Add Rule -->
  </div>
</template>

<script setup lang="ts">
import type { WelcomeAiCardEmits, WelcomeAiCardProps } from '@admin/types/welcome'
import { useWelcomeAiCard } from '@admin/composables/useWelcomeAiCard'
import { newWelcomeRowId } from '@admin/utils/pages/welcome/utilWelcomeAi'
import { amountOf, hasTooManyDecimals } from '@admin/utils/pages/welcome/utilWelcomeForm'
import {
  CHARGE_KINDS,
  CHARGE_NAME_MAX,
  CHARGE_TYPES,
  CHARGES_MAX,
  areTaxesComplete,
  isChargeValueValid,
  isPercentageCharge,
  newChargeRow,
  toChargeRows,
  toTaxesPatch,
  type WelcomeAiChargeRow,
} from './welcomeAiCardTaxes'
import WelcomeAiFieldError from './WelcomeAiFieldError.vue'

const props = defineProps<WelcomeAiCardProps>()
const emit = defineEmits<WelcomeAiCardEmits>()

/** Prefix of the ids that tie each field to its error message. */
const fieldId = useId()

const { t } = useI18n()

const { local } = useWelcomeAiCard({
  stepId: () => props.stepId,
  source: () => toChargeRows(props.draft.charges),
  toPatch: toTaxesPatch,
  validate: areTaxesComplete,
  onChange: (patch) => emit('change', patch),
  onValidity: (valid) => emit('validity', valid),
})

const valueLabel = (row: WelcomeAiChargeRow) =>
  isPercentageCharge(row)
    ? t('welcome.fields.ratePercent')
    : t('welcome.fields.amount', { currency: props.draft.currency })

const isValueWrong = (row: WelcomeAiChargeRow) =>
  !isChargeValueValid(row) || !(amountOf(row.value) ?? 0)

const valueInfo = (row: WelcomeAiChargeRow) => {
  if (!row.value.trim()) {
    return t('welcome.validation.required')
  }

  if (!isPercentageCharge(row) && hasTooManyDecimals(row.value)) {
    return t('welcome.validation.amountDecimals')
  }

  return isChargeValueValid(row)
    ? t('welcome.validation.valueAboveZero')
    : t('welcome.validation.valueInvalid')
}
</script>

<style scoped lang="scss">
// Taxes Card
.amst-welcome-ai-taxes {
  display: flex;
  flex-direction: column;
  gap: 12px;

  // Item: one white box per rule
  &__item {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 16px 12px 12px;
    border: 1px solid var(--theme-divider);
    border-radius: 10px;
    background: var(--theme-ground-level-1-foreground);
  }

  // Head
  &__head {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  // Grow
  &__grow {
    flex: 1;
    min-width: 0;
  }

  // Grid
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 8px;
  }

  // Wide
  &__wide {
    grid-column: 1 / -1;
  }

  // Add
  &__add {
    align-self: flex-start;
  }
}
</style>
