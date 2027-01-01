import * as z from 'zod'

export const amenityApplicabilitySchema = z.enum(['property', 'accommodation_type', 'both'])
export const amenityListOrderBySchema = z.enum(['sort_order', 'name', 'category', 'usage'])
export const amenityListOrderSchema = z.enum(['asc', 'desc'])
export const amenityAssignableToSchema = z.enum(['property', 'accommodation_type'])

export const amenityCategorySchema = z.object({
  id: z.number().int().positive(),
  slug: z.string().min(1),
  name: z.string().min(1),
  icon_name: z.string().nullable(),
  sort_order: z.number().int().nonnegative(),
  is_system: z.boolean(),
})

export const amenitySchema = z.object({
  id: z.number().int().positive(),
  category_id: z.number().int().positive(),
  slug: z.string().min(1),
  name: z.string().min(1),
  icon_name: z.string().nullable(),
  sort_order: z.number().int().nonnegative(),
  is_system: z.boolean(),
  applicability: amenityApplicabilitySchema,
  usage_count: z.number().int().nonnegative().optional(),
})

export const amenityAssignmentSchema = z.object({
  amenity_id: z.number().int().positive(),
  is_featured: z.boolean(),
  sort_order: z.number().int().nonnegative(),
  slug: z.string().min(1).nullable().optional(),
})

export const amenityListParamsSchema = z.object({
  page: z.number().int().positive(),
  per_page: z.number().int().positive().max(100),
  search: z.string().optional(),
  category_id: z.number().int().positive().optional(),
  is_system: z.boolean().optional(),
  order_by: amenityListOrderBySchema.optional(),
  order: amenityListOrderSchema.optional(),
  property_id: z.number().int().positive().optional(),
  assignable_to: amenityAssignableToSchema.optional(),
})

export const amenityPaginationSchema = z.object({
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  total: z.number().int().nonnegative(),
})

export const amenityListResponseSchema = z.object({
  items: z.array(amenitySchema),
  pagination: amenityPaginationSchema,
})

export const amenityMutationPayloadSchema = z.object({
  name: z.string().trim().min(1).max(200),
  category_id: z.number().int().positive(),
})
