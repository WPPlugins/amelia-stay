/**
 * Bring the first invalid form item into view and focus its control.
 *
 * An error that belongs to a whole section rather than one control (a list, a gallery) marks
 * itself `.is-error` with `tabindex="-1"`, and is focused itself.
 */
export const focusFirstInvalidField = (root: ParentNode | null | undefined): boolean => {
  const field = root?.querySelector<HTMLElement>('.is-error')
  field?.scrollIntoView({ block: 'center', behavior: 'smooth' })
  const control =
    field?.querySelector<HTMLElement>('input:not([type="hidden"]), textarea') ??
    field?.querySelector<HTMLElement>('button, [tabindex]:not([tabindex="-1"])') ??
    (field?.hasAttribute('tabindex') ? field : null)
  control?.focus({ preventScroll: true })

  return !!control
}
