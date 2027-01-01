import type * as z from 'zod'

const formatIssuePath = (path: PropertyKey[]): string =>
  path.length > 0 ? path.map(String).join('.') : '(root)'

const formatIssues = (issues: z.core.$ZodIssue[]): string =>
  issues.map((issue) => `${formatIssuePath(issue.path)}: ${issue.message}`).join('; ')

export class ApiValidationError extends Error {
  readonly context: string
  readonly issues: z.core.$ZodIssue[]

  constructor(context: string, issues: z.core.$ZodIssue[]) {
    super(`Invalid API response for ${context}: ${formatIssues(issues)}`)

    this.name = 'ApiValidationError'
    this.context = context
    this.issues = issues
  }
}

export const validateApiResponse = <TSchema extends z.ZodType>(
  schema: TSchema,
  payload: unknown,
  context: string,
): z.output<TSchema> => {
  const result = schema.safeParse(payload)

  if (!result.success) {
    throw new ApiValidationError(context, result.error.issues)
  }

  return result.data
}

export const validateApiRequest = <TSchema extends z.ZodType>(
  schema: TSchema,
  payload: unknown,
  context: string,
): z.output<TSchema> => validateApiResponse(schema, payload, context)
