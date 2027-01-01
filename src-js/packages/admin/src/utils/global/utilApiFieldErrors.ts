import { apiFieldErrors } from '@ameliastay/shared'
import type { ApiFieldError } from '@ameliastay/shared'

/** Resolve server fields without losing unknown errors or replacing the first message. */
export const mapApiFieldErrors = <Key extends string>(
  caught: unknown,
  resolve: (apiField: string) => Key | null,
): { fieldErrors: Partial<Record<Key, string>>; unmapped: ApiFieldError[] } => {
  const fieldErrors: Partial<Record<Key, string>> = {}
  const unmapped: ApiFieldError[] = []
  for (const error of apiFieldErrors(caught)) {
    const key = resolve(error.field)
    if (key === null) {
      unmapped.push(error)
    } else if (!Object.hasOwn(fieldErrors, key)) {
      Object.defineProperty(fieldErrors, key, {
        value: error.message,
        enumerable: true,
        configurable: true,
        writable: true,
      })
    }
  }
  return { fieldErrors, unmapped }
}
