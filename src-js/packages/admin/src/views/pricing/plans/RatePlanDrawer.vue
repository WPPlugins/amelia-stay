<template>
  <!-- Rate Plan Drawer -->
  <AmDrawer
    v-model="visible"
    :title="t('ratePlans.singular')"
    :hide-back-button="canGoBack"
    @closed="closed"
  >
    <template #headerActions>
      <!-- Previous drawer -->
      <AmButtonAction
        v-if="canGoBack"
        class="amst-plan-drawer-back"
        priority="secondary"
        type="ghost"
        :size="isMobile ? 'l' : 's'"
        icon-start="arrow-tail-left"
        icon-start-category="arrows"
        icon-start-type="line"
        :aria-label="t('ratePlans.back')"
        @click="back"
      />
      <!-- /Previous drawer -->
      <RatePlanActions
        v-if="canManage"
        :plan="plan"
        context="drawer"
        @calendar="emit('calendar', plan)"
        @restrictions="emit('calendar', plan)"
        @duplicate="emit('duplicate', plan)"
        @delete="emit('delete', plan)"
      />
    </template>
    <div class="am-flex am-flex-direction-column">
      <!-- Summary -->
      <DrawerSection>
        <AmAlert
          v-if="pending && canManage"
          type="warning"
          :title="t('ratePlans.setupPending')"
          :description="t('ratePlans.recoveryHint')"
          :action="() => emit('edit', plan)"
          :action-text="t('ratePlans.resume')"
          full-width
        />
        <div class="am-flex am-align-items-start am-justify-content-between am-gap-12">
          <h2 class="am-m-0 medium-18 amst-plan-drawer-name">{{ plan.name }}</h2>
          <AmBadge :color="plan.status === 'active' ? 'leaf' : 'purple'" size="d">{{
            t(`ratePlans.${plan.status}`)
          }}</AmBadge>
        </div>
        <div class="amst-plan-divider" />
        <dl class="amst-plan-definition regular-14">
          <dt class="text-secondary">{{ t('ratePlans.type') }}</dt>
          <dd>
            {{ t(plan.derivation ? 'ratePlans.derived' : 'ratePlans.base') }}
            <span class="regular-12 text-secondary">{{
              parent ? t('ratePlans.fromParent', { name: parent.name }) : t('ratePlans.ownPrices')
            }}</span>
          </dd>
          <dt class="text-secondary">{{ t('ratePlans.visibility') }}</dt>
          <dd>
            {{ t(plan.is_public ? 'ratePlans.public' : 'ratePlans.private') }}
            <span class="regular-12 text-secondary">{{
              t(plan.is_public ? 'ratePlans.shownPublic' : 'ratePlans.hiddenPublic')
            }}</span>
          </dd>
          <!-- Meal plan -->
          <template v-if="mealPlan">
            <dt class="text-secondary">{{ t('ratePlans.mealPlan') }}</dt>
            <dd>{{ mealPlan }}</dd>
          </template>
          <!-- /Meal plan -->
          <template v-if="plan.description">
            <dt class="text-secondary">{{ t('ratePlans.descriptionLabel') }}</dt>
            <dd>{{ plan.description }}</dd>
          </template>
        </dl>
        <div v-if="canManage" class="amst-plan-divider" />
        <div v-if="canManage" class="am-flex am-flex-wrap-wrap am-gap-8">
          <AmButtonAction type="border" @click="emit('edit', plan)">{{
            t('ratePlans.editPlan')
          }}</AmButtonAction>
        </div>
      </DrawerSection>
      <!-- /Summary -->
      <!-- Prices -->
      <RatePlanDrawerSection
        icon="tag"
        :content-gap="plan.derivation ? 20 : 16"
        :title="t(plan.derivation ? 'ratePlans.priceCalculation' : 'ratePlans.nightly')"
      >
        <div
          class="am-flex am-flex-direction-column"
          :class="plan.derivation ? 'am-gap-20' : 'am-gap-16'"
        >
          <!-- Derivation Summary -->
          <div v-if="parent" class="am-flex am-flex-direction-column am-gap-6">
            <div class="am-flex am-align-items-start am-justify-content-between am-gap-12">
              <span class="regular-12 text-secondary">{{ t('ratePlans.parent') }}</span>
              <button class="amst-plan-detail-link medium-14" @click="emit('view', parent)">
                {{ parent.name }}
              </button>
            </div>
            <p class="am-m-0 medium-14">
              {{ calculation }}
              <span v-if="plan.derivation?.type === 'percentage'"> ({{ adjustment }})</span>
            </p>
            <p
              v-if="plan.derivation?.cost_floor_cents != null"
              class="am-m-0 regular-12 text-secondary"
            >
              {{
                t('ratePlans.minimumNightlyPrice', {
                  value: money(plan.derivation.cost_floor_cents),
                })
              }}
            </p>
          </div>
          <!-- /Derivation Summary -->
          <RatePlanPriceSkeleton v-if="loading && plan.derivation" />
          <RatePlanNightlyPricesSkeleton
            v-else-if="loading"
            :rows="types.length || 3"
            :columns="nightlyPriceColumnCount"
          />
          <AmAlert v-else-if="error" type="error" :title="error" full-width />
          <template v-else>
            <div
              v-if="pending && !parent && !hasNightlyPrices"
              class="am-flex am-flex-direction-column am-gap-4"
            >
              <span class="medium-14">{{ t('ratePlans.noPricesSet') }}</span>
              <p class="am-m-0 regular-12 text-secondary">{{ t('ratePlans.pendingPricesHint') }}</p>
            </div>
            <p v-else-if="!parent" class="am-m-0 regular-12 text-secondary">{{ coverageDates }}</p>
            <RatePlanPriceComparison v-if="parent" :groups="priceComparisons" />
            <AmScrollbar
              v-else-if="!pending || hasNightlyPrices"
              class="amst-plan-drawer-prices"
              always
            >
              <table class="regular-14">
                <thead class="regular-12 text-secondary">
                  <tr>
                    <th scope="col">{{ t('ratePlans.accommodation') }}</th>
                    <th v-for="group in priceGroups" :key="group.key" scope="col">
                      {{ group.label }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="type in types" :key="type.id">
                    <td>{{ type.name }}</td>
                    <td v-for="group in priceGroups" :key="group.key" class="medium-14">
                      {{ priceRange(type.id, group.dates, plan.id) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </AmScrollbar>
            <p
              v-if="!pending && !setup?.coverage && !plan.derivation"
              class="am-m-0 regular-12 text-secondary"
            >
              {{ t('ratePlans.noCoverage') }}
            </p>
          </template>
          <AmAlert
            v-if="parent"
            type="info"
            :description="t('ratePlans.inheritedWeekdays', { name: parent.name })"
            full-width
          />
        </div>
      </RatePlanDrawerSection>
      <!-- /Prices -->
      <!-- Derivation -->
      <RatePlanDrawerSection
        v-if="plan.derivation"
        icon="check-circle"
        :title="t('ratePlans.priceProtection')"
      >
        <dl class="am-m-0 am-flex am-flex-direction-column am-gap-16">
          <RatePlanDetailRow
            :label="t('ratePlans.floor')"
            :value="
              plan.derivation.cost_floor_cents === null
                ? t('common.emptyValue')
                : money(plan.derivation.cost_floor_cents)
            "
            :description="
              plan.derivation.cost_floor_cents !== null ? t('ratePlans.floorHint') : undefined
            "
          />
          <!-- Close with parent plan -->
          <RatePlanDetailRow
            :label="t('ratePlans.cascade')"
            :description="
              plan.derivation.cascade_stop_sell ? t('ratePlans.cascadeHint') : undefined
            "
          >
            <AmBadge :color="plan.derivation.cascade_stop_sell ? 'leaf' : 'skyBlue'" size="s">
              {{ t(plan.derivation.cascade_stop_sell ? 'ratePlans.on' : 'ratePlans.off') }}
            </AmBadge>
          </RatePlanDetailRow>
          <!-- /Close with parent plan -->
        </dl>
      </RatePlanDrawerSection>
      <RatePlanDrawerSection
        v-if="!plan.derivation || children.length"
        icon="link-related"
        :title="t('ratePlans.linked')"
        :count="children.length"
      >
        <div v-if="children.length" class="am-flex am-flex-direction-column">
          <button
            v-for="child in children"
            :key="child.id"
            type="button"
            class="amst-plan-linked-row am-flex am-align-items-center am-gap-12 am-py-10"
            @click="emit('view', child)"
          >
            <span class="am-flex am-flex-direction-column am-gap-2 am-flex-1 am-min-width-0">
              <span class="medium-14">{{ child.name }}</span>
              <span class="regular-12 text-secondary">{{ childRule(child) }}</span>
            </span>
            <AmBadge :color="child.status === 'active' ? 'leaf' : 'purple'" size="s">{{
              t(`ratePlans.${child.status}`)
            }}</AmBadge>
            <AmIcon
              name="arrow-right"
              category="arrows"
              type="outline"
              color="var(--map-base-danube-symbol-2)"
              aria-hidden="true"
            />
          </button>
        </div>
        <p class="am-m-0 text-secondary" :class="children.length ? 'regular-12' : 'regular-14'">
          {{ t(children.length ? 'ratePlans.linkedHint' : 'ratePlans.noLinked') }}
        </p>
        <div v-if="!children.length && plan.status === 'active'" class="am-flex">
          <AmButtonAction
            v-if="canManage"
            type="border"
            priority="secondary"
            size="xs"
            icon-start="plus"
            :disabled="pending"
            @click="!pending && emit('createDerived', plan)"
            >{{ t('ratePlans.derivedPlan') }}</AmButtonAction
          >
        </div>
      </RatePlanDrawerSection>
      <!-- /Derivation -->
      <!-- Booking Conditions -->
      <RatePlanDrawerSection icon="details" :title="t('ratePlans.booking')">
        <dl class="am-m-0 am-flex am-flex-direction-column am-gap-16">
          <RatePlanDetailRow
            :label="t('ratePlans.policy')"
            :value="policyValue"
            :description="policyDescription"
          />
          <RatePlanDetailRow
            :label="t('bookingPolicies.payment')"
            :value="payment?.value ?? t('common.emptyValue')"
            :description="payment?.support"
          />
          <RatePlanDetailRow
            :label="t('bookingPolicies.cancellation')"
            :value="rules.length ? undefined : t('common.emptyValue')"
          >
            <template v-if="rules.length" #details>
              <BookingPolicyRuleList :rules="rules" />
            </template>
          </RatePlanDetailRow>
          <RatePlanDetailRow :label="t('ratePlans.advance')" :value="notice" />
        </dl>
      </RatePlanDrawerSection>
      <!-- /Booking Conditions -->
    </div>
  </AmDrawer>
  <!-- /Rate Plan Drawer -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import { createApiClient, getRatePlanSetup, getRateCalendar, isMealPlan } from '@ameliastay/shared'
import type {
  RatePlan,
  BookingPolicy,
  AccommodationTypeListItem,
  RateCalendar,
  RatePlanSetup,
} from '@ameliastay/shared'
import type { CurrentPropertySettings } from '@admin/types/window-settings'
import { RATE_WEEKDAYS, addRateDays, rateDays, pricingError } from '../rateCalendar'
import RatePlanActions from './RatePlanActions.vue'
import { listRatePlanAccommodationTypes } from './ratePlanAccommodationTypes'
import RatePlanDrawerSection from './RatePlanDrawerSection.vue'
import RatePlanPriceComparison from './RatePlanPriceComparison.vue'
import RatePlanPriceSkeleton from './RatePlanPriceSkeleton.vue'
import RatePlanNightlyPricesSkeleton from './RatePlanNightlyPricesSkeleton.vue'
import RatePlanDetailRow from './RatePlanDetailRow.vue'
import BookingPolicyRuleList from '../policies/BookingPolicyRuleList.vue'
import { policyDetailRules } from '../policies/bookingPolicyDetails'
import { policyPaymentDetail, resolveBookingPolicy } from '../policies/bookingPolicySummary'
import { ratePlanPolicyLabel } from './ratePlanPolicy'
import { MEAL_PLAN_LABEL_KEYS, ratePlanAdjustmentLabel } from './ratePlans'
const { t } = useI18n()
const { formatPrice } = utilPrice()
const { isMobile } = utilResponsive()
const props = withDefaults(
  defineProps<{
    plan: RatePlan
    property: CurrentPropertySettings
    plans: RatePlan[]
    policies: BookingPolicy[]
    pending?: boolean
    canGoBack?: boolean
    closeOnBack?: boolean
    canManage?: boolean
  }>(),
  { canManage: true, pending: undefined },
)
const emit = defineEmits<{
  close: []
  back: []
  view: [plan: RatePlan]
  edit: [plan: RatePlan]
  duplicate: [plan: RatePlan]
  createDerived: [plan: RatePlan]
  calendar: [plan: RatePlan]
  delete: [plan: RatePlan]
}>()
const locale = useWindowSettingsStore().windowSettings.wordpress.locale.replace('_', '-')
const visible = ref(true)
const returning = ref(false)
const types = ref<AccommodationTypeListItem[]>([])
const loading = ref(false),
  error = ref('')
const setup = ref<RatePlanSetup>()
const pending = computed(() => props.pending ?? setup.value?.status === 'pending')
const calendar = ref<RateCalendar>()
const from = ref(''),
  through = ref('')
const parent = computed(() =>
  props.plans.find((item) => item.id === props.plan.parent_rate_plan_id),
)
const children = computed(() =>
  props.plans.filter((item) => item.parent_rate_plan_id === props.plan.id),
)
// No row for a plan without a meal plan or with a key that has no label.
const mealPlan = computed(() =>
  isMealPlan(props.plan.meal_plan) ? t(MEAL_PLAN_LABEL_KEYS[props.plan.meal_plan]) : '',
)
const resolvedPolicy = computed(() =>
  resolveBookingPolicy(props.policies, props.plan.cancellation_policy_id),
)
const policyValue = computed(() =>
  resolvedPolicy.value.mode === 'default'
    ? t('ratePlans.propertyDefault')
    : ratePlanPolicyLabel(props.plan.cancellation_policy_id, props.policies, t),
)
const policyDescription = computed(() =>
  resolvedPolicy.value.mode !== 'default'
    ? undefined
    : resolvedPolicy.value.policy
      ? t('ratePlans.currentlyPolicy', { name: resolvedPolicy.value.policy.name })
      : t('ratePlans.defaultUnset'),
)
const payment = computed(() =>
  resolvedPolicy.value.policy ? policyPaymentDetail(resolvedPolicy.value.policy, t) : undefined,
)
const rules = computed(() =>
  resolvedPolicy.value.policy ? policyDetailRules(resolvedPolicy.value.policy, t) : [],
)
const hasNightlyPrices = computed(
  () =>
    calendar.value?.cells.some(
      (cell) => cell.rate_plan_id === props.plan.id && cell.amount_adjusted_cents !== null,
    ) ?? false,
)
const coverageDates = computed(() => {
  const coverage = setup.value?.status === 'complete' ? setup.value.coverage : undefined
  const start = coverage?.from ?? from.value
  const end = coverage?.through ?? through.value
  const format = (date: string) =>
    DateTime.fromISO(date).setLocale(locale).toLocaleString(DateTime.DATE_MED)
  return start && end ? `${format(start)} – ${format(end)}` : ''
})
const adjustment = computed(() => {
  const rule = props.plan.derivation
  if (!rule) return ''
  const delta =
    rule.type === 'percentage'
      ? Math.round(((rule.percentage_factor ?? 1) - 1) * 10000) / 100
      : (rule.fixed_delta_cents ?? 0) / 100
  return ratePlanAdjustmentLabel(rule.type, delta, props.property.baseCurrency, formatPrice)
})
const calculation = computed(() => {
  const rule = props.plan.derivation
  if (!rule) return ''
  return t(rule.type === 'percentage' ? 'ratePlans.factorFormula' : 'ratePlans.fixedFormula', {
    value:
      rule.type === 'percentage'
        ? new Intl.NumberFormat(locale, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 4,
          }).format(rule.percentage_factor ?? 1)
        : adjustment.value,
  })
})
const notice = computed(() => {
  const hours = props.plan.min_advance_hours
  if (!hours) return t('ratePlans.noNotice')
  return hours % 24 === 0
    ? t('ratePlans.noticeDays', { value: hours / 24 }, hours / 24)
    : t('ratePlans.noticeValue', { value: hours }, hours)
})
const childRule = (child: RatePlan) => {
  const rule = child.derivation
  const delta =
    rule?.type === 'percentage'
      ? Math.round(((rule.percentage_factor ?? 1) - 1) * 10000) / 100
      : (rule?.fixed_delta_cents ?? 0) / 100
  const change = ratePlanAdjustmentLabel(
    rule?.type,
    delta,
    props.property.baseCurrency,
    formatPrice,
  )
  return `${change} · ${ratePlanPolicyLabel(child.cancellation_policy_id, props.policies, t)}`
}
const weekdayLabel = (dates: string[]) => {
  const days = dates
    .map((day) => DateTime.fromISO(day).setLocale(locale))
    .sort((a, b) => (a.weekday % 7) - (b.weekday % 7))
  const consecutive = days.every(
    (day, index) => index === 0 || day.weekday % 7 === (days[index - 1]!.weekday % 7) + 1,
  )
  return consecutive && days.length > 2
    ? `${days[0]!.toFormat('ccc')} – ${days.at(-1)!.toFormat('ccc')}`
    : days.map((day) => day.toFormat('ccc')).join(' / ')
}
const nightlyPriceColumnCount = computed(
  () =>
    new Set(
      RATE_WEEKDAYS.map(
        (weekday) => (props.plan.dow_adjustment as Record<string, number> | null)?.[weekday] ?? 1,
      ),
    ).size,
)
const priceGroups = computed(() => {
  if (!from.value || !through.value) return []
  const days = rateDays(from.value, through.value)
  if (parent.value)
    return [
      days.find((day) => DateTime.fromISO(day).weekday === 1)!,
      days.find((day) => DateTime.fromISO(day).weekday === 6)!,
    ]
      .filter(Boolean)
      .map((day) => ({
        key: day,
        label: DateTime.fromISO(day).setLocale(locale).toFormat('ccc, MMM d'),
        dates: [day],
      }))
  const groups = new Map<number, string[]>()
  for (const day of days) {
    const weekday = DateTime.fromISO(day).setLocale('en').toFormat('cccc').toLowerCase()
    const multiplier = (props.plan.dow_adjustment as Record<string, number> | null)?.[weekday] ?? 1
    groups.set(multiplier, [...(groups.get(multiplier) ?? []), day])
  }
  return [...groups]
    .sort(([a], [b]) => a - b)
    .map(([multiplier, dates]) => ({
      key: String(multiplier),
      label:
        weekdayLabel(dates) +
        (multiplier === 1
          ? ''
          : ` (${multiplier > 1 ? '+' : ''}${Math.round((multiplier - 1) * 100)}%)`),
      dates,
    }))
})
const priceComparisons = computed(() => {
  const parentPlan = parent.value
  if (!parentPlan) return []
  return priceGroups.value.map((group) => ({
    key: group.key,
    label: group.label,
    rows: types.value.map((type) => ({
      id: type.id,
      name: type.name,
      parent: priceRange(type.id, group.dates, parentPlan.id),
      price: priceRange(type.id, group.dates, props.plan.id),
    })),
  }))
})
let generation = 0
const back = () => {
  if (!props.closeOnBack) {
    emit('back')
    return
  }
  returning.value = true
  visible.value = false
}
const closed = () => {
  if (returning.value) emit('back')
  else emit('close')
}
const money = (amount: number) => formatPrice(amount / 100, props.property.baseCurrency)
const priceRange = (type: number, dates: string[], planId: number) => {
  const cells =
    calendar.value?.cells.filter(
      (cell) =>
        cell.accommodation_type_id === type &&
        cell.rate_plan_id === planId &&
        dates.includes(cell.date),
    ) ?? []
  const amounts = cells.flatMap((cell) =>
    cell.amount_adjusted_cents === null ? [] : [cell.amount_adjusted_cents],
  )
  if (!amounts.length) return t('ratePlans.noPrice')
  const minimum = Math.min(...amounts),
    maximum = Math.max(...amounts)
  return `${money(minimum)}${minimum !== maximum ? ` – ${money(maximum)}` : ''}${amounts.length < cells.length ? ` · ${t('ratePlans.noPrice')}` : ''}`
}
const load = async () => {
  const current = ++generation
  loading.value = true
  error.value = ''
  calendar.value = undefined
  setup.value = undefined
  types.value = []
  try {
    const [state, accommodations] = await Promise.all([
      getRatePlanSetup(createApiClient(), props.property.id, props.plan.id),
      listRatePlanAccommodationTypes(props.property.id),
    ])
    if (current !== generation) return
    setup.value = state
    types.value = accommodations
    from.value = DateTime.now().setZone(props.property.timezone).toISODate()!
    if (state.coverage && state.coverage.from > from.value) from.value = state.coverage.from
    through.value = addRateDays(from.value, 6)
    const result = await getRateCalendar(createApiClient(), props.property.id, {
      start_date: from.value,
      end_date: through.value,
      rate_plan_ids: parent.value ? [props.plan.id, parent.value.id] : [props.plan.id],
    })
    if (current === generation) calendar.value = result
  } catch (caught) {
    if (current === generation)
      error.value = pricingError(caught).message || t('ratePlans.loadFailed')
  } finally {
    if (current === generation) loading.value = false
  }
}
watch(() => [props.plan.id, props.property.id], load, { immediate: true })
onUnmounted(() => {
  generation++
})
</script>
<style scoped lang="scss">
// Previous drawer action precedes the title in the header slot
.amst-plan-drawer-back {
  order: -1;
}

// Plan detail rows
.amst-plan-definition {
  display: grid;
  grid-template-columns: minmax(0, 38%) minmax(0, 1fr);
  column-gap: 12px;
  row-gap: 4px;
  margin: 0;
  dd {
    margin: 0;
    text-align: end;
    overflow-wrap: anywhere;
    span {
      display: block;
      margin-top: 2px;
    }
  }
}
.amst-plan-drawer-name {
  min-width: 0;
  overflow-wrap: anywhere;
}
.amst-plan-divider {
  height: 1px;
  background: var(--map-base-danube-stroke--2);
}
.amst-plan-detail-link {
  border: 0;
  padding: 0;
  background: none;
  color: inherit;
  text-align: inherit;
  cursor: pointer;
  &:hover {
    color: var(--map-brand-primary-symbol-0);
  }
}
// Linked plans
// Linked plan navigation
.amst-plan-linked-row {
  width: calc(100% + 16px);
  margin-inline: -8px;
  border: 0;
  border-top: 1px solid var(--theme-divider);
  padding-inline: 8px;
  background: transparent;
  color: var(--theme-main-text-0);
  text-align: start;
  cursor: pointer;

  &:hover,
  &:focus-visible {
    background: var(--map-base-danube-fill--3);
    color: var(--map-brand-primary-symbol-0);
  }

  &:focus-visible {
    outline: 2px solid var(--map-brand-primary-symbol-0);
    outline-offset: -2px;
  }
}
// Read-only price summary
.amst-plan-drawer-prices {
  table {
    width: 100%;
    border-collapse: collapse;
  }
  th,
  td {
    min-width: 88px;
    padding: 8px 0;
    border-bottom: 1px solid var(--theme-divider);
    text-align: end;
    white-space: nowrap;
  }
  th {
    font-weight: 400;
  }
  thead tr:first-child th:first-child,
  td:first-child {
    min-width: 120px;
    text-align: start;
  }
}
</style>
