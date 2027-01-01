import type { BookingConfirmation } from '../api/types'

export interface ConfirmationPollOptions {
  intervalMs?: number
  maxReads?: number
  sleep?: (ms: number) => Promise<void>
}

/** Bounded polling; the UI owns rendering and starting another round. */
export const pollConfirmation = async (
  read: () => Promise<BookingConfirmation>,
  {
    intervalMs = 3000,
    maxReads = 20,
    sleep = (ms) => new Promise<void>((resolve) => setTimeout(resolve, ms)),
  }: ConfirmationPollOptions = {},
): Promise<{ view: BookingConfirmation | null; gaveUp: boolean }> => {
  let view: BookingConfirmation | null = null
  for (let attempt = 0; attempt < maxReads; attempt += 1) {
    try {
      view = await read()
    } catch {
      return { view, gaveUp: true }
    }
    if (view.payment.status !== 'processing') return { view, gaveUp: false }
    if (attempt + 1 < maxReads) await sleep(intervalMs)
  }

  return { view, gaveUp: true }
}
