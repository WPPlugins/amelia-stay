/**
 * Console logging for the guest booking scripts.
 *
 * A provider's error object can carry request details, so only its kind, code and status are
 * written; the same rule the admin follows (`logSafeError`).
 */
const field = (caught: unknown, name: string): string | number | undefined => {
  if (typeof caught !== 'object' || caught === null) return undefined
  const value = (caught as Record<string, unknown>)[name]

  return typeof value === 'string' || typeof value === 'number' ? value : undefined
}

/** What is safe to print about a caught value. */
export const describeError = (caught: unknown) => ({
  errorType: caught instanceof Error ? caught.name : typeof caught,
  code: field(caught, 'code'),
  status: field(caught, 'status'),
})

export const logError = (message: string, caught?: unknown): void => {
  console.error(`[ameliastay] ${message}`, describeError(caught))
}

export const logWarning = (message: string, caught?: unknown): void => {
  if (caught === undefined) console.warn(`[ameliastay] ${message}`)
  else console.warn(`[ameliastay] ${message}`, describeError(caught))
}
