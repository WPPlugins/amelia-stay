/** Presentation comes from container-query CSS, never from measuring the form in JavaScript. */
export const datePresentation = (
  dialog: HTMLDialogElement,
): { modal: boolean; months: number } => ({
  modal: getComputedStyle(dialog).getPropertyValue('--amst-date-presentation').trim() !== 'popover',
  months:
    getComputedStyle(dialog).getPropertyValue('--amst-date-presentation').trim() === 'popover'
      ? 2
      : 1,
})
export const createDialog = () => {
  let opener: HTMLElement | null = null
  return {
    open: (
      dialog: HTMLDialogElement,
      from: HTMLElement | null,
      modal: boolean,
      initialFocus?: HTMLElement | null,
    ) => {
      opener = from
      if (dialog.open) dialog.close()
      if (modal) dialog.showModal()
      else dialog.show()
      initialFocus?.focus({ preventScroll: true })
    },
    /** Switch an open dialog between modal and non-modal; focus still returns to its opener. */
    reopen: (dialog: HTMLDialogElement, modal: boolean) => {
      if (dialog.open) dialog.close()
      if (modal) dialog.showModal()
      else dialog.show()
    },
    close: (
      dialog: HTMLDialogElement | null,
      fallback: HTMLElement | null,
      returnTo?: HTMLElement | null,
      restoreFocus = true,
    ) => {
      if (dialog?.open) dialog.close()
      const target =
        returnTo ?? (opener?.isConnected && !opener.closest('[hidden]') ? opener : fallback)
      if (restoreFocus) target?.focus()
      opener = null
    },
  }
}
