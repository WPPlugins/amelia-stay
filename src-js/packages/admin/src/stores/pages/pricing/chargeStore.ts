import {
  createApiClient,
  deleteChargeRule,
  getChargeRule,
  listChargeRules,
  previewChargeRules,
  reorderChargeRules,
  updateChargeRule,
} from '@ameliastay/shared'
import type {
  ChargeBehaviorFilter,
  ChargeKind,
  ChargeListOrder,
  ChargeListOrderBy,
  ChargeListParams,
  ChargePreviewPayload,
  ChargePreviewResult,
  ChargeRule,
  ChargeStatusFilter,
  ChargeType,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'

export type ChargeSortOption =
  | 'sort_order_asc'
  | 'sort_order_desc'
  | 'public_title_asc'
  | 'public_title_desc'
  | 'internal_name_asc'
  | 'internal_name_desc'
  | 'kind_asc'
  | 'kind_desc'
  | 'charge_type_asc'
  | 'charge_type_desc'
  | 'status_asc'
  | 'status_desc'
  | 'starts_at_asc'
  | 'starts_at_desc'

export const CHARGE_TABLE_SORT_MAP: Record<
  string,
  { asc: ChargeSortOption; desc: ChargeSortOption }
> = {
  sort_order: { asc: 'sort_order_asc', desc: 'sort_order_desc' },
  public_title: { asc: 'public_title_asc', desc: 'public_title_desc' },
  internal_name: { asc: 'internal_name_asc', desc: 'internal_name_desc' },
  kind: { asc: 'kind_asc', desc: 'kind_desc' },
  charge_type: { asc: 'charge_type_asc', desc: 'charge_type_desc' },
  status: { asc: 'status_asc', desc: 'status_desc' },
  starts_at: { asc: 'starts_at_asc', desc: 'starts_at_desc' },
}

const chargeSortParamsMap: Record<
  ChargeSortOption,
  { order_by: ChargeListOrderBy; order: ChargeListOrder }
> = {
  sort_order_asc: { order_by: 'sort_order', order: 'asc' },
  sort_order_desc: { order_by: 'sort_order', order: 'desc' },
  public_title_asc: { order_by: 'public_title', order: 'asc' },
  public_title_desc: { order_by: 'public_title', order: 'desc' },
  internal_name_asc: { order_by: 'internal_name', order: 'asc' },
  internal_name_desc: { order_by: 'internal_name', order: 'desc' },
  kind_asc: { order_by: 'kind', order: 'asc' },
  kind_desc: { order_by: 'kind', order: 'desc' },
  charge_type_asc: { order_by: 'charge_type', order: 'asc' },
  charge_type_desc: { order_by: 'charge_type', order: 'desc' },
  status_asc: { order_by: 'status', order: 'asc' },
  status_desc: { order_by: 'status', order: 'desc' },
  starts_at_asc: { order_by: 'starts_at', order: 'asc' },
  starts_at_desc: { order_by: 'starts_at', order: 'desc' },
}

export const useChargeStore = defineStore('pricingCharge', () => {
  const chargeRules = ref<ChargeRule[]>([])
  const search = shallowRef('')
  const sort = shallowRef<ChargeSortOption | null>(null)
  const statusFilter = shallowRef<ChargeStatusFilter | null>(null)
  const kindFilter = shallowRef<ChargeKind | null>(null)
  const chargeTypeFilter = shallowRef<ChargeType | null>(null)
  const behaviorFilter = shallowRef<ChargeBehaviorFilter | null>(null)
  const isLoading = shallowRef(false)
  const isDeleting = shallowRef(false)
  const isReordering = shallowRef(false)
  const error = shallowRef<string | null>(null)
  const drawerCharge = ref<ChargeRule | null>(null)
  const drawerVisible = shallowRef(false)
  let lastOpenChargeRequestId = 0

  const { windowSettings } = storeToRefs(useWindowSettingsStore())

  const currentProperty = computed(() => windowSettings.value.currentProperty)
  const currentPropertyId = computed(() => currentProperty.value?.id ?? null)

  const requestParams = computed<ChargeListParams>(() => {
    const params: ChargeListParams = {}

    if (sort.value) {
      const mappedSort = chargeSortParamsMap[sort.value]
      params.order_by = mappedSort.order_by
      params.order = mappedSort.order
    }

    const trimmedSearch = search.value.trim()
    if (trimmedSearch) {
      params.search = trimmedSearch
    }

    if (statusFilter.value) {
      params.status = statusFilter.value
    }

    if (kindFilter.value) {
      params.kind = kindFilter.value
    }

    if (chargeTypeFilter.value) {
      params.charge_type = chargeTypeFilter.value
    }

    if (behaviorFilter.value) {
      params.behavior = behaviorFilter.value
    }

    return params
  })

  const filteredChargeRules = computed(() => chargeRules.value)

  const getChargeById = (chargeRuleId: number): ChargeRule | null =>
    chargeRules.value.find((chargeRule) => chargeRule.id === chargeRuleId) ?? null

  const requirePropertyId = (): number => {
    if (typeof currentPropertyId.value === 'number' && currentPropertyId.value > 0) {
      return currentPropertyId.value
    }

    throw new Error(translate('pricing.tax.validation.propertyRequired'))
  }

  const syncChargeRule = (updatedChargeRule: ChargeRule) => {
    const currentIndex = chargeRules.value.findIndex(
      (chargeRule) => chargeRule.id === updatedChargeRule.id,
    )

    if (currentIndex === -1) {
      chargeRules.value = [...chargeRules.value, updatedChargeRule].sort(
        (first, second) => first.sort_order - second.sort_order || first.id - second.id,
      )
    } else {
      chargeRules.value = chargeRules.value.map((chargeRule) =>
        chargeRule.id === updatedChargeRule.id ? updatedChargeRule : chargeRule,
      )
    }

    if (drawerCharge.value?.id === updatedChargeRule.id) {
      drawerCharge.value = updatedChargeRule
    }
  }

  const fetchChargeRules = async () => {
    if (!currentPropertyId.value) {
      chargeRules.value = []
      return
    }

    isLoading.value = true
    error.value = null

    try {
      chargeRules.value = await listChargeRules(
        createApiClient(),
        currentPropertyId.value,
        requestParams.value,
      )
    } catch (caught) {
      chargeRules.value = []
      error.value = translate('pricing.tax.messages.loadFailed')
      console.error(caught)
    } finally {
      isLoading.value = false
    }
  }

  const fetchChargeRulesForReorder = async (): Promise<ChargeRule[]> => {
    return listChargeRules(createApiClient(), requirePropertyId(), {
      order_by: 'sort_order',
      order: 'asc',
    })
  }

  const openChargeDrawer = async (chargeRuleId: number) => {
    lastOpenChargeRequestId += 1
    const requestId = lastOpenChargeRequestId

    drawerCharge.value = getChargeById(chargeRuleId)
    drawerVisible.value = true

    try {
      const chargeRule = await getChargeRule(createApiClient(), requirePropertyId(), chargeRuleId)

      if (lastOpenChargeRequestId !== requestId) {
        return
      }

      drawerCharge.value = chargeRule
    } catch (caught) {
      if (lastOpenChargeRequestId !== requestId) {
        return
      }

      error.value = translate('pricing.tax.messages.loadSingleFailed')
      console.error(caught)
    }
  }

  const closeDrawer = () => {
    lastOpenChargeRequestId += 1
    drawerVisible.value = false
    drawerCharge.value = null
  }

  const toggleCharge = async (chargeRuleId: number) => {
    const chargeRule = getChargeById(chargeRuleId)

    if (!chargeRule) {
      return null
    }

    const updatedChargeRule = await updateChargeRule(
      createApiClient(),
      requirePropertyId(),
      chargeRuleId,
      {
        ...chargeRule,
        is_active: !chargeRule.is_active,
      },
    )

    syncChargeRule(updatedChargeRule)

    return updatedChargeRule
  }

  const removeCharge = async (chargeRuleId: number) => {
    isDeleting.value = true

    try {
      await deleteChargeRule(createApiClient(), requirePropertyId(), chargeRuleId)
      chargeRules.value = chargeRules.value.filter((chargeRule) => chargeRule.id !== chargeRuleId)
    } catch (caught) {
      console.error(caught)
      throw caught
    } finally {
      isDeleting.value = false
    }
  }

  const reorderCharges = async (orderedIds: number[]) => {
    isReordering.value = true

    try {
      await reorderChargeRules(createApiClient(), requirePropertyId(), {
        ordered_ids: orderedIds,
      })
      await fetchChargeRules()
    } catch (caught) {
      console.error(caught)
      throw caught
    } finally {
      isReordering.value = false
    }
  }

  const setSort = (value: ChargeSortOption | null) => {
    sort.value = value
  }

  const clearFilters = () => {
    statusFilter.value = null
    kindFilter.value = null
    chargeTypeFilter.value = null
    behaviorFilter.value = null
  }

  const fetchPreview = async (payload: ChargePreviewPayload): Promise<ChargePreviewResult> => {
    return previewChargeRules(createApiClient(), requirePropertyId(), payload)
  }

  return {
    closeDrawer,
    behaviorFilter,
    clearFilters,
    currentProperty,
    currentPropertyId,
    drawerCharge,
    drawerVisible,
    error,
    fetchPreview,
    fetchChargeRules,
    fetchChargeRulesForReorder,
    filteredChargeRules,
    getChargeById,
    isDeleting,
    isLoading,
    isReordering,
    kindFilter,
    openChargeDrawer,
    removeCharge,
    reorderCharges,
    requestParams,
    search,
    setSort,
    sort,
    statusFilter,
    syncChargeRule,
    chargeRules,
    chargeTypeFilter,
    toggleCharge,
  }
})
