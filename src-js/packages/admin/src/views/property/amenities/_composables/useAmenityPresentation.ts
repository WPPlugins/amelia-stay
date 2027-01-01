import type { Amenity, AmenityCategory } from '@ameliastay/shared'

interface AmenityPresentationOptions {
  actions: () => ContextMenuAction[]
  amenities: () => Amenity[]
  categories: () => AmenityCategory[]
  hasProperty: () => boolean
}

export const useAmenityPresentation = (options: AmenityPresentationOptions) => {
  const { t } = useI18n()
  const { openContextMenu } = useContextMenuStore()
  const contextMenuActionsButtonRef: Record<number, Ref<unknown> | undefined> = {}

  const categoriesById = computed(
    () => new Map(options.categories().map((category) => [category.id, category.name])),
  )
  const amenityIds = computed(() => new Set(options.amenities().map((amenity) => amenity.id)))

  watch(
    amenityIds,
    (currentAmenityIds) => {
      Object.keys(contextMenuActionsButtonRef).forEach((amenityId) => {
        if (!currentAmenityIds.has(Number(amenityId))) {
          delete contextMenuActionsButtonRef[Number(amenityId)]
        }
      })
    },
    { immediate: true },
  )

  const getContextMenuButtonRef = (amenityId: number): Ref<unknown> => {
    if (!contextMenuActionsButtonRef[amenityId]) {
      contextMenuActionsButtonRef[amenityId] = ref<unknown>(null)
    }

    return contextMenuActionsButtonRef[amenityId] as Ref<unknown>
  }

  const setContextMenuButtonRef = (amenityId: number, value: unknown) => {
    if (!amenityIds.value.has(amenityId)) {
      delete contextMenuActionsButtonRef[amenityId]
      return
    }

    getContextMenuButtonRef(amenityId).value = value
  }

  const categoryLabel = (categoryId: number): string =>
    categoriesById.value.get(categoryId) ?? t('common.emptyValue')

  const typeLabel = (amenity: Amenity): string =>
    amenity.is_system
      ? t('property.amenities.values.predefined')
      : t('property.amenities.values.custom')

  const usageLabel = (amenity: Amenity): string => {
    if (!options.hasProperty() || typeof amenity.usage_count !== 'number') {
      return t('common.emptyValue')
    }

    if (amenity.usage_count === 0) return t('property.amenities.values.notUsed')
    if (amenity.usage_count === 1) {
      return t('property.amenities.values.usageOne', { count: amenity.usage_count })
    }

    return t('property.amenities.values.usageMany', { count: amenity.usage_count })
  }

  const metaLabel = (amenity: Amenity): string =>
    [typeLabel(amenity), usageLabel(amenity)].join(' · ')

  const showActions = (amenity: Amenity) => {
    openContextMenu({
      actions: options.actions(),
      contextMenuButtonRef: getContextMenuButtonRef(amenity.id),
      entityId: amenity.id,
    })
  }

  return {
    categoryLabel,
    metaLabel,
    setContextMenuButtonRef,
    showActions,
    typeLabel,
    usageLabel,
  }
}
