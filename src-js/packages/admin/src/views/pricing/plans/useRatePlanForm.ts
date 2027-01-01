import { runPlanSave, planOperationId } from './ratePlanSave'
import type { PlanSaveOperation } from './ratePlanSave'
import { onBeforeRouteLeave } from 'vue-router'
import { DateTime } from 'luxon'
import { createApiClient, getRatePlan, getRatePlanSetup } from '@ameliastay/shared'
import type { RatePlan, RatePlanSetup } from '@ameliastay/shared'
import {
  emptyPlanDraft,
  draftFromPlan,
  planPayload,
  planCoverage,
  applyCoverage,
  availableParents,
  duplicatePlanDraft,
  duplicatePlanPayload,
  inheritedMealPlan,
} from './ratePlans'
import { useFieldFeedback } from '@admin/composables/useFieldFeedback'
import { tabsWithErrors } from '@admin/utils/global/utilFormTabErrors'
import { useRatePlans } from './useRatePlans'
import { ratePlanFormErrors, ratePlanSteps } from './ratePlanValidation'
import { pricingError } from '../rateCalendar'

export const useRatePlanForm = () => {
  const data = useRatePlans({ includeTypes: true })
  const { t } = useI18n()
  const { formatPrice } = utilPrice()
  const route = useRoute()
  const router = useRouter()
  const draft = ref(emptyPlanDraft(data.property.value?.timezone ?? 'UTC'))
  const original = ref<RatePlan>()
  const duplicateSource = ref<RatePlan>()
  const setup = ref<RatePlanSetup>({ version: 0, status: 'none', coverage: null })
  const step = ref('general')
  const savedId = ref<number>()
  const busy = ref(false)
  const fetching = ref(false)
  const error = ref('')
  const uncertain = ref(false)
  const recovery = ref(false)
  const setupConflict = ref(false)
  const editId = computed(() => (route.params.id ? Number(route.params.id) : undefined))
  const duplicating = computed(() => !editId.value && route.query.duplicate !== undefined)
  const sourceId = computed(() => {
    const id = Number(route.query.duplicate)
    return duplicating.value && Number.isSafeInteger(id) && id > 0 ? id : undefined
  })
  const parents = computed(() => availableParents(data.plans.value, editId.value))
  const needsCoverage = computed(
    () =>
      draft.value.kind === 'base' &&
      (!savedId.value || setup.value.status === 'pending' || draft.value.typeIds.length > 0),
  )
  const sourceUnavailable = computed(() => duplicating.value && !duplicateSource.value)
  const locked = computed(
    () =>
      busy.value || uncertain.value || recovery.value || fetching.value || sourceUnavailable.value,
  )
  const propertyToday = () =>
    DateTime.now()
      .setZone(data.property.value?.timezone ?? 'UTC')
      .toISODate()!
  // The day is read whenever the rules run again: on each edit, on a time zone change, and on Save,
  // which bumps this counter because a computed does not see the clock.
  const saveAttempt = shallowRef(0)
  const validation = computed(() => {
    void saveAttempt.value

    return {
      ...ratePlanFormErrors(
        draft.value,
        {
          parentIds: parents.value.map((plan) => plan.id),
          needsCoverage: needsCoverage.value,
          today: propertyToday(),
        },
        t,
      ),
    }
  })
  // A rule shows once its field was touched or Save was pressed, and then follows the draft.
  const feedback = useFieldFeedback<string>(validation)
  const relatedFields = (field: string) => [field]
  const touch = (field: string) => relatedFields(field).forEach(feedback.touch)
  const hold = (field: string) => relatedFields(field).forEach(feedback.hold)
  const errors = computed(() => feedback.visibleErrors.value as Record<string, string>)
  const invalidSteps = computed(() => tabsWithErrors(ratePlanSteps, feedback.visibleErrors.value))
  // Bumped by each Save that stops on a rule, so the page can focus the field and explain why.
  const failedSaveCount = ref(0)
  let loadGeneration = 0
  let pending: PlanSaveOperation | null = null
  let leaving = false
  // The ?type= preselect of the current load, applied once the types are known and then dropped,
  // so a later catalog reload never resets the admin's edits.
  let requestedType: number | undefined
  const applyRequestedType = () => {
    const id = requestedType
    if (!id || fetching.value || data.loading.value) return
    requestedType = undefined
    if (
      error.value ||
      duplicating.value ||
      draft.value.kind !== 'base' ||
      setup.value.status === 'pending' ||
      !data.types.value.some((type) => type.id === id)
    )
      return
    draft.value.typeIds = [id]
    draft.value.prices = { [id]: null }
    step.value = 'prices'
  }
  // A new plan's Meal plan shows its parent's until the admin picks a value in that select (AMST-299 Q1).
  let mealPlanFollowsParent = false
  const followParentMealPlan = () => {
    if (mealPlanFollowsParent)
      draft.value.mealPlan = inheritedMealPlan(draft.value, data.plans.value)
  }
  // Set only by the select's change event and reset by load(), so an edit sends `meal_plan` only
  // when the admin picked a value in this form (a pick back to the stored value included); without
  // it the server keeps the stored value, a key without an option included. Known limit: the
  // select emits no change for the option it already shows, so picking Not set again on a plan
  // that shows Not set is no change and sends nothing.
  let mealPlanChosen = false
  const chooseMealPlan = () => {
    mealPlanFollowsParent = false
    mealPlanChosen = true
  }
  const load = async () => {
    const generation = ++loadGeneration
    fetching.value = false
    duplicateSource.value = undefined
    const typeParam = route.query.type
    const typeId = typeof typeParam === 'string' && /^\d+$/.test(typeParam) ? Number(typeParam) : 0
    requestedType = Number.isSafeInteger(typeId) && typeId > 0 ? typeId : undefined
    if (!data.property.value) return
    draft.value = emptyPlanDraft(data.property.value.timezone)
    original.value = undefined
    savedId.value = undefined
    pending = null
    setup.value = { version: 0, status: 'none', coverage: null }
    recovery.value = false
    setupConflict.value = false
    uncertain.value = false
    error.value = ''
    feedback.reset()
    const parentId = Number(route.query.parent)
    if (!editId.value && !duplicating.value && Number.isSafeInteger(parentId) && parentId > 0) {
      draft.value.kind = 'derived'
      draft.value.parent = parentId
    }
    mealPlanFollowsParent = !editId.value && !duplicating.value
    mealPlanChosen = false
    followParentMealPlan()
    step.value = 'general'
    const requestedId = editId.value ?? sourceId.value
    if (duplicating.value && !requestedId) error.value = t('ratePlans.loadFailed')
    if (requestedId) {
      fetching.value = true
      try {
        const [plan, state] = await Promise.all([
          getRatePlan(createApiClient(), data.property.value.id, requestedId),
          getRatePlanSetup(createApiClient(), data.property.value.id, requestedId),
        ])
        if (generation !== loadGeneration) return
        if (duplicating.value) {
          duplicateSource.value = plan
          draft.value = duplicatePlanDraft(
            plan,
            state.coverage,
            data.property.value.timezone,
            t('ratePlans.copyName', { name: plan.name }),
          )
        } else {
          original.value = plan
          savedId.value = plan.id
          setup.value = state
          draft.value = draftFromPlan(plan, data.property.value.timezone)
          // Show the coverage that Save will resume after an interrupted setup.
          if (state.coverage && state.status === 'pending')
            applyCoverage(draft.value, state.coverage)
          if (state.status === 'pending') {
            step.value = 'prices'
            recovery.value = true
          }
        }
      } catch (caught) {
        if (generation === loadGeneration)
          error.value = pricingError(caught).message || t('ratePlans.loadFailed')
      } finally {
        if (generation === loadGeneration) fetching.value = false
      }
    }
    if (generation === loadGeneration) applyRequestedType()
  }
  watch(
    [
      editId,
      sourceId,
      duplicating,
      () => route.query.parent,
      () => route.query.type,
      () => data.property.value?.id,
    ],
    load,
    { immediate: true },
  )
  watch(() => data.loading.value, applyRequestedType)
  // The plan list may arrive after the draft of `?parent=` was created.
  watch([() => draft.value.kind, () => draft.value.parent, data.plans], followParentMealPlan)
  /** Reveal every rule and report whether the plan can be saved. */
  const validate = () => {
    saveAttempt.value += 1
    return feedback.submit()
  }
  const goBack = () => {
    if (busy.value || uncertain.value) return
    leaving = true
    void router.push('/plans')
  }
  const save = async () => {
    if (
      busy.value ||
      fetching.value ||
      sourceUnavailable.value ||
      !data.property.value ||
      (editId.value && !original.value)
    )
      return
    if (!pending && !recovery.value && !validate()) {
      step.value = invalidSteps.value[0] ?? step.value
      failedSaveCount.value += 1
      return
    }
    busy.value = true
    error.value = ''
    uncertain.value = false
    // The payload is frozen in `pending`, so a retry resends the same meal plan decision. A payload
    // rebuilt after a failure reads the flag again, which only load() clears: an explicit pick is
    // still sent, an untouched edit still leaves the key out. A plan created in this form (no route
    // id, `original` set after the create) keeps sending the value it shows, as a new plan does.
    if (!pending)
      pending = {
        propertyId: data.property.value.id,
        plan:
          duplicateSource.value && !original.value
            ? duplicatePlanPayload(draft.value, duplicateSource.value)
            : planPayload(draft.value, original.value, !editId.value || mealPlanChosen),
        coverage: needsCoverage.value ? planCoverage(draft.value) : null,
        createId: planOperationId(),
        updateId: planOperationId(),
        id: savedId.value,
        setup: setup.value,
        reviewRequired: false,
        planDone: recovery.value,
        coverageDone: recovery.value,
      }
    const request = pending
    try {
      const outcome = await runPlanSave(request)
      savedId.value = request.id
      if (request.savedPlan) original.value = request.savedPlan
      setup.value = request.setup
      if (outcome === 'review') {
        error.value = t('ratePlans.stale')
        return
      }
      pending = null
      recovery.value = false
      leaving = true
      await router.push('/plans')
    } catch (caught) {
      savedId.value = request.id
      if (request.savedPlan) original.value = request.savedPlan
      setup.value = request.setup
      const parsed = pricingError(caught)
      uncertain.value = parsed.unknown
      recovery.value = !!savedId.value && !!request.coverage && request.coverageDone
      if (recovery.value) step.value = 'prices'
      error.value = parsed.message || t('ratePlans.saveFailed')
      if (!parsed.unknown) {
        if (parsed.code?.includes('setup_stale')) {
          setupConflict.value = true
          error.value = t('ratePlans.setupStale')
        } else if (request.commit && parsed.code?.includes('stale')) {
          request.commit = undefined
          request.reviewRequired = true
          error.value = t('ratePlans.stale')
        } else if (!request.coverageDone) pending = null
      }
    } finally {
      busy.value = false
    }
  }
  const reloadSetup = async () => {
    if (!savedId.value || busy.value || uncertain.value) return
    leaving = true
    if (editId.value === savedId.value) await load()
    else await router.replace(`/plans/${savedId.value}/edit`)
    leaving = false
  }
  const adjustSetup = () => {
    if (busy.value || uncertain.value) return
    pending = null
    recovery.value = false
    step.value = 'prices'
  }
  const beforeUnload = (event: BeforeUnloadEvent) => {
    if (uncertain.value || busy.value) {
      event.preventDefault()
      event.returnValue = ''
    }
  }
  onMounted(() => window.addEventListener('beforeunload', beforeUnload))
  onUnmounted(() => {
    loadGeneration++
    window.removeEventListener('beforeunload', beforeUnload)
  })
  onBeforeRouteLeave(() => {
    if (leaving) return true
    if (busy.value || uncertain.value) return false
    return true
  })
  return {
    ...data,
    catalogError: data.error,
    setupConflict,
    adjustSetup,
    reloadSetup,
    draft,
    original,
    duplicateSource,
    duplicating,
    sourceUnavailable,
    setup,
    step,
    savedId,
    busy,
    fetching,
    error,
    errors,
    failedSaveCount,
    hold,
    invalidSteps,
    touch,
    chooseMealPlan,
    uncertain,
    recovery,
    editId,
    parents,
    locked,
    load,
    validate,
    goBack,
    save,
  }
}
