/** How long a message stays in the live region; screen readers have read it by then. */
export const ANNOUNCEMENT_LIFETIME = 7000

/**
 * Empties the visually hidden live region a while after each message (AMST-352).
 *
 * The region mostly repeats the heading the form just focused, e.g. "Your booking is
 * confirmed". Left in place, that copy shows up a second time in the page text (copy, reader
 * mode, text extraction). A message replaced in time is never cleared, and the same message
 * set again later is announced again.
 */
export const createAnnouncementExpiry = (
  read: () => string,
  clear: () => void,
  lifetime = ANNOUNCEMENT_LIFETIME,
) => {
  let timer: ReturnType<typeof setTimeout> | undefined

  return () => {
    clearTimeout(timer)
    const message = read()
    if (!message) return
    timer = setTimeout(() => {
      if (read() === message) clear()
    }, lifetime)
  }
}
