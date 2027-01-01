import type { AccommodationTypeBedType } from '@ameliastay/shared'
import {
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_AMENITIES_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_CONFIGURATION_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_PHOTOS_PAGE,
} from '@admin/constants/pages'
import { translate } from '@admin/config/i18n'
import type { GalleryPicture } from '@admin/types/gallery'
import type { FormTab } from '@admin/utils/global/utilFormTabErrors'
import type {
  AccommodationTypeManageBedFormState,
  AccommodationTypeManageField,
  AccommodationTypeManageFormState,
} from './accommodationTypeManageStore'

export type AccommodationTypeManageFieldErrors = Partial<
  Record<AccommodationTypeManageField, string>
>

type AccommodationTypeManageTab = FormTab<string> & {
  fields: readonly AccommodationTypeManageField[]
}

/** The occupancy rules span these fields, so they are validated and shown as one group. */
export const accommodationTypeOccupancyFields: readonly AccommodationTypeManageField[] = [
  'base_occupancy',
  'max_occupancy',
  'max_adults',
  'max_children',
]

/** Manage tabs in menu order, each with the fields it renders. */
export const accommodationTypeManageTabs: readonly AccommodationTypeManageTab[] = [
  {
    key: MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
    fields: ['name', 'code', 'status', 'short_description', 'description'],
  },
  {
    key: MANAGE_PROPERTY_ACCOMMODATION_TYPE_CONFIGURATION_PAGE,
    fields: [
      'base_occupancy',
      'max_occupancy',
      'max_adults',
      'max_children',
      'size',
      'buffer_nights_before',
      'buffer_nights_after',
      'beds',
    ],
  },
  {
    key: MANAGE_PROPERTY_ACCOMMODATION_TYPE_AMENITIES_PAGE,
    fields: ['amenity_assignments'],
  },
  {
    key: MANAGE_PROPERTY_ACCOMMODATION_TYPE_PHOTOS_PAGE,
    fields: ['photos'],
  },
]

const message = (key: string): string =>
  translate(`property.accommodationTypes.manage.validation.${key}`)

const hasDuplicateBedTypes = (beds: AccommodationTypeManageBedFormState[]): boolean =>
  new Set<AccommodationTypeBedType>(beds.map((bed) => bed.type)).size < beds.length

const hasDuplicatePhotos = (photos: GalleryPicture[]): boolean =>
  new Set(photos.map((photo) => photo.attachmentId)).size < photos.length

const nameError = (value: string): string | null => {
  const name = value.trim()

  if (!name) {
    return message('nameRequired')
  }

  // Same unit as the input's maxlength; never laxer than the server's 200 characters.
  return name.length > 200 ? message('nameMax') : null
}

const baseOccupancyError = (form: AccommodationTypeManageFormState): string | null => {
  if (form.base_occupancy > form.max_adults + form.max_children) {
    return message('baseOccupancyCapacity')
  }

  return form.base_occupancy > form.max_occupancy ? message('baseOccupancyMax') : null
}

const bedsError = (beds: AccommodationTypeManageBedFormState[]): string | null => {
  if (hasDuplicateBedTypes(beds)) {
    return message('bedTypesUnique')
  }

  return !beds.length || beds.some((bed) => bed.count < 1) ? message('bedsRequired') : null
}

const photosError = (photos: GalleryPicture[]): string | null => {
  if (hasDuplicatePhotos(photos)) {
    return message('photosDuplicate')
  }

  return photos.some((photo) => photo.attachmentId < 1) ? message('photosInvalid') : null
}

/**
 * Every rule of the manage form, keyed by the field that shows the message.
 *
 * `sizeSqm` is the typed size already converted to square metres.
 */
export const accommodationTypeFormErrors = (
  form: AccommodationTypeManageFormState,
  sizeSqm: number | null,
): AccommodationTypeManageFieldErrors => {
  const code = form.code.trim()
  const candidates: Record<AccommodationTypeManageField, string | null | false> = {
    name: nameError(form.name),
    code: !!code && !/^[A-Za-z0-9]{1,5}$/.test(code) && message('codeInvalid'),
    status: !['active', 'inactive'].includes(form.status) && message('statusRequired'),
    amenity_assignments: null,
    short_description: form.short_description.trim().length > 500 && message('shortDescriptionMax'),
    description: form.description.trim().length > 65535 && message('descriptionMax'),
    base_occupancy: baseOccupancyError(form),
    max_occupancy: null,
    max_adults: form.max_adults > form.max_occupancy && message('maxAdultsOccupancy'),
    max_children:
      form.max_adults + form.max_children > form.max_occupancy && message('maxGuestsOccupancy'),
    size:
      sizeSqm !== null &&
      (!Number.isFinite(sizeSqm) || sizeSqm <= 0 || sizeSqm > 99999.99) &&
      message('size'),
    buffer_nights_before: form.buffer_nights_before > 30 && message('bufferNightsBefore'),
    buffer_nights_after: form.buffer_nights_after > 30 && message('bufferNightsAfter'),
    beds: bedsError(form.beds),
    photos: photosError(form.photos),
  }

  return Object.fromEntries(
    Object.entries(candidates).filter(([, error]) => !!error),
  ) as AccommodationTypeManageFieldErrors
}
