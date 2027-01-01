import {
  createApiClient,
  fetchAllPages,
  listAmenities,
  listAmenityCategories,
} from '@ameliastay/shared'
import type { Amenity, AmenityAssignment, AmenityCategory } from '@ameliastay/shared'
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'

export interface AccommodationTypeAmenityGroup {
  amenities: Amenity[]
  category: AmenityCategory
  featuredCount: number
  selectedCount: number
}

const normalizeAmenitySearch = (value: string) =>
  value.toLocaleLowerCase().replace(/[\s\p{Dash_Punctuation}]+/gu, '')

export const useAccommodationTypeAmenitiesCatalog = () => {
  const accommodationTypeManageStore = useAccommodationTypeManageStore()
  const { currentProperty, form } = storeToRefs(accommodationTypeManageStore)

  let catalogRequestSequence = 0

  const amenities = ref<Amenity[]>([])
  const categories = ref<AmenityCategory[]>([])
  const search = shallowRef('')
  const selectedCategoryId = shallowRef<number | null>(null)
  const showSelectedOnly = shallowRef(false)
  const isLoading = shallowRef(false)
  const error = shallowRef<string | null>(null)

  const assignmentsById = computed(
    () =>
      new Map<number, AmenityAssignment>(
        form.value.amenity_assignments.map((assignment) => [assignment.amenity_id, assignment]),
      ),
  )

  const sortedCategories = computed(() =>
    [...categories.value].sort(
      (left, right) => left.sort_order - right.sort_order || left.id - right.id,
    ),
  )

  const groups = computed<AccommodationTypeAmenityGroup[]>(() => {
    const query = normalizeAmenitySearch(search.value)
    const categoryOrder = new Map(
      sortedCategories.value.map((category, index) => [category.id, index]),
    )
    const visibleAmenities = amenities.value.filter((amenity) => {
      if (selectedCategoryId.value && amenity.category_id !== selectedCategoryId.value) {
        return false
      }

      if (showSelectedOnly.value && !assignmentsById.value.has(amenity.id)) {
        return false
      }

      return !query || normalizeAmenitySearch(amenity.name).includes(query)
    })
    const amenitiesByCategory = new Map<number, Amenity[]>()

    visibleAmenities.forEach((amenity) => {
      const categoryAmenities = amenitiesByCategory.get(amenity.category_id) ?? []
      categoryAmenities.push(amenity)
      amenitiesByCategory.set(amenity.category_id, categoryAmenities)
    })

    return sortedCategories.value
      .filter((category) => amenitiesByCategory.has(category.id))
      .map((category) => {
        const categoryAmenities = [...(amenitiesByCategory.get(category.id) ?? [])].sort(
          (left, right) => left.sort_order - right.sort_order || left.id - right.id,
        )
        const categoryAssignments = amenities.value
          .filter((amenity) => amenity.category_id === category.id)
          .flatMap((amenity) => {
            const assignment = assignmentsById.value.get(amenity.id)

            return assignment ? [assignment] : []
          })

        return {
          amenities: categoryAmenities,
          category,
          featuredCount: categoryAssignments.filter((assignment) => assignment.is_featured).length,
          selectedCount: categoryAssignments.length,
        }
      })
      .sort(
        (left, right) =>
          (categoryOrder.get(left.category.id) ?? Number.MAX_SAFE_INTEGER) -
          (categoryOrder.get(right.category.id) ?? Number.MAX_SAFE_INTEGER),
      )
  })

  const loadCatalog = async () => {
    catalogRequestSequence += 1
    const requestSequence = catalogRequestSequence
    const isCurrentRequest = () => requestSequence === catalogRequestSequence

    if (!currentProperty.value?.id) {
      amenities.value = []
      categories.value = []
      return
    }

    isLoading.value = true
    error.value = null

    try {
      const client = createApiClient()
      const perPage = 100
      const [nextCategories, nextAmenities] = await Promise.all([
        listAmenityCategories(client),
        fetchAllPages({
          fetchPage: (page) =>
            listAmenities(client, {
              page,
              per_page: perPage,
              order_by: 'sort_order',
              order: 'asc',
              assignable_to: 'accommodation_type',
            }),
          getItems: (response) => response.items,
          getPagination: (response) => response.pagination,
        }),
      ])

      if (!isCurrentRequest()) {
        return
      }

      categories.value = nextCategories
      amenities.value = nextAmenities
    } catch (caught) {
      if (!isCurrentRequest()) {
        return
      }

      error.value = 'load_failed'
      console.error(caught)
    } finally {
      if (isCurrentRequest()) {
        isLoading.value = false
      }
    }
  }

  watch(
    () => currentProperty.value?.id,
    () => {
      void loadCatalog()
    },
    { immediate: true },
  )

  onUnmounted(() => {
    catalogRequestSequence += 1
  })

  return {
    assignmentsById,
    error,
    groups,
    isLoading,
    loadCatalog,
    search,
    selectedCategoryId,
    showSelectedOnly,
    sortedCategories,
  }
}
