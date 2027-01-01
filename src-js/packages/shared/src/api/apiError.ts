type ApiError = {
  status?: number
  responseBody?: {
    code?: string
    message?: unknown
    data?: Record<string, unknown>
    errors?: Array<{ code?: string; message?: unknown; data?: Record<string, unknown> }>
  }
}
export const apiErrorStatus = (caught: unknown): number | null =>
  (caught as ApiError | null)?.status ?? null
export const apiErrorCode = (caught: unknown): string | null => {
  const body = (caught as ApiError | null)?.responseBody
  return body?.errors?.[0]?.code ?? body?.code ?? null
}
export const apiErrorMessage = (caught: unknown): string | null => {
  const body = (caught as ApiError | null)?.responseBody
  const message = body?.errors?.[0]?.message
  if (typeof message === 'string') return message
  return typeof body?.message === 'string' ? body.message : null
}
export const apiErrorData = (caught: unknown): Record<string, unknown> => {
  const body = (caught as ApiError | null)?.responseBody
  return body?.errors?.[0]?.data ?? body?.data ?? {}
}

export type ApiFieldError = { field: string; message: string }

/** Read every field-level message; the first envelope message may be a generic summary. */
export const apiFieldErrors = (caught: unknown): ApiFieldError[] => {
  const errors = (caught as ApiError | null)?.responseBody?.errors
  if (!Array.isArray(errors)) return []

  return errors.flatMap((error) => {
    const data = error?.data
    return typeof data?.field === 'string' && typeof data.message === 'string'
      ? [{ field: data.field, message: data.message }]
      : []
  })
}
