import { useDocumentVisibility } from '@vueuse/core'
import { computed, onScopeDispose, readonly, shallowRef, toValue, watch } from 'vue'
import type { MaybeRefOrGetter, Ref } from 'vue'

interface UseCalendarAutoRefreshOptions {
  intervalMs?: number
  maxBackoffMs?: number
  paused: MaybeRefOrGetter<boolean>
  refresh: () => Promise<boolean>
  refreshKey?: MaybeRefOrGetter<unknown>
  visibility?: Readonly<Ref<DocumentVisibilityState>>
}

const DEFAULT_REFRESH_INTERVAL = 60_000
const DEFAULT_MAX_BACKOFF = 300_000

export const useCalendarAutoRefresh = (options: UseCalendarAutoRefreshOptions) => {
  const intervalMs = options.intervalMs ?? DEFAULT_REFRESH_INTERVAL
  const maxBackoffMs = options.maxBackoffMs ?? DEFAULT_MAX_BACKOFF
  const visibility = options.visibility ?? useDocumentVisibility()
  const isRefreshing = shallowRef(false)
  const canRefresh = computed(() => visibility.value === 'visible' && !toValue(options.paused))
  let consecutiveFailures = 0
  let lastCompletedAt = Date.now()
  let nextDelay = intervalMs
  let timeoutId: ReturnType<typeof globalThis.setTimeout> | null = null
  let disposed = false

  const clearTimer = () => {
    if (timeoutId !== null) {
      globalThis.clearTimeout(timeoutId)
      timeoutId = null
    }
  }

  const schedule = (delay: number) => {
    clearTimer()
    if (disposed || !canRefresh.value) {
      return
    }

    timeoutId = globalThis.setTimeout(runRefresh, Math.max(0, delay))
  }

  const scheduleRemaining = () => {
    schedule(nextDelay - (Date.now() - lastCompletedAt))
  }

  const markRefreshed = () => {
    consecutiveFailures = 0
    lastCompletedAt = Date.now()
    nextDelay = intervalMs
    if (!isRefreshing.value) {
      schedule(nextDelay)
    }
  }

  const runRefresh = async () => {
    timeoutId = null
    if (!canRefresh.value || isRefreshing.value) {
      scheduleRemaining()
      return
    }

    isRefreshing.value = true
    let succeeded = false
    try {
      succeeded = await options.refresh()
    } catch {
      succeeded = false
    } finally {
      isRefreshing.value = false
    }

    lastCompletedAt = Date.now()
    if (succeeded) {
      consecutiveFailures = 0
      nextDelay = intervalMs
    } else {
      consecutiveFailures += 1
      const exponent = Math.min(16, Math.max(0, consecutiveFailures - 1))
      nextDelay = Math.min(intervalMs * 2 ** exponent, maxBackoffMs)
    }
    schedule(nextDelay)
  }

  watch(
    canRefresh,
    (active) => {
      if (active) {
        scheduleRemaining()
      } else {
        clearTimer()
      }
    },
    { immediate: true },
  )

  if (options.refreshKey !== undefined) {
    watch(
      () => toValue(options.refreshKey),
      () => markRefreshed(),
    )
  }

  onScopeDispose(() => {
    disposed = true
    clearTimer()
  })

  return {
    isRefreshing: readonly(isRefreshing),
    markRefreshed,
  }
}
