import { computed, shallowRef, watch, type Ref } from 'vue'

export const SEARCH_DEBOUNCE_MS = 300

/**
 * Debounce a toolbar search box into the applied search value.
 *
 * `isPending` is true from the first keystroke until the applied value catches up, so a list can
 * show its loading state instead of rows that no longer match what the user typed.
 */
export const useDebouncedSearch = (
  search: Ref<string>,
  onApply?: () => void,
  delay = SEARCH_DEBOUNCE_MS,
) => {
  const searchInput = shallowRef(search.value)

  // Surrounding whitespace never changes a result, so it is not worth a loading flash.
  const isPending = computed(() => searchInput.value.trim() !== search.value.trim())

  watch(searchInput, (value, _oldValue, onCleanup) => {
    // Already applied (for example after the sync below), so there is nothing to debounce.
    if (value === search.value) return

    const timer = setTimeout(() => {
      search.value = value
      onApply?.()
    }, delay)

    onCleanup(() => clearTimeout(timer))
  })

  // Keep the box in step when the applied value changes elsewhere (a reset, for example).
  watch(search, (value) => {
    searchInput.value = value
  })

  return { searchInput, isPending }
}
