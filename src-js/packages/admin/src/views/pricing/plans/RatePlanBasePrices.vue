<template>
  <!-- Base Prices -->
  <div class="amst-plan-base-prices am-flex am-flex-direction-column am-gap-24">
    <AmFormItem :label="t('ratePlans.accommodations')" :required="!editing" :error="errors.types"
      ><AmSelect
        v-model="draft.typeIds"
        multiple
        collapse-tags
        full-width
        :disabled="disabled"
        @change="emit('touch', 'types')"
        ><AmOption
          v-for="type in types"
          :key="type.id"
          :value="type.id"
          :label="type.name" /></AmSelect
    ></AmFormItem>
    <!-- Initial price coverage -->
    <div class="am-flex am-flex-direction-column am-gap-24">
      <div class="amst-plan-form-grid">
        <AmFormItem :label="t('ratePlans.firstNight')" required :error="errors.dates"
          ><AmDatePicker
            v-model="draft.from"
            value-format="YYYY-MM-DD"
            format="MMM D, YYYY"
            :clearable="false"
            :disabled-date="disabledFromDate"
            :disabled="disabled"
            @change="emit('touch', 'dates')" /></AmFormItem
        ><AmFormItem :label="t('ratePlans.lastNight')" required
          ><AmDatePicker
            v-model="draft.through"
            value-format="YYYY-MM-DD"
            format="MMM D, YYYY"
            :clearable="false"
            :disabled-date="disabledThroughDate"
            :disabled="disabled"
            @change="emit('touch', 'dates')"
        /></AmFormItem>
      </div>
      <AmAlert
        type="info"
        full-width
        :description="t(editing ? 'ratePlans.editCoverageHint' : 'ratePlans.coverageHint')"
      />
    </div>
    <!-- /Initial price coverage -->
    <div class="am-flex am-flex-direction-column am-gap-16">
      <div>
        <h3 class="am-m-0 medium-14">{{ t('ratePlans.nightly') }}</h3>
        <p class="am-m-0 regular-12 text-secondary">{{ t('ratePlans.nightlyHint') }}</p>
      </div>
      <!-- Nightly price table -->
      <table class="amst-plan-price-inputs regular-14">
        <colgroup>
          <col />
          <col class="amst-plan-price-inputs__amount" />
        </colgroup>
        <thead class="regular-12 text-secondary">
          <tr>
            <th scope="col" class="am-px-8 am-py-8">{{ t('ratePlans.accommodation') }}</th>
            <th scope="col" class="am-px-8 am-py-8">{{ t('ratePlans.pricePerNight') }}</th>
          </tr>
        </thead>
        <tbody>
          <!-- Selected accommodations -->
          <tr v-for="type in selectedTypes" :key="type.id">
            <th scope="row" class="am-px-8 am-py-8">{{ type.name }}</th>
            <td class="am-px-8 am-py-8">
              <AmFormItem :error="errors[`price${type.id}`]">
                <RatePlanAmount
                  :model-value="draft.prices[type.id] ?? null"
                  :aria-label="type.name"
                  :currency="currency"
                  :disabled="disabled"
                  :placeholder="t('ratePlans.noPrice')"
                  @update:model-value="setPrice(type.id, $event)"
                  @blur="emit('touch', `price${type.id}`)"
                />
              </AmFormItem>
            </td>
          </tr>
          <!-- /Selected accommodations -->
          <!-- Empty selection -->
          <tr v-if="!selectedTypes.length">
            <td colspan="2" class="am-px-8 am-py-8 text-secondary">
              <div class="amst-plan-price-inputs__empty am-flex am-align-items-center">
                {{ t('ratePlans.selectAccommodationsHint') }}
              </div>
            </td>
          </tr>
          <!-- /Empty selection -->
        </tbody>
      </table>
      <!-- /Nightly price table -->
    </div>
    <div class="am-flex am-flex-direction-column am-gap-16 am-pt-24">
      <div>
        <h3 class="am-m-0 medium-14">{{ t('ratePlans.dow') }}</h3>
        <p class="am-m-0 regular-12 text-secondary">
          {{ t(editing ? 'ratePlans.editDowHint' : 'ratePlans.dowHint') }}
        </p>
      </div>
      <div class="amst-plan-weekdays">
        <AmFormItem
          v-for="(day, index) in RATE_WEEKDAYS"
          :key="day"
          :label="weekday(index)"
          :for="`${weekdayId}-${day}`"
        >
          <AmInput
            :id="`${weekdayId}-${day}`"
            v-model.number="draft.weekdays[day]"
            inputmode="decimal"
            :disabled="disabled"
            @update:model-value="emit('hold', 'weekdays')"
            @blur="resetEmptyWeekday(day, $event)"
          >
            <template #suffix>%</template>
          </AmInput>
        </AmFormItem>
      </div>
      <span v-if="errors.weekdays" role="alert" tabindex="-1" class="is-error regular-12">{{
        errors.weekdays
      }}</span>
      <!-- Unchanged Prices -->
      <AmAlert
        v-if="keepsPrices"
        type="warning"
        full-width
        :title="t('ratePlans.dowKeepsPricesTitle')"
        :description="t('ratePlans.dowKeepsPricesHint')"
      />
      <!-- /Unchanged Prices -->
      <!-- Calculation example -->
      <AmAlert v-if="example" type="info" full-width>
        <template #description>
          <div class="am-flex am-align-items-center am-gap-12">
            <AmIcon
              name="info"
              size="l"
              outer-size="16px"
              color="var(--map-base-danube-symbol-2)"
              class="am-flex-shrink-0"
            />
            <p class="am-m-0 regular-12">{{ example }}</p>
          </div>
        </template>
      </AmAlert>
      <!-- /Calculation example -->
    </div>
  </div>
  <!-- /Base Prices -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import { AmInput } from '@admin/components/form/slottedDsComponents'
import type { AccommodationTypeListItem } from '@ameliastay/shared'
import type { PlanDraft } from './ratePlans'
import { RATE_WEEKDAYS } from '../rateCalendar'
import { ratePlanWeekdayExample } from './ratePlanWeekdayExample'
import { weekdayChangeKeepsPrices } from './ratePlanWeekdayAdjustment'
import RatePlanAmount from './RatePlanAmount.vue'
const { t } = useI18n()
const { formatPrice } = utilPrice()
const weekdayId = useId()
const props = defineProps<{
  editing?: boolean
  /** Weekday percentages of the saved plan; absent for a new plan. */
  savedWeekdays?: PlanDraft['weekdays']
  types: AccommodationTypeListItem[]
  currency: string
  timezone: string
  errors: Record<string, string>
  disabled: boolean
}>()
const draft = defineModel<PlanDraft>({ required: true })
const emit = defineEmits<{ touch: [field: string]; hold: [field: string] }>()
const selectedTypes = computed(() =>
  props.types.filter((type) => draft.value.typeIds.includes(type.id)),
)
const keepsPrices = computed(
  () =>
    !!props.editing &&
    !!props.savedWeekdays &&
    weekdayChangeKeepsPrices(draft.value, props.savedWeekdays),
)
const locale = computed(() =>
  useWindowSettingsStore().windowSettings.wordpress.locale.replace('_', '-'),
)
const disabledFromDate = (date: Date) =>
  DateTime.fromJSDate(date).toISODate()! < DateTime.now().setZone(props.timezone).toISODate()!
const disabledThroughDate = (date: Date) => {
  const day = DateTime.fromJSDate(date).toISODate()!
  const firstNight = DateTime.fromISO(draft.value.from)
  return (
    disabledFromDate(date) ||
    (firstNight.isValid &&
      (day < draft.value.from || day > firstNight.plus({ days: 364 }).toISODate()!))
  )
}
const weekday = (index: number) =>
  DateTime.fromISO('2026-10-12').plus({ days: index }).setLocale(locale.value).toFormat('ccc')
const example = computed(() => {
  const calculation = ratePlanWeekdayExample(
    draft.value,
    selectedTypes.value.map((type) => type.id),
  )
  if (!calculation) return ''
  const percentage = new Intl.NumberFormat(locale.value, {
    style: 'percent',
    maximumFractionDigits: 2,
  })
  return t('ratePlans.weekdayExample', {
    name: selectedTypes.value.find((type) => type.id === calculation.typeId)!.name,
    day: weekday(calculation.dayIndex),
    basePrice: formatPrice(calculation.baseCents / 100, props.currency),
    sign: calculation.percentage < 0 ? '−' : '+',
    percentage: percentage.format(Math.abs(calculation.percentage) / 100),
    result: formatPrice(calculation.resultCents / 100, props.currency),
  })
})
const resetEmptyWeekday = (day: string, event: FocusEvent) => {
  if ((event.target as HTMLInputElement).value.trim() === '') draft.value.weekdays[day] = 0
  emit('touch', 'weekdays')
}
// A typed price is held back until the field is left.
const setPrice = (id: number, value: number | null) => {
  draft.value.prices[id] = value
  emit('hold', `price${id}`)
}
</script>
<style scoped lang="scss">
// Size weekday fields against the available form width
.amst-plan-base-prices {
  container-type: inline-size;
}

// Nightly price table
.amst-plan-price-inputs {
  width: 100%;
  table-layout: fixed;
  border-collapse: collapse;

  th,
  td {
    text-align: start;
    vertical-align: middle;
    overflow-wrap: anywhere;
  }

  th {
    font-weight: inherit;
  }

  thead {
    background: var(--map-base-danube-fill--4);
  }

  tbody th,
  tbody td {
    border-bottom: 1px solid var(--theme-divider);
  }

  // Match the money input height before the first accommodation is selected
  &__empty {
    min-height: 40px;
  }

  // Input width plus cell padding
  &__amount {
    width: 176px;

    // Mobile
    @include mobile-only {
      width: 128px;
    }
  }
}

// Weekday fields
.amst-plan-weekdays {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;

  // Four fields with at least 112px each, including three gaps
  @container (min-width: 484px) {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }

  // The full week fits only when all seven fields have enough room
  @container (min-width: 856px) {
    grid-template-columns: repeat(7, minmax(0, 1fr));
  }
}
</style>
