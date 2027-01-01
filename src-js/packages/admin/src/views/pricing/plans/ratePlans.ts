import { MEAL_PLANS, escapeCsvFormula, isMealPlan } from '@ameliastay/shared'
import { DateTime } from 'luxon'
import type { MealPlan, RatePlan, RatePlanPayload, RatePlanCoverage } from '@ameliastay/shared'
import { RATE_WEEKDAYS, amountToCents } from '../rateCalendar'

/**
 * "Not set" as a select value. The select treats `null` and `''` as empty and would show a blank
 * field instead of the "Not set" option, so the draft holds this key and the payload sends `null`.
 */
export const MEAL_PLAN_NOT_SET = 'not_set'
export type MealPlanChoice = MealPlan | typeof MEAL_PLAN_NOT_SET
/** Meal plan select options in order: Not set, then the meal plans. */
export const MEAL_PLAN_CHOICES: readonly MealPlanChoice[] = [MEAL_PLAN_NOT_SET, ...MEAL_PLANS]
export const MEAL_PLAN_LABEL_KEYS: Record<MealPlanChoice, string> = {
  not_set: 'ratePlans.mealPlanNotSet',
  room_only: 'ratePlans.mealPlanRoomOnly',
  breakfast: 'ratePlans.mealPlanBreakfast',
  half_board: 'ratePlans.mealPlanHalfBoard',
  full_board: 'ratePlans.mealPlanFullBoard',
  all_inclusive: 'ratePlans.mealPlanAllInclusive',
}
export type PlanTranslate = (key: string, values?: Record<string, string | number>) => string
export interface PlanDraft {
  kind: 'base' | 'derived'
  name: string
  mealPlan: MealPlanChoice
  description: string
  active: boolean
  public: boolean
  parent: number | null
  direction: 'decrease' | 'increase'
  adjustmentType: 'percentage' | 'fixed'
  adjustment: number | null
  floor: number | null
  cascade: boolean
  policy: number | null
  notice: number
  noticeUnit: 'hours' | 'days'
  from: string
  through: string
  typeIds: number[]
  prices: Record<number, number | null>
  weekdays: Record<string, number>
}
/** A stored meal plan as a select value: a missing, `null` or unknown key is Not set. */
export const mealPlanChoice = (value: unknown): MealPlanChoice =>
  isMealPlan(value) ? value : MEAL_PLAN_NOT_SET
/** The meal plan a new plan shows before the admin picks one: the parent's, or Not set for a base plan. */
export const inheritedMealPlan = (draft: PlanDraft, plans: readonly RatePlan[]): MealPlanChoice =>
  draft.kind === 'derived'
    ? mealPlanChoice(plans.find((plan) => plan.id === draft.parent)?.meal_plan)
    : MEAL_PLAN_NOT_SET
export const emptyPlanDraft = (timezone: string): PlanDraft => {
  const today = DateTime.now().setZone(timezone)
  return {
    kind: 'base',
    name: '',
    mealPlan: MEAL_PLAN_NOT_SET,
    description: '',
    active: true,
    public: true,
    parent: null,
    direction: 'decrease',
    adjustmentType: 'percentage',
    adjustment: 10,
    floor: null,
    cascade: true,
    policy: null,
    notice: 0,
    noticeUnit: 'days',
    from: today.toISODate()!,
    through: today.plus({ months: 6 }).minus({ days: 1 }).toISODate()!,
    typeIds: [],
    prices: {},
    weekdays: Object.fromEntries(RATE_WEEKDAYS.map((day) => [day, 0])),
  }
}
/** The stored weekday multipliers as the percentages the form shows. */
export const planWeekdays = (plan: RatePlan): PlanDraft['weekdays'] =>
  Object.fromEntries(
    RATE_WEEKDAYS.map((day) => [
      day,
      Math.round(
        (((!Array.isArray(plan.dow_adjustment) ? plan.dow_adjustment?.[day] : 1) ?? 1) - 1) * 10000,
      ) / 100,
    ]),
  )
export const draftFromPlan = (plan: RatePlan, timezone: string): PlanDraft => {
  const draft = emptyPlanDraft(timezone)
  const delta =
    plan.derivation?.type === 'fixed'
      ? (plan.derivation.fixed_delta_cents ?? 0) / 100
      : ((plan.derivation?.percentage_factor ?? 1) - 1) * 100
  return {
    ...draft,
    kind: plan.parent_rate_plan_id === null ? 'base' : 'derived',
    name: plan.name,
    mealPlan: mealPlanChoice(plan.meal_plan),
    description: plan.description ?? '',
    active: plan.status === 'active',
    public: plan.is_public,
    parent: plan.parent_rate_plan_id,
    direction: delta < 0 ? 'decrease' : 'increase',
    adjustmentType: plan.derivation?.type ?? 'percentage',
    adjustment: Math.round(Math.abs(delta) * 100) / 100,
    floor:
      plan.derivation?.cost_floor_cents == null ? null : plan.derivation.cost_floor_cents / 100,
    cascade: plan.derivation?.cascade_stop_sell ?? true,
    policy: plan.cancellation_policy_id,
    notice:
      plan.min_advance_hours % 24 === 0 ? plan.min_advance_hours / 24 : plan.min_advance_hours,
    noticeUnit: plan.min_advance_hours % 24 === 0 ? 'days' : 'hours',
    weekdays: planWeekdays(plan),
  }
}
/**
 * Without `sendMealPlan` the payload has no `meal_plan` key and the server keeps the stored value
 * (AMST-299 D2). An edit sends it only after the admin changed the select: a stored key without
 * an option opens as Not set, and sending that `null` would delete a value the admin never saw.
 */
export const planPayload = (
  draft: PlanDraft,
  original?: RatePlan,
  sendMealPlan = original === undefined,
): RatePlanPayload => {
  const derived = draft.kind === 'derived'
  const signed = (draft.adjustment ?? 0) * (draft.direction === 'decrease' ? -1 : 1)
  return {
    name: draft.name.trim(),
    description: draft.description.trim() || null,
    ...(sendMealPlan
      ? { meal_plan: draft.mealPlan === MEAL_PLAN_NOT_SET ? null : draft.mealPlan }
      : {}),
    ...(original ? { slug: original.slug, sort_order: original.sort_order } : {}),
    status: draft.active ? 'active' : 'inactive',
    is_public: draft.public,
    parent_rate_plan_id: derived ? draft.parent : null,
    derivation_type: derived ? draft.adjustmentType : null,
    derivation_value: derived
      ? draft.adjustmentType === 'percentage'
        ? 1 + signed / 100
        : Math.round(signed * 100)
      : null,
    cost_floor: derived && draft.floor !== null ? amountToCents(draft.floor) : null,
    cascade_stop_sell: derived ? draft.cascade : null,
    cancellation_policy_id: draft.policy,
    min_advance_hours: draft.notice * (draft.noticeUnit === 'days' ? 24 : 1),
    dow_adjustment: derived
      ? original?.dow_adjustment && !Array.isArray(original.dow_adjustment)
        ? original.dow_adjustment
        : null
      : Object.fromEntries(RATE_WEEKDAYS.map((day) => [day, 1 + draft.weekdays[day]! / 100])),
  }
}
export const planCoverage = (draft: PlanDraft): RatePlanCoverage => ({
  from: draft.from,
  through: draft.through,
  prices: draft.typeIds.map((id) => ({
    accommodation_type_id: id,
    amount_cents: draft.prices[id] == null ? null : amountToCents(draft.prices[id]!),
  })),
})
export const applyCoverage = (draft: PlanDraft, coverage: RatePlanCoverage) => {
  draft.from = coverage.from
  draft.through = coverage.through
  draft.typeIds = coverage.prices.map((row) => row.accommodation_type_id)
  draft.prices = Object.fromEntries(
    coverage.prices.map((row) => [
      row.accommodation_type_id,
      row.amount_cents === null ? null : row.amount_cents / 100,
    ]),
  )
}
/**
 * Prefill saved prices, but never start the range on a night that has already passed.
 * The draft still holds the default range, which starts on the property's today.
 */
export const applyUpcomingCoverage = (draft: PlanDraft, coverage: RatePlanCoverage) => {
  const { from, through } = draft
  applyCoverage(draft, coverage)
  draft.from = coverage.from > from ? coverage.from : from
  draft.through = coverage.through >= draft.from ? coverage.through : through
}
export const duplicatePlanDraft = (
  plan: RatePlan,
  coverage: RatePlanCoverage | null,
  timezone: string,
  name: string,
): PlanDraft => {
  const draft = draftFromPlan(plan, timezone)
  draft.name = name
  if (draft.kind === 'base' && coverage) applyUpcomingCoverage(draft, coverage)
  return draft
}

/** A copy is a new plan, so it always sends the meal plan it shows. */
export const duplicatePlanPayload = (draft: PlanDraft, source: RatePlan): RatePlanPayload => {
  const { slug: _slug, sort_order: _sortOrder, ...payload } = planPayload(draft, source, true)
  return payload
}
export const planDepth = (plan: RatePlan, plans: RatePlan[], seen = new Set<number>()): number => {
  if (seen.has(plan.id)) return 3
  seen.add(plan.id)
  const parent = plans.find((item) => item.id === plan.parent_rate_plan_id)
  return parent ? 1 + planDepth(parent, plans, seen) : 0
}
export const availableParents = (plans: RatePlan[], editingId?: number): RatePlan[] => {
  const descendantIds = new Set<number>(editingId ? [editingId] : [])
  for (let index = 0; index < plans.length; index++)
    for (const plan of plans)
      if (plan.parent_rate_plan_id !== null && descendantIds.has(plan.parent_rate_plan_id))
        descendantIds.add(plan.id)
  const subtreeDepth = editingId
    ? Math.max(
        0,
        ...plans
          .filter((plan) => descendantIds.has(plan.id))
          .map(
            (plan) =>
              planDepth(plan, plans) -
              planDepth(plans.find((item) => item.id === editingId)!, plans),
          ),
      )
    : 0
  return plans.filter(
    (plan) =>
      !descendantIds.has(plan.id) &&
      plan.status === 'active' &&
      planDepth(plan, plans) + 1 + subtreeDepth <= 2,
  )
}
export const hierarchyRows = (
  plans: RatePlan[],
  collapsed: number[],
  filtering: boolean,
): { plan: RatePlan; depth: number; hasChildren: boolean }[] => {
  const result: { plan: RatePlan; depth: number; hasChildren: boolean }[] = []
  const seen = new Set<number>()
  const visit = (plan: RatePlan, depth: number) => {
    if (seen.has(plan.id)) return
    seen.add(plan.id)
    const children = plans.filter((item) => item.parent_rate_plan_id === plan.id)
    result.push({ plan, depth, hasChildren: children.length > 0 })
    if (filtering || !collapsed.includes(plan.id))
      children.forEach((child) => visit(child, depth + 1))
  }
  plans
    .filter((plan) => !plans.some((parent) => parent.id === plan.parent_rate_plan_id))
    .forEach((plan) => visit(plan, 0))
  return result
}
export const csvCell = (value: string) => `"${escapeCsvFormula(value).replaceAll('"', '""')}"`

type AdjustmentPriceFormatter = (amount: number, currency?: string) => string

/** Derived rule change with its sign: a percentage (`−15%`) or an amount in the plan currency (`+€12.50`). */
export const ratePlanAdjustmentLabel = (
  type: 'percentage' | 'fixed' | undefined,
  delta: number,
  currency: string | undefined,
  formatPrice: AdjustmentPriceFormatter,
) =>
  `${delta < 0 ? '−' : '+'}${
    type === 'percentage' ? `${Math.abs(delta)}%` : formatPrice(Math.abs(delta), currency)
  }`
