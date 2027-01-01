export interface FormTab<Key extends string> {
  key: Key
  /** Error keys this tab owns. */
  fields: readonly string[]
  /** Owns error keys that are not known up front, such as one key per row. */
  matches?: (field: string) => boolean
}

/** Tabs that own at least one non-empty error, in the order of `tabs`. */
export const tabsWithErrors = <Key extends string>(
  tabs: readonly FormTab<Key>[],
  errors: Readonly<Record<string, string | null | undefined>>,
): Key[] => {
  const invalidFields = Object.keys(errors).filter((field) => !!errors[field])

  return tabs
    .filter((tab) =>
      invalidFields.some((field) => tab.fields.includes(field) || tab.matches?.(field) === true),
    )
    .map((tab) => tab.key)
}
