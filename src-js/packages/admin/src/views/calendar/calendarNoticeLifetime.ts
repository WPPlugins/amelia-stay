export const CALENDAR_UNDO_DURATION_MS = 15_000

// Calendar owns notice visibility; this timer never depends on a UI message handle.
export const createCalendarNoticeLifetime = () => {
  let timer: ReturnType<typeof setTimeout> | null = null

  const pause = () => {
    if (timer !== null) clearTimeout(timer)
    timer = null
  }

  const start = (duration: number, onExpire: () => void) => {
    pause()
    timer = setTimeout(() => {
      pause()
      onExpire()
    }, duration)
  }

  return { close: pause, pause, start }
}
