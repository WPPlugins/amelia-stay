import type { View } from './state'

interface HistoryEntry {
  view: View
  overlay?: string
}
export const createFormHistory = (
  onPop: (entry: HistoryEntry | null) => void,
  target: Window = window,
) => {
  let currentView: (() => View) | null = null
  const marked = (value: unknown): boolean =>
    !!value && typeof value === 'object' && 'amst' in value
  const read = (value: unknown): HistoryEntry | null => {
    if (!marked(value)) return null
    const entry = (value as { amst?: HistoryEntry }).amst
    return entry && ['search', 'results', 'room', 'details', 'confirmation'].includes(entry.view)
      ? entry
      : null
  }
  const replace = (view: View) =>
    target.history.replaceState({ ...target.history.state, amst: { view } }, '')
  const handler = (event: PopStateEvent) => {
    // Following a `#section` link on the page fires popstate too. That entry is the page's, not
    // a step of the form: the form keeps its step and focus, so the page scrolls to the section.
    // The entry is marked with the form's view, so Back onto it later returns the form there.
    if (!marked(event.state)) {
      if (currentView) replace(currentView())
      return
    }
    onPop(read(event.state))
  }
  target.addEventListener('popstate', handler)
  return {
    current: () => read(target.history.state),
    replace,
    push: (view: View, overlay?: string) =>
      target.history.pushState(
        { ...target.history.state, amst: { view, ...(overlay ? { overlay } : {}) } },
        '',
      ),
    closeOverlay: (overlay: string) => {
      if (read(target.history.state)?.overlay === overlay) target.history.back()
    },
    /** The form's current view, used to mark history entries the form did not make. */
    followView: (view: () => View) => {
      currentView = view
    },
    destroy: () => target.removeEventListener('popstate', handler),
  }
}
