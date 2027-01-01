import { computed, shallowRef, toValue, watch } from 'vue'
import type { MaybeRefOrGetter } from 'vue'

interface UseCalendarSearchNavigationOptions {
  matchKeys: MaybeRefOrGetter<string[]>
  search: MaybeRefOrGetter<string>
}

export const useCalendarSearchNavigation = (options: UseCalendarSearchNavigationOptions) => {
  const activeIndex = shallowRef(-1)
  const navigationRequest = shallowRef(0)

  const matchKeys = computed(() => toValue(options.matchKeys))
  const activeMatchKey = computed(() => matchKeys.value[activeIndex.value] ?? null)
  const currentMatch = computed(() => (activeIndex.value >= 0 ? activeIndex.value + 1 : 0))

  const requestScroll = () => {
    navigationRequest.value += 1
  }

  watch(
    [() => toValue(options.search), matchKeys],
    ([search, currentKeys], previous, onCleanup) => {
      const [previousSearch, previousKeys] = previous ?? []
      const keysChanged = currentKeys.join('\u0000') !== previousKeys?.join('\u0000')
      if (previous && search === previousSearch && !keysChanged) {
        return
      }

      activeIndex.value = search.trim() && matchKeys.value.length > 0 ? 0 : -1

      if (activeIndex.value < 0) {
        return
      }

      const timeout = globalThis.setTimeout(requestScroll, 200)
      onCleanup(() => globalThis.clearTimeout(timeout))
    },
    { immediate: true },
  )

  const navigate = (direction: 'next' | 'previous') => {
    const total = matchKeys.value.length
    if (total === 0) {
      return
    }

    const offset = direction === 'next' ? 1 : -1
    const currentIndex = activeIndex.value >= 0 ? activeIndex.value : direction === 'next' ? -1 : 0
    activeIndex.value = (currentIndex + offset + total) % total
    requestScroll()
  }

  return {
    activeMatchKey,
    currentMatch,
    matchCount: computed(() => matchKeys.value.length),
    navigationRequest,
    navigate,
  }
}
