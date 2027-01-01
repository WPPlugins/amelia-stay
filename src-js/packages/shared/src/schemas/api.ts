import * as z from 'zod'

export const apiEnvelopeSchema = <TSchema extends z.ZodType>(dataSchema: TSchema) =>
  z.object({
    success: z.literal(true),
    data: dataSchema,
    errors: z.array(z.unknown()),
  })
