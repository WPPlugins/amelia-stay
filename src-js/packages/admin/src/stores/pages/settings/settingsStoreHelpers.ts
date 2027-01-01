import { apiErrorCode, apiErrorStatus } from '@ameliastay/shared'

// Fields stay editable during a save: a value changed after the request was sent is kept
// for the next save, and every other field takes the saved value.
export const keepEdits = <Form extends Record<string, unknown>>(
  saved: Form,
  sent: Record<string, unknown>,
  current: Record<string, unknown>,
): Form =>
  Object.fromEntries(
    Object.keys(saved).map((key) => [
      key,
      Object.is(current[key], sent[key]) ? saved[key] : current[key],
    ]),
  ) as Form

export const logSafeError = (message: string, caught: unknown) => {
  console.error(message, {
    status: apiErrorStatus(caught),
    code: apiErrorCode(caught),
    errorType: caught instanceof Error ? caught.name : typeof caught,
  })
}
