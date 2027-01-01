import type { Ref } from 'vue'

/** Keys of a radio group and the step each takes: the arrows move by one, Home and End jump. */
const STEPS: Record<string, 'previous' | 'next' | 'first' | 'last'> = {
  ArrowLeft: 'previous',
  ArrowUp: 'previous',
  ArrowRight: 'next',
  ArrowDown: 'next',
  Home: 'first',
  End: 'last',
}

/**
 * Keyboard behaviour of a radio group built from buttons with `role="radio"` (WAI-ARIA radio
 * pattern): one tab stop, the selected option or else the first; the arrow keys, Home and End
 * move the selection and the focus together, wrapping at the ends.
 */
export const useRadioGroupKeys = <T>(
  options: Readonly<Ref<HTMLElement[] | null | undefined>>,
  values: readonly T[],
  selected: () => T | null,
  select: (value: T) => void,
) => {
  /** 0 for the option that takes the tab stop, -1 for the others. */
  const tabIndexOf = (value: T): number => {
    const current = selected()
    const holder = current !== null && values.includes(current) ? current : values[0]

    return value === holder ? 0 : -1
  }

  const onKeydown = (event: KeyboardEvent, index: number) => {
    const step = STEPS[event.key]

    if (!step) {
      return
    }

    event.preventDefault()

    const count = values.length
    const target = {
      previous: (index - 1 + count) % count,
      next: (index + 1) % count,
      first: 0,
      last: count - 1,
    }[step]

    select(values[target])
    options.value?.[target]?.focus()
  }

  return { tabIndexOf, onKeydown }
}
