import * as z from 'zod'
import { amenityAssignmentSchema } from './amenities'

export const accommodationTypeStatusSchema = z.enum(['active', 'inactive'])
export const accommodationTypeAmenitySchema = z.enum([
  'wifi',
  'air_conditioning',
  'minibar',
  'balcony',
  'sea_view',
  'safe',
  'tv',
  'coffee_maker',
  'hair_dryer',
  'iron',
  'desk',
  'bathtub',
  'shower',
  'kitchen',
  'washer',
  'parking',
  'pool_access',
  'gym_access',
  'pet_friendly',
  'accessible',
])
export const accommodationTypeBedTypeSchema = z.enum([
  'single',
  'double',
  'queen',
  'king',
  'twin',
  'sofa_bed',
  'bunk',
  'futon',
  'crib',
])
export const accommodationTypeBedSchema = z.object({
  type: accommodationTypeBedTypeSchema,
  count: z.number().int().positive(),
})
export const accommodationTypeBedConfigurationSchema = z
  .object({
    name: z.string().trim().min(1).max(100),
    beds: z.array(accommodationTypeBedSchema).min(1),
  })
  .superRefine((configuration, ctx) => {
    const usedTypes = new Set<string>()

    configuration.beds.forEach((bed, index) => {
      if (!usedTypes.has(bed.type)) {
        usedTypes.add(bed.type)
        return
      }

      ctx.addIssue({
        code: z.ZodIssueCode.custom,
        path: ['beds', index, 'type'],
        message: 'Each bed type can only be added once.',
      })
    })
  })
export const accommodationTypePhotoMutationSchema = z.object({
  attachment_id: z.number().int().positive(),
  sort_order: z.number().int().nonnegative(),
  caption: z
    .preprocess((value) => {
      if (value === undefined || value === null) {
        return null
      }

      if (typeof value !== 'string') {
        return value
      }

      const trimmedValue = value.trim()

      return trimmedValue === '' ? null : trimmedValue
    }, z.string().max(500).nullable())
    .default(null),
})
export const accommodationTypePhotoSchema = accommodationTypePhotoMutationSchema.extend({
  url: z.string().nullable().optional(),
  thumbnail_url: z.string().nullable().optional(),
  alt: z.string().optional(),
})
export const accommodationTypeListOrderBySchema = z.enum([
  'sort_order',
  'name',
  'base_occupancy',
  'max_occupancy',
  'unit_count',
  'status',
])
export const accommodationTypeListOrderSchema = z.enum(['asc', 'desc'])

export const accommodationTypeListItemSchema = z.object({
  id: z.number().int().positive(),
  property_id: z.number().int().positive(),
  name: z.string(),
  slug: z.string(),
  code: z.string().max(5).nullable(),
  base_occupancy: z.number().int().positive(),
  base_occupancy_adults: z.number().int().nonnegative().optional(),
  base_occupancy_children: z.number().int().nonnegative().optional(),
  max_occupancy: z.number().int().positive(),
  max_adults: z.number().int().positive(),
  max_children: z.number().int().nonnegative(),
  bed_configurations: z.array(accommodationTypeBedConfigurationSchema),
  buffer_nights_before: z.number().int().nonnegative(),
  buffer_nights_after: z.number().int().nonnegative(),
  has_price: z.boolean(),
  unit_count: z.number().int().nonnegative(),
  sort_order: z.number().int().nonnegative(),
  status: accommodationTypeStatusSchema,
  created_at: z.string().nullable(),
  updated_at: z.string().nullable(),
})

export const accommodationTypeDetailSchema = accommodationTypeListItemSchema.extend({
  description: z.string().nullable(),
  short_description: z.string().nullable(),
  size_sqm: z.number().nonnegative().nullable(),
  amenities: z.array(z.string().min(1)),
  amenity_ids: z.array(z.number().int().positive()).default([]),
  amenity_assignments: z.array(amenityAssignmentSchema).default([]),
  photos: z.array(accommodationTypePhotoSchema),
})

export const accommodationTypeSchema = accommodationTypeDetailSchema

const optionalTrimmedStringSchema = (maxLength: number) =>
  z.preprocess((value) => {
    if (value === undefined || value === null) {
      return null
    }

    if (typeof value !== 'string') {
      return value
    }

    const trimmedValue = value.trim()

    return trimmedValue === '' ? null : trimmedValue
  }, z.string().max(maxLength).nullable())

const accommodationTypeCodeMutationSchema = z.preprocess(
  (value) => {
    if (value === undefined || value === null) {
      return null
    }

    if (typeof value !== 'string') {
      return value
    }

    const trimmedValue = value.trim().toUpperCase()

    return trimmedValue === '' ? null : trimmedValue
  },
  z
    .string()
    .regex(/^[A-Z0-9]{1,5}$/)
    .nullable(),
)

const optionalPositiveNumberSchema = z.preprocess((value) => {
  if (value === undefined || value === null || value === '') {
    return null
  }

  return value
}, z.number().positive().max(99999.99).nullable())

const amenityAssignmentsMutationSchema = z
  .array(amenityAssignmentSchema)
  .superRefine((assignments, ctx) => {
    const ids = new Set<number>()
    let featuredCount = 0

    assignments.forEach((assignment, index) => {
      if (ids.has(assignment.amenity_id)) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: [index, 'amenity_id'],
          message: 'Each amenity can only be assigned once.',
        })
      }

      ids.add(assignment.amenity_id)
      featuredCount += assignment.is_featured ? 1 : 0
    })

    if (featuredCount > 10) {
      ctx.addIssue({
        code: z.ZodIssueCode.custom,
        message: 'No more than 10 amenities can be featured.',
      })
    }
  })

const validateAmenityMutationFields = (
  payload: {
    amenities?: unknown
    amenity_ids?: unknown
    amenity_assignments?: unknown
  },
  ctx: z.RefinementCtx,
) => {
  const suppliedFields = ['amenities', 'amenity_ids', 'amenity_assignments'].filter(
    (field) => payload[field as keyof typeof payload] !== undefined,
  )

  if (suppliedFields.length > 1) {
    ctx.addIssue({
      code: z.ZodIssueCode.custom,
      path: [suppliedFields[1]],
      message: 'Provide only one amenity assignment field.',
    })
  }
}

export const accommodationTypeDetailsMutationPayloadSchema = z
  .object({
    name: z.string().trim().min(1).max(200),
    code: accommodationTypeCodeMutationSchema,
    status: accommodationTypeStatusSchema,
    amenities: z.array(accommodationTypeAmenitySchema).optional(),
    amenity_ids: z.array(z.number().int().positive()).optional(),
    amenity_assignments: amenityAssignmentsMutationSchema.optional(),
    short_description: optionalTrimmedStringSchema(500),
    description: optionalTrimmedStringSchema(65535),
  })
  .superRefine(validateAmenityMutationFields)

const accommodationTypeConfigurationMutationPayloadSchema = z.object({
  base_occupancy: z.number().int().positive(),
  max_occupancy: z.number().int().positive(),
  max_adults: z.number().int().positive(),
  max_children: z.number().int().nonnegative(),
  size_sqm: optionalPositiveNumberSchema,
  buffer_nights_before: z.number().int().min(0).max(30),
  buffer_nights_after: z.number().int().min(0).max(30),
  bed_configurations: z.array(accommodationTypeBedConfigurationSchema).min(1),
  photos: z.array(accommodationTypePhotoMutationSchema).default([]),
})

export const accommodationTypeManageMutationPayloadSchema =
  accommodationTypeDetailsMutationPayloadSchema
    .extend(accommodationTypeConfigurationMutationPayloadSchema.shape)
    .strict()
    .superRefine((payload, ctx) => {
      validateAmenityMutationFields(payload, ctx)

      const usedPhotoAttachmentIds = new Set<number>()

      payload.photos.forEach((photo, index) => {
        if (!usedPhotoAttachmentIds.has(photo.attachment_id)) {
          usedPhotoAttachmentIds.add(photo.attachment_id)
          return
        }

        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ['photos', index, 'attachment_id'],
          message: 'Each photo can only be added once.',
        })
      })

      if (payload.base_occupancy > payload.max_occupancy) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ['base_occupancy'],
          message: 'Base occupancy cannot exceed max occupancy.',
        })
      }

      if (payload.base_occupancy > payload.max_adults + payload.max_children) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ['base_occupancy'],
          message: 'Base occupancy cannot exceed adult and child capacity.',
        })
      }

      if (payload.max_adults > payload.max_occupancy) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ['max_adults'],
          message: 'Max adults cannot exceed max occupancy.',
        })
      }

      if (payload.max_adults + payload.max_children > payload.max_occupancy) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ['max_children'],
          message: 'Max adults plus max children cannot exceed max occupancy.',
        })
      }
    })

export const accommodationTypeListParamsSchema = z.object({
  page: z.number().int().positive().optional(),
  per_page: z.number().int().positive().max(100).optional(),
  search: z.string().optional(),
  status: accommodationTypeStatusSchema.optional(),
  order_by: accommodationTypeListOrderBySchema.optional(),
  order: accommodationTypeListOrderSchema.optional(),
})

export const accommodationTypeListResponseSchema = z.object({
  items: z.array(accommodationTypeListItemSchema),
  total: z.number().int().nonnegative(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  total_unit_count: z.number().int().nonnegative(),
})

export const accommodationTypeReorderPayloadSchema = z.object({
  ids: z.array(z.number().int().positive()),
})
