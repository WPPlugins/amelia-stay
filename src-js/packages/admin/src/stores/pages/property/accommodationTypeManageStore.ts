import {
  accommodationTypeBedTypeSchema,
  accommodationTypeManageMutationPayloadSchema,
  apiErrorStatus,
  createAccommodationType,
  createApiClient,
  getAccommodationType,
  patchAccommodationType,
} from '@ameliastay/shared'
import type {
  AccommodationTypeBedConfiguration,
  AccommodationTypeBedType,
  AccommodationTypeDetail,
  AccommodationTypeManageMutationPayload,
  AccommodationTypePhoto,
  AccommodationTypePhotoMutation,
  AccommodationTypeStatus,
  AmenityAssignment,
} from '@ameliastay/shared'
import type { GalleryPicture } from '@admin/types/gallery'
import type { RoomSizeUnit } from '@admin/types'
import { translate } from '@admin/config/i18n'
import { useFieldFeedback } from '@admin/composables/useFieldFeedback'
import { tabsWithErrors } from '@admin/utils/global/utilFormTabErrors'
import utilRoomSize, {
  formatRoomSizeNumber,
  resolveRoomSizeSqm,
} from '@admin/utils/global/utilRoomSize'
import {
  accommodationTypeFormErrors,
  accommodationTypeManageTabs,
  accommodationTypeOccupancyFields,
} from './accommodationTypeManageValidation'
import type { AccommodationTypeManageFieldErrors } from './accommodationTypeManageValidation'
import { useAccommodationTypeStore } from './accommodationTypeStore'

export type AccommodationTypeManageField =
  | 'name'
  | 'code'
  | 'status'
  | 'amenity_assignments'
  | 'short_description'
  | 'description'
  | 'base_occupancy'
  | 'max_occupancy'
  | 'max_adults'
  | 'max_children'
  | 'size'
  | 'buffer_nights_before'
  | 'buffer_nights_after'
  | 'beds'
  | 'photos'

export interface AccommodationTypeManageBedFormState {
  id: string
  type: AccommodationTypeBedType
  count: number
}

export interface AccommodationTypeManageFormState {
  name: string
  code: string
  status: AccommodationTypeStatus
  amenity_assignments: AmenityAssignment[]
  short_description: string
  description: string
  base_occupancy: number
  max_occupancy: number
  max_adults: number
  max_children: number
  /** Size as typed, in the room size unit from Settings › General. */
  size: string
  buffer_nights_before: number
  buffer_nights_after: number
  beds: AccommodationTypeManageBedFormState[]
  photos: GalleryPicture[]
}

export type AccommodationTypeManageErrors = Record<AccommodationTypeManageField, string>

export type AmenityFeaturedUpdateResult = 'updated' | 'missing_assignment' | 'limit_reached'

let bedFormStateId = 0

const bedTypes: AccommodationTypeBedType[] = [
  'single',
  'double',
  'queen',
  'king',
  'twin',
  'sofa_bed',
  'bunk',
  'futon',
  'crib',
]

const createBedFormState = (
  type: AccommodationTypeBedType = 'double',
  count = 1,
): AccommodationTypeManageBedFormState => {
  bedFormStateId += 1

  return {
    id: `bed-${bedFormStateId}`,
    type,
    count,
  }
}

const emptyForm = (): AccommodationTypeManageFormState => ({
  name: '',
  code: '',
  status: 'active',
  amenity_assignments: [],
  short_description: '',
  description: '',
  base_occupancy: 2,
  max_occupancy: 4,
  max_adults: 2,
  max_children: 2,
  size: '',
  buffer_nights_before: 0,
  buffer_nights_after: 0,
  beds: [createBedFormState()],
  photos: [],
})

const emptyErrors = (): AccommodationTypeManageErrors => ({
  name: '',
  code: '',
  status: '',
  amenity_assignments: '',
  short_description: '',
  description: '',
  base_occupancy: '',
  max_occupancy: '',
  max_adults: '',
  max_children: '',
  size: '',
  buffer_nights_before: '',
  buffer_nights_after: '',
  beds: '',
  photos: '',
})

export const accommodationTypeManageFields = Object.keys(
  emptyErrors(),
) as AccommodationTypeManageField[]

const isManageField = (field: string): field is AccommodationTypeManageField =>
  (accommodationTypeManageFields as string[]).includes(field)

type NumberField = Extract<
  AccommodationTypeManageField,
  | 'base_occupancy'
  | 'max_occupancy'
  | 'max_adults'
  | 'max_children'
  | 'buffer_nights_before'
  | 'buffer_nights_after'
>

type FieldSnapshot = Record<AccommodationTypeManageField, string>

type ServerErrorBody = {
  data?: { field?: unknown } | null
  errors?: Array<{ data?: { field?: unknown } | null } | null>
}

/** The fields one rule spans: an occupancy rule reads the whole group. */
const fieldGroup = (field: AccommodationTypeManageField): readonly AccommodationTypeManageField[] =>
  accommodationTypeOccupancyFields.includes(field) ? accommodationTypeOccupancyFields : [field]

/** Map a field name of a 422 response to the form field that shows it. */
const resolveServerField = (apiField: string): AccommodationTypeManageField | null => {
  const [root] = apiField.split('.')

  if (root === 'size_sqm') {
    return 'size'
  }

  if (root === 'bed_configurations') {
    return 'beds'
  }

  if (root === 'amenity_ids' || root === 'amenities') {
    return 'amenity_assignments'
  }

  return isManageField(root) ? root : null
}

/** Every field a 422 names, at the top level or in any nested entry, with or without a message. */
const serverFieldNames = (caught: unknown): string[] => {
  const body = (caught as { responseBody?: ServerErrorBody } | null)?.responseBody
  const nested = Array.isArray(body?.errors) ? body.errors.map((entry) => entry?.data) : []

  return [body?.data, ...nested].flatMap((data) =>
    typeof data?.field === 'string' ? [data.field] : [],
  )
}

// Payload keys of the fields whose request name differs from the form name.
const payloadKeys: Partial<Record<AccommodationTypeManageField, string>> = {
  size: 'size_sqm',
  beds: 'bed_configurations',
}

/** The value each field sends, so display-only state (row ids, photo URLs) never counts. */
const snapshotFields = (submitted: Record<string, unknown>): FieldSnapshot =>
  Object.fromEntries(
    accommodationTypeManageFields.map((field) => [
      field,
      JSON.stringify(submitted[payloadKeys[field] ?? field]),
    ]),
  ) as FieldSnapshot

/**
 * Fields the server rejected, limited to those whose submitted values are still in the form.
 * A value the user changed while the request was running must not get the old value's error.
 */
const serverFieldErrors = (
  caught: unknown,
  sent: FieldSnapshot,
  current: FieldSnapshot,
): AccommodationTypeManageFieldErrors => {
  if (apiErrorStatus(caught) !== 422) {
    return {}
  }

  const message = translate('property.accommodationTypes.manage.validation.invalidField')
  const fields = new Set(
    serverFieldNames(caught).flatMap((apiField) => resolveServerField(apiField) ?? []),
  )

  return Object.fromEntries(
    [...fields]
      .filter((field) => fieldGroup(field).every((related) => sent[related] === current[related]))
      .map((field) => [field, message]),
  )
}

const nullableToFormValue = (value: string | null | undefined): string => value ?? ''

const sizeToFormValue = (sizeSqm: number | null | undefined, unit: RoomSizeUnit): string =>
  typeof sizeSqm === 'number' && Number.isFinite(sizeSqm) && sizeSqm > 0
    ? formatRoomSizeNumber(sizeSqm, unit)
    : ''

const positiveInteger = (value: unknown, fallback: number): number => {
  const numberValue = Number(value)

  return Number.isInteger(numberValue) && numberValue > 0 ? numberValue : fallback
}

const nonNegativeInteger = (value: unknown, fallback = 0): number => {
  const numberValue = Number(value)

  return Number.isInteger(numberValue) && numberValue >= 0 ? numberValue : fallback
}

const mapBedConfigurationsToFormState = (
  bedConfigurations: AccommodationTypeBedConfiguration[],
): AccommodationTypeManageBedFormState[] => {
  const beds = bedConfigurations.flatMap((configuration) => configuration.beds)

  if (!beds.length) {
    return [createBedFormState()]
  }

  return beds.map((bed) => createBedFormState(bed.type, bed.count))
}

const filenameFromUrl = (url: string): string => {
  const [path] = url.split('?')
  const filename = path.substring(path.lastIndexOf('/') + 1)

  return filename || url
}

const mapPhotosToFormState = (photos: AccommodationTypePhoto[]): GalleryPicture[] =>
  photos.map((photo, index) => {
    const imageUrl = photo.url ?? photo.thumbnail_url ?? ''

    return {
      attachmentId: photo.attachment_id,
      imageUrl,
      thumbnailUrl: photo.thumbnail_url ?? imageUrl,
      filename: imageUrl ? filenameFromUrl(imageUrl) : `attachment-${photo.attachment_id}`,
      position: photo.sort_order || index + 1,
      caption: photo.caption,
      alt: photo.alt ?? '',
    }
  })

const normalizeAmenityAssignments = (assignments: AmenityAssignment[]): AmenityAssignment[] =>
  [...assignments]
    .sort((left, right) => left.sort_order - right.sort_order)
    .map((assignment, index) => ({
      ...assignment,
      sort_order: index,
    }))

const mapAccommodationTypeToFormState = (
  accommodationType: AccommodationTypeDetail,
  roomSizeUnit: RoomSizeUnit,
): AccommodationTypeManageFormState => ({
  name: accommodationType.name,
  code: nullableToFormValue(accommodationType.code),
  status: accommodationType.status,
  amenity_assignments: normalizeAmenityAssignments(accommodationType.amenity_assignments),
  short_description: nullableToFormValue(accommodationType.short_description),
  description: nullableToFormValue(accommodationType.description),
  base_occupancy: accommodationType.base_occupancy,
  max_occupancy: accommodationType.max_occupancy,
  max_adults: accommodationType.max_adults,
  max_children: accommodationType.max_children,
  size: sizeToFormValue(accommodationType.size_sqm, roomSizeUnit),
  buffer_nights_before: accommodationType.buffer_nights_before,
  buffer_nights_after: accommodationType.buffer_nights_after,
  beds: mapBedConfigurationsToFormState(accommodationType.bed_configurations),
  photos: mapPhotosToFormState(accommodationType.photos),
})

const normalizeBedType = (value: unknown): AccommodationTypeBedType => {
  const result = accommodationTypeBedTypeSchema.safeParse(value)

  return result.success ? result.data : 'double'
}

const uniqueBedTypes = (
  beds: AccommodationTypeManageBedFormState[],
): Set<AccommodationTypeBedType> => new Set(beds.map((bed) => bed.type))

const mapPhotosToPayload = (photos: GalleryPicture[]): AccommodationTypePhotoMutation[] =>
  photos.map((photo, index) => ({
    attachment_id: photo.attachmentId,
    sort_order: index + 1,
    caption: photo.caption,
  }))

export const useAccommodationTypeManageStore = defineStore(
  'propertyAccommodationTypeManage',
  () => {
    const form = ref<AccommodationTypeManageFormState>(emptyForm())
    const serverErrors = ref<AccommodationTypeManageFieldErrors>({})
    // Messages for a rejected action. They are feedback, not validation: they never block Save.
    const actionErrors = ref<AccommodationTypeManageFieldErrors>({})
    // Bumped by every reset, so a response for a form that was closed or replaced is dropped.
    let formGeneration = 0
    const currentAccommodationType = ref<AccommodationTypeDetail | null>(null)
    const isLoadingFetch = shallowRef(false)
    const isLoadingSave = shallowRef(false)
    const error = shallowRef<string | null>(null)

    const accommodationTypeStore = useAccommodationTypeStore()
    const { getRoomSizeUnit } = utilRoomSize()

    const isEdit = computed(() => typeof currentAccommodationType.value?.id === 'number')
    const currentProperty = computed(() => accommodationTypeStore.currentProperty)
    const currentPropertyId = computed(() => currentProperty.value?.id ?? null)
    const canAddBed = computed(() => uniqueBedTypes(form.value.beds).size < bedTypes.length)
    const featuredAmenityCount = computed(
      () => form.value.amenity_assignments.filter((assignment) => assignment.is_featured).length,
    )

    const resolveSizeSqm = (): number | null =>
      resolveRoomSizeSqm(
        form.value.size,
        getRoomSizeUnit(),
        currentAccommodationType.value?.size_sqm ?? null,
      )

    const validationErrors = computed(() =>
      accommodationTypeFormErrors(form.value, resolveSizeSqm()),
    )
    const feedback = useFieldFeedback(validationErrors, [accommodationTypeOccupancyFields])
    // A rule shows once its field was touched or Save was pressed; a server error shows at once.
    const visibleErrors = computed(() => {
      const visible: AccommodationTypeManageFieldErrors = {}

      accommodationTypeManageFields.forEach((field) => {
        const message = feedback.visibleErrors.value[field] || serverErrors.value[field]

        if (message) {
          visible[field] = message
        }
      })

      return visible
    })
    const errors = computed<AccommodationTypeManageErrors>(() => ({
      ...emptyErrors(),
      ...actionErrors.value,
      ...visibleErrors.value,
    }))
    const invalidTabs = computed(() =>
      tabsWithErrors(accommodationTypeManageTabs, visibleErrors.value),
    )

    const requirePropertyId = (): number => {
      if (typeof currentPropertyId.value === 'number' && currentPropertyId.value > 0) {
        return currentPropertyId.value
      }

      throw new Error(translate('property.accommodationTypes.messages.noProperty'))
    }

    const resetFeedback = () => {
      feedback.reset()
      serverErrors.value = {}
      actionErrors.value = {}
    }

    const resetAccommodationType = () => {
      formGeneration += 1
      form.value = emptyForm()
      resetFeedback()
      currentAccommodationType.value = null
      isLoadingFetch.value = false
      isLoadingSave.value = false
      error.value = null
    }

    const touchField = (field: AccommodationTypeManageField) => {
      feedback.touch(field)
    }

    /** Drop the feedback that belonged to the previous value of a field. */
    const clearFieldError = (field: AccommodationTypeManageField) => {
      delete serverErrors.value[field]
      delete actionErrors.value[field]
    }

    const setFieldError = (field: AccommodationTypeManageField, message: string) => {
      actionErrors.value[field] = message
    }

    /** For controls without a typing phase: their rules show on the first change. */
    const markFieldChanged = (field: AccommodationTypeManageField) => {
      clearFieldError(field)
      touchField(field)
    }

    /**
     * A number input commits typed text on every keystroke, so a typed value is held back until
     * the field is left. Its rules show on blur or on a stepper click, the two moments this is
     * called.
     */
    const touchNumberField = (field: NumberField) => {
      feedback.touch(field)
    }

    const setFieldValue = <Field extends keyof AccommodationTypeManageFormState>(
      field: Field,
      value: AccommodationTypeManageFormState[Field],
    ) => {
      form.value[field] = value
      clearFieldError(field)

      if (field === 'status') {
        touchField(field)
      }
    }

    const setNumberFieldValue = (field: NumberField, value: unknown, fallback: number) => {
      const nextValue =
        field === 'max_children' ||
        field === 'buffer_nights_before' ||
        field === 'buffer_nights_after'
          ? nonNegativeInteger(value, fallback)
          : positiveInteger(value, fallback)

      form.value[field] = nextValue
      fieldGroup(field).forEach(clearFieldError)
      feedback.hold(field)
    }

    const addBed = () => {
      const usedTypes = uniqueBedTypes(form.value.beds)
      const nextType = bedTypes.find((type) => !usedTypes.has(type))

      if (!nextType) {
        setFieldError(
          'beds',
          translate('property.accommodationTypes.manage.validation.bedTypesUnique'),
        )
        return
      }

      form.value.beds = [...form.value.beds, createBedFormState(nextType)]
      markFieldChanged('beds')
    }

    const removeBed = (bedId: string) => {
      if (form.value.beds.length <= 1) {
        setFieldError(
          'beds',
          translate('property.accommodationTypes.manage.validation.bedsRequired'),
        )
        return
      }

      form.value.beds = form.value.beds.filter((bed) => bed.id !== bedId)
      markFieldChanged('beds')
    }

    const setGalleryPictures = (pictures: GalleryPicture[]) => {
      form.value.photos = pictures
      markFieldChanged('photos')
    }

    const setAmenitySelected = (amenityId: number, selected: boolean, slug: string) => {
      const existing = form.value.amenity_assignments.find(
        (assignment) => assignment.amenity_id === amenityId,
      )

      if (selected && !existing) {
        form.value.amenity_assignments = [
          ...form.value.amenity_assignments,
          {
            amenity_id: amenityId,
            is_featured: false,
            sort_order: form.value.amenity_assignments.length,
            slug,
          },
        ]
      }

      if (!selected && existing) {
        form.value.amenity_assignments = normalizeAmenityAssignments(
          form.value.amenity_assignments.filter(
            (assignment) => assignment.amenity_id !== amenityId,
          ),
        )
      }

      clearFieldError('amenity_assignments')
    }

    const setAmenityFeatured = (
      amenityId: number,
      featured: boolean,
    ): AmenityFeaturedUpdateResult => {
      const existing = form.value.amenity_assignments.find(
        (assignment) => assignment.amenity_id === amenityId,
      )

      if (!existing) {
        return 'missing_assignment'
      }

      // The section shows its own warning for this; it is not a field error.
      if (featured && !existing.is_featured && featuredAmenityCount.value >= 10) {
        return 'limit_reached'
      }

      form.value.amenity_assignments = form.value.amenity_assignments.map((assignment) =>
        assignment.amenity_id === amenityId
          ? {
              ...assignment,
              is_featured: featured,
            }
          : assignment,
      )
      clearFieldError('amenity_assignments')

      return 'updated'
    }

    const replaceAmenityAssignments = (assignments: AmenityAssignment[]) => {
      form.value.amenity_assignments = normalizeAmenityAssignments(assignments)
      clearFieldError('amenity_assignments')
    }

    const setBedType = (bedId: string, value: unknown) => {
      const nextType = normalizeBedType(value)
      const isDuplicate = form.value.beds.some((bed) => bed.id !== bedId && bed.type === nextType)

      if (isDuplicate) {
        setFieldError(
          'beds',
          translate('property.accommodationTypes.manage.validation.bedTypesUnique'),
        )
        return
      }

      form.value.beds = form.value.beds.map((bed) =>
        bed.id === bedId
          ? {
              ...bed,
              type: nextType,
            }
          : bed,
      )
      markFieldChanged('beds')
    }

    const setBedCount = (bedId: string, value: unknown) => {
      form.value.beds = form.value.beds.map((bed) =>
        bed.id === bedId
          ? {
              ...bed,
              count: positiveInteger(value, bed.count),
            }
          : bed,
      )
      markFieldChanged('beds')
    }

    /** Reveal every rule and report whether the form can be saved. */
    const validateAllForms = (): boolean => feedback.submit()

    /** The request body before schema parsing; it never throws. */
    const submittedValues = () => ({
      name: form.value.name.trim(),
      code: form.value.code.trim(),
      status: form.value.status,
      amenity_assignments: normalizeAmenityAssignments(form.value.amenity_assignments),
      short_description: form.value.short_description.trim(),
      description: form.value.description.trim(),
      base_occupancy: form.value.base_occupancy,
      max_occupancy: form.value.max_occupancy,
      max_adults: form.value.max_adults,
      max_children: form.value.max_children,
      size_sqm: resolveSizeSqm(),
      buffer_nights_before: form.value.buffer_nights_before,
      buffer_nights_after: form.value.buffer_nights_after,
      bed_configurations: [
        {
          name: 'Default',
          beds: form.value.beds.map((bed) => ({
            type: bed.type,
            count: bed.count,
          })),
        },
      ],
      photos: mapPhotosToPayload(form.value.photos),
    })

    const buildPayload = (): AccommodationTypeManageMutationPayload =>
      accommodationTypeManageMutationPayloadSchema.parse(submittedValues())

    const fetchAccommodationType = async (
      accommodationTypeId: number,
      canCommit: () => boolean = () => true,
    ): Promise<AccommodationTypeDetail | null> => {
      const fetchGeneration = formGeneration
      const isCurrent = () => fetchGeneration === formGeneration && canCommit()

      isLoadingFetch.value = true
      error.value = null

      try {
        const accommodationType = await getAccommodationType(
          createApiClient(),
          requirePropertyId(),
          accommodationTypeId,
        )

        if (!isCurrent()) {
          return null
        }

        currentAccommodationType.value = accommodationType
        form.value = mapAccommodationTypeToFormState(accommodationType, getRoomSizeUnit())
        resetFeedback()

        return accommodationType
      } catch (caught) {
        if (!isCurrent()) {
          return null
        }

        error.value = translate('property.accommodationTypes.manage.messages.loadFailed')
        console.error(caught)
        throw caught
      } finally {
        if (isCurrent()) {
          isLoadingFetch.value = false
        }
      }
    }

    const saveAccommodationType = async (): Promise<AccommodationTypeDetail | null> => {
      if (!validateAllForms()) {
        error.value = Object.values(errors.value).find(Boolean) || null
        return null
      }

      const saveGeneration = formGeneration
      const isCurrent = () => saveGeneration === formGeneration
      const sentValues = snapshotFields(submittedValues())

      isLoadingSave.value = true
      error.value = null
      serverErrors.value = {}

      try {
        const propertyId = requirePropertyId()
        const payload = buildPayload()
        const accommodationTypeId = currentAccommodationType.value?.id
        const accommodationType =
          typeof accommodationTypeId === 'number'
            ? await patchAccommodationType(
                createApiClient(),
                propertyId,
                accommodationTypeId,
                payload,
              )
            : await createAccommodationType(createApiClient(), propertyId, payload)

        // Saved, but the form it came from was closed or replaced meanwhile.
        if (!isCurrent()) {
          return accommodationType
        }

        currentAccommodationType.value = accommodationType
        form.value = mapAccommodationTypeToFormState(accommodationType, getRoomSizeUnit())
        resetFeedback()

        return accommodationType
      } catch (caught) {
        if (isCurrent()) {
          error.value = translate('property.accommodationTypes.manage.messages.saveFailed')
          serverErrors.value = serverFieldErrors(
            caught,
            sentValues,
            snapshotFields(submittedValues()),
          )
        }

        console.error(caught)
        throw caught
      } finally {
        if (isCurrent()) {
          isLoadingSave.value = false
        }
      }
    }

    return {
      addBed,
      bedTypes,
      canAddBed,
      currentAccommodationType,
      currentProperty,
      error,
      errors,
      featuredAmenityCount,
      fetchAccommodationType,
      form,
      invalidTabs,
      isEdit,
      isLoadingFetch,
      isLoadingSave,
      removeBed,
      resetAccommodationType,
      replaceAmenityAssignments,
      saveAccommodationType,
      setBedCount,
      setBedType,
      setAmenityFeatured,
      setAmenitySelected,
      setFieldValue,
      setGalleryPictures,
      setNumberFieldValue,
      touchField,
      touchNumberField,
      validateAllForms,
    }
  },
)
